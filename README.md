# medif.in

Platform e-commerce multi-vendor alat kesehatan berbasis **Laravel 13**, **Blade**, **SCSS (Dart Sass `@use`, tanpa Tailwind)**, **Alpine.js 3**, dan **PostgreSQL**. Dirancang untuk memenuhi standar uji kompetensi `FR.AI.01b` (`SS.LSPUPNVJT.FIK.01.1 Junior Web Programmer`) sekaligus siap deploy secara **stateless** ke cloud tanpa ketergantungan pada Docker lokal.

## Dokumen Spesifikasi

- Product Requirements Document: [docs/prd.md](docs/prd.md)
- Visual Design System & Accessibility (`WCAG 2.2 AA/AAA`): [docs/design.md](docs/design.md)
- System Architecture & Data Model: [docs/architecture.md](docs/architecture.md)
- Dokumentasi Modul Otomatis (`phpDocumentor`, `LSP Bagian II.8`): `docs/phpdoc/index.html` (dibangun via perintah di bawah)

## Ringkasan Fitur

- **Multi-vendor & split order checkout atomik:** Keranjang dikelompokkan per toko. Satu checkout dapat memecah pesanan otomatis per vendor dengan `PPN +11%` (tax-exclusive, dinamis dari pengaturan Admin), validasi COD ketat berdasarkan kecocokan kota toko dan kota kirim, serta adapter pembayaran Prepaid simulasi.
- **Autentikasi terpadu & keamanan sesi:** Satu halaman login (`/login`) dengan pengalihan otomatis sesuai peran (`admin`, `vendor`, `buyer`), registrasi 2 tab (`Buyer` 10 kolom dengan `PayPal ID` opsional dan pengajuan `Vendor` berstatus `pending`), serta auto-logout idle dengan modal peringatan yang dapat dikonfigurasi Admin.
- **Laporan PDF & email terpadu:** Laporan belanja A4 print-first (`barryvdh/laravel-dompdf`) per pesanan vendor. Checkout multi-vendor mengirim 1 email gabungan berisi lampiran `N` file PDF untuk menghemat kuota harian layanan email.
- **Portal Vendor (`/vendor/*`):** Dashboard metrik toko, CRUD produk + unggah gambar aman, pengelolaan status pengiriman (`cod_confirmed`/`paid` -> `processing` -> `shipped` -> `delivered`, mengunci pembatalan pembeli dengan HTTP `409` setelah `shipped`), laporan bulanan CSV, dan profil toko.
- **Panel Admin (`/admin/*`, 12 modul):** Dashboard, approval/reject/suspend vendor, manajemen pengguna, produk lintas vendor, pesanan & pengiriman, master kategori, merek (`Brands`), satuan (`Units`), wilayah (provinsi & kota), metode pembayaran, moderasi buku tamu & feedback terpadu, pengaturan dinamis (PPN, idle timeout, kill-switch AI), log audit + log AI chatbot, laporan bulanan CSV/PDF, serta ekspor backup JSON/CSV teredaksi.
- **AI Chatbot Text-to-SQL (6 lapisan keamanan):** Widget mengambang untuk seluruh konteks peran (`visitor`, `buyer`, `vendor`, `admin`) dengan jawaban teks ringkas dan tabel sederhana (tanpa `x-html` untuk mencegah XSS). Rantai provider: **Groq API** (utama) -> **Google Gemini API** (fallback otomatis) -> **mode demo lokal deterministik** jika API key kosong. Seluruh query divalidasi oleh `SqlSafetyValidator` dan dieksekusi lewat koneksi read-only PostgreSQL `medifin_ai_ro` dengan 12 view `v_ai_*` berproperti `security_barrier = true`, zero-PII, `statement_timeout`, dan isolasi tenant `SET LOCAL`.
- **Dwibahasa & tema adaptif:** Pengalih bahasa `ID / EN` dan mode terang/gelap (anti-FOUC) dengan palet Deep Pine Teal (`#0F5C54` terang / `#2FA89B` gelap).

## Prasyarat Lokal

- Docker Desktop (atau Docker Engine + Docker Compose v2)
- Node.js 22+ & npm (opsional jika ingin menjalankan `npm run build` di host)
- Tidak memerlukan instalasi PHP atau PostgreSQL lokal.

## Setup Pengembangan Lokal (Docker Compose)

Docker Compose hanya digunakan untuk pengembangan lokal (`app`, `postgres:16-alpine` pada port host `5434`, dan `mailpit` pada port `1025`/`8025`).

1. Salin berkas environment:

   ```bash
   cp .env.example .env
   ```

2. Jalankan kontainer lokal:

   ```bash
   docker compose up -d --build --wait
   ```

3. Generate `APP_KEY`, jalankan migrasi + seeder, dan atur hak akses read-only AI:

   ```bash
   docker compose exec -T app php artisan key:generate
   docker compose exec -T app php artisan migrate --seed
   docker compose exec -T app php artisan medifin:setup-ai-role
   ```

4. Bangun aset frontend (Vite + SCSS + Alpine.js):

   ```bash
   npm ci
   npm run build
   ```

5. Akses layanan lokal:

   - Aplikasi web: `http://localhost:8000`
   - Health check: `http://localhost:8000/health`
   - Mailpit Web UI (inbox email lokal): `http://localhost:8025`
   - PostgreSQL host port: `127.0.0.1:5434`

## Akun Demo (`DatabaseSeeder`)

Akun berikut dibuat otomatis saat `APP_DEMO_MODE=true`. Kata sandi default seluruh akun demo diatur melalui variabel **`DEMO_DEFAULT_PASSWORD`** di berkas `.env` (jangan pernah menyimpan atau membagikan kredensial produksi secara publik).

| Username | Email | Peran | Kota | Status Toko / Catatan |
| --- | --- | --- | --- | --- |
| `admin` | `admin@medif.in` | `admin` | Surabaya | Akses penuh `/admin/*` |
| `vendor_sby` | `sby@medif.in` | `vendor` | Surabaya | `approved` (5 produk, termasuk `DrPro-012` & `DrPro-007`) |
| `vendor_bdg` | `bdg@medif.in` | `vendor` | Bandung | `approved` (4 produk, termasuk `Travel-016`) |
| `vendor_pending` | `pending@medif.in` | `vendor` | Jakarta Selatan | `pending` (diarahkan ke `/vendor/status`) |
| `buyer_sby` | `buyer@medif.in` | `buyer` | Surabaya | Memiliki `PayPal ID` contoh; eligible COD Surabaya |
| `buyer_jogja` | `jogja@medif.in` | `buyer` | Yogyakarta | Tanpa `PayPal ID` (opsional); locale default `en` |

## Deploy Cloud Stateless (Render + Neon + Brevo + Groq/Gemini)

Aplikasi di produksi **100% terlepas dari Docker lokal**. Render membangun stage `production` pada [Dockerfile](Dockerfile) secara otomatis (stateless, menyertakan aset `public/build`, dependensi `--no-dev`, dan menghapus `brief/`, `tests/`, `node_modules/`, `docker-compose.yml`, serta `.env`).

### 1. Neon Serverless PostgreSQL

1. Buat project baru di Neon Console dan salin dua connection string:
   - `DB_URL`: pooled connection string (`-pooler...neon.tech`, `sslmode=require`).
   - `DB_DIRECT_URL`: direct (non-pooled) connection string untuk `php artisan migrate --force`.
2. Buat role read-only `medifin_ai_ro` di Neon SQL Editor untuk AI Chatbot:

   ```sql
   CREATE ROLE medifin_ai_ro WITH LOGIN PASSWORD '<password-kuat-acak>';
   ALTER ROLE medifin_ai_ro SET default_transaction_read_only = on;
   ALTER ROLE medifin_ai_ro SET statement_timeout = '3000ms';
   ```

3. Salin connection string pooled untuk role `medifin_ai_ro` ke `AI_DB_URL`.
4. Setelah migrasi pertama selesai, jalankan:

   ```bash
   php artisan medifin:setup-ai-role
   ```

   Perintah ini mencabut akses tabel dasar dan hanya memberi hak `SELECT` pada 12 view `v_ai_*`.

### 2. Neon Object Storage (S3-Compatible)

Karena filesystem Render Free bersifat ephemeral, unggahan foto produk dan arsip PDF disimpan di Neon Object Storage (5 GB gratis per project tanpa kartu kredit):

- `FILESYSTEM_DISK=s3`
- `FILESYSTEM_PUBLIC_DISK=s3`
- `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION=us-east-2` (sesuaikan dengan region Neon Object Storage Anda)
- `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_URL`, `AWS_USE_PATH_STYLE_ENDPOINT=true`

### 3. Brevo Transactional HTTP API (Email)

Render Free memblokir port SMTP keluar (`25`, `465`, `587`). Aplikasi menggunakan transport HTTP API Brevo melalui port HTTPS `443` (300 email/hari gratis, cukup verifikasi single sender email):

- `MAIL_MAILER=brevo`
- `BREVO_API_KEY=<api-key-brevo>`
- `MAIL_FROM_ADDRESS=<email-pengirim-terverifikasi>`
- `MAIL_FROM_NAME=medif.in`

### 4. AI Chatbot API Keys (Opsional)

- `GROQ_API_KEY` (provider utama, model default `qwen/qwen3.8-27b`, opsional `GROQ_FALLBACK_MODELS`)
- `GEMINI_API_KEY` (fallback otomatis saat Groq `429`/error, model default `gemini-3.5-flash-lite` dengan rantai `GEMINI_FALLBACK_MODELS=gemini-3.1-flash-lite,gemini-4-hydrogen`, dikirim via header `x-goog-api-key`)
- `AI_HTTP_TIMEOUT_SECONDS=12` (batas waktu per percobaan model LLM)
- Jika kedua key dikosongkan, chatbot tetap berfungsi menggunakan **mode demo lokal deterministik** di atas query PostgreSQL read-only nyata.
- Seluruh skema dan baris data yang dikirim ke LLM **bebas PII** (tanpa email, kata sandi, nomor HP, alamat, atau ID PayPal).

### 5. Deploy ke Render

1. Push repositori ke GitHub/GitLab.
2. Buat **New Blueprint Instance** di Render menggunakan [render.yaml](render.yaml), atau buat **Web Service (Docker)** dengan `Dockerfile` dan health check `/health`.
3. Generate `APP_KEY` yang valid (wajib diawali `base64:`):

   ```bash
   docker compose exec -T app php artisan key:generate --show
   ```

4. Isi seluruh environment variable bertanda `sync: false` di Dashboard Render (`APP_KEY`, `APP_URL`, `DB_URL`, `DB_DIRECT_URL`, `AI_DB_URL`, `AWS_*`, `BREVO_API_KEY`, `MAIL_FROM_ADDRESS`, `GROQ_API_KEY`, `GEMINI_API_KEY`).
5. Untuk environment produksi baru (`APP_DEMO_MODE=false`), isi data master lalu buat akun Administrator awal:

   ```bash
   php artisan db:seed --force
   php artisan medifin:create-admin
   php artisan medifin:setup-ai-role
   ```

   *(Untuk sesi demonstrasi LSP sementara dengan 1-klik akun demo, setel `APP_DEMO_MODE=true` dan `APP_DEMO_IN_PRODUCTION=true` di env, lalu kembalikan ke `false` setelah sesi selesai.)*
6. *Catatan Render Free:* Instance mengalami sleep setelah 15 menit tanpa trafik (`~60` detik cold start).

## Pengujian, Linting, & Build Verifikasi

```bash
# Cek gaya kode PSR-12 / Laravel (Pint)
docker compose exec -T app ./vendor/bin/pint --test

# Jalankan seluruh PHPUnit test (unit + feature pada database medifin_test)
docker compose exec -T app php artisan test

# Audit kerentanan dependensi Composer
docker compose exec -T app composer audit --no-interaction

# Build aset produksi Vite
npm run build

# Verifikasi build image stateless produksi (identik dengan Render)
docker build --target production -t medifin-prod-check .
```

## Dokumentasi Modul Otomatis (`phpDocumentor`, LSP Bagian II.8)

Konfigurasi tersedia di [phpdoc.xml](phpdoc.xml). Untuk menghasilkan dokumentasi HTML ke `docs/phpdoc/` tanpa menambah bobot `vendor/`:

```bash
# PowerShell
docker run --rm -v "${PWD}:/data" -w /data phpdoc/phpdoc:3 -c /data/phpdoc.xml

# Bash / Linux / macOS
docker run --rm -v "$(pwd):/data" -w /data phpdoc/phpdoc:3 -c /data/phpdoc.xml
```

Buka `docs/phpdoc/index.html` di browser. Direktori `docs/phpdoc/` diabaikan oleh Git (`.gitignore`) agar riwayat commit tetap ringkas.

## Inventaris Lisensi Dependensi (`LSP Bagian II.5`)

Versi dan lisensi berikut diambil langsung dari `composer.lock` dan `package-lock.json`.

### PHP / Composer (Produksi)

| Paket | Versi Terkunci | Lisensi | Fungsi |
| --- | --- | --- | --- |
| `laravel/framework` | `v13.45.0` | MIT | Framework aplikasi web utama |
| `barryvdh/laravel-dompdf` | `v3.1.2` | MIT | Generator laporan belanja & rekap bulanan PDF |
| `league/flysystem-aws-s3-v3` | `3.35.3` | MIT | Adapter object storage S3-compatible (Neon) |
| `symfony/brevo-mailer` | `v7.4.22` | MIT | Transport email Brevo HTTPS API |
| `symfony/http-client` | `v7.4.25` | MIT | HTTP client untuk transport Brevo |
| `laravel/tinker` | `v3.2.0` | MIT | REPL interaktif Artisan |

### PHP / Composer (Pengembangan & Pengujian)

| Paket | Versi Terkunci | Lisensi | Fungsi |
| --- | --- | --- | --- |
| `phpunit/phpunit` | `12.5.47` | BSD-3-Clause | Test runner unit & feature |
| `laravel/pint` | `v1.32.3` | MIT | Formatter & linter gaya kode PHP |
| `fakerphp/faker` | `v1.24.1` | MIT | Generator data dummy untuk testing |
| `mockery/mockery` | `1.6.15` | BSD-3-Clause | Library mocking PHP |
| `nunomaduro/collision` | `v8.9.6` | MIT | Pelapor error CLI & test |
| `laravel/pail` | `v1.3.0` | MIT | Tail log lokal |
| `laravel/pao` | `v1.1.6` | MIT | Utilitas dev Laravel |

### Frontend / npm & Aset UI

| Paket / Aset | Versi Terkunci | Lisensi | Fungsi |
| --- | --- | --- | --- |
| `alpinejs` | `3.17.6` | MIT | Interaktivitas ringan (tema, idle timer, checkout COD, chatbot) |
| `sass` | `1.108.2` | MIT | Kompiler Dart Sass modern (`@use`) |
| `vite` | `8.4.1` | MIT | Bundler aset frontend |
| `laravel-vite-plugin` | `3.2.1` | MIT | Integrasi Vite dengan Blade |
| Lucide Icons (inline SVG) | - | ISC | Ikon antarmuka outline monokrom |
| Plus Jakarta Sans & IBM Plex Mono | - | OFL-1.1 | Tipografi UI dan kode/angka tabular |
| FrankenPHP (`dunglas/frankenphp`) | `1-php8.3-alpine` | MIT | Server aplikasi PHP + Caddy HTTP/2 |
