<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockAlert;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class StockMonitorService
{
    /**
     * Evaluate a single product against Safety Stock, Reorder Point, and Max Stock.
     */
    public function evaluateProduct(Product $product): ?StockAlert
    {
        $status = $product->stockStatus();

        if ($status === 'normal') {
            StockAlert::where('product_id', $product->id)
                ->where('is_resolved', false)
                ->update([
                    'is_resolved' => true,
                    'resolved_at' => now(),
                ]);

            return null;
        }

        $safety = $product->safety_stock_kg ?? 100;
        $rop = $product->reorder_point_kg ?? 180;
        $max = $product->max_stock_kg ?? 800;

        [$alertType, $threshold, $message] = match ($status) {
            'safety_stock' => [
                'stockout_risk',
                $safety,
                "Stok {$product->name} kritis ({$product->stock_kg} Kg <= Safety Stock {$safety} Kg). Segera lakukan pengisian ulang untuk mencegah stockout.",
            ],
            'reorder_point' => [
                'reorder_point',
                $rop,
                "Stok {$product->name} menyentuh Reorder Point ({$product->stock_kg} Kg <= ROP {$rop} Kg). Jadwalkan pemesanan atau serapan panen.",
            ],
            'overstock' => [
                'overstock',
                $max,
                "Stok {$product->name} berlebih / Overstock ({$product->stock_kg} Kg >= Maks {$max} Kg). Prioritaskan penjualan atau tahan penyerapan sementara.",
            ],
        };

        StockAlert::where('product_id', $product->id)
            ->where('is_resolved', false)
            ->where('alert_type', '!=', $alertType)
            ->update([
                'is_resolved' => true,
                'resolved_at' => now(),
            ]);

        $existing = StockAlert::where('product_id', $product->id)
            ->where('alert_type', $alertType)
            ->where('is_resolved', false)
            ->first();

        if ($existing) {
            $existing->update([
                'stock_kg' => $product->stock_kg,
                'threshold_kg' => $threshold,
                'message' => $message,
            ]);

            return $existing;
        }

        return StockAlert::create([
            'product_id' => $product->id,
            'alert_type' => $alertType,
            'stock_kg' => $product->stock_kg,
            'threshold_kg' => $threshold,
            'message' => $message,
            'is_resolved' => false,
        ]);
    }

    /**
     * Evaluate all products and return currently active unresolved alerts.
     */
    public function evaluateAll(): Collection
    {
        $products = Product::all();

        foreach ($products as $product) {
            $this->evaluateProduct($product);
        }

        return StockAlert::with('product')
            ->where('is_resolved', false)
            ->latest()
            ->get();
    }

    /**
     * Compute suggested Safety Stock, ROP, and Max Stock from recent sales velocity.
     *
     * @return array{avg_daily_kg: float, safety_stock_kg: int, reorder_point_kg: int, max_stock_kg: int}
     */
    public function calculateSuggestedThresholds(Product $product, int $days = 90): array
    {
        $since = Carbon::now()->subDays($days);

        $soldKg = (int) TransactionItem::where('product_id', $product->id)
            ->whereHas('transaction', fn ($q) => $q->where('shipping_status', '!=', 'dibatalkan')->where('created_at', '>=', $since))
            ->sum('quantity_kg');

        $avgDaily = round($soldKg / max(1, $days), 2);
        $leadTime = max(1, (int) ($product->lead_time_days ?? 7));

        $safetyStock = max(50, (int) ceil($avgDaily * $leadTime * 0.5));
        $reorderPoint = max($safetyStock + 30, (int) ceil(($avgDaily * $leadTime) + $safetyStock));
        $maxStock = max($reorderPoint * 3, 600);

        return [
            'avg_daily_kg' => $avgDaily,
            'safety_stock_kg' => $safetyStock,
            'reorder_point_kg' => $reorderPoint,
            'max_stock_kg' => $maxStock,
        ];
    }
}
