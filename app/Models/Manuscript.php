<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Manuscript extends Model
{
    protected $fillable = ['user_id', 'ref', 'title', 'status', 'message', 'file_path'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'en_projet' => 'En projet',
            'en_ecriture' => 'En écriture',
            'en_relecture' => 'En relecture',
            'finalise' => 'Finalisé',
            default => $this->status,
        };
    }

    public static function generateRef(): string
    {
        return sprintf('MAN-%04d', static::count() + 1);
    }
}
