<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAlert extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'product_id',
        'alert_type',
        'stock_kg',
        'threshold_kg',
        'message',
        'is_resolved',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'stock_kg' => 'integer',
            'threshold_kg' => 'integer',
            'is_resolved' => 'boolean',
            'resolved_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function badgeLabel(): string
    {
        return match ($this->alert_type) {
            'stockout_risk' => 'Kritis (Safety Stock)',
            'reorder_point' => 'Reorder Point',
            'overstock' => 'Overstock',
            default => 'Peringatan Stok',
        };
    }

    public function badgeClass(): string
    {
        return match ($this->alert_type) {
            'stockout_risk' => 'bg-red-100 text-red-800 border-red-200',
            'reorder_point' => 'bg-amber-100 text-amber-800 border-amber-200',
            'overstock' => 'bg-sky-100 text-sky-800 border-sky-200',
            default => 'bg-stone-100 text-stone-700 border-stone-200',
        };
    }
}
