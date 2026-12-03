<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    protected $fillable = [
        'title', 'author', 'slug', 'pages', 'weight_grams', 'price', 'isbn', 'synopsis',
        'cover_path', 'back_cover_path', 'cover_media_id', 'back_cover_media_id', 'status', 'release_date', 'is_new',
        'stock', 'low_stock_threshold', 'position',
    ];

    public function coverMedia(): BelongsTo
    {
        return $this->belongsTo(MediaItem::class, 'cover_media_id');
    }

    public function backCoverMedia(): BelongsTo
    {
        return $this->belongsTo(MediaItem::class, 'back_cover_media_id');
    }

    protected function casts(): array
    {
        return [
            'is_new' => 'boolean',
            'price' => 'decimal:2',
            'release_date' => 'date',
        ];
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function publishedReviews(): HasMany
    {
        return $this->reviews()->where('status', 'publie')->latest();
    }

    public function isUpcoming(): bool
    {
        return $this->status === 'a_paraitre';
    }

    public function isOutOfStock(): bool
    {
        return $this->status === 'epuise';
    }

    public function isAvailable(): bool
    {
        return $this->status === 'disponible';
    }

    public function isWriting(): bool
    {
        return $this->status === 'en_ecriture';
    }

    public function isPreorder(): bool
    {
        return $this->status === 'precommande';
    }

    /**
     * Whether the book can be added to the cart: "disponible" books, but
     * also "precommande" ones — the order is simply held until the book
     * is released.
     */
    public function isPurchasable(): bool
    {
        return $this->isAvailable() || $this->isPreorder();
    }

    /**
     * "En écriture" books never appear on the public site (home, catalogue,
     * or the book detail page) — only in the back-office.
     */
    public function scopeVisibleToPublic(Builder $query): Builder
    {
        return $query->where('status', '!=', 'en_ecriture');
    }

    /**
     * Romans à mettre en avant dans le bloc « Les prochaines sorties » de
     * l'accueil : prochainement, en précommande, ou nouveauté — et
     * seulement s'ils ont une date de sortie renseignée, puisque c'est
     * elle qui s'affiche dans ce bloc.
     */
    public function scopeUpcomingRelease(Builder $query): Builder
    {
        return $query->whereNotNull('release_date')
            ->where(fn ($q) => $q->whereIn('status', ['a_paraitre', 'precommande'])->orWhere('is_new', true));
    }

    public function isLowStock(): bool
    {
        return $this->isAvailable() && $this->stock > 0 && $this->stock < $this->low_stock_threshold;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'a_paraitre' => 'À paraître',
            'epuise' => 'Épuisé',
            'en_ecriture' => 'En écriture',
            'precommande' => 'Précommande',
            default => 'Disponible',
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'a_paraitre' => '#2A5CB8',
            'epuise' => '#C97A26',
            'en_ecriture' => '#666666',
            'precommande' => '#6B4E9E',
            default => '#2E7D4F',
        };
    }

    public function priceLabel(): string
    {
        return $this->price !== null ? number_format((float) $this->price, 2, ',', ' ').' €' : 'À compléter';
    }

    public function pagesLabel(): string
    {
        return $this->pages !== null ? $this->pages.' p.' : 'À compléter';
    }

    public function averageRating(): float
    {
        return round((float) $this->publishedReviews()->avg('rating'), 1);
    }

    public function reviewCount(): int
    {
        return $this->publishedReviews()->count();
    }
}
