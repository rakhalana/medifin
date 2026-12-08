<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\City;
use App\Models\FeedbackEntry;
use App\Models\Product;
use App\Models\Shop;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds 6 ready-to-use demo accounts across all roles (admin, 3 vendors, 2 buyers),
 * 3 vendor shops (2 approved in different cities + 1 pending), and 9 curated sample
 * medical device products including the exact LSP brief examples (DrPro-012, DrPro-007, Travel-016).
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make((string) config('medifin.demo_default_password', 'MedifinDemo!2026'));

        $surabaya = City::query()->where('name', 'Surabaya')->firstOrFail();
        $bandung = City::query()->where('name', 'Bandung')->firstOrFail();
        $jakartaSelatan = City::query()->where('name', 'Jakarta Selatan')->firstOrFail();
        $yogyakarta = City::query()->where('name', 'Yogyakarta')->firstOrFail();

        // 1. Six demo accounts covering every role and COD/approval scenario
        $admin = User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'user_code' => 'ADM-0001',
                'name' => 'Administrator medif.in',
                'email' => 'admin@medif.in',
                'email_verified_at' => now(),
                'password' => $password,
                'date_of_birth' => '1992-01-15',
                'gender' => 'male',
                'address' => 'Jl. Rungkut Madya No. 1, Gunung Anyar',
                'city_id' => $surabaya->id,
                'contact_no' => '081100000001',
                'role' => User::ROLE_ADMIN,
                'preferred_locale' => 'id',
                'is_active' => true,
            ]
        );

        $vendorSbyUser = User::query()->updateOrCreate(
            ['username' => 'vendor_sby'],
            [
                'user_code' => 'VND-0001',
                'name' => 'Raka Pratama',
                'email' => 'sby@medif.in',
                'email_verified_at' => now(),
                'password' => $password,
                'date_of_birth' => '1989-06-20',
                'gender' => 'male',
                'address' => 'Jl. Dharmawangsa No. 48, Gubeng',
                'city_id' => $surabaya->id,
                'contact_no' => '081234500101',
                'role' => User::ROLE_VENDOR,
                'preferred_locale' => 'id',
                'is_active' => true,
            ]
        );

        $vendorBdgUser = User::query()->updateOrCreate(
            ['username' => 'vendor_bdg'],
            [
                'user_code' => 'VND-0002',
                'name' => 'Nadia Kusuma',
                'email' => 'bdg@medif.in',
                'email_verified_at' => now(),
                'password' => $password,
                'date_of_birth' => '1991-09-10',
                'gender' => 'female',
                'address' => 'Jl. Pasteur No. 112, Sukajadi',
                'city_id' => $bandung->id,
                'contact_no' => '081234500202',
                'role' => User::ROLE_VENDOR,
                'preferred_locale' => 'id',
                'is_active' => true,
            ]
        );

        $vendorPendingUser = User::query()->updateOrCreate(
            ['username' => 'vendor_pending'],
            [
                'user_code' => 'VND-0003',
                'name' => 'Bagas Mahendra',
                'email' => 'pending@medif.in',
                'email_verified_at' => now(),
                'password' => $password,
                'date_of_birth' => '1994-03-08',
                'gender' => 'male',
                'address' => 'Jl. RS Fatmawati No. 27, Cilandak',
                'city_id' => $jakartaSelatan->id,
                'contact_no' => '081234500303',
                'role' => User::ROLE_VENDOR,
                'preferred_locale' => 'id',
                'is_active' => true,
            ]
        );

        $buyerSby = User::query()->updateOrCreate(
            ['username' => 'buyer_sby'],
            [
                'user_code' => 'USR-0001',
                'name' => 'Dimas Santoso',
                'email' => 'buyer@medif.in',
                'email_verified_at' => now(),
                'password' => $password,
                'date_of_birth' => '1998-04-22',
                'gender' => 'male',
                'address' => 'Jl. Raya Darmo Permai No. 19',
                'city_id' => $surabaya->id,
                'contact_no' => '081355001122',
                'paypal_id' => 'dimas.santoso@example.com',
                'role' => User::ROLE_BUYER,
                'preferred_locale' => 'id',
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['username' => 'buyer_jogja'],
            [
                'user_code' => 'USR-0002',
                'name' => 'Siti Rahmawati',
                'email' => 'jogja@medif.in',
                'email_verified_at' => now(),
                'password' => $password,
                'date_of_birth' => '1996-11-05',
                'gender' => 'female',
                'address' => 'Jl. Kaliurang KM 6 No. 14',
                'city_id' => $yogyakarta->id,
                'contact_no' => '081377002233',
                'paypal_id' => null,
                'role' => User::ROLE_BUYER,
                'preferred_locale' => 'en',
                'is_active' => true,
            ]
        );

        // 2. Three vendor shops (Surabaya approved, Bandung approved, Jakarta Selatan pending)
        $shopSby = Shop::query()->updateOrCreate(
            ['slug' => 'prima-medika-surabaya'],
            [
                'owner_user_id' => $vendorSbyUser->id,
                'name' => 'Prima Medika Surabaya',
                'city_id' => $surabaya->id,
                'address' => 'Jl. Dharmawangsa No. 48, Gubeng, Surabaya',
                'description' => 'Distributor alat diagnostik digital dan perlengkapan klinik area Jawa Timur.',
                'bank_name' => 'Bank Central Asia (BCA)',
                'bank_account_no' => '1234567890',
                'status' => Shop::STATUS_APPROVED,
                'reviewed_by' => $admin->id,
                'approved_at' => now()->subDays(14),
            ]
        );

        $shopBdg = Shop::query()->updateOrCreate(
            ['slug' => 'sehat-sentosa-bandung'],
            [
                'owner_user_id' => $vendorBdgUser->id,
                'name' => 'Sehat Sentosa Bandung',
                'city_id' => $bandung->id,
                'address' => 'Jl. Pasteur No. 112, Sukajadi, Bandung',
                'description' => 'Penyedia alat mobilitas pasien, terapi pernapasan, dan APD medis resmi.',
                'bank_name' => 'Bank Mandiri',
                'bank_account_no' => '0987654321',
                'status' => Shop::STATUS_APPROVED,
                'reviewed_by' => $admin->id,
                'approved_at' => now()->subDays(10),
            ]
        );

        Shop::query()->updateOrCreate(
            ['slug' => 'medika-nusantara-jakarta'],
            [
                'owner_user_id' => $vendorPendingUser->id,
                'name' => 'Medika Nusantara Jakarta',
                'city_id' => $jakartaSelatan->id,
                'address' => 'Jl. RS Fatmawati No. 27, Cilandak, Jakarta Selatan',
                'description' => 'Pengajuan toko alat kesehatan rumah tangga dan perawatan luka steril.',
                'bank_name' => 'Bank Rakyat Indonesia (BRI)',
                'bank_account_no' => '5544332211',
                'status' => Shop::STATUS_PENDING,
                'reviewed_by' => null,
                'approved_at' => null,
            ]
        );

        // 3. Curated sample products (all prices are pre-tax IDR; VAT +11% added separately)
        $categories = Category::query()->pluck('id', 'slug');
        $brands = Brand::query()->pluck('id', 'slug');
        $units = Unit::query()->pluck('id', 'symbol');

        $products = [
            // Exact LSP brief examples (hal. 27-28):
            [
                'shop_id' => $shopSby->id,
                'category' => 'alat-diagnostik',
                'brand' => 'drpro',
                'unit' => 'unit',
                'product_code' => 'DrPro-012',
                'name' => 'Tensimeter Digital',
                'description' => 'Pengukur tekanan darah lengan atas otomatis dengan layar LCD besar, deteksi detak jantung tidak teratur, dan memori 60 hasil pengukuran.',
                'unit_price' => 180000,
                'stock' => 24,
                'image_path' => 'images/products/tensimeter.svg',
            ],
            [
                'shop_id' => $shopSby->id,
                'category' => 'alat-diagnostik',
                'brand' => 'drpro',
                'unit' => 'unit',
                'product_code' => 'DrPro-007',
                'name' => 'Thermometer Digital',
                'description' => 'Termometer digital ujung fleksibel dengan pembacaan cepat 10 detik, alarm demam otomatis, dan fitur tahan percikan air.',
                'unit_price' => 20000,
                'stock' => 80,
                'image_path' => 'images/products/thermometer.svg',
            ],
            [
                'shop_id' => $shopBdg->id,
                'category' => 'alat-mobilitas',
                'brand' => 'travelmed',
                'unit' => 'unit',
                'product_code' => 'Travel-016',
                'name' => 'Kursi Roda Travel Lipat',
                'description' => 'Kursi roda rangka aluminium ringan yang dapat dilipat ringkas untuk perjalanan, dilengkapi rem tangan pendamping dan pijakan kaki anti-slip.',
                'unit_price' => 1300000,
                'stock' => 8,
                'image_path' => 'images/products/wheelchair.svg',
            ],
            // Additional curated devices across both approved vendors
            [
                'shop_id' => $shopSby->id,
                'category' => 'alat-diagnostik',
                'brand' => 'omron',
                'unit' => 'unit',
                'product_code' => 'OMR-301',
                'name' => 'Pulse Oximeter Jari LED',
                'description' => 'Alat ukur saturasi oksigen (SpO2) dan denyut nadi ujung jari dengan tampilan kontras tinggi dan mati otomatis dalam 8 detik.',
                'unit_price' => 145000,
                'stock' => 32,
                'image_path' => 'images/products/oximeter.svg',
            ],
            [
                'shop_id' => $shopSby->id,
                'category' => 'alat-diagnostik',
                'brand' => 'littmann',
                'unit' => 'unit',
                'product_code' => 'LIT-210',
                'name' => 'Stetoskop Akustik Dual-Head',
                'description' => 'Stetoskop pemeriksaan umum dengan diafragma ganda berpresisi tinggi, selang bebas lateks, dan eartip silikon lembut.',
                'unit_price' => 850000,
                'stock' => 6,
                'image_path' => 'images/products/stethoscope.svg',
            ],
            [
                'shop_id' => $shopSby->id,
                'category' => 'alat-diagnostik',
                'brand' => 'onemed',
                'unit' => 'set',
                'product_code' => 'ONM-118',
                'name' => 'Glukometer Cek Gula Darah Kit',
                'description' => 'Paket alat cek gula darah mandiri termasuk 1 lancing device, 10 lancet steril, dan 10 strip uji hasil 5 detik.',
                'unit_price' => 165000,
                'stock' => 19,
                'image_path' => 'images/products/glucometer.svg',
            ],
            [
                'shop_id' => $shopBdg->id,
                'category' => 'terapi-pernapasan',
                'brand' => 'yuwell',
                'unit' => 'set',
                'product_code' => 'YWL-405',
                'name' => 'Nebulizer Kompresor Medis',
                'description' => 'Mesin terapi inhalasi partikel halus (< 3,9 mikron) dengan masker dewasa, masker anak, mouthpiece, dan kebisingan rendah.',
                'unit_price' => 390000,
                'stock' => 12,
                'image_path' => 'images/products/nebulizer.svg',
            ],
            [
                'shop_id' => $shopBdg->id,
                'category' => 'p3k-perawatan-luka',
                'brand' => 'onemed',
                'unit' => 'set',
                'product_code' => 'ONM-502',
                'name' => 'Kotak P3K Standar Klinik & Rumah',
                'description' => 'Set pertolongan pertama lengkap berisi kasa steril, plester gulung, cairan antiseptik, gunting medis, pinset, dan sarung tangan.',
                'unit_price' => 125000,
                'stock' => 4,
                'image_path' => 'images/products/firstaid.svg',
            ],
            [
                'shop_id' => $shopBdg->id,
                'category' => 'alat-pelindung-diri',
                'brand' => 'onemed',
                'unit' => 'box',
                'product_code' => 'ONM-609',
                'name' => 'Masker Medis 3-Ply Earloop (50 Pcs)',
                'description' => 'Masker bedah 3 lapis BFE >= 98%, bahan lembut tidak berbulu, kawat hidung fleksibel, isi 50 lembar per kotak.',
                'unit_price' => 35000,
                'stock' => 120,
                'image_path' => 'images/products/maskbox.svg',
            ],
        ];

        foreach ($products as $item) {
            Product::query()->updateOrCreate(
                ['product_code' => $item['product_code']],
                [
                    'shop_id' => $item['shop_id'],
                    'category_id' => $categories[$item['category']],
                    'brand_id' => $brands[$item['brand']],
                    'unit_id' => $units[$item['unit']],
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'unit_price' => $item['unit_price'],
                    'stock' => $item['stock'],
                    'image_disk' => 'asset',
                    'image_path' => $item['image_path'],
                    'is_active' => true,
                ]
            );
        }

        // 4. Sample unified Guest Book & Feedback entries
        if (FeedbackEntry::query()->count() === 0) {
            FeedbackEntry::query()->create([
                'user_id' => null,
                'type' => FeedbackEntry::TYPE_GUESTBOOK,
                'author_name' => 'Hendra Wijaya',
                'author_email' => 'hendra@example.com',
                'rating' => null,
                'message' => 'Katalog alat kesehatannya rapi dan informasi kota toko untuk COD sangat membantu.',
            ]);

            FeedbackEntry::query()->create([
                'user_id' => $buyerSby->id,
                'type' => FeedbackEntry::TYPE_FEEDBACK,
                'author_name' => $buyerSby->name,
                'author_email' => $buyerSby->email,
                'rating' => 5,
                'message' => 'Pengemasan tensimeter aman dan rincian pajak PPN transparan sebelum checkout.',
            ]);
        }
    }
}
