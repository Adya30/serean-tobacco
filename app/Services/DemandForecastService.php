<?php

namespace App\Services;

use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DemandForecastService
{
    /**
     * Default agronomic parameters per tobacco variety in Besuki Situbondo.
     *
     * @var array<string, array{yield_per_ha: int, hst_days: int, nursery_days: int}>
     */
    private const VARIETY_AGRONOMY = [
        'Besuki Na-Oogst' => ['yield_per_ha' => 1000, 'hst_days' => 75, 'nursery_days' => 35],
        'Tembakau Opot (Besuki Na-Oogst)' => ['yield_per_ha' => 1000, 'hst_days' => 75, 'nursery_days' => 35],
        'Samporis' => ['yield_per_ha' => 1150, 'hst_days' => 70, 'nursery_days' => 35],
        'Tembakau Samporis' => ['yield_per_ha' => 1150, 'hst_days' => 70, 'nursery_days' => 35],
        'Marakot' => ['yield_per_ha' => 975, 'hst_days' => 80, 'nursery_days' => 35],
        'Tembakau Marakot' => ['yield_per_ha' => 975, 'hst_days' => 80, 'nursery_days' => 35],
        'Baleno' => ['yield_per_ha' => 1100, 'hst_days' => 70, 'nursery_days' => 35],
        'Tembakau Baleno' => ['yield_per_ha' => 1100, 'hst_days' => 70, 'nursery_days' => 35],
    ];

    /**
     * Run Single Exponential Smoothing on monthly sales history.
     *
     * @return array{
     *   alpha: float,
     *   months: int,
     *   series: array<int, array{period: string, label: string, actual_kg: int, forecast_kg: float, actual_revenue: int}>,
     *   next_period_label: string,
     *   next_forecast_kg: float,
     *   next_forecast_revenue: int,
     *   mad: float,
     *   mape: float
     * }
     */
    public function forecastOverall(float $alpha = 0.3, int $months = 6): array
    {
        $alpha = max(0.1, min(0.9, round($alpha, 2)));
        $months = max(3, min(12, $months));

        $startMonth = Carbon::now()->startOfMonth()->subMonths($months - 1);

        $rows = DB::table('transaction_items')
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->where('transactions.shipping_status', '!=', 'dibatalkan')
            ->where('transactions.created_at', '>=', $startMonth)
            ->select(
                DB::raw("strftime('%Y-%m', transactions.created_at) as ym"),
                DB::raw('SUM(transaction_items.quantity_kg) as total_kg'),
                DB::raw('SUM(transaction_items.subtotal) as total_revenue')
            )
            ->groupBy('ym')
            ->orderBy('ym')
            ->get()
            ->keyBy('ym');

        // Fallback for non-SQLite drivers (e.g. MySQL/MariaDB) if strftime isn't available
        if ($rows->isEmpty() && DB::getDriverName() !== 'sqlite') {
            $rows = DB::table('transaction_items')
                ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
                ->where('transactions.shipping_status', '!=', 'dibatalkan')
                ->where('transactions.created_at', '>=', $startMonth)
                ->select(
                    DB::raw("DATE_FORMAT(transactions.created_at, '%Y-%m') as ym"),
                    DB::raw('SUM(transaction_items.quantity_kg) as total_kg'),
                    DB::raw('SUM(transaction_items.subtotal) as total_revenue')
                )
                ->groupBy('ym')
                ->orderBy('ym')
                ->get()
                ->keyBy('ym');
        }

        $actuals = [];
        $revenues = [];
        $labels = [];
        $periods = [];

        for ($i = 0; $i < $months; $i++) {
            $cursor = $startMonth->copy()->addMonths($i);
            $ym = $cursor->format('Y-m');
            $periods[] = $ym;
            $labels[] = $cursor->translatedFormat('M Y');
            $actuals[] = isset($rows[$ym]) ? (int) $rows[$ym]->total_kg : 0;
            $revenues[] = isset($rows[$ym]) ? (int) $rows[$ym]->total_revenue : 0;
        }

        $smoothing = $this->applyExponentialSmoothing($actuals, $alpha);

        $series = [];
        foreach ($periods as $idx => $ym) {
            $series[] = [
                'period' => $ym,
                'label' => $labels[$idx],
                'actual_kg' => $actuals[$idx],
                'forecast_kg' => $smoothing['forecasts'][$idx],
                'actual_revenue' => $revenues[$idx],
            ];
        }

        $totalActualKg = array_sum($actuals);
        $totalActualRev = array_sum($revenues);
        $avgPricePerKg = $totalActualKg > 0 ? ($totalActualRev / $totalActualKg) : 75000;

        $nextPeriod = Carbon::now()->startOfMonth()->addMonth();

        return [
            'alpha' => $alpha,
            'months' => $months,
            'series' => $series,
            'next_period_label' => $nextPeriod->translatedFormat('M Y'),
            'next_forecast_kg' => $smoothing['next_forecast'],
            'next_forecast_revenue' => (int) round($smoothing['next_forecast'] * $avgPricePerKg),
            'mad' => $smoothing['mad'],
            'mape' => $smoothing['mape'],
        ];
    }

    /**
     * Forecast demand per product/variety and convert into planting land & schedule recommendations.
     *
     * @return array<int, array{
     *   product_id: string,
     *   product_name: string,
     *   variety: string,
     *   current_stock_kg: int,
     *   forecast_demand_kg: float,
     *   production_deficit_kg: int,
     *   yield_per_ha_kg: int,
     *   recommended_land_ha: float,
     *   hst_days: int,
     *   recommended_seeding_date: string,
     *   recommended_planting_date: string,
     *   estimated_harvest_date: string,
     *   priority_status: string,
     *   mape: float
     * }>
     */
    public function forecastAndPlanByVariety(float $alpha = 0.3, int $months = 6): array
    {
        $alpha = max(0.1, min(0.9, round($alpha, 2)));
        $months = max(3, min(12, $months));
        $startMonth = Carbon::now()->startOfMonth()->subMonths($months - 1);

        $products = Product::where('is_active', true)->orderBy('name')->get();
        $driver = DB::getDriverName();
        $dateExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', transactions.created_at)"
            : "DATE_FORMAT(transactions.created_at, '%Y-%m')";

        $rawRows = DB::table('transaction_items')
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->where('transactions.shipping_status', '!=', 'dibatalkan')
            ->where('transactions.created_at', '>=', $startMonth)
            ->select(
                'transaction_items.product_id',
                DB::raw("{$dateExpr} as ym"),
                DB::raw('SUM(transaction_items.quantity_kg) as total_kg')
            )
            ->groupBy('transaction_items.product_id', 'ym')
            ->get();

        $grouped = [];
        foreach ($rawRows as $row) {
            $grouped[$row->product_id][$row->ym] = (int) $row->total_kg;
        }

        $recommendations = [];

        foreach ($products as $product) {
            $actuals = [];
            for ($i = 0; $i < $months; $i++) {
                $ym = $startMonth->copy()->addMonths($i)->format('Y-m');
                $actuals[] = $grouped[$product->id][$ym] ?? 0;
            }

            $smoothing = $this->applyExponentialSmoothing($actuals, $alpha);
            $forecastKg = $smoothing['next_forecast'];
            $deficitKg = max(0, (int) ceil($forecastKg - $product->stock_kg));

            $agronomy = self::VARIETY_AGRONOMY[$product->variety]
                ?? self::VARIETY_AGRONOMY[$product->name]
                ?? ['yield_per_ha' => 1000, 'hst_days' => 75, 'nursery_days' => 35];

            $yieldPerHa = $agronomy['yield_per_ha'];
            $hstDays = $agronomy['hst_days'];
            $nurseryDays = $agronomy['nursery_days'];

            $recommendedLandHa = $deficitKg > 0
                ? round($deficitKg / $yieldPerHa, 2)
                : 0.0;

            // Jadwal tanam optimal: semai dimulai minggu depan (atau segera jika stok kritis)
            $seedingStart = $deficitKg > 0 ? Carbon::now()->addDays(3) : Carbon::now()->addDays(14);
            $plantingDate = $seedingStart->copy()->addDays($nurseryDays);
            $harvestDate = $plantingDate->copy()->addDays($hstDays);

            $priority = 'Stok Aman';
            if ($product->stock_kg <= ($product->safety_stock_kg ?? 100) || $deficitKg >= 300) {
                $priority = 'Prioritas Tinggi';
            } elseif ($deficitKg > 0) {
                $priority = 'Perlu Penanaman';
            }

            $recommendations[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'variety' => $product->variety,
                'current_stock_kg' => (int) $product->stock_kg,
                'forecast_demand_kg' => $forecastKg,
                'production_deficit_kg' => $deficitKg,
                'yield_per_ha_kg' => $yieldPerHa,
                'recommended_land_ha' => $recommendedLandHa,
                'hst_days' => $hstDays,
                'recommended_seeding_date' => $seedingStart->toDateString(),
                'recommended_planting_date' => $plantingDate->toDateString(),
                'estimated_harvest_date' => $harvestDate->toDateString(),
                'priority_status' => $priority,
                'mape' => $smoothing['mape'],
            ];
        }

        return $recommendations;
    }

    /**
     * Core Single Exponential Smoothing calculation: F_{t+1} = alpha * Y_t + (1 - alpha) * F_t.
     *
     * @param  array<int, int|float>  $actuals
     * @return array{forecasts: array<int, float>, next_forecast: float, mad: float, mape: float}
     */
    public function applyExponentialSmoothing(array $actuals, float $alpha): array
    {
        if (empty($actuals)) {
            return [
                'forecasts' => [],
                'next_forecast' => 0.0,
                'mad' => 0.0,
                'mape' => 0.0,
            ];
        }

        $forecasts = [];
        $forecasts[0] = (float) $actuals[0];

        $count = count($actuals);
        $absErrors = [];
        $pctErrors = [];

        for ($t = 1; $t < $count; $t++) {
            $ft = ($alpha * (float) $actuals[$t - 1]) + ((1 - $alpha) * $forecasts[$t - 1]);
            $forecasts[$t] = round($ft, 2);

            $error = abs((float) $actuals[$t] - $forecasts[$t]);
            $absErrors[] = $error;

            if ($actuals[$t] > 0) {
                $pctErrors[] = ($error / (float) $actuals[$t]) * 100;
            }
        }

        $lastActual = (float) $actuals[$count - 1];
        $lastForecast = $forecasts[$count - 1];
        $nextForecast = round(($alpha * $lastActual) + ((1 - $alpha) * $lastForecast), 2);

        $mad = ! empty($absErrors) ? round(array_sum($absErrors) / count($absErrors), 2) : 0.0;
        $mape = ! empty($pctErrors) ? round(array_sum($pctErrors) / count($pctErrors), 2) : 0.0;

        return [
            'forecasts' => $forecasts,
            'next_forecast' => $nextForecast,
            'mad' => $mad,
            'mape' => $mape,
        ];
    }
}
