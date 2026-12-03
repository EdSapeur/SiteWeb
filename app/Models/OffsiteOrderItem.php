<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OffsiteOrderItem extends Model
{
    protected $fillable = ['offsite_order_id', 'book_id', 'title', 'unit_price', 'qty', 'line_total'];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function offsiteOrder(): BelongsTo
    {
        return $this->belongsTo(OffsiteOrder::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function htTotal(): float
    {
        return round(((float) $this->line_total) / 1.055, 2);
    }
}
