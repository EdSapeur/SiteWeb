<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Vente ou don effectué en dehors du site (dédicace, salon, cadeau à un
 * proche...) — décompte quand même du stock, et compte dans le chiffre
 * d'affaires/les statistiques du tableau de bord lorsqu'il s'agit d'une
 * vente ("payee"). Peut être rattachée à un compte client existant, tout
 * de suite ou bien plus tard (voir user_id, nullable) — voir awardSap()
 * pour les règles de crédit des points SAP.
 */
class OffsiteOrder extends Model
{
    protected $fillable = [
        'ref', 'date', 'nature', 'payment_method', 'recipient_first_name', 'recipient_last_name', 'user_id',
        'discount_percent', 'subtotal', 'discount', 'total', 'sap_awarded', 'sap_awarded_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'discount_percent' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'sap_awarded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OffsiteOrderItem::class);
    }

    public function natureLabel(): string
    {
        return $this->nature === 'payee' ? 'Payée' : 'Offerte';
    }

    /**
     * Toujours null pour un don (voir payment_method, qui n'a de sens que
     * pour une vente — cf. validation dans OffsiteOrderAdminController).
     */
    public function paymentMethodLabel(): ?string
    {
        return match ($this->payment_method) {
            'especes' => 'En espèces',
            'cb' => 'Carte Bleue',
            'cheque' => 'Autre (chèque, virement, etc...)',
            default => null,
        };
    }

    /**
     * Nom du destinataire tel que déclaré à la saisie — conservé même une
     * fois rattaché à un compte (dont le nom a pu changer depuis, ou pour
     * garder une trace si le rattachement est annulé un jour).
     */
    public function recipientName(): string
    {
        return trim("{$this->recipient_first_name} {$this->recipient_last_name}");
    }

    public function subtotalHt(): float
    {
        return round(((float) $this->subtotal) / 1.055, 2);
    }

    public function discountHt(): float
    {
        return round(((float) $this->discount) / 1.055, 2);
    }

    public function totalVat(): float
    {
        return round(((float) $this->subtotal - $this->subtotalHt()) - ((float) $this->discount - $this->discountHt()), 2);
    }

    /**
     * Crédite les SAP correspondants — seulement pour une vente ("payee")
     * rattachée à un compte client, et seulement si aucune remise
     * exceptionnelle n'a été appliquée (une libraire bénéficiant déjà de
     * sa propre remise professionnelle n'accumule pas de points fidélité,
     * comme précisé par l'éditeur). Idempotente comme Order::awardSap().
     */
    public function awardSap(): void
    {
        if ($this->sap_awarded_at) {
            return;
        }

        if ($this->nature !== 'payee' || ! $this->user_id || (float) $this->discount_percent > 0) {
            $this->update(['sap_awarded' => 0, 'sap_awarded_at' => now()]);

            return;
        }

        $sap = (int) floor(((float) $this->total) / Order::SAP_EUROS_PER_POINT);

        if ($sap > 0) {
            $this->user()->increment('sap_balance', $sap);
        }

        $this->update(['sap_awarded' => $sap, 'sap_awarded_at' => now()]);
    }

    /**
     * Annule le crédit SAP déjà accordé (correction d'une saisie erronée,
     * ou commande supprimée) — symétrique d'awardSap().
     */
    public function revokeSap(): void
    {
        if ($this->sap_awarded > 0 && $this->user_id) {
            $this->user()->decrement('sap_balance', $this->sap_awarded);
        }

        $this->sap_awarded = 0;
        $this->sap_awarded_at = null;
    }

    /**
     * Le code (OFF/CB/ESP/AUT) permet de savoir d'un coup d'œil, sur la
     * référence elle-même, s'il s'agissait d'un don ou d'une vente — et
     * dans ce dernier cas, du mode de paiement. Il est figé à la création
     * de la commande comme le reste de la référence (voir
     * OffsiteOrderAdminController::update(), qui ne régénère jamais
     * "ref") : modifier la nature ou le mode de paiement d'une commande
     * déjà créée ne change pas rétroactivement sa référence, pour ne
     * jamais invalider une facture déjà émise.
     */
    public static function generateRef(string $nature, ?string $paymentMethod): string
    {
        $year = now()->format('Y');
        $count = static::whereYear('created_at', now()->year)->count() + 1;

        return sprintf('HS-%s-%s-%04d', self::refCode($nature, $paymentMethod), $year, $count);
    }

    /**
     * Public (plutôt que protected) : réutilisée telle quelle par la
     * commande ponctuelle offsite-orders:ajouter-code-refs, qui ajoute ce
     * code aux références créées avant son introduction.
     */
    public static function refCode(string $nature, ?string $paymentMethod): string
    {
        if ($nature === 'offerte') {
            return 'OFF';
        }

        return match ($paymentMethod) {
            'cb' => 'CB',
            'especes' => 'ESP',
            default => 'AUT',
        };
    }
}
