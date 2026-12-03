<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromoCode extends Model
{
    // Loi Lang (prix unique du livre, 1981) : la remise sur le prix éditeur
    // ne peut jamais dépasser 5 %. Toute valeur reçue est plafonnée ici, au
    // niveau du modèle, quel que soit le point d'entrée (admin, import, etc.).
    public const MAX_PERCENT_OFF = 5;

    protected $fillable = ['code', 'percent_off', 'active', 'valid_from', 'valid_until', 'user_id', 'used_at'];

    protected function casts(): array
    {
        return [
            'percent_off' => 'decimal:2',
            'active' => 'boolean',
            'valid_from' => 'datetime',
            'valid_until' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function setPercentOffAttribute($value): void
    {
        $this->attributes['percent_off'] = min((float) $value, self::MAX_PERCENT_OFF);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Codes affectables à un client depuis le back-office : "en cours de
     * validité" (la fenêtre [valid_from, valid_until] contient maintenant,
     * pas seulement pas-encore-expiré) et pas déjà affectés à quelqu'un.
     */
    public function scopeAvailableForAssignment(Builder $query): Builder
    {
        return $query->where('active', true)
            ->whereNull('user_id')
            ->where('valid_from', '<=', now())
            ->where('valid_until', '>=', now());
    }

    /**
     * Codes affectés à un client, valides, mais pas encore utilisés — le
     * bon "en attente d'utilisation" côté client.
     */
    public function scopeAffectes(Builder $query): Builder
    {
        return $query->where('active', true)
            ->whereNotNull('user_id')
            ->whereNull('used_at')
            ->where('valid_from', '<=', now())
            ->where('valid_until', '>=', now());
    }

    public function scopeUtilises(Builder $query): Builder
    {
        return $query->whereNotNull('used_at');
    }

    /**
     * Codes dont la fenêtre de validité est passée sans avoir été utilisés
     * (affectés ou non).
     */
    public function scopeExpiresSansUtilisation(Builder $query): Builder
    {
        return $query->whereNull('used_at')->where('valid_until', '<', now());
    }

    public function isCurrentlyValid(): bool
    {
        return $this->active
            && $this->used_at === null
            && $this->valid_from !== null && $this->valid_from->lessThanOrEqualTo(now())
            && $this->valid_until !== null && $this->valid_until->greaterThanOrEqualTo(now());
    }

    /**
     * "X-ABCDEF" : la lettre avant le tiret identifie l'origine du code
     * (pour s'y retrouver dans le suivi des opérations), suivie de 6
     * lettres aléatoires régénérées en cas de collision (improbable mais
     * pas impossible sur 26^6 combinaisons) — jamais de code choisi à la
     * main, y compris pour l'attribution manuelle depuis l'admin.
     *
     * Préfixes en usage : "A" pour les codes cadeau d'anniversaire (voir
     * SendBirthdayEmails), "B" pour les codes créés par un client contre
     * ses points de fidélité SAP (voir AccountController::redeemSap), "Z"
     * pour les codes créés à la main depuis le tableau de bord (voir
     * DashboardController::storePromo). Une lettre dédiée sera utilisée à
     * la demande pour une future opération marketing.
     */
    public static function generateUniqueCode(string $prefix = 'Z'): string
    {
        do {
            $suffix = collect(range(1, 6))->map(fn () => chr(random_int(65, 90)))->join('');
            $code = "{$prefix}-{$suffix}";
        } while (self::where('code', $code)->exists());

        return $code;
    }
}
