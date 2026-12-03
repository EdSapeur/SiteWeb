<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    protected $fillable = ['title', 'slug', 'content', 'image_path', 'image_media_id', 'publish_at', 'is_new_release'];

    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaItem::class, 'image_media_id');
    }

    protected function casts(): array
    {
        return [
            'publish_at' => 'datetime',
            'is_new_release' => 'boolean',
        ];
    }

    /**
     * Articles cochés "Nouveautés" et déjà publiés — condition utilisée
     * par la commande nouveautes:send (voir SendNewReleaseAlerts) : un
     * article coché mais dont la date de mise en ligne n'est pas encore
     * atteinte n'est pas annoncé avant d'être réellement visible sur le
     * site.
     */
    public function scopePendingNewReleaseAlert(Builder $query): Builder
    {
        return $query->where('is_new_release', true)->where('publish_at', '<=', now());
    }

    public function comments(): HasMany
    {
        return $this->hasMany(BlogComment::class);
    }

    /**
     * Commentaires visibles côté public : uniquement ceux validés par
     * l'admin, les plus récents en premier.
     */
    public function approvedComments(): HasMany
    {
        return $this->hasMany(BlogComment::class)->where('status', 'publie')->latest();
    }

    public function likes(): HasMany
    {
        return $this->hasMany(BlogPostLike::class);
    }

    public function isPublished(): bool
    {
        return $this->publish_at->lessThanOrEqualTo(now());
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('publish_at', '<=', now());
    }

    public function excerpt(int $length = 220): string
    {
        return Str::limit(trim(strip_tags($this->content)), $length);
    }

    /**
     * Arborescence Année > Mois pour le menu latéral de la liste des
     * articles (back-office et blog public) — seuls les années/mois
     * ayant au moins un article dans le périmètre de $query apparaissent
     * (tous les articles pour le back-office, published() seulement pour
     * le site public). Construite en PHP plutôt qu'avec des fonctions SQL
     * de date (YEAR()/MONTH()...) pour rester portable entre SQLite
     * (tests) et MariaDB (production) sans code spécifique à un driver.
     *
     * @return array<int, array{year: int, count: int, months: array<int, array{month: int, label: string, count: int}>}>
     */
    public static function dateTree(Builder $query): array
    {
        return $query->get(['id', 'publish_at'])
            ->pluck('publish_at')
            ->groupBy(fn ($date) => $date->year)
            ->sortKeysDesc()
            ->map(function ($datesInYear, $year) {
                $months = $datesInYear->groupBy(fn ($date) => $date->month)
                    ->sortKeysDesc()
                    ->map(fn ($datesInMonth, $month) => [
                        'month' => $month,
                        'label' => ucfirst($datesInMonth->first()->translatedFormat('F')),
                        'count' => $datesInMonth->count(),
                    ])
                    ->values()
                    ->all();

                return ['year' => (int) $year, 'count' => $datesInYear->count(), 'months' => $months];
            })
            ->values()
            ->all();
    }
}
