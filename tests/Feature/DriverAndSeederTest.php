<?php

use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\TransactionSeeder;

test('landing and tentang pages use Besuki Situbondo instead of Temanggung', function () {
    $home = $this->get('/');
    $home->assertStatus(200);
    $home->assertSee('Besuki Situbondo');
    $home->assertDontSee('Temanggung');

    $tentang = $this->get('/tentang');
    $tentang->assertStatus(200);
    $tentang->assertSee('Besuki Situbondo');
    $tentang->assertDontSee('Temanggung');
});

test('transaction seeder creates 100 dummy sales spanning 3 to 6 months', function () {
    $this->seed(TransactionSeeder::class);

    expect(Transaction::count())->toBe(100);

    $oldest = Transaction::orderBy('created_at', 'asc')->first();
    $newest = Transaction::orderBy('created_at', 'desc')->first();

    expect($oldest->created_at->diffInDays($newest->created_at))->toBeGreaterThanOrEqual(90);
    expect($oldest->created_at->diffInDays($newest->created_at))->toBeLessThanOrEqual(185);
    expect(Product::count())->toBeGreaterThanOrEqual(4);
});

test('driver can only access delivery and profile routes and cannot access admin or petani routes', function () {
    $driver = User::factory()->create([
        'role' => 'driver',
        'status' => 'active',
    ]);

    $this->actingAs($driver)->get('/pengiriman')->assertStatus(200);
    $this->actingAs($driver)->get('/dashboard')->assertRedirect(route('driver.pengiriman'));
    $this->actingAs($driver)->get('/profile')->assertStatus(200);

    $this->actingAs($driver)->get('/dashboard/stok')->assertStatus(403);
    $this->actingAs($driver)->get('/dashboard/katalog')->assertStatus(403);
    $this->actingAs($driver)->get('/dashboard/transaksi')->assertStatus(403);
    $this->actingAs($driver)->get('/dashboard/petani')->assertStatus(403);
    $this->actingAs($driver)->get('/dashboard/driver')->assertStatus(403);
    $this->actingAs($driver)->get('/dashboard/jadwal-tanam')->assertStatus(403);
    $this->actingAs($driver)->get('/dashboard/panen')->assertStatus(403);
});

test('driver can start delivery, share live location, and complete delivery while customer tracks live location', function () {
    $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
    $otherCustomer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
    $driver = User::factory()->create(['role' => 'driver', 'name' => 'Pak Joko Driver', 'phone' => '081355557788', 'status' => 'active']);

    $transaction = Transaction::create([
        'invoice_code' => 'INV-DRV-001',
        'user_id' => $customer->id,
        'customer_name' => 'Pembeli Besuki',
        'customer_phone' => '08123456789',
        'kabupaten' => 'Situbondo',
        'kecamatan' => 'Besuki',
        'desa' => 'Besuki',
        'customer_address' => 'Jl. Raya Besuki No. 1',
        'total_weight_kg' => 100,
        'items_subtotal' => 5000000,
        'shipping_cost' => 500000,
        'total_price' => 5500000,
        'fleet_type' => 'pick_up',
        'fleet_name' => 'Armada Standar Pick Up',
        'shipping_status' => 'diproses',
        'payment_status' => 'lunas',
    ]);

    $this->actingAs($driver)
        ->post('/pengiriman/'.$transaction->id.'/mulai')
        ->assertRedirect();

    $transaction->refresh();
    expect($transaction->driver_id)->toBe($driver->id);
    expect($transaction->shipping_status)->toBe('dalam_pengiriman');

    $locationResponse = $this->actingAs($driver)->postJson('/pengiriman/lokasi', [
        'latitude' => -7.7325,
        'longitude' => 113.6885,
        'is_live_sharing' => true,
    ]);

    $locationResponse->assertStatus(200)->assertJson([
        'status' => 'ok',
        'updated_count' => 1,
        'is_live_sharing' => true,
    ]);

    $this->actingAs($customer)
        ->getJson('/transaksi/'.$transaction->id.'/lokasi')
        ->assertStatus(200)
        ->assertJson([
            'shipping_status' => 'dalam_pengiriman',
            'is_live_sharing' => true,
            'driver_name' => 'Pak Joko Driver',
            'latitude' => -7.7325,
            'longitude' => 113.6885,
        ]);

    $this->actingAs($otherCustomer)
        ->getJson('/transaksi/'.$transaction->id.'/lokasi')
        ->assertStatus(403);

    $detailPage = $this->actingAs($customer)->get('/customer/transaksi/'.$transaction->id);
    $detailPage->assertStatus(200);
    $detailPage->assertSee('Lokasi Live Driver:');
    $detailPage->assertSee('Pak Joko Driver');

    $this->actingAs($driver)
        ->post('/pengiriman/'.$transaction->id.'/selesai')
        ->assertRedirect();

    $transaction->refresh();
    expect($transaction->shipping_status)->toBe('terkirim');
    expect($transaction->is_live_sharing)->toBeFalse();
});

test('admin can assign driver to transaction and manage driver accounts', function () {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
    $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);

    $this->actingAs($admin)->post('/dashboard/driver', [
        'name' => 'Driver Baru Besuki',
        'email' => 'driver.baru@sereantobacco.com',
        'password' => 'password',
        'phone' => '081299887766',
        'address' => 'Besuki, Situbondo',
    ])->assertRedirect();

    $driver = User::where('email', 'driver.baru@sereantobacco.com')->first();
    expect($driver)->not->toBeNull();
    expect($driver->role)->toBe('driver');

    $transaction = Transaction::create([
        'invoice_code' => 'INV-ADM-DRV-001',
        'user_id' => $customer->id,
        'customer_name' => 'Pembeli Test',
        'customer_phone' => '08123456789',
        'kabupaten' => 'Situbondo',
        'kecamatan' => 'Besuki',
        'desa' => 'Besuki',
        'customer_address' => 'Jl. Raya Besuki',
        'total_weight_kg' => 350,
        'items_subtotal' => 17500000,
        'shipping_cost' => 0,
        'total_price' => 17500000,
        'fleet_type' => 'tambahan_armada',
        'fleet_name' => 'Tambahan Armada Truk Kargo',
        'shipping_status' => 'diproses',
        'payment_status' => 'lunas',
    ]);

    $this->actingAs($admin)->put('/dashboard/transaksi/'.$transaction->id, [
        'shipping_status' => 'dalam_pengiriman',
        'payment_status' => 'lunas',
        'driver_id' => $driver->id,
        'tracking_number' => 'SRN-DRV-99',
    ])->assertRedirect();

    expect($transaction->fresh()->driver_id)->toBe($driver->id);
    expect($transaction->fresh()->shipping_status)->toBe('dalam_pengiriman');
});
