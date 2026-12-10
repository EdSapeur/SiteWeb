<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OrderChequeCancelledMail;
use App\Mail\OrderReturnMail;
use App\Mail\OrderShippedMail;
use App\Models\Order;
use App\Services\SendCloud\SendCloudClient;
use App\Services\SendCloud\SendCloudShipmentException;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class OrderAdminController extends Controller
{
    public const PER_PAGE_OPTIONS = [10, 25, 100];

    /**
     * Statuts masqués par défaut à l'ouverture de la page (avant toute
     * utilisation du filtre) — les commandes closes depuis longtemps
     * n'ont plus besoin d'être vues au quotidien.
     */
    public const DEFAULT_HIDDEN_STATUSES = ['terminee', 'annulee'];

    public function index(Request $request)
    {
        $perPage = (int) $request->get('par_page', self::PER_PAGE_OPTIONS[0]);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = self::PER_PAGE_OPTIONS[0];
        }

        // "filtre=1" distingue "formulaire de filtre soumis, aucune case
        // cochée" (statuts = []) de "page jamais filtrée" (statuts par
        // défaut) : un <select multiple> sans option cochée n'envoie
        // aucun paramètre du tout, impossible à distinguer autrement.
        if ($request->has('filtre')) {
            $statuses = array_values(array_intersect(
                (array) $request->get('statuts', []),
                array_keys(Order::STATUSES)
            ));
        } else {
            $statuses = array_diff(array_keys(Order::STATUSES), self::DEFAULT_HIDDEN_STATUSES);
        }

        return view('admin.orders.index', [
            'orders' => Order::with(['user', 'items'])
                ->whereIn('status', $statuses)
                ->latest()->paginate($perPage)->withQueryString(),
            'perPage' => $perPage,
            'selectedStatuses' => $statuses,
        ]);
    }

    /**
     * Applies one of the simple, single-click status actions (see
     * Order::ACTIONS). "expedier" is handled separately below since it
     * needs a tracking number.
     */
    public function applyAction(Request $request, Order $order)
    {
        $data = $request->validate([
            'action' => ['required', 'string', 'in:'.implode(',', array_keys(Order::ACTIONS))],
        ]);

        $transition = Order::ACTIONS[$data['action']];

        abort_unless(array_key_exists($data['action'], $order->availableActions()), 422);

        if ($data['action'] === 'sendcloud_order') {
            return $this->createSendCloudOrder($order);
        }

        if ($data['action'] === 'annuler_mode_livraison') {
            return $this->cancelShippingMode($order);
        }

        if ($data['action'] === 'sendcloud_label') {
            return $this->createSendCloudLabel($order);
        }

        if ($data['action'] === 'retour') {
            Mail::to($order->user->email)->send(new OrderReturnMail($order));
        }

        if ($data['action'] === 'annuler_cheque') {
            Mail::to($order->user->email)->send(new OrderChequeCancelledMail($order));

            foreach ($order->items as $item) {
                $item->book?->increment('stock', $item->qty);
            }
        }

        // Commande restée bloquée "en attente de paiement" (client parti
        // sans finir de payer sur PayPlug, et ni le retour ni la
        // notification n'ont pu la clôturer automatiquement — voir
        // CheckoutController) : même restock que pour un chèque jamais
        // reçu, sans e-mail (rien n'a jamais été confirmé au client).
        if ($data['action'] === 'annuler_paiement') {
            foreach ($order->items as $item) {
                $item->book?->increment('stock', $item->qty);
            }
        }

        if ($transition['to']) {
            $order->update(['status' => $transition['to']]);
        }

        // Chèque encaissé ou remise en main propre contre paiement en
        // liquide/retrait : le paiement n'est acquis qu'à cet instant,
        // c'est donc ici que les SAP sont crédités. awardSap() est
        // idempotente (voir Order::awardSap()) : pour "livrer_retrait"
        // (retrait payé en ligne), les SAP ont déjà été crédités au
        // paiement — cet appel ne fait alors rien.
        if (in_array($data['action'], ['cheque_recu', 'livrer', 'livrer_retrait'], true)) {
            $order->awardSap();
        }

        return redirect()->route('admin.orders.index')->with('status', 'Statut mis à jour.');
    }

    /**
     * Pousse la commande chez SendCloud (POST /orders) sans demander
     * l'étiquette — celle-ci se génère ensuite à la main depuis leur
     * tableau de bord, le temps de finir de valider la configuration
     * (shipping_option_code, casiers vs boutiques, etc.).
     */
    protected function createSendCloudOrder(Order $order)
    {
        if (! $order->usesSendCloud()) {
            return redirect()->route('admin.orders.index')
                ->with('error', "Cette commande n'est pas expédiée par Mondial Relay.");
        }

        if ($order->sendcloud_order_created_at) {
            return redirect()->route('admin.orders.index')
                ->with('status', 'Order déjà créé chez SendCloud pour cette commande.');
        }

        try {
            $shippingOption = app(SendCloudClient::class)->createOrder($order->load('items.book', 'user'));
        } catch (SendCloudShipmentException $e) {
            return redirect()->route('admin.orders.index')
                ->with('error', "Échec de la création de l'Order (SendCloud) : {$e->getMessage()}");
        }

        $order->update(['sendcloud_order_created_at' => now()]);

        $status = "Order créé chez SendCloud — finalisez l'étiquette depuis leur tableau de bord."
            ."\nOption de livraison envoyée : {$shippingOption['shipping_option_code']} (contrat {$shippingOption['contract_id']}).";
        if ($shippingOption['note']) {
            $status .= "\n⚠ {$shippingOption['note']}";
        }

        return redirect()->route('admin.orders.index')->with('status', $status);
    }

    /**
     * Demande l'étiquette pour une commande dont l'Order a déjà été créé
     * chez SendCloud (voir createSendCloudOrder() ci-dessus) — c'est cette
     * étape qui facture réellement l'étiquette.
     */
    protected function createSendCloudLabel(Order $order)
    {
        if (! $order->usesSendCloud()) {
            return redirect()->route('admin.orders.index')
                ->with('error', "Cette commande n'est pas expédiée par Mondial Relay.");
        }

        if (! $order->sendcloud_order_created_at) {
            return redirect()->route('admin.orders.index')
                ->with('error', "L'Order SendCloud n'a pas encore été créé pour cette commande — utilisez d'abord « Créer un Order ».");
        }

        if ($order->tracking_number) {
            return redirect()->route('admin.orders.index')
                ->with('status', 'Étiquette déjà générée pour cette commande.');
        }

        try {
            $result = app(SendCloudClient::class)->createLabelForExistingOrder($order->load('items.book', 'user'));
        } catch (SendCloudShipmentException $e) {
            return redirect()->route('admin.orders.index')
                ->with('error', "Échec de la création de l'étiquette (SendCloud) : {$e->getMessage()}");
        }

        $order->update([
            'tracking_number' => $result['tracking_number'],
            'label_url' => $result['label_url'],
        ]);

        $status = "Étiquette générée — numéro de suivi {$result['tracking_number']}.";
        if ($result['note']) {
            $status .= "\n⚠ {$result['note']}";
        }

        return redirect()->route('admin.orders.index')->with('status', $status);
    }

    /**
     * Revient sur un envoi Mondial Relay (point relais ou domicile) pour
     * rebasculer la commande en remise en main propre — utile quand la
     * livraison manuelle s'avère finalement plus simple. N'a de sens
     * qu'avant "Expédier" (la commande est encore "payee", rien n'a donc
     * été physiquement envoyé) : un éventuel Order/étiquette déjà créés
     * chez SendCloud sont simplement abandonnés (pas annulés côté
     * SendCloud — sans conséquence puisqu'aucun colis n'a réellement été
     * remis au transporteur).
     */
    protected function cancelShippingMode(Order $order)
    {
        $order->update([
            'shipping_method' => 'retrait',
            'sendcloud_order_created_at' => null,
            'tracking_number' => null,
            'label_url' => null,
            'relay_id' => null,
            'relay_name' => null,
        ]);

        return redirect()->route('admin.orders.index')
            ->with('status', 'Mode de livraison annulé — la commande repasse en remise en main propre.');
    }

    public function showExpedier(Order $order)
    {
        abort_unless($order->canBeShipped(), 404);

        return view('admin.orders.expedier', ['order' => $order]);
    }

    public function expedier(Request $request, Order $order)
    {
        abort_unless($order->canBeShipped(), 422);

        $data = $request->validate([
            'tracking_number' => ['required', 'string', 'max:50'],
        ]);

        $order->update([
            'status' => 'expediee',
            'tracking_number' => $data['tracking_number'],
        ]);

        Mail::to($order->user->email)->send(new OrderShippedMail($order));

        return redirect()->route('admin.orders.index')->with('status', 'Commande expédiée, e-mail de suivi envoyé.');
    }

    public function invoice(Order $order)
    {
        $pdf = Pdf::loadView('pdf.invoice', ['order' => $order->load('items', 'promoCode', 'user')]);

        return $pdf->download("facture-{$order->ref}.pdf");
    }
}
