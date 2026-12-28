<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'user_id', 'ref', 'status', 'shipping_method', 'shipping_cost', 'tracking_number',
        'subtotal', 'discount', 'total', 'promo_code_id', 'payment_method', 'is_gift', 'message', 'paypal_order_id', 'paypal_capture_id', 'payplug_payment_id',
        'first_name', 'last_name', 'address', 'postal_code', 'city',
        'relay_id', 'relay_name', 'label_url', 'sendcloud_order_created_at',
        'sap_awarded', 'sap_awarded_at',
        'replaces_order_id', 'compensation_amount', 'compensation_received_at',
    ];

    /**
     * 1 SAP (point de fidélité, abréviation de "sapeur") pour 10 € payés
     * — voir awardSap() ci-dessous pour le moment où ils sont crédités
     * selon le moyen de paiement.
     */
    public const SAP_EUROS_PER_POINT = 10;

    /**
     * Actions possibles pour chaque statut, avec le libellé du bouton et
     * le statut d'arrivée ("to" à null = l'action ne change pas le
     * statut, elle a juste un effet de bord comme l'envoi d'un e-mail).
     * "expedier" n'apparaît pas ici : il nécessite un numéro de suivi et
     * a donc sa propre page dédiée plutôt qu'un simple bouton.
     *
     * "terminer" et "terminer_retour" partagent le même libellé
     * (« Terminer ») mais pas la même arrivée : une commande livrée
     * normalement termine à « Terminée », une commande revenue via
     * « Retour » termine à « Annulée » — pour distinguer les deux dans
     * les statistiques (CA, ventes) sans avoir besoin d'un statut
     * « Retournée puis vraiment terminée » séparé.
     */
    public const ACTIONS = [
        'livrer' => ['from' => 'en_attente', 'to' => 'livree', 'label' => 'Livrer'],
        'annuler' => ['from' => 'en_attente', 'to' => 'annulee', 'label' => 'Annuler'],
        'cheque_recu' => ['from' => 'en_attente_cheque', 'to' => 'payee', 'label' => 'Chèque reçu'],
        'annuler_cheque' => ['from' => 'en_attente_cheque', 'to' => 'annulee', 'label' => 'Annuler la commande'],
        'annuler_paiement' => ['from' => 'en_attente_paiement', 'to' => 'annulee', 'label' => 'Annuler la commande'],
        'sendcloud_order' => ['from' => 'payee', 'to' => null, 'label' => 'Créer un Order'],
        'sendcloud_label' => ['from' => 'payee', 'to' => null, 'label' => 'Imprimer étiquette'],
        // Permet de revenir sur un envoi Mondial Relay (point relais ou
        // domicile) choisi par erreur ou devenu moins pratique que prévu,
        // en rebasculant sur la remise en main propre — seulement avant
        // "Expédier" (la commande est encore "payee", rien n'a donc été
        // physiquement envoyé). Voir OrderAdminController::cancelShippingMode().
        'annuler_mode_livraison' => ['from' => 'payee', 'to' => null, 'label' => 'Annuler le mode de livraison'],
        // Retrait sur place payé en ligne (carte ou chèque) : la commande
        // atteint "payee" comme n'importe quelle autre, mais il n'y a rien
        // à expédier — pas d'étiquette Mondial Relay, pas de numéro de
        // suivi. "Livrer" ferme directement la commande à la remise en
        // main propre, comme pour un paiement sur place (voir "livrer"
        // ci-dessus) — seule la provenance diffère. Restreint au retrait
        // sur place dans availableActions() ci-dessous.
        'livrer_retrait' => ['from' => 'payee', 'to' => 'livree', 'label' => 'Livrer'],
        'delivrer' => ['from' => 'expediee', 'to' => 'livree', 'label' => 'Délivrer'],
        'retour' => ['from' => 'livree', 'to' => 'retournee', 'label' => 'Retour'],
        'terminer' => ['from' => 'livree', 'to' => 'terminee', 'label' => 'Terminer'],
        'terminer_retour' => ['from' => 'retournee', 'to' => 'annulee', 'label' => 'Terminer'],
    ];

    /**
     * Libellés affichés dans le back-office — sert aussi au filtre par
     * statut de la liste des commandes (OrderAdminController::index()).
     */
    public const STATUSES = [
        'en_attente_paiement' => 'En attente de paiement',
        'en_attente_cheque' => 'En attente du chèque',
        'en_attente' => 'En attente',
        'payee' => 'Payée',
        'expediee' => 'Expédiée',
        'livree' => 'Livrée',
        'retournee' => 'Retournée',
        'terminee' => 'Terminée',
        'annulee' => 'Annulée',
    ];

    protected function casts(): array
    {
        return [
            'shipping_cost' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'is_gift' => 'boolean',
            'sendcloud_order_created_at' => 'datetime',
            'sap_awarded_at' => 'datetime',
            'compensation_amount' => 'decimal:2',
            'compensation_received_at' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    /**
     * La commande de remplacement créée suite à un colis Mondial Relay
     * porté disparu (voir canReportLostParcel()/OrderAdminController::
     * reportLostParcel()) — au plus une par commande, ce cas étant censé
     * rester rare.
     */
    public function replacement(): HasOne
    {
        return $this->hasOne(Order::class, 'replaces_order_id');
    }

    public function originalOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'replaces_order_id');
    }

    public function isReplacement(): bool
    {
        return $this->replaces_order_id !== null;
    }

    /**
     * Le bouton "Disparu" n'apparaît que pour une commande réellement
     * expédiée par Mondial Relay, pas déjà elle-même un remplacement (pas
     * de remplacement en chaîne), et pas déjà remplacée une première fois.
     */
    public function canReportLostParcel(): bool
    {
        return $this->status === 'expediee'
            && ! $this->isReplacement()
            && ! $this->replacement;
    }

    /**
     * L'indemnisation du transporteur se saisit sur la commande
     * d'origine (pas sur son remplacement), une fois ce dernier livré ou
     * terminé — et une seule fois.
     */
    public function canRecordCompensation(): bool
    {
        $replacement = $this->replacement;

        return ! $this->isReplacement()
            && $replacement
            && in_array($replacement->status, ['livree', 'terminee'], true)
            && $this->compensation_received_at === null;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'en_attente' => 'var(--orange)',
            'payee' => 'var(--blue)',
            'expediee' => 'var(--yellow)',
            'livree' => 'var(--green)',
            'annulee' => 'var(--red)',
            'terminee' => 'var(--ink)',
            'retournee' => 'var(--purple)',
            'en_attente_cheque' => 'var(--gold)',
            'en_attente_paiement' => 'var(--gold)',
            default => 'var(--gray-600)',
        };
    }

    /**
     * Boutons d'action à afficher pour le statut actuel de la commande
     * (hors "expedier", géré séparément — voir ACTIONS ci-dessus).
     *
     * @return array<string, string>
     */
    public function availableActions(): array
    {
        $actions = [];
        foreach (self::ACTIONS as $key => $action) {
            if ($action['from'] !== $this->status) {
                continue;
            }

            // Pas de création d'Order SendCloud pour un retrait sur place,
            // ni une deuxième fois une fois qu'un Order existe déjà côté
            // SendCloud.
            if ($key === 'sendcloud_order' && (! $this->usesSendCloud() || $this->sendcloud_order_created_at)) {
                continue;
            }

            // "Imprimer étiquette" n'apparaît qu'une fois l'Order créé
            // chez SendCloud (sinon il n'y a rien à quoi rattacher
            // l'étiquette), et disparaît une fois l'étiquette obtenue (pas
            // de nouvelle expédition réelle par erreur).
            if ($key === 'sendcloud_label' && (! $this->usesSendCloud() || ! $this->sendcloud_order_created_at || $this->tracking_number)) {
                continue;
            }

            // "Livrer" (depuis "payee") ne concerne que le retrait sur
            // place payé en ligne — les livraisons à domicile/point relais
            // passent par "Expédier" (voir canBeShipped()).
            if ($key === 'livrer_retrait' && $this->shipping_method !== 'retrait') {
                continue;
            }

            // "Annuler le mode de livraison" n'a de sens que pour un envoi
            // Mondial Relay — rien à annuler pour une commande déjà en
            // retrait sur place.
            if ($key === 'annuler_mode_livraison' && ! $this->usesSendCloud()) {
                continue;
            }

            $actions[$key] = $action['label'];
        }

        return $actions;
    }

    /**
     * Le retrait sur place n'est jamais "expédié" (pas d'étiquette Mondial
     * Relay, pas de numéro de suivi) — voir "livrer_retrait" dans ACTIONS
     * pour son propre bouton de clôture. Exige aussi que l'Order ait déjà
     * été créé chez SendCloud (sendcloud_order_created_at) : "Expédier"
     * suppose qu'il y a déjà quelque chose à expédier, ce qui n'est pas
     * le cas avant cette étape.
     */
    public function canBeShipped(): bool
    {
        return $this->status === 'payee'
            && $this->shipping_method !== 'retrait'
            && $this->sendcloud_order_created_at !== null;
    }

    /**
     * Les deux modes expédiés par Mondial Relay (point relais/casier, et
     * livraison à domicile) passent par SendCloud pour la création
     * d'Order/étiquette ; le retrait sur place, non.
     */
    public function usesSendCloud(): bool
    {
        return in_array($this->shipping_method, ['mondial', 'domicile'], true);
    }

    /**
     * Somme des montants HT des lignes (livres, TVA 5,5 %).
     */
    public function subtotalHt(): float
    {
        return round($this->items->sum(fn (OrderItem $item) => $item->htTotal()), 2);
    }

    /**
     * Montant HT des frais de livraison, TVA 5,5 % (même taux que les
     * livres, confirmé par l'éditeur).
     */
    public function shippingHt(): float
    {
        return round(((float) $this->shipping_cost) / 1.055, 2);
    }

    /**
     * Montant HT de la remise (code promo), même taux de TVA 5,5 % que le
     * reste : la remise porte sur un prix TTC, donc une partie de ce
     * qu'elle retire au client est de la TVA en moins reversée, pas
     * seulement du prix HT du livre.
     */
    public function discountHt(): float
    {
        return round(((float) $this->discount) / 1.055, 2);
    }

    /**
     * Montant de TVA total (lignes + livraison, remise déduite) : TTC - HT
     * sur chacun, additionnés plutôt que calculé sur le total global, pour
     * éviter un écart d'arrondi si jamais les deux taux venaient à
     * diverger. La remise vient en déduction : elle réduit la TVA
     * réellement encaissée, pas seulement le prix payé.
     */
    public function totalVat(): float
    {
        $itemsVat = ((float) $this->subtotal) - $this->subtotalHt();
        $shippingVat = ((float) $this->shipping_cost) - $this->shippingHt();
        $discountVat = ((float) $this->discount) - $this->discountHt();

        return round($itemsVat + $shippingVat - $discountVat, 2);
    }

    /**
     * Crédite au client 1 SAP par tranche de 10 € réellement payés (le
     * total de la commande, remise déduite) — appelée au moment où le
     * paiement est réellement acquis, qui diffère selon le moyen de
     * paiement : dès la confirmation du paiement par carte via PayPlug
     * (voir CheckoutController::finalizePayPlugOrder() — jamais à la
     * simple création de la commande, qui a lieu avant la redirection
     * vers PayPlug et peut très bien ne jamais aboutir), au clic "Chèque
     * reçu" pour un règlement par chèque, et au clic "Livrer" pour un
     * paiement en liquide sur place (voir OrderAdminController).
     * Idempotente : ne crédite jamais deux fois la même commande.
     */
    public function awardSap(): void
    {
        if ($this->sap_awarded_at) {
            return;
        }

        $sap = (int) floor(((float) $this->total) / self::SAP_EUROS_PER_POINT);

        if ($sap > 0) {
            $this->user()->increment('sap_balance', $sap);
        }

        $this->update(['sap_awarded' => $sap, 'sap_awarded_at' => now()]);
    }

    /**
     * Les commandes de remplacement (voir generateReplacementRef()
     * ci-dessous) ne comptent pas dans cette numérotation : ce ne sont
     * pas de nouvelles ventes, leur présence ne doit donc pas créer de
     * "trou" dans la suite des références réellement facturées.
     */
    public static function generateRef(): string
    {
        $year = now()->format('Y');
        $count = static::whereYear('created_at', now()->year)->whereNull('replaces_order_id')->count() + 1;

        return sprintf('EDS-%s-%04d', $year, $count);
    }

    /**
     * Référence de la commande de remplacement créée suite à un colis
     * disparu : dérivée de celle de la commande d'origine (suffixe "-R")
     * plutôt que puisée dans la numérotation normale, pour rester
     * immédiatement reconnaissable comme un envoi de remplacement et non
     * comme une nouvelle vente.
     */
    public static function generateReplacementRef(string $originalRef): string
    {
        return "{$originalRef}-R";
    }
}
