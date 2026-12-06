<?php

use App\Models\Product;
use App\Models\StockAlert;
use App\Models\User;
use App\Services\DemandForecastService;
use Database\Seeders\TransactionSeeder;

test('stock monitor automatically creates and resolves safety stock, rop, and overstock alerts', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

    $this->actingAs($admin)->post('/dashboard/stok', [
        'name' => 'Tembakau Uji Batas',
        'variety' => 'Samporis',
        'grade' => 'Super',
        'stock_kg' => 80,
        'safety_stock_kg' => 100,
        'reorder_point_kg' => 180,
        'max_stock_kg' => 500,
        'price_per_kg' => 85000,
    ])->assertRedirect();

    $product = Product::where('name', 'Tembakau Uji Batas')->first();
    expect($product)->not->toBeNull();
    expect($product->stockStatus())->toBe('safety_stock');

    $alert = StockAlert::where('product_id', $product->id)->where('is_resolved', false)->first();
    expect($alert)->not->toBeNull();
    expect($alert->alert_type)->toBe('stockout_risk');

    $this->actingAs($admin)->put('/dashboard/stok/'.$product->id, [
        'name' => 'Tembakau Uji Batas',
        'variety' => 'Samporis',
        'grade' => 'Super',
        'stock_kg' => 150,
        'safety_stock_kg' => 100,
        'reorder_point_kg' => 180,
        'max_stock_kg' => 500,
        'price_per_kg' => 85000,
    ])->assertRedirect();

    $ropAlert = StockAlert::where('product_id', $product->id)->where('is_resolved', false)->first();
    expect($ropAlert)->not->toBeNull();
    expect($ropAlert->alert_type)->toBe('reorder_point');

    $this->actingAs($admin)->put('/dashboard/stok/'.$product->id, [
        'name' => 'Tembakau Uji Batas',
        'variety' => 'Samporis',
        'grade' => 'Super',
        'stock_kg' => 550,
        'safety_stock_kg' => 100,
        'reorder_point_kg' => 180,
        'max_stock_kg' => 500,
        'price_per_kg' => 85000,
    ])->assertRedirect();

    $overAlert = StockAlert::where('product_id', $product->id)->where('is_resolved', false)->first();
    expect($overAlert)->not->toBeNull();
    expect($overAlert->alert_type)->toBe('overstock');

    $this->actingAs($admin)->getJson('/dashboard/stok/alerts')
        ->assertStatus(200)
        ->assertJsonPath('count', 1);

    $this->actingAs($admin)->put('/dashboard/stok/'.$product->id, [
        'name' => 'Tembakau Uji Batas',
        'variety' => 'Samporis',
        'grade' => 'Super',
        'stock_kg' => 250,
        'safety_stock_kg' => 100,
        'reorder_point_kg' => 180,
        'max_stock_kg' => 500,
        'price_per_kg' => 85000,
    ])->assertRedirect();

    expect(StockAlert::where('product_id', $product->id)->where('is_resolved', false)->count())->toBe(0);
});

test('exponential smoothing formula calculates accurate forecasts and converts to planting land area', function () {
    $service = app(DemandForecastService::class);
    $res = $service->applyExponentialSmoothing([100, 120, 140], 0.5);

    // F0 = 100
    // F1 = 0.5 * 100 + 0.5 * 100 = 100
    // F2 = 0.5 * 120 + 0.5 * 100 = 110
    // Next = 0.5 * 140 + 0.5 * 110 = 125
    expect($res['forecasts'])->toBe([100.0, 100.0, 110.0]);
    expect($res['next_forecast'])->toBe(125.0);
});

test('forecast api and rekomendasi tanam page expose exponential smoothing and planting plans', function () {
    $this->seed(TransactionSeeder::class);

    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    $petani = User::factory()->create(['role' => 'petani', 'status' => 'active']);

    $api = $this->actingAs($admin)->getJson('/dashboard/peramalan/data?alpha=0.4');
    $api->assertStatus(200)
        ->assertJsonPath('overall.alpha', 0.4)
        ->assertJsonStructure([
            'overall' => ['alpha', 'months', 'series', 'next_period_label', 'next_forecast_kg', 'next_forecast_revenue', 'mad', 'mape'],
            'varieties' => [
                ['product_id', 'product_name', 'variety', 'current_stock_kg', 'forecast_demand_kg', 'production_deficit_kg', 'recommended_land_ha', 'recommended_planting_date', 'estimated_harvest_date'],
            ],
        ]);

    $rekomPage = $this->actingAs($petani)->get('/dashboard/rekomendasi-tanam?alpha=0.3');
    $rekomPage->assertStatus(200);
    $rekomPage->assertSee('Konversi Proyeksi Permintaan ke Rencana Tanam');
    $rekomPage->assertSee('Estimasi Luas Lahan');
    $rekomPage->assertSee('Ha');
});
