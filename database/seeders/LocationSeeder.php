<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locations = [
            ['province' => 'DKI Jakarta', 'city' => 'Jakarta Pusat'],
            ['province' => 'DKI Jakarta', 'city' => 'Jakarta Utara'],
            ['province' => 'DKI Jakarta', 'city' => 'Jakarta Barat'],
            ['province' => 'DKI Jakarta', 'city' => 'Jakarta Selatan'],
            ['province' => 'DKI Jakarta', 'city' => 'Jakarta Timur'],
            ['province' => 'Banten', 'city' => 'Kota Tangerang'],
            ['province' => 'Banten', 'city' => 'Kota Tangerang Selatan'],
            ['province' => 'Banten', 'city' => 'Kota Serang'],
            ['province' => 'Jawa Barat', 'city' => 'Kota Bandung'],
            ['province' => 'Jawa Barat', 'city' => 'Kota Bekasi'],
            ['province' => 'Jawa Barat', 'city' => 'Kota Bogor'],
            ['province' => 'Jawa Barat', 'city' => 'Kota Depok'],
            ['province' => 'Jawa Barat', 'city' => 'Kota Cirebon'],
            ['province' => 'Jawa Tengah', 'city' => 'Kota Semarang'],
            ['province' => 'Jawa Tengah', 'city' => 'Kota Surakarta'],
            ['province' => 'Jawa Tengah', 'city' => 'Kota Magelang'],
            ['province' => 'DI Yogyakarta', 'city' => 'Kota Yogyakarta'],
            ['province' => 'DI Yogyakarta', 'city' => 'Kabupaten Sleman'],
            ['province' => 'DI Yogyakarta', 'city' => 'Kabupaten Bantul'],
            ['province' => 'Jawa Timur', 'city' => 'Kota Surabaya'],
            ['province' => 'Jawa Timur', 'city' => 'Kota Malang'],
            ['province' => 'Jawa Timur', 'city' => 'Kabupaten Sidoarjo'],
            ['province' => 'Bali', 'city' => 'Kota Denpasar'],
            ['province' => 'Bali', 'city' => 'Kabupaten Badung'],
            ['province' => 'Sumatera Utara', 'city' => 'Kota Medan'],
            ['province' => 'Sumatera Selatan', 'city' => 'Kota Palembang'],
            ['province' => 'Kalimantan Timur', 'city' => 'Kota Balikpapan'],
            ['province' => 'Sulawesi Selatan', 'city' => 'Kota Makassar'],
        ];

        foreach ($locations as $location) {
            Location::query()->firstOrCreate($location);
        }
    }
}
