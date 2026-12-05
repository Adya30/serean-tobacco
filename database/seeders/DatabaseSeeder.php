<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Administrator Serean',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'phone' => '0878-5532-0286',
                'address' => 'Sentra Gudang Sortir Banyuglugur, Situbondo',
                'status' => 'active',
            ]
        );

        $petani = User::updateOrCreate(
            ['email' => 'petani@sereantobacco.com'],
            [
                'name' => 'Pak Slamet',
                'password' => Hash::make('password'),
                'role' => 'petani',
                'phone' => '0812-3456-7890',
                'address' => 'Desa Kalisari, Kec. Banyuglugur, Situbondo',
                'farm_location' => 'Ladang Kalisari Blok A (Kapasitas 5 Ton)',
                'status' => 'active',
            ]
        );

        $customer = User::updateOrCreate(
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

        $driver = User::updateOrCreate(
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

        $this->call([
            ProductSeeder::class,
            TransactionSeeder::class,
        ]);

        if ($this->command) {
            $this->command->info('Database berhasil di-seed! 1 admin, 1 petani, 1 customer, 1 driver, 4 produk, dan 100 transaksi penjualan siap digunakan.');
        }
    }
}
