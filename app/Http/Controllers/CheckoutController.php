<?php

namespace App\Http\Controllers;

use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Models\PromoCode;
use App\Services\Cart;
use App\Services\PayPlug\PayPlugClient;
use App\Services\PayPlug\PayPlugPaymentException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(protected Cart $cart) {}

    public function show(Request $request)
    {
        $step = (int) session('checkout_step', 1);

        if ($step === 4 && ! $this->cart->isEmpty()) {
            // Le panier n'est plus vide alors qu'on est censé être à la
            // confirmation d'une commande déjà passée : le client a repris
            // ses achats, c'est un nouveau passage en caisse qui commence.
            session()->forget(['checkout_step', 'checkout_order_id']);
            $step = 1;
        }

        if ($step < 4 && $this->cart->isEmpty()) {
            return redirect()->route('panier');
        }

        $order = $step === 4 ? Order::find(session('checkout_order_id')) : null;
        $shippingId = session('checkout_shipping', 'mondial');

        return view('checkout.index', [
            'step' => $step,
            'shippingId' => $shippingId,
            'relay' => session('checkout_shipping_relay'),
            'shippingAddress' => session('checkout_shipping_address'),
            'addresses' => $request->user()->addresses()->get(),
            'mondialRelayBrand' => config('services.mondial_relay.brand'),
            'payplugConfigured' => (bool) config('services.payplug.secret_key'),
            'paymentId' => session('checkout_payment', 'payplug'),
            'lines' => $this->cart->lines(),
            'subtotal' => $this->cart->subtotal(),
            'shippingCost' => $this->cart->shippingCost($shippingId),
            'order' => $order,
            'shippingOptions' => Cart::SHIPPING_OPTIONS,
            'shippingCosts' => collect(Cart::SHIPPING_OPTIONS)->keys()
                ->mapWithKeys(fn ($id) => [$id => $this->cart->shippingCost($id)]),
            'activePromoCode' => $request->user()->activePromoCode(),
        ]);
    }

    public function saveLivraison(Request $request)
    {
        $data = $request->validate([
            'shipping_method' => ['required', 'in:mondial,domicile,retrait'],
            'relay_id' => ['nullable', 'string', 'max:20'],
            'relay_name' => ['nullable', 'string', 'max:255'],
            'relay_address' => ['nullable', 'string', 'max:255'],
            'relay_postal_code' => ['nullable', 'string', 'max:10'],
            'relay_city' => ['nullable', 'string', 'max:255'],
            'address_id' => ['nullable', 'integer'],
        ]);

        session()->forget(['checkout_shipping_relay', 'checkout_shipping_address']);

        if ($data['shipping_method'] === 'mondial') {
            if (empty($data['relay_id'])) {
                throw ValidationException::withMessages([
                    'relay_id' => 'Choisissez un point relais.',
                ])->errorBag('default');
            }

            session([
                'checkout_shipping_relay' => [
                    'relay_id' => $data['relay_id'],
                    'relay_name' => $data['relay_name'] ?? '',
                    'address' => $data['relay_address'] ?? '',
                    'postal_code' => $data['relay_postal_code'] ?? '',
                    'city' => $data['relay_city'] ?? '',
                ],
            ]);
        } elseif ($data['shipping_method'] === 'domicile') {
            $address = empty($data['address_id'])
                ? null
                : $request->user()->addresses()->find($data['address_id']);

            if (! $address) {
                throw ValidationException::withMessages([
                    'address_id' => 'Choisissez une adresse de livraison.',
                ])->errorBag('default');
            }

            // Mondial Relay refuse la création d'étiquette pour une
            // livraison à domicile sans numéro de téléphone ("Un numéro de
            // téléphone est requis pour la livraison à domicile", constaté
            // en test réel) — contrairement au point relais/casier, qui ne
            // le demande pas. On exige en plus qu'il soit validé (code par
            // SMS, voir PhoneVerificationController) : un numéro saisi au
            // hasard ou mal recopié ne serait découvert qu'au moment de
            // l'étiquette, bien plus tard, à l'insu du client.
            if (empty($request->user()->phone)) {
                throw ValidationException::withMessages([
                    'phone' => "Un numéro de téléphone est obligatoire pour la livraison à domicile (le transporteur en a besoin pour prévenir avant la livraison). Ajoutez-en un depuis votre compte.",
                ])->errorBag('default');
            }

            if (! $request->user()->phone_verified_at) {
                throw ValidationException::withMessages([
                    'phone' => 'Votre numéro de téléphone doit être validé par SMS pour une livraison à domicile. Validez-le depuis votre compte.',
                ])->errorBag('default');
            }

            session([
                'checkout_shipping_address' => [
                    'address_id' => $address->id,
                    'first_name' => $address->first_name,
                    'last_name' => $address->last_name,
                    'address' => $address->address,
                    'postal_code' => $address->postal_code,
                    'city' => $address->city,
                ],
            ]);
        }

        session([
            'checkout_shipping' => $data['shipping_method'],
            'checkout_step' => 2,
        ]);

        return redirect()->route('commande');
    }

    public function savePaiement(Request $request)
    {
        $data = $request->validate([
            'payment_method' => ['required', 'in:payplug,sur_place,cheque'],
        ]);

        // "Retrait et règlement sur place" n'a de sens que pour un retrait
        // sur place : pas de passage en caisse possible pour une commande
        // livrée à domicile ou en point relais.
        if ($data['payment_method'] === 'sur_place' && session('checkout_shipping') !== 'retrait') {
            return back()->withErrors(['payment_method' => 'Le règlement sur place n\'est disponible que pour un retrait sur place.']);
        }

        session([
            'checkout_payment' => $data['payment_method'],
            'checkout_step' => 3,
        ]);

        return redirect()->route('commande');
    }

    /**
     * Ne gère plus que "sur_place" et "cheque" : le paiement par carte
     * (PayPlug) ne passe plus par un simple clic sur ce bouton mais par
     * createPayPlugPayment()/payplugRetour() ci-dessous, déclenché
     * seulement après une confirmation de paiement réellement vérifiée
     * auprès de PayPlug. Un règlement par chèque part au statut
     * "en_attente_cheque", pas "en_attente" — distinct pour ses propres
     * actions au back-office (chèque reçu / commande annulée faute de
     * chèque, voir OrderAdminController).
     */
    public function placeOrder(Request $request)
    {
        $request->validate([
            'cgv' => ['accepted'],
            'gift' => ['sometimes', 'boolean'],
            'use_promo' => ['sometimes', 'boolean'],
            'message' => ['nullable', 'string', 'max:1000'],
        ], [
            'cgv.accepted' => "Merci d'accepter les conditions générales de vente.",
        ]);

        $shippingId = session('checkout_shipping', 'mondial');
        $paymentId = session('checkout_payment', 'payplug');

        if ($this->cart->isEmpty()) {
            return redirect()->route('panier');
        }

        if ($this->shippingIsIncomplete($shippingId)) {
            return redirect()->route('commande');
        }

        // Filet de sécurité : le client a pu changer le mode de livraison
        // à l'étape 1 après avoir choisi "sur place" à l'étape 2, sans
        // repasser par savePaiement() qui bloque déjà cette combinaison.
        if ($paymentId === 'sur_place' && $shippingId !== 'retrait') {
            session()->forget('checkout_payment');

            return redirect()->route('commande')->with('error', 'Le règlement sur place n\'est disponible que pour un retrait sur place — choisissez un autre mode de paiement.');
        }

        if ($paymentId === 'sur_place') {
            $this->completeOrder($request, 'sur_place', 'en_attente');
        } elseif ($paymentId === 'cheque') {
            $this->completeOrder($request, 'cheque', 'en_attente_cheque');
        } else {
            return redirect()->route('commande');
        }

        return redirect()->route('commande');
    }

    /**
     * Crée la commande côté serveur (montant recalculé à partir du
     * panier/session, jamais transmis par le client) au statut
     * "en_attente_paiement" — comme pour le chèque, on garde bien trace
     * de la tentative en base avant même de savoir si le paiement
     * aboutira, mais ici on ne vide le panier, ne marque le code promo
     * utilisé ni n'envoie l'e-mail de confirmation qu'une fois le
     * paiement réellement vérifié (voir finalizePayPlugOrder()) : ce
     * n'est qu'une redirection vers PayPlug, un client peut très bien
     * fermer l'onglet sans payer. Puis redirection (vrai changement de
     * page, pas un appel AJAX comme l'était le bouton PayPal) vers la
     * page de paiement hébergée par PayPlug.
     */
    public function createPayPlugPayment(Request $request)
    {
        $request->validate([
            'cgv' => ['accepted'],
            'gift' => ['sometimes', 'boolean'],
            'use_promo' => ['sometimes', 'boolean'],
            'message' => ['nullable', 'string', 'max:1000'],
        ], [
            'cgv.accepted' => "Merci d'accepter les conditions générales de vente.",
        ]);

        $shippingId = session('checkout_shipping', 'mondial');

        if ($this->cart->isEmpty()) {
            return redirect()->route('panier');
        }

        if ($this->shippingIsIncomplete($shippingId)) {
            return redirect()->route('commande');
        }

        $order = $this->createPendingOrder($request, 'payplug', 'en_attente_paiement');

        try {
            $payment = app(PayPlugClient::class)->createPayment(
                amount: (float) $order->total,
                customer: [
                    'email' => $request->user()->email,
                    'first_name' => $order->first_name,
                    'last_name' => $order->last_name,
                ],
                returnUrl: route('commande.payplug.retour'),
                cancelUrl: route('commande.payplug.retour'),
                notificationUrl: route('commande.payplug.notifier'),
                metadata: ['order_id' => (string) $order->id, 'order_ref' => $order->ref],
            );
        } catch (PayPlugPaymentException $e) {
            report($e);
            $this->cancelPendingOrder($order);

            return redirect()->route('commande')
                ->with('error', 'Impossible de créer le paiement pour le moment. Merci de réessayer dans quelques instants.');
        }

        $order->update(['payplug_payment_id' => $payment['id']]);
        session(['checkout_payplug_order_id' => $order->id]);

        return redirect()->away($payment['payment_url']);
    }

    /**
     * Page de retour après la page de paiement PayPlug (succès, échec ou
     * annulation confondus — voir PayPlugClient::isPaid(), qui seule fait
     * foi, jamais le simple fait d'être revenu sur cette page). Sert
     * aussi de filet si la notification serveur à serveur (voir
     * payplugNotifier() ci-dessous) est arrivée entre-temps : dans ce
     * cas la commande est déjà "payee", on se contente d'afficher la
     * confirmation.
     */
    public function payplugRetour(Request $request)
    {
        $orderId = session('checkout_payplug_order_id');
        $order = $orderId ? Order::find($orderId) : null;

        if (! $order || $order->user_id !== $request->user()->id) {
            return redirect()->route('commande');
        }

        if ($order->status === 'en_attente_paiement') {
            try {
                if (app(PayPlugClient::class)->isPaid($order->payplug_payment_id)) {
                    $this->finalizePayPlugOrder($order);
                } else {
                    $this->cancelPendingOrder($order);
                    session()->forget('checkout_payplug_order_id');

                    return redirect()->route('commande')
                        ->with('error', "Le paiement n'a pas abouti — vous pouvez réessayer.");
                }
            } catch (PayPlugPaymentException $e) {
                report($e);

                return redirect()->route('commande')
                    ->with('error', "Impossible de vérifier votre paiement pour le moment — contactez-nous si le montant a bien été débité.");
            }
        }

        $this->cart->clear();
        session()->forget(['checkout_payplug_order_id', 'checkout_shipping_relay', 'checkout_shipping_address', 'checkout_shipping', 'checkout_payment']);
        session(['checkout_step' => 4, 'checkout_order_id' => $order->id]);

        return redirect()->route('commande');
    }

    /**
     * Notification serveur à serveur envoyée par PayPlug — jamais de
     * session ici (appel de leur serveur, pas du navigateur du client),
     * donc uniquement la finalisation en base (voir
     * finalizePayPlugOrder()) : le panier/session du client, eux, ne
     * peuvent être nettoyés que depuis payplugRetour() ci-dessus, dans
     * son navigateur. Sert de filet si le client a fermé l'onglet avant
     * la redirection de retour. Toujours 200 (même si rien à faire) pour
     * éviter que PayPlug ne réessaie indéfiniment.
     */
    public function payplugNotifier(Request $request)
    {
        $paymentId = $request->input('id');
        $order = $paymentId ? Order::where('payplug_payment_id', $paymentId)->first() : null;

        if (! $order || $order->status !== 'en_attente_paiement') {
            return response('', 200);
        }

        try {
            if (app(PayPlugClient::class)->isPaid($paymentId)) {
                $this->finalizePayPlugOrder($order);
            }
        } catch (PayPlugPaymentException $e) {
            report($e);
        }

        return response('', 200);
    }

    /**
     * Comme completeOrder() ci-dessous mais sans rien finaliser : pas de
     * code promo marqué utilisé, pas de SAP crédités, panier non vidé,
     * aucun e-mail envoyé — utilisé pour PayPlug le temps d'attendre la
     * confirmation réelle du paiement (voir finalizePayPlugOrder() et
     * cancelPendingOrder() ci-dessous), contrairement au chèque/retrait
     * sur place où la commande est déjà "acquise" dès sa création.
     */
    protected function createPendingOrder(Request $request, string $paymentId, string $status): Order
    {
        $shippingId = session('checkout_shipping', 'mondial');
        $relay = session('checkout_shipping_relay');
        $shippingAddress = session('checkout_shipping_address');

        return DB::transaction(function () use ($relay, $shippingAddress, $shippingId, $paymentId, $status, $request) {
            $subtotal = $this->cart->subtotal();
            $shippingCost = $this->cart->shippingCost($shippingId);
            [$promoCode, $discount] = $this->resolveDiscount($request, $subtotal, $shippingCost);

            $order = Order::create([
                'user_id' => $request->user()->id,
                'ref' => $this->uniqueRef(),
                'status' => $status,
                'shipping_method' => $shippingId,
                'shipping_cost' => $shippingCost,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $subtotal + $shippingCost - $discount,
                'promo_code_id' => $promoCode?->id,
                'payment_method' => $paymentId,
                'is_gift' => $request->boolean('gift'),
                'message' => $request->input('message'),
                'first_name' => $shippingAddress['first_name'] ?? null,
                'last_name' => $shippingAddress['last_name'] ?? null,
                'address' => $shippingAddress['address'] ?? $relay['address'] ?? null,
                'postal_code' => $shippingAddress['postal_code'] ?? $relay['postal_code'] ?? null,
                'city' => $shippingAddress['city'] ?? $relay['city'] ?? null,
                'relay_id' => $relay['relay_id'] ?? null,
                'relay_name' => $relay['relay_name'] ?? null,
            ]);

            foreach ($this->cart->lines() as $line) {
                $order->items()->create([
                    'book_id' => $line['book']->id,
                    'title' => $line['book']->title,
                    'unit_price' => $line['book']->price,
                    'qty' => $line['qty'],
                    'line_total' => $line['lineTotal'],
                ]);

                $line['book']->decrement('stock', min($line['qty'], $line['book']->stock));
            }

            return $order;
        });
    }

    /**
     * Paiement PayPlug non abouti (échoué, annulé, ou la création du
     * paiement elle-même qui a échoué côté PayPlug) : annule proprement
     * la commande créée par avance — restock inclus, comme pour un
     * chèque jamais reçu (voir OrderAdminController::applyAction(),
     * action "annuler_cheque"/"annuler_paiement").
     */
    protected function cancelPendingOrder(Order $order): void
    {
        foreach ($order->items as $item) {
            $item->book?->increment('stock', $item->qty);
        }

        $order->update(['status' => 'annulee']);
    }

    /**
     * Paiement PayPlug confirmé (vérifié auprès de PayPlug, jamais sur la
     * seule foi d'un retour navigateur ou d'une notification) : ce qui,
     * pour le chèque/retrait sur place, se passe dès la création de la
     * commande (voir completeOrder()) n'a lieu qu'ici pour PayPlug. Ne
     * touche jamais à la session ni au panier (voir payplugRetour() pour
     * ça) : cette méthode est aussi appelée depuis payplugNotifier(),
     * qui n'a pas accès à la session du client.
     */
    protected function finalizePayPlugOrder(Order $order): void
    {
        $order->promoCode?->update(['used_at' => now()]);
        $order->update(['status' => 'payee']);
        $order->awardSap();

        Mail::to($order->user->email)->send(new OrderConfirmationMail($order->load('items', 'user', 'promoCode')));
    }

    /**
     * Ne fait jamais confiance à la case cochée seule : re-vérifie toujours
     * côté serveur que le client a bien, à cet instant, un code promo qui
     * lui est affecté et encore valide — la case ne fait qu'exprimer son
     * intention de l'utiliser sur cette commande.
     *
     * @return array{0: ?PromoCode, 1: float}
     */
    protected function resolveDiscount(Request $request, float $subtotal, float $shippingCost): array
    {
        if (! $request->boolean('use_promo')) {
            return [null, 0.0];
        }

        $promoCode = $request->user()->activePromoCode();

        if (! $promoCode) {
            return [null, 0.0];
        }

        $discount = round(($subtotal + $shippingCost) * ((float) $promoCode->percent_off) / 100, 2);

        return [$promoCode, $discount];
    }

    protected function shippingIsIncomplete(string $shippingId): bool
    {
        if ($shippingId === 'mondial') {
            return ! session('checkout_shipping_relay');
        }

        if ($shippingId === 'domicile') {
            return ! session('checkout_shipping_address');
        }

        return false;
    }

    /**
     * Construit la commande à partir du panier/session courants et fait
     * tout d'un coup (vidage du panier, code promo marqué utilisé,
     * e-mail de confirmation...) — utilisé par placeOrder() pour le
     * chèque et le retrait/paiement sur place, où la commande est déjà
     * "acquise" dès sa création (contrairement à PayPlug, voir
     * createPendingOrder()/finalizePayPlugOrder() plus haut).
     */
    protected function completeOrder(Request $request, string $paymentId, string $status, array $extra = []): Order
    {
        $shippingId = session('checkout_shipping', 'mondial');
        $relay = session('checkout_shipping_relay');
        $shippingAddress = session('checkout_shipping_address');

        $order = DB::transaction(function () use ($relay, $shippingAddress, $shippingId, $paymentId, $status, $extra, $request) {
            $subtotal = $this->cart->subtotal();
            $shippingCost = $this->cart->shippingCost($shippingId);
            [$promoCode, $discount] = $this->resolveDiscount($request, $subtotal, $shippingCost);

            $order = Order::create(array_merge([
                'user_id' => $request->user()->id,
                'ref' => $this->uniqueRef(),
                'status' => $status,
                'shipping_method' => $shippingId,
                'shipping_cost' => $shippingCost,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $subtotal + $shippingCost - $discount,
                'promo_code_id' => $promoCode?->id,
                'payment_method' => $paymentId,
                'is_gift' => $request->boolean('gift'),
                'message' => $request->input('message'),
                'first_name' => $shippingAddress['first_name'] ?? null,
                'last_name' => $shippingAddress['last_name'] ?? null,
                'address' => $shippingAddress['address'] ?? $relay['address'] ?? null,
                'postal_code' => $shippingAddress['postal_code'] ?? $relay['postal_code'] ?? null,
                'city' => $shippingAddress['city'] ?? $relay['city'] ?? null,
                'relay_id' => $relay['relay_id'] ?? null,
                'relay_name' => $relay['relay_name'] ?? null,
            ], $extra));

            foreach ($this->cart->lines() as $line) {
                $order->items()->create([
                    'book_id' => $line['book']->id,
                    'title' => $line['book']->title,
                    'unit_price' => $line['book']->price,
                    'qty' => $line['qty'],
                    'line_total' => $line['lineTotal'],
                ]);

                $line['book']->decrement('stock', min($line['qty'], $line['book']->stock));
            }

            $promoCode?->update(['used_at' => now()]);

            return $order;
        });

        $this->cart->clear();
        session(['checkout_step' => 4, 'checkout_order_id' => $order->id]);
        session()->forget([
            'checkout_shipping_relay', 'checkout_shipping_address', 'checkout_shipping', 'checkout_payment',
        ]);

        Mail::to($request->user()->email)->send(new OrderConfirmationMail($order->load('items', 'user', 'promoCode')));

        return $order;
    }

    public function back(Request $request)
    {
        $step = max(1, (int) session('checkout_step', 1) - 1);
        session(['checkout_step' => $step]);

        return redirect()->route('commande');
    }

    public function reset(Request $request)
    {
        session()->forget([
            'checkout_step', 'checkout_shipping', 'checkout_shipping_relay',
            'checkout_shipping_address', 'checkout_payment', 'checkout_order_id',
            'checkout_payplug_order_id',
        ]);

        return redirect()->route('panier');
    }

    protected function uniqueRef(): string
    {
        $ref = Order::generateRef();
        while (Order::where('ref', $ref)->exists()) {
            $ref .= '-'.random_int(10, 99);
        }

        return $ref;
    }
}
