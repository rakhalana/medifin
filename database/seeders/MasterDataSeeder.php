<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\City;
use App\Models\PaymentMethod;
use App\Models\Province;
use App\Models\StoreSetting;
use App\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Seeds idempotent core master data for Indonesian regions, categories, brands,
 * measurement units, payment methods/banks, and dynamic platform settings.
 */
class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $provincesAndCities = [
            ['code' => '35', 'name' => 'Jawa Timur', 'cities' => [
                ['name' => 'Surabaya', 'type' => 'kota'],
                ['name' => 'Sidoarjo', 'type' => 'kabupaten'],
                ['name' => 'Malang', 'type' => 'kota'],
                ['name' => 'Gresik', 'type' => 'kabupaten'],
            ]],
            ['code' => '32', 'name' => 'Jawa Barat', 'cities' => [
                ['name' => 'Bandung', 'type' => 'kota'],
                ['name' => 'Bekasi', 'type' => 'kota'],
                ['name' => 'Bogor', 'type' => 'kota'],
                ['name' => 'Depok', 'type' => 'kota'],
            ]],
            ['code' => '31', 'name' => 'DKI Jakarta', 'cities' => [
                ['name' => 'Jakarta Selatan', 'type' => 'kota'],
                ['name' => 'Jakarta Pusat', 'type' => 'kota'],
                ['name' => 'Jakarta Barat', 'type' => 'kota'],
                ['name' => 'Jakarta Timur', 'type' => 'kota'],
            ]],
            ['code' => '34', 'name' => 'DI Yogyakarta', 'cities' => [
                ['name' => 'Yogyakarta', 'type' => 'kota'],
                ['name' => 'Sleman', 'type' => 'kabupaten'],
            ]],
            ['code' => '33', 'name' => 'Jawa Tengah', 'cities' => [
                ['name' => 'Semarang', 'type' => 'kota'],
                ['name' => 'Surakarta', 'type' => 'kota'],
            ]],
            ['code' => '36', 'name' => 'Banten', 'cities' => [
                ['name' => 'Tangerang', 'type' => 'kota'],
                ['name' => 'Tangerang Selatan', 'type' => 'kota'],
            ]],
            ['code' => '51', 'name' => 'Bali', 'cities' => [
                ['name' => 'Denpasar', 'type' => 'kota'],
            ]],
            ['code' => '12', 'name' => 'Sumatera Utara', 'cities' => [
                ['name' => 'Medan', 'type' => 'kota'],
            ]],
            ['code' => '73', 'name' => 'Sulawesi Selatan', 'cities' => [
                ['name' => 'Makassar', 'type' => 'kota'],
            ]],
        ];

        foreach ($provincesAndCities as $provData) {
            $province = Province::query()->updateOrCreate(
                ['code' => $provData['code']],
                ['name' => $provData['name'], 'is_active' => true]
            );

            foreach ($provData['cities'] as $cityData) {
                City::query()->updateOrCreate(
                    ['province_id' => $province->id, 'name' => $cityData['name']],
                    ['type' => $cityData['type'], 'is_active' => true]
                );
            }
        }

        $categories = [
            ['name' => 'Alat Diagnostik', 'slug' => 'alat-diagnostik', 'description' => 'Tensimeter, termometer, oksimeter, stetoskop, dan glukometer.'],
            ['name' => 'Alat Mobilitas', 'slug' => 'alat-mobilitas', 'description' => 'Kursi roda, tongkat bantu jalan, dan walker pasien.'],
            ['name' => 'Terapi Pernapasan', 'slug' => 'terapi-pernapasan', 'description' => 'Nebulizer, regulator oksigen, dan perlengkapan inhalasi.'],
            ['name' => 'P3K & Perawatan Luka', 'slug' => 'p3k-perawatan-luka', 'description' => 'Kotak P3K, perban steril, plester, dan antiseptik medis.'],
            ['name' => 'Alat Pelindung Diri (APD)', 'slug' => 'alat-pelindung-diri', 'description' => 'Masker medis 3-ply, sarung tangan nitril, dan face shield.'],
        ];

        foreach ($categories as $cat) {
            Category::query()->updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'is_active' => true,
                ]
            );
        }

        $brands = [
            ['name' => 'DrPro', 'slug' => 'drpro', 'country' => 'Indonesia'],
            ['name' => 'TravelMed', 'slug' => 'travelmed', 'country' => 'Indonesia'],
            ['name' => 'Omron', 'slug' => 'omron', 'country' => 'Japan'],
            ['name' => 'OneMed', 'slug' => 'onemed', 'country' => 'Indonesia'],
            ['name' => 'Littmann', 'slug' => 'littmann', 'country' => 'United States'],
            ['name' => 'Yuwell', 'slug' => 'yuwell', 'country' => 'China'],
        ];

        foreach ($brands as $brand) {
            Brand::query()->updateOrCreate(
                ['slug' => $brand['slug']],
                [
                    'name' => $brand['name'],
                    'country' => $brand['country'],
                    'is_active' => true,
                ]
            );
        }

        $units = [
            ['name' => 'Unit', 'symbol' => 'unit'],
            ['name' => 'Box', 'symbol' => 'box'],
            ['name' => 'Pcs', 'symbol' => 'pcs'],
            ['name' => 'Set', 'symbol' => 'set'],
            ['name' => 'Pack', 'symbol' => 'pack'],
            ['name' => 'Botol', 'symbol' => 'btl'],
        ];

        foreach ($units as $unit) {
            Unit::query()->updateOrCreate(
                ['symbol' => $unit['symbol']],
                ['name' => $unit['name'], 'is_active' => true]
            );
        }

        $paymentMethods = [
            ['code' => 'card_bca', 'type' => PaymentMethod::TYPE_PREPAID_CARD, 'name' => 'Kartu Debit / Kredit BCA', 'bank_name' => 'Bank Central Asia (BCA)'],
            ['code' => 'card_mandiri', 'type' => PaymentMethod::TYPE_PREPAID_CARD, 'name' => 'Kartu Debit / Kredit Mandiri', 'bank_name' => 'Bank Mandiri'],
            ['code' => 'card_bri', 'type' => PaymentMethod::TYPE_PREPAID_CARD, 'name' => 'Kartu Debit / Kredit BRI', 'bank_name' => 'Bank Rakyat Indonesia (BRI)'],
            ['code' => 'card_bni', 'type' => PaymentMethod::TYPE_PREPAID_CARD, 'name' => 'Kartu Debit / Kredit BNI', 'bank_name' => 'Bank Negara Indonesia (BNI)'],
            ['code' => 'paypal', 'type' => PaymentMethod::TYPE_PREPAID_PAYPAL, 'name' => 'PayPal (Simulasi)', 'bank_name' => 'PayPal'],
            ['code' => 'cod', 'type' => PaymentMethod::TYPE_POSTPAID_COD, 'name' => 'Bayar di Tempat (COD)', 'bank_name' => null],
        ];

        foreach ($paymentMethods as $pm) {
            PaymentMethod::query()->updateOrCreate(
                ['code' => $pm['code']],
                [
                    'type' => $pm['type'],
                    'name' => $pm['name'],
                    'bank_name' => $pm['bank_name'],
                    'is_active' => true,
                ]
            );
        }

        $settings = [
            ['key' => 'tax_rate_percent', 'value' => (string) config('medifin.tax_rate_percent_default', 11), 'type' => 'float', 'description' => 'Tarif PPN / VAT terpisah (%) yang ditambahkan saat checkout.'],
            ['key' => 'session_idle_minutes', 'value' => (string) config('medifin.session_idle_minutes_default', 30), 'type' => 'integer', 'description' => 'Durasi tidak aktif (menit) sebelum auto-logout otomatis.'],
            ['key' => 'session_idle_warning_minutes', 'value' => (string) config('medifin.session_idle_warning_minutes_default', 2), 'type' => 'integer', 'description' => 'Peringatan (menit) sebelum sesi berakhir.'],
            ['key' => 'default_locale', 'value' => (string) config('app.locale', 'id'), 'type' => 'string', 'description' => 'Bahasa bawaan antarmuka (id / en).'],
            ['key' => 'ai_chatbot_enabled', 'value' => config('medifin.ai.enabled', true) ? '1' : '0', 'type' => 'boolean', 'description' => 'Aktifkan atau nonaktifkan fitur AI Chatbot Text-to-SQL.'],
            ['key' => 'support_email', 'value' => 'support@medif.in', 'type' => 'string', 'description' => 'Email kontak dukungan yang ditampilkan di halaman bantuan/maintenance.'],
        ];

        foreach ($settings as $setting) {
            StoreSetting::query()->firstOrCreate(
                ['key' => $setting['key']],
                [
                    'value' => $setting['value'],
                    'type' => $setting['type'],
                    'description' => $setting['description'],
                ]
            );
        }
    }
}
