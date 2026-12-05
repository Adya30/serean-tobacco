<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::all();
        if ($products->isEmpty()) {
            $this->call(ProductSeeder::class);
            $products = Product::all();
        }

        $defaultCustomer = User::firstOrCreate(
            ['email' => 'customer@sereantobacco.com'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'role' => 'customer',
                'phone' => '0821-4321-8765',
                'address' => 'Jl. Pemuda No. 45',
                'kabupaten' => 'Surabaya',
                'kecamatan' => 'Genteng',
                'desa' => 'Embong Kaliasin',
                'status' => 'active',
            ]
        );

        $driver = User::firstOrCreate(
            ['email' => 'driver@sereantobacco.com'],
            [
                'name' => 'Pak Joko (Driver)',
                'password' => Hash::make('password'),
                'role' => 'driver',
                'phone' => '0813-5555-7788',
                'address' => 'Sentra Gudang Sortir Banyuglugur, Besuki, Situbondo',
                'status' => 'active',
            ]
        );

        $buyers = [
            ['name' => 'Budi Santoso', 'phone' => '0821-4321-8765', 'kabupaten' => 'Surabaya', 'kecamatan' => 'Genteng', 'desa' => 'Embong Kaliasin', 'address' => 'Jl. Pemuda No. 45'],
            ['name' => 'H. Ahmad Fauzi', 'phone' => '0812-3344-5566', 'kabupaten' => 'Situbondo', 'kecamatan' => 'Besuki', 'desa' => 'Besuki', 'address' => 'Jl. Raya Besuki No. 18'],
            ['name' => 'CV. Kretek Nusantara', 'phone' => '0813-9876-5432', 'kabupaten' => 'Malang', 'kecamatan' => 'Klojen', 'desa' => 'Kauman', 'address' => 'Jl. Kawi Selatan No. 12'],
            ['name' => 'Pak Wardi', 'phone' => '0852-1122-3344', 'kabupaten' => 'Situbondo', 'kecamatan' => 'Panji', 'desa' => 'Curah Jeru', 'address' => 'Dusun Krajan RT 02 RW 01'],
            ['name' => 'Hendro Ardianto', 'phone' => '0817-7788-9900', 'kabupaten' => 'Jember', 'kecamatan' => 'Sumbersari', 'desa' => 'Kebonsari', 'address' => 'Jl. Kalimantan No. 77'],
            ['name' => 'UD. Daun Emas', 'phone' => '0822-4455-6677', 'kabupaten' => 'Bondowoso', 'kecamatan' => 'Bondowoso', 'desa' => 'Dabasah', 'address' => 'Jl. PB Sudirman No. 31'],
            ['name' => 'Rudi Hartono', 'phone' => '0856-8899-0011', 'kabupaten' => 'Probolinggo', 'kecamatan' => 'Kraksaan', 'desa' => 'Sidomukti', 'address' => 'Jl. Panglima Sudirman No. 90'],
            ['name' => 'Toko Tingwe Sejati', 'phone' => '0819-3322-1100', 'kabupaten' => 'Banyuwangi', 'kecamatan' => 'Rogojampi', 'desa' => 'Gitik', 'address' => 'Jl. Raya Rogojampi No. 54'],
        ];

        // Rentang 3-6 bulan terakhir (180 hari ke belakang hingga hari ini)
        $now = Carbon::now();
        $totalTransactions = 100;

        for ($i = 1; $i <= $totalTransactions; $i++) {
            // Sebar merata dari 180 hari lalu sampai hari ini, urut kronologis
            $daysAgo = (int) round((($totalTransactions - $i) / $totalTransactions) * 180);
            $createdAt = $now->copy()
                ->subDays($daysAgo)
                ->setTime(rand(8, 17), rand(0, 59), rand(0, 59));

            $invoiceCode = sprintf('INV-%s-S%03d', $createdAt->format('Ymd'), $i);

            if (Transaction::where('invoice_code', $invoiceCode)->exists()) {
                continue;
            }

            $buyer = $buyers[($i - 1) % count($buyers)];

            // Pilih 1 atau 2 produk secara acak
            $itemCount = ($i % 3 === 0) ? 2 : 1;
            $selectedProducts = $products->random($itemCount);

            $totalWeightKg = 0;
            $itemsSubtotal = 0;
            $itemsPayload = [];

            foreach ($selectedProducts as $product) {
                $qty = ($i % 4 === 0) ? rand(180, 420) : rand(15, 160);
                $subtotal = $qty * $product->price_per_kg;
                $totalWeightKg += $qty;
                $itemsSubtotal += $subtotal;

                $itemsPayload[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'variety' => $product->variety,
                    'grade' => $product->grade,
                    'quantity_kg' => $qty,
                    'price_per_kg' => $product->price_per_kg,
                    'subtotal' => $subtotal,
                ];
            }

            $fleet = Transaction::determineFleet($totalWeightKg);
            $fleetType = $fleet['type'];
            $fleetName = $fleetType === 'pick_up' ? 'Armada Standar Pick Up' : 'Tambahan Armada Truk Kargo';
            $shippingCost = Transaction::calculateShippingCost($fleetType, $itemsSubtotal);
            $totalPrice = $itemsSubtotal + $shippingCost;

            // Tentukan status agar realistis: 88 transaksi lama selesai, 5 sedang dikirim (live tracking), 4 diproses, 3 menunggu konfirmasi
            $driverId = null;
            $driverLat = null;
            $driverLng = null;
            $driverUpdatedAt = null;
            $isLiveSharing = false;

            if ($i <= 88) {
                $shippingStatus = 'terkirim';
                $paymentStatus = 'lunas';
                $driverId = $driver->id;
                $trackingNotes = 'Pesanan telah diterima dengan baik oleh pembeli di '.$buyer['kabupaten'].'.';
            } elseif ($i <= 93) {
                $shippingStatus = 'dalam_pengiriman';
                $paymentStatus = 'lunas';
                $driverId = $driver->id;
                $driverLat = -7.7325 + (($i - 89) * 0.0085);
                $driverLng = 113.6885 + (($i - 89) * 0.0110);
                $driverUpdatedAt = $now->copy()->subMinutes(rand(1, 12));
                $isLiveSharing = true;
                $trackingNotes = 'Driver '.$driver->name.' sedang dalam perjalanan menuju '.$buyer['kecamatan'].', '.$buyer['kabupaten'].'.';
            } elseif ($i <= 97) {
                $shippingStatus = 'diproses';
                $paymentStatus = 'lunas';
                $driverId = ($i % 2 === 0) ? $driver->id : null;
                $trackingNotes = 'Muatan sedang disiapkan dan ditimbang di gudang Besuki Situbondo.';
            } else {
                $shippingStatus = 'menunggu_konfirmasi';
                $paymentStatus = 'menunggu_pembayaran';
                $trackingNotes = 'Pesanan baru tercatat. Menunggu verifikasi pembayaran.';
            }

            $transaction = new Transaction([
                'invoice_code' => $invoiceCode,
                'user_id' => $defaultCustomer->id,
                'driver_id' => $driverId,
                'customer_name' => $buyer['name'],
                'customer_phone' => $buyer['phone'],
                'kabupaten' => $buyer['kabupaten'],
                'kecamatan' => $buyer['kecamatan'],
                'desa' => $buyer['desa'],
                'customer_address' => $buyer['address'],
                'total_weight_kg' => $totalWeightKg,
                'items_subtotal' => $itemsSubtotal,
                'shipping_cost' => $shippingCost,
                'total_price' => $totalPrice,
                'fleet_type' => $fleetType,
                'fleet_name' => $fleetName,
                'shipping_status' => $shippingStatus,
                'payment_status' => $paymentStatus,
                'tracking_number' => sprintf('SRN-%s-%03d', $createdAt->format('ym'), $i),
                'tracking_notes' => $trackingNotes,
                'estimated_delivery' => $createdAt->copy()->addDays(3)->format('d M Y'),
                'driver_latitude' => $driverLat,
                'driver_longitude' => $driverLng,
                'driver_location_updated_at' => $driverUpdatedAt,
                'is_live_sharing' => $isLiveSharing,
            ]);

            $transaction->created_at = $createdAt;
            $transaction->updated_at = $createdAt;
            $transaction->save();

            foreach ($itemsPayload as $itemData) {
                $item = new TransactionItem(array_merge($itemData, [
                    'transaction_id' => $transaction->id,
                ]));
                $item->created_at = $createdAt;
                $item->updated_at = $createdAt;
                $item->save();
            }
        }

        if ($this->command) {
            $this->command->info('100 data dummy penjualan selama 6 bulan berhasil di-seed!');
        }
    }
}
