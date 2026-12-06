<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'slug',
        'variety',
        'grade',
        'category',
        'origin',
        'description',
        'price_per_kg',
        'stock_kg',
        'safety_stock_kg',
        'reorder_point_kg',
        'max_stock_kg',
        'lead_time_days',
        'moisture_content',
        'image',
        'is_featured',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_per_kg' => 'integer',
            'stock_kg' => 'integer',
            'safety_stock_kg' => 'integer',
            'reorder_point_kg' => 'integer',
            'max_stock_kg' => 'integer',
            'lead_time_days' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected $appends = [
        'image_url',
    ];

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }

        if (str_starts_with($this->image, 'storage/')) {
            return asset($this->image);
        }

        if (str_starts_with($this->image, 'images/')) {
            return asset($this->image);
        }

        return asset('storage/'.$this->image);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function stockAlerts(): HasMany
    {
        return $this->hasMany(StockAlert::class);
    }

    public function stockStatus(): string
    {
        $safety = $this->safety_stock_kg ?? 100;
        $rop = $this->reorder_point_kg ?? 180;
        $max = $this->max_stock_kg ?? 800;

        if ($this->stock_kg <= $safety) {
            return 'safety_stock';
        }

        if ($this->stock_kg <= $rop) {
            return 'reorder_point';
        }

        if ($max > 0 && $this->stock_kg >= $max) {
            return 'overstock';
        }

        return 'normal';
    }
}
