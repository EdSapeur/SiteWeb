<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\OffsiteOrder;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    /** Coût en SAP d'un bon de réduction créé par le client lui-même. */
    protected const SAP_REDEEM_COST = 25;

    protected const SAP_REDEEM_PERCENT_OFF = 5;

    protected const SAP_REDEEM_VALID_DAYS = 30;

    public function index(Request $request)
    {
        $user = $request->user();
        $tab = $request->get('tab', 'profil');

        $orders = $user->orders()->latest()->with('items')->get();

        // Commandes hors site rattachées à ce compte : seulement celles
        // payées — un cadeau reçu hors site n'a pas sa place dans "Mes
        // commandes", qui ne concerne que ce que le client a lui-même
        // acheté (voir OffsiteOrder::nature).
        $offsiteOrders = $user->offsiteOrders()->where('nature', 'payee')->latest('date')->with('items')->get();

        $commandes = $orders->map(fn ($o) => (object) [
            'ref' => $o->ref,
            'date' => $o->created_at,
            'total' => $o->total,
            'label' => $o->statusLabel(),
            'color' => $o->statusColor(),
            'invoiceUrl' => route('compte.invoice', $o),
        ])->concat($offsiteOrders->map(fn ($o) => (object) [
            'ref' => $o->ref,
            'date' => $o->date,
            'total' => $o->total,
            'label' => 'Achat hors site',
            'color' => 'var(--blue)',
            'invoiceUrl' => route('compte.offsite-invoice', $o),
        ]))->sortByDesc('date')->values();

        return view('account.index', [
            'tab' => in_array($tab, ['profil', 'adresses', 'commandes', 'fidelite']) ? $tab : 'profil',
            'addresses' => $user->addresses()->get(),
            'commandes' => $commandes,
            'sapRedeemCost' => self::SAP_REDEEM_COST,
            'activePromoCodes' => $user->promoCodes->filter->isCurrentlyValid()->sortBy('valid_until'),
        ]);
    }

    /**
     * Le client échange 25 SAP contre un nouveau bon de réduction de 5 %,
     * valable 30 jours à partir de maintenant — il peut en cumuler
     * plusieurs en même temps (voir User::activePromoCode()). Le
     * décompte est fait par une mise à jour conditionnelle en base
     * (where sap_balance >= coût) plutôt qu'une simple vérification suivie
     * d'un decrement(), pour rester correct même en cas de double-clic ou
     * de requêtes concurrentes.
     */
    public function redeemSap(Request $request)
    {
        $user = $request->user();

        $debited = User::where('id', $user->id)
            ->where('sap_balance', '>=', self::SAP_REDEEM_COST)
            ->decrement('sap_balance', self::SAP_REDEEM_COST);

        if (! $debited) {
            return redirect()->route('compte', ['tab' => 'fidelite'])
                ->with('error', 'Vous n\'avez pas assez de SAP — il en faut '.self::SAP_REDEEM_COST.'.');
        }

        $promoCode = PromoCode::create([
            'code' => PromoCode::generateUniqueCode('B'),
            'percent_off' => self::SAP_REDEEM_PERCENT_OFF,
            'valid_from' => now(),
            'valid_until' => now()->addDays(self::SAP_REDEEM_VALID_DAYS),
            'user_id' => $user->id,
        ]);

        return redirect()->route('compte', ['tab' => 'fidelite'])
            ->with('status', "Bon de réduction {$promoCode->code} créé — valable 30 jours, jusqu'au ".$promoCode->valid_until->format('d/m/Y').'.');
    }

    public function updateProfil(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'birth_date' => ['nullable', 'date'],
            'password' => ['nullable', 'string', 'min:8'],
            'newsletter_email_opt_in' => ['sometimes', 'boolean'],
            'newsletter_sms_opt_in' => ['sometimes', 'boolean'],
            'new_releases_email_opt_in' => ['sometimes', 'boolean'],
            'new_releases_sms_opt_in' => ['sometimes', 'boolean'],
            'promo_email_opt_in' => ['sometimes', 'boolean'],
            'promo_sms_opt_in' => ['sometimes', 'boolean'],
        ]);

        $emailChanged = $data['email'] !== $user->email;
        $phoneChanged = ($data['phone'] ?? null) !== $user->phone;
        $phoneVerified = $phoneChanged ? false : (bool) $user->phone_verified_at;

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;
        $user->birth_date = $data['birth_date'] ?? null;
        if ($phoneChanged) {
            $user->phone_verified_at = null;
            $user->phone_verification_code = null;
            $user->phone_verification_expires_at = null;
            $user->phone_verification_sent_at = null;
            $user->phone_verification_attempts = 0;
        }
        $user->newsletter_email_opt_in = $request->boolean('newsletter_email_opt_in');
        $user->newsletter_sms_opt_in = $phoneVerified && $request->boolean('newsletter_sms_opt_in');
        $user->new_releases_email_opt_in = $request->boolean('new_releases_email_opt_in');
        $user->new_releases_sms_opt_in = $phoneVerified && $request->boolean('new_releases_sms_opt_in');
        $user->promo_email_opt_in = $request->boolean('promo_email_opt_in');
        $user->promo_sms_opt_in = $phoneVerified && $request->boolean('promo_sms_opt_in');
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();

            return redirect()->route('compte', ['tab' => 'profil'])
                ->with('status', 'Profil mis à jour. Confirmez votre nouvelle adresse e-mail — un lien vient de vous être envoyé.');
        }

        return redirect()->route('compte', ['tab' => 'profil'])->with('status', 'Profil mis à jour.');
    }

    public function destroy(Request $request)
    {
        $user = $request->user();
        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Votre compte et vos données ont été supprimés.');
    }

    public function storeAddress(Request $request)
    {
        $data = $this->validateAddress($request);
        $user = $request->user();
        $data['is_preferred'] = ! $user->addresses()->exists();
        $user->addresses()->create($data);

        return redirect()->route('compte', ['tab' => 'adresses'])->with('status', 'Adresse ajoutée.');
    }

    public function updateAddress(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 403);
        $address->update($this->validateAddress($request));

        return redirect()->route('compte', ['tab' => 'adresses'])->with('status', 'Adresse mise à jour.');
    }

    public function destroyAddress(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 403);
        $user = $request->user();
        $wasPreferred = $address->is_preferred;
        $address->delete();

        if ($wasPreferred) {
            $next = $user->addresses()->first();
            $next?->update(['is_preferred' => true]);
        }

        return redirect()->route('compte', ['tab' => 'adresses'])->with('status', 'Adresse supprimée.');
    }

    public function setPreferredAddress(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        $request->user()->addresses()->update(['is_preferred' => false]);
        $address->update(['is_preferred' => true]);

        return redirect()->route('compte', ['tab' => 'adresses'])->with('status', 'Adresse préférée mise à jour.');
    }

    protected function validateAddress(Request $request): array
    {
        $request->merge(['label' => trim((string) $request->input('label'))]);

        return $request->validate([
            'label' => ['required', 'string', 'min:1', 'max:100'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'string', 'max:20'],
            'city' => ['required', 'string', 'max:255'],
        ]);
    }

    public function invoice(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $pdf = Pdf::loadView('pdf.invoice', ['order' => $order->load('items', 'user')]);

        return $pdf->download("facture-{$order->ref}.pdf");
    }

    public function offsiteInvoice(Request $request, OffsiteOrder $offsiteOrder)
    {
        abort_unless($offsiteOrder->user_id === $request->user()->id, 403);

        $pdf = Pdf::loadView('pdf.offsite-invoice', ['order' => $offsiteOrder->load('items', 'user')]);

        return $pdf->download("facture-{$offsiteOrder->ref}.pdf");
    }
}
