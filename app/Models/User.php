<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'phone', 'birth_date', 'newsletter_email_opt_in', 'newsletter_sms_opt_in', 'new_releases_email_opt_in', 'new_releases_sms_opt_in', 'promo_email_opt_in', 'promo_sms_opt_in'])]
#[Hidden(['password', 'remember_token', 'phone_verification_code'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function preferredAddress(): ?Address
    {
        return $this->addresses->firstWhere('is_preferred', true);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function offsiteOrders(): HasMany
    {
        return $this->hasMany(OffsiteOrder::class);
    }

    public function loginLogs(): HasMany
    {
        return $this->hasMany(LoginLog::class);
    }

    public function promoCodes(): HasMany
    {
        return $this->hasMany(PromoCode::class);
    }

    /**
     * Le code promo à utiliser en priorité pour ce client (affecté, dans
     * sa fenêtre de validité, pas déjà consommé) — un client peut très
     * bien avoir plusieurs codes actifs en même temps (codes fidélité SAP
     * cumulables notamment), donc pas de contrainte d'unicité : on prend
     * simplement celui qui expire le plus tôt, pour ne pas en laisser
     * perdre par péremption.
     */
    public function activePromoCode(): ?PromoCode
    {
        return $this->promoCodes()
            ->where('active', true)
            ->whereNull('used_at')
            ->where('valid_from', '<=', now())
            ->where('valid_until', '>=', now())
            ->orderBy('valid_until')
            ->first();
    }

    public function manuscripts(): HasMany
    {
        return $this->hasMany(Manuscript::class);
    }

    public function blogComments(): HasMany
    {
        return $this->hasMany(BlogComment::class);
    }

    public function blogPostLikes(): HasMany
    {
        return $this->hasMany(BlogPostLike::class);
    }

    /**
     * "Prénom N." — affiché publiquement sur le blog (liste des personnes
     * ayant aimé un article, auteur d'un commentaire) plutôt que le nom
     * complet, qui n'est pas destiné à être public. Pas de champ
     * prénom/nom séparé en base ("name" est un champ unique) : on le
     * découpe donc ici sur les espaces.
     */
    public function shortDisplayName(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY);

        if (count($parts) < 2) {
            return $parts[0] ?? '';
        }

        $first = $parts[0];
        $lastInitial = mb_strtoupper(mb_substr(end($parts), 0, 1));

        return "{$first} {$lastInitial}.";
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birth_date' => 'date',
            'phone_verified_at' => 'datetime',
            'phone_verification_expires_at' => 'datetime',
            'phone_verification_sent_at' => 'datetime',
            'newsletter_email_opt_in' => 'boolean',
            'newsletter_sms_opt_in' => 'boolean',
            'new_releases_email_opt_in' => 'boolean',
            'new_releases_sms_opt_in' => 'boolean',
            'promo_email_opt_in' => 'boolean',
            'promo_sms_opt_in' => 'boolean',
            'sap_balance' => 'integer',
        ];
    }
}
