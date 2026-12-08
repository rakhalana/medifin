# System Architecture Document - medif.in

- **Nama Produk:** `medif.in` (tanpa subjudul) `[Keputusan Stakeholder]`
- **Status Dokumen:** v0.2 (Baseline Terkonfirmasi)
- **Tanggal:** 2026-12-07
- **Referensi Brief:** Bagian 3.2 (Client-Server & PHP), 4.2-4.3 (Antarmuka HW/SW), 7.1-7.5 (Keamanan, Reliabilitas, Ketersediaan, Perawatan, Portabilitas), serta Bagian II (Kualitas Source Code & Dokumentasi) pada halaman 26, 28-30 di [brief](file:///D:/playground/medif.in/brief)
- **Dokumen Terkait:** [prd.md](file:///D:/playground/medif.in/docs/prd.md), [design.md](file:///D:/playground/medif.in/docs/design.md)
- **Arsitektur Terpilih `[Keputusan Stakeholder]`:** *Modular Monolith* **Laravel 13 (PHP 8.3+)** + **Blade Templates** + **SCSS (Dart Sass via Vite 8)** + **Alpine.js 3** + **PostgreSQL 16/17 (Neon Serverless)**.

---

## 1. Infrastructure Architecture

Arsitektur memakai pola **client-server monolith modular** yang dioptimalkan untuk berjalan dalam **1 container Docker ringan** (cocok untuk batas RAM `512 MB` pada paket cloud *free tier*). Karena *filesystem* container bersifat sementara (*ephemeral*), seluruh state persisten dipindahkan keluar ke **Neon PostgreSQL** (data, sesi, cache, log) dan **S3-compatible Object Storage** (foto produk & arsip PDF).

```mermaid
flowchart TB
    Browser["Web Browser (Light/Dark, ID/EN)"] --> Edge["Cloud TLS / Reverse Proxy (HTTPS)"]
    Edge --> App["Docker Container: Laravel (PHP 8.3 + Blade + Vite Assets)"]
    App --> DBApp[("Neon PostgreSQL (Role: medifin_app)")]
    App --> DBAi[("Neon PostgreSQL (Role: medifin_ai_ro, Views Only)")]
    App --> Storage["Neon Object Storage (S3-Compatible)"]
    App --> PDF["DomPDF Renderer (In-Process)"]
    App --> MailAPI["Email HTTP API (Brevo v3 / Port 443)"]
    App --> LLM["Cloud LLM Free Tier (Groq / Gemini API)"]
    App --> Pay["SimulatedPrepaidAdapter (Internal)"]
```

### Komponen Infrastruktur Utama
- **Application Container (FrankenPHP atau Nginx + PHP-FPM 8.3):** Melayani HTML SSR Blade, aset statis hasil build Vite (CSS dari SCSS + Alpine.js minimal), endpoint JSON internal (chatbot, cart stepper, COD check, session heartbeat), serta render PDF `DomPDF`.
- **Managed Database (Neon Serverless PostgreSQL):** Menyimpan seluruh data relasional, tabel `sessions`, `cache`, `audit_logs`, dan `ai_chat_logs` dengan koneksi TLS (`sslmode=require`). Memiliki **2 role database terpisah**: `medifin_app` (CRUD aplikasi) dan `medifin_ai_ro` (`SELECT`-only pada *view* `v_ai_*`).
- **Object Storage (S3-Compatible):** Bucket/prefix publik untuk foto produk dan prefix privat untuk arsip `.pdf` laporan belanja (diakses lewat *stream* terotorisasi di Laravel, bukan URL terbuka).
- **Email Transport (HTTPS API, Port 443):** Menggunakan **Brevo Transactional API** agar **tidak terblokir** pembatasan port outbound SMTP (`25, 465, 587`) pada Render Free dan Railway Free.
- **LLM Inference (HTTPS API, Port 443):** Koneksi server-to-server ke **Groq API** (primer) atau **Google Gemini API** (alternatif/fallback) melalui abstraksi `LlmProviderInterface`.

---

## 2. Folder Structure

Struktur satu repositori Laravel modular dengan pemisahan tegas antara logika domain (`app/Modules`), lapisan presentasi (`resources/views`), dan arsitektur SCSS modular berbasis `@use` (Dart Sass modern tanpa `@import` *deprecated*).

```text
medif.in/
├── brief/                              # Sumber gambar brief LSP (hal. 24-30)
├── docs/                               # Dokumentasi PRD, Design, Architecture, generated docs
│   ├── prd.md
│   ├── design.md
│   ├── architecture.md
│   └── phpdoc/                         # Output auto-generated phpDocumentor (LSP II.8)
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/                   # Login (auto-redirect), RegisterBuyer, RegisterVendor
│   │   │   ├── Storefront/             # Catalog, ProductDetail, Cart, Checkout, Order, Account, Guestbook
│   │   │   ├── Vendor/                 # Dashboard, PendingStatus, Product, Order, Report, ShopProfile
│   │   │   ├── Admin/                  # 12 Master & Ops Controllers (Users, Vendors, Categories, Brands, Units, Products, Cities, Orders, PaymentMethods, Feedback, Settings, AuditLogs/Backup)
│   │   │   ├── Ai/                     # ChatbotController (JSON endpoint internal)
│   │   │   └── System/                 # LocaleController, HealthController, SessionHeartbeatController
│   │   ├── Middleware/                 # RoleMiddleware, EnsureVendorApproved, EnsureUserIsActiveMiddleware, IdleTimeoutMiddleware, SetLocaleMiddleware, SecurityHeadersMiddleware, RequestIdMiddleware
│   │   └── Console/Commands/           # SetupAiReadOnlyRoleCommand, CreateAdminCommand
│   ├── Modules/                        # Domain Services & Interfaces (Controller -> Service -> Model)
│   │   ├── Auth/
│   │   ├── Catalog/
│   │   ├── Cart/
│   │   ├── Checkout/                   # SplitOrderCheckoutService, CodEligibilityService, TaxCalculator
│   │   ├── Payment/                    # PaymentGatewayInterface, SimulatedPrepaidAdapter
│   │   ├── Report/                     # PdfReportService, OrderCheckoutMailService, MonthlySummaryService
│   │   ├── Backup/                     # DataExportBackupService (JSON/CSV/SQL)
│   │   ├── Settings/                   # StoreSettingsService (cached tax rate, idle timeout, AI toggle)
│   │   └── AiChatbot/
│   │       ├── Contracts/              # LlmProviderInterface
│   │       ├── Providers/              # GroqLlmAdapter, GeminiLlmAdapter
│   │       ├── SchemaPromptBuilder.php # Skema ringkas khusus role aktif (hemat token TPM)
│   │       ├── SqlSafetyValidator.php  # Whitelist SELECT/WITH, blokir DDL/DML/multi-statement/komentar
│   │       ├── ReadOnlySqlExecutor.php # Koneksi medifin_ai_ro + SET LOCAL tenant + timeout 3s + LIMIT 25
│   │       └── TextToSqlService.php    # Orkestrasi end-to-end + logging ke ai_chat_logs
│   ├── Mail/                           # OrderReportsMailable (1 email + N lampiran PDF)
│   ├── Models/                         # Eloquent models dengan PHPDoc lengkap
│   ├── Policies/                       # OrderPolicy, ProductPolicy (anti-IDOR)
│   ├── Rules/                          # UniqueIgnoreCase (validasi unik case-insensitive PostgreSQL)
│   ├── Support/                        # Money, Csv (anti-formula injection), DemoMode
│   └── Exceptions/                     # Domain exceptions (InsufficientStock, CodCityMismatch, UnsafeSql, dll.)
├── config/
│   ├── medifin.php                     # Default tax, idle timeout, demo mode, AI config
│   └── database.php                    # Koneksi 'pgsql' (app) & 'pgsql_ai_ro' (read-only)
├── database/
│   ├── migrations/                     # Tabel PostgreSQL, indeks, CHECK constraints, dan views v_ai_*
│   ├── seeders/                        # Provinces, Cities, Categories, Brands, Units, PaymentMethods, StoreSettings, 6 Demo Users, 3 Shops, 9-12 Sample Products (DrPro-012, DrPro-007, Travel-016)
│   └── factories/
├── lang/
│   ├── id/                             # Translasinya penuh Bahasa Indonesia
│   └── en/                             # Translasinya penuh English
├── resources/
│   ├── scss/
│   │   ├── abstracts/                  # _tokens.scss (light/dark CSS vars), _breakpoints.scss, _mixins.scss
│   │   ├── base/                       # _reset.scss, _typography.scss, _accessibility.scss
│   │   ├── layout/                     # _header.scss, _footer.scss, _sidebar.scss, _grid.scss
│   │   ├── components/                 # _button.scss, _form.scss, _card.scss, _badge.scss, _table.scss, _modal.scss, _toast.scss, _chatbot.scss
│   │   ├── pages/                      # _auth.scss, _catalog.scss, _cart.scss, _checkout.scss, _dashboard.scss
│   │   └── app.scss                    # Entry point Vite (@use semua partial)
│   ├── js/
│   │   ├── app.js                      # Inisialisasi Alpine.js + komponen ringan
│   │   └── modules/                    # theme.js, idleTimer.js, cart.js, chatbot.js
│   └── views/
│       ├── layouts/                    # storefront.blade.php, auth.blade.php, portal.blade.php
│       ├── components/ui/              # button, input, badge, modal, icon (Lucide SVG inline), alert
│       ├── components/chatbot/         # widget.blade.php
│       ├── storefront/                 # catalog, detail, cart, checkout, orders, account, guestbook
│       ├── auth/                       # login, register (tab Buyer & Vendor)
│       ├── vendor/                     # status, dashboard, products, orders, reports, profile
│       ├── admin/                      # dashboard + 12 folder master data
│       ├── pdf/                        # order-report.blade.php (A4 print-first)
│       ├── emails/                     # order-confirmation.blade.php (ID/EN)
│       └── errors/                     # 403, 404, 419, 500, 503 (fallback tanpa DB)
├── routes/
│   ├── web.php                         # Rute storefront, auth, chatbot internal, locale, health
│   ├── vendor.php                      # Rute /vendor/* (RoleMiddleware:vendor)
│   └── admin.php                       # Rute /admin/* (RoleMiddleware:admin)
├── tests/                              # Pest / PHPUnit (Unit, Feature, Security AI isolation)
├── Dockerfile                          # Multi-stage build (Node/Vite SCSS + PHP 8.3 FrankenPHP/FPM)
├── docker-compose.yml                  # Dev lokal (app, postgres:16, mailpit)
├── phpdoc.xml                          # Konfigurasi auto-generate dokumentasi (LSP II.8)
├── pint.json                           # Konfigurasi PSR-12 (Laravel Pint)
├── vite.config.js                      # Build SCSS + JS ke public/build
└── .env.example
```

---

## 3. Frontend/Backend Separation

Meskipun berada dalam satu repositori **Laravel Blade + SCSS (Modular Monolith)**, pemisahan tanggung jawab (*separation of concerns*) tetap ditegakkan secara ketat antar lapisan:

| Lapisan | Lokasi | Tanggung Jawab | Batasan |
| :--- | :--- | :--- | :--- |
| **Presentation (SSR View)** | `resources/views/` | Merender HTML semantik Blade, pesan lokal `__('...')`, komponen UI reusable. | **Dilarang** menjalankan query database atau logika pajak/COD langsung di file Blade. |
| **Styling (Design System)** | `resources/scss/` | Mengelola token Light/Dark (`:root`), layout responsif, komponen BEM via Dart Sass. | **Dilarang** memakai *inline hex* atau framework utilitas ganda (tanpa Tailwind). |
| **Client Interactivity** | `resources/js/` (Alpine.js) | Toggle tema (anti-FOUC), stepper qty, modal konfirmasi, hitung mundur *idle timeout*, interaksi widget AI Chatbot. | Tidak pernah menjadi sumber kebenaran harga, PPN, stok, atau role. |
| **HTTP Boundary** | `app/Http/` | Routing, middleware (auth, RBAC, idle timeout, locale, CSRF), validasi `FormRequest`. | Controller dibuat tipis (*thin controller*), mendelegasikan proses ke `app/Modules`. |
| **Domain / Business Logic** | `app/Modules/` | *Split order checkout*, validasi COD, hitung PPN `+11%`, generate PDF, kirim email, guardrail Text-to-SQL. | Dapat diuji langsung melalui unit/feature test tanpa dependensi UI. |
| **Data Persistence** | `app/Models/`, `database/` | Relasi Eloquent, transaksi ACID, constraint PostgreSQL, dan *read-only views* `v_ai_*`. | Semua query terparameterisasi; nominal uang dalam `BIGINT` IDR bulat. |

---

## 4. Data Flow

### 4.1 Model Data Relasional (ERD Inti PostgreSQL 16/17 - Neon)

```mermaid
erDiagram
    PROVINCES ||--o{ CITIES : contains
    CITIES ||--o{ USERS : lives_in
    CITIES ||--o{ SHOPS : located_in
    USERS ||--o| SHOPS : owns
    USERS ||--o| CARTS : has
    USERS ||--o{ CHECKOUT_GROUPS : creates
    USERS ||--o{ ORDERS : places
    USERS ||--o{ FEEDBACK_ENTRIES : submits
    SHOPS ||--o{ PRODUCTS : sells
    CATEGORIES ||--o{ PRODUCTS : classifies
    BRANDS ||--o{ PRODUCTS : labels
    UNITS ||--o{ PRODUCTS : measures
    CARTS ||--o{ CART_ITEMS : contains
    PRODUCTS ||--o{ CART_ITEMS : referenced_by
    CHECKOUT_GROUPS ||--|{ ORDERS : splits_into
    SHOPS ||--o{ ORDERS : fulfills
    ORDERS ||--|{ ORDER_ITEMS : contains
    PAYMENT_METHODS ||--o{ PAYMENTS : defines
    ORDERS ||--|| PAYMENTS : paid_by
    ORDERS ||--o| ORDER_REPORTS : generates

    USERS {
        bigint id PK
        string user_code UK
        string username UK
        string email UK
        string password
        date date_of_birth
        string gender
        text address
        bigint city_id FK
        string contact_no
        string paypal_id
        string role
        string preferred_locale
        boolean is_active
    }
    SHOPS {
        bigint id PK
        bigint owner_user_id FK
        string name
        string slug UK
        bigint city_id FK
        text address
        text description
        string bank_name
        string bank_account_no
        string status
        text rejection_reason
        timestamp approved_at
    }
    PRODUCTS {
        bigint id PK
        bigint shop_id FK
        bigint category_id FK
        bigint brand_id FK
        bigint unit_id FK
        string product_code UK
        string name
        text description
        bigint unit_price
        int stock
        string image_path
        boolean is_active
    }
    CHECKOUT_GROUPS {
        bigint id PK
        string group_code UK
        bigint user_id FK
        string idempotency_key UK
        bigint total_subtotal
        bigint total_tax
        bigint total_grand
    }
    ORDERS {
        bigint id PK
        bigint checkout_group_id FK
        string order_number UK
        bigint user_id FK
        bigint shop_id FK
        string payment_type
        string status
        decimal tax_rate_percent
        bigint subtotal_amount
        bigint tax_amount
        bigint grand_total
        string snapshot_name
        text snapshot_address
        bigint snapshot_city_id
        string snapshot_city_name
        string snapshot_phone
        string snapshot_shop_name
        string snapshot_shop_city
        string courier_name
        string tracking_number
        timestamp shipped_at
        timestamp delivered_at
        timestamp cancelled_at
        text cancel_reason
    }
    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        string snapshot_product_code
        string snapshot_product_name
        string snapshot_brand_name
        string snapshot_unit_name
        bigint snapshot_unit_price
        int quantity
        bigint line_total
    }
    ORDER_REPORTS {
        bigint id PK
        bigint order_id FK
        string pdf_disk
        string pdf_path
        char report_month
        string email_status
        int email_attempts
        text last_error
        timestamp sent_at
    }
```

**Tabel Pendukung Lainnya:**
- `categories (id, name, slug UK, description, is_active)`
- `brands (id, name, slug UK, country, is_active)`
- `units (id, name, symbol UK, is_active)`
- `payment_methods (id, code UK, type [prepaid_card|prepaid_paypal|postpaid_cod], name, bank_name, is_active)`
- `payments (id, order_id FK, payment_method_id FK, provider, status, bank_name, paypal_id, card_last4, reference_code, paid_at)`
- `feedback_entries (id, user_id FK nullable, type [guestbook|feedback], author_name, author_email, rating nullable, message, created_at)`
- `store_settings (key PK, value, type, updated_by FK, updated_at)`
- `audit_logs (id, actor_user_id FK nullable, action, entity_type, entity_id, old_values jsonb, new_values jsonb, ip_address, request_id, created_at)`
- `ai_chat_logs (id, user_id FK nullable, role_scope, question, provider, model, generated_sql, status [ok|blocked|timeout|llm_error], row_count, duration_ms, ip_address, created_at)`

**Catatan PostgreSQL (Neon):**
- Nominal rupiah menggunakan `BIGINT` dengan constraint `CHECK (unit_price >= 0)` (PostgreSQL tidak memakai `UNSIGNED`).
- `unit_price` menyimpan **harga sebelum pajak**; pembulatan PPN ke rupiah bulat (`round(subtotal * tax_rate_percent / 100)`).
- Indeks utama: `products(shop_id, is_active)`, `products(category_id, is_active)`, `products(brand_id)`, `orders(user_id, created_at DESC)`, `orders(shop_id, status, created_at DESC)`, `order_reports(report_month)`, `audit_logs(created_at DESC)`, `ai_chat_logs(created_at DESC)`.
- **PostgreSQL Read-Only Views (`v_ai_*`)** dibuat via migration khusus untuk AI Chatbot (kolom sensitif tidak pernah diproyeksikan).

### 4.2 Alur Data Split Checkout, PDF & Email API

```mermaid
sequenceDiagram
    actor Buyer
    participant Web as Laravel Controller
    participant Svc as SplitOrderCheckoutService
    participant DB as Neon PostgreSQL
    participant PDF as DomPDF + Storage
    participant Mail as Brevo HTTP API

    Buyer->>Web: POST /checkout (metode bayar per vendor + idempotency_key)
    Web->>Svc: execute(buyer, payload)
    Svc->>DB: BEGIN TRANSACTION
    Svc->>DB: SELECT products FOR UPDATE (urutkan by id cegah deadlock)
    Svc->>Svc: Cek stok, validasi COD per shop.city_id, hitung DPP + PPN 11%
    alt Stok kurang / COD beda kota / Simulasi Prepaid gagal
        Svc->>DB: ROLLBACK
        Svc-->>Web: Error validasi (422) / konflik stok (409)
    else Semua vendor valid
        Svc->>DB: INSERT checkout_groups, N orders, order_items, payments
        Svc->>DB: UPDATE products.stock, DELETE cart_items terpilih
        Svc->>DB: COMMIT
        loop Setiap Order Vendor
            Svc->>PDF: Render A4 order-report.blade.php -> simpan private bucket
            Svc->>DB: INSERT order_reports (status: pending)
        end
        Svc->>Mail: POST /v3/smtp/email (1 email + N lampiran PDF base64)
        alt HTTP 201 OK
            Svc->>DB: UPDATE order_reports SET email_status = sent
        else API gagal / timeout
            Svc->>DB: UPDATE order_reports SET email_status = failed
        end
        Svc-->>Web: Redirect ke halaman konfirmasi checkout + tombol unduh PDF
    end
```

### 4.3 Alur Data AI Chatbot Text-to-SQL (Multi-Layer Guardrail)

```mermaid
sequenceDiagram
    actor User as Visitor / Buyer / Vendor / Admin
    participant UI as Chatbot Widget (Alpine.js)
    participant Ctrl as ChatbotController
    participant LLM as Groq / Gemini API
    participant Val as SqlSafetyValidator
    participant DB as Neon (Role: medifin_ai_ro)

    User->>UI: Kirim pertanyaan (maks. 300 karakter)
    UI->>Ctrl: POST /ai/chat (CSRF + Rate Limit)
    Ctrl->>Ctrl: Tentukan role_scope + ambil skema view v_ai_* ringkas
    Ctrl->>LLM: Prompt sistem ketat + skema role + pertanyaan (zero PII)
    LLM-->>Ctrl: JSON { sql, cannot_answer_reason }
    alt Di luar cakupan
        Ctrl-->>UI: Pesan penolakan sopan (teks ringkas)
    else Ada SQL
        Ctrl->>Val: Validasi 1 query SELECT/WITH, blokir DDL/DML/pg_catalog
        alt SQL tidak aman
            Ctrl->>DB: Log status = blocked (koneksi app)
            Ctrl-->>UI: Pesan akses ditolak
        else SQL lolos validasi
            Ctrl->>DB: BEGIN READ ONLY
            Ctrl->>DB: SET LOCAL statement_timeout = '3000ms'
            Ctrl->>DB: SET LOCAL app.current_user_id / app.current_shop_id
            Ctrl->>DB: SELECT * FROM (subquery_sql) AS t LIMIT 25
            DB-->>Ctrl: Hasil baris terisolasi (tanpa PII)
            Ctrl->>DB: COMMIT
            Ctrl->>LLM: Ringkas hasil menjadi teks padat (ID/EN)
            LLM-->>Ctrl: Jawaban teks ringkas
            Ctrl-->>UI: 200 OK { reply, scope_label }
        end
    end
```

---

## 5. API Architecture

Aplikasi berbasis **Laravel Web SSR (Blade)** untuk navigasi halaman utama, dipadukan dengan **endpoint JSON internal** (sesi cookie + CSRF yang sama, tanpa perlu CORS atau token terpisah) untuk interaksi dinamis yang butuh umpan balik cepat.

### 5.1 Kelompok Rute SSR Utama
- **Publik / Storefront (`web.php`):** `/`, `/products/{product:product_code}`, `/guestbook`, `/locale/{lang}`, `/health`.
- **Auth (`web.php`):** `GET/POST /login` (redirect otomatis sesuai role), `POST /logout`, `GET /register` (tab Buyer & Vendor), `POST /register/buyer`, `POST /register/vendor`.
- **Buyer (`auth`, `role:buyer`):** `/cart`, `/checkout`, `/checkout/success/{group_code}`, `/orders`, `/orders/{order}`, `POST /orders/{order}/cancel`, `GET /orders/{order}/report.pdf`, `POST /orders/{order}/report/resend`, `/account`, `/feedback`.
- **Vendor (`auth`, `role:vendor`, `vendor.php`):** `/vendor/status`, serta (khusus `EnsureVendorApproved`): `/vendor/dashboard`, `/vendor/products` (resource), `/vendor/orders`, `PATCH /vendor/orders/{order}/status`, `/vendor/reports`, `/vendor/profile`.
- **Admin (`auth`, `role:admin`, `admin.php`):** `/admin/dashboard`, `/admin/reports/monthly`, `/admin/backups`, `/admin/audit-logs`, `/admin/ai-logs`, `/admin/settings`, serta CRUD resource untuk `users`, `vendors` (+ `approve`/`reject`/`suspend`), `categories`, `brands`, `units`, `products`, `provinces`, `cities`, `orders` (+ status update), `payment-methods`, `feedback`.

### 5.2 Endpoint JSON Internal

Format respons seragam: `{ "success": true|false, "data": ..., "error": { "code", "message" }, "request_id": "req_..." }`.

| Method & Path | Akses | Deskripsi |
| :--- | :--- | :--- |
| `POST /internal/cart/items` | `buyer` | Tambah item ke keranjang & kembalikan badge count baru |
| `PATCH /internal/cart/items/{item}` | `buyer` | Ubah qty item & kembalikan subtotal + DPP + PPN `11%` + total |
| `DELETE /internal/cart/items/{item}` | `buyer` | Hapus item & hitung ulang ringkasan |
| `POST /internal/checkout/cod-check` | `buyer` | Cek ulang kelayakan COD per vendor saat `shipping_city_id` diubah |
| `POST /internal/session/heartbeat` | `auth` | Perpanjang sesi aktif saat pengguna klik `Perpanjang Sesi` |
| `POST /internal/ai/chat` | Semua (rate-limited) | Kirim pertanyaan ke AI Chatbot Text-to-SQL sesuai role aktif |
| `GET /health` | Publik | Cek status container + ping ringan koneksi Neon PostgreSQL |

---

## 6. State Management

Karena arsitektur memakai **Laravel Blade SSR + Alpine.js ringan**, mayoritas state tetap berada di server (*Single Source of Truth*) sehingga jauh lebih sederhana dan minim *stale bug*:

| Jenis State | Solusi | Data yang Dikelola |
| :--- | :--- | :--- |
| **Domain & Transaksi** | **Neon PostgreSQL (via Eloquent)** | Produk, stok, keranjang (`carts`/`cart_items`), order, status toko, master data, pengaturan pajak & idle timeout. |
| **Sesi, Auth & Bahasa** | **Laravel Session (driver `database`)** | User terautentikasi, `last_activity_at`, *flash notifications*, `locale` (`id`/`en`), *intended URL* setelah login. |
| **Filter Katalog & Tabel** | **URL Query String** | `?q=`, `?category=`, `?brand=`, `?city=`, `?sort=`, `?page=` (mudah dibagikan & aman saat ganti bahasa). |
| **Preferensi Tema** | **`localStorage` (`medifin_theme`)** | Hanya string `'light'` atau `'dark'`; tidak pernah menyimpan data rahasia/user. |
| **UI Ephemeral** | **Alpine.js (`x-data`)** | Status buka/tutup drawer mobile, modal konfirmasi, hitung mundur *idle timeout*, riwayat sementara panel AI Chatbot per sesi browser (`sessionStorage` opsional). |

---

## 7. Authentication

Menggunakan **Laravel Session Guard (`web`)** bawaan dengan penyimpanan sesi di tabel PostgreSQL `sessions` (wajib karena *filesystem* container Render/Railway bersifat *ephemeral*).

1. **1 Pintu Login & Redirect Otomatis:**
   - `LoginController` menerima `user_id` (cocokkan ke `username` **atau** `email` secara *case-insensitive*).
   - Validasi `is_active = true`, verifikasi hash `Argon2id`/`bcrypt`, panggil `$request->session()->regenerate()`.
   - Redirect sesuai role: `admin` -> `/admin/dashboard`; `vendor` -> `/vendor/dashboard` (atau `/vendor/status` jika `shop.status !== 'approved'`); `buyer` -> `redirect()->intended('/')`.
2. **Keamanan Cookie (Ref: Brief Hal. 28):**
   - Cookie hanya berisi ID sesi terenkripsi (`APP_KEY`), **nol** password atau data sensitif.
   - Flag: `HttpOnly = true`, `Secure = true` (saat HTTPS/produksi), `SameSite = lax`.
3. **Proteksi CSRF:**
   - Seluruh form Blade menyertakan `@csrf`; seluruh `fetch()` ke `/internal/*` menyertakan header `X-CSRF-TOKEN`.
4. **Idle Auto-Logout Dinamis:**
   - Durasi baca dari `StoreSettingsService::getIdleMinutes()` (default `30`, dapat diubah Admin `1-240` menit).
   - `IdleTimeoutMiddleware` (server-side otoritatif) memeriksa selisih `now() - session('last_activity_at')`. Bila melewati batas, sesi diinvalidasi dan token CSRF diregenerasi; permintaan web diarahkan ke `/login` dengan pesan lokal, sedangkan `/internal/*` mengembalikan `401 SESSION_IDLE_EXPIRED`.
   - `idleTimer.js` (klien UX) menampilkan modal peringatan + hitung mundur sebelum habis waktu, dengan tombol `Perpanjang Sesi` (`POST /internal/session/heartbeat`).
5. **RBAC & Anti-IDOR:**
   - `RoleMiddleware` membatasi akses grup rute `buyer`, `vendor`, `admin`.
   - `EnsureVendorApproved` memblokir CRUD produk/order untuk vendor berstatus `pending`/`rejected`/`suspended`.
   - Laravel `Policy` (`OrderPolicy`, `ProductPolicy`) memverifikasi kepemilikan `user_id` / `shop_id` pada setiap detail, update, batal, dan unduhan PDF.

---

## 8. External Services

Seluruh layanan pihak ketiga dibungkus **Interface / Driver Laravel** agar mudah diganti via `.env` tanpa mengubah kode domain.

| Layanan | Abstraksi | Dev Lokal | Cloud Free Tier (Rekomendasi) | Catatan Penting / Limit Free Tier |
| :--- | :--- | :--- | :--- | :--- |
| **Database** | Laravel `pgsql` + `pgsql_ai_ro` | PostgreSQL 16 (Docker) atau Neon dev branch | **Neon Serverless PostgreSQL** | TLS wajib (`sslmode=require`). Gunakan URL *direct* (non-pooler) untuk `migrate`, dan *pooler* untuk runtime web. |
| **Email Transport** | Laravel `Mailable` + Symfony Mailer | **Mailpit** (`smtp:1025`, Web UI `8025`) | **Brevo Transactional HTTP API** (`port 443`) | **Gratis 300 email/hari**, mendukung lampiran PDF, **tidak wajib punya custom domain** (cukup verifikasi 1 *single sender email*). Lolos blokir port SMTP Render/Railway. Alternatif: **Resend API** (100/hari, wajib verifikasi custom domain). |
| **Object Storage** | Laravel `Storage` (Flysystem S3) | Disk `public` & `local` | **Neon Object Storage** (S3-compatible, terpadu dengan DB) | **Gratis 5 GB per project tanpa kartu kredit**, *branch-aware* (*copy-on-write* bersama branch DB). Alternatif S3 lain: Supabase Storage / Cloudflare R2. |
| **Cloud LLM (AI Chatbot)** | `LlmProviderInterface` | Opsional key dev / `MockLlmAdapter` saat test | **Groq API** (primer) & **Google Gemini API** (fallback) | **Groq:** tanpa kartu, inferensi sangat cepat, ~`30 RPM`, ~`1.000 RPD` (flagship) / lebih tinggi (8B), jaga prompt ringkas karena `TPM` (~`8.000 TPM`). **Gemini:** tanpa kartu, `5-20 RPM` (Flash/Flash-Lite), **jangan kirim PII** karena tier gratis dapat dipakai melatih produk. |
| **Payment (Prepaid)** | `PaymentGatewayInterface` | `SimulatedPrepaidAdapter` | `SimulatedPrepaidAdapter` | Sesuai keputusan stakeholder: simulasi internal kartu/PayPal (opsi sukses/gagal). Siap ditambah adapter Midtrans/Xendit di masa depan. |
| **PDF Renderer** | `PdfReportService` | `barryvdh/laravel-dompdf` (MIT) | Sama (`DomPDF` in-process) | Tidak butuh layanan eksternal atau headless Chromium (hemat RAM 512 MB). |

---

## 9. Deployment Architecture

### 9.1 Perbandingan Hosting *Free Tier* untuk Laravel Docker (Terverifikasi)

> **Catatan soal Cloudflare Workers:** Cloudflare Workers V8 biasa **tidak** menjalankan runtime PHP Laravel secara native. Untuk menjalankan container Laravel di Cloudflare diperlukan **Cloudflare Containers** yang masuk paket **Workers Paid**. Oleh karena itu, compute container ditempatkan pada **Render** (terpilih), sementara **Neon** menangani database **dan** Object Storage (5 GB gratis tanpa kartu).

| Kriteria | **Render (Free Tier)** - *Rekomendasi Utama* | **Railway (Trial -> Free Plan)** - *Alternatif* |
| :--- | :--- | :--- |
| **Biaya & Kartu** | `$0/bulan` permanen, tanpa kartu kredit. | Trial 30 hari: kredit `$5` satu kali. Setelah itu **Free Plan `$1/bulan` kredit** (tidak *roll over*), tanpa kartu kredit. |
| **Kuota / Kapasitas** | **750 jam/bulan** instance gratis, `512 MB RAM`, `<1 vCPU`, bandwidth `5 GB/bulan`. | Free Plan: `1 vCPU`, `0.5 GB RAM` (Trial: `2 vCPU`, `1 GB RAM`). Maks. `1 project / 3 services`. |
| **Perilaku Idle (*Sleep*)** | *Spin down* setelah **15 menit** tanpa *inbound* HTTP (*cold start* sekitar **~60 detik**). Tidak memakan kuota jam saat tidur. | Tidur setelah **5-10 menit** tanpa *outbound traffic*, bangun saat request masuk. |
| **Filesystem / Storage** | *Ephemeral* (file lokal hilang saat restart/deploy). | *Ephemeral* (1 GB) + dukungan `1 volume (0.5 GB)` & `1 bucket (10 GB)` dalam batas kredit. |
| **Outbound SMTP (`25/465/587`)** | **Diblokir** -> wajib HTTPS Email API (`443`). | **Diblokir** (Free/Trial/Hobby) -> wajib HTTPS Email API (`443`). |
| **Kelebihan untuk `medif.in`** | Kuota `750 jam/bln` sangat prediktif untuk jangka panjang tanpa risiko kredit `$1` habis di tengah bulan. | DX Docker sangat mulus; cocok untuk demo intensif 30 hari pertama (`$5` trial) & punya bucket bawaan jika belum ada kartu untuk R2. |

### 9.2 Profil Deployment

**Profil A: Pengembangan & Demo Offline LSP (Lokal)**
- `docker-compose.yml` menjalankan 3 container: `app` (PHP 8.3 + Laravel + Vite), `db` (PostgreSQL 16 + *auto-seeder* 6 akun demo & sampel produk), dan `mailpit` (SMTP `1025`, Web UI `http://localhost:8025` untuk memeriksa email PDF tanpa internet).

**Profil B: Cloud Production / Demo Free Tier (Render + Neon DB & Object Storage + Brevo) - *Terpilih***
- **Sepenuhnya lepas dari Docker lokal:** `docker-compose.yml` hanya dipakai saat development/demo offline lokal. Saat deploy ke **Render**, platform hanya mem-build `Dockerfile` (stage `production`, *stateless*) yang terhubung langsung ke layanan cloud eksternal via *Environment Variables* (`$PORT` dinamis, `LOG_CHANNEL=stderr`, tanpa container Postgres/Mailpit lokal).
- **Single-container Dockerfile (multi-stage):**
  1. Stage `assets` (`node:22-alpine`): menjalankan `npm ci && npm run build` (kompilasi SCSS + Alpine.js ke `public/build`).
  2. Stage `app` (`dunglas/frankenphp:php8.3-alpine` atau `php:8.3-fpm-alpine` + Nginx): ekstensi `pdo_pgsql`, `gd`/`imagick`, `zip`, `intl`, `opcache`, `mbstring`; menyalin vendor Composer (`--no-dev --optimize-autoloader`) dan `public/build`.
- **Mode Queue Hemat RAM:** Jalankan pengiriman email PDF dengan `QUEUE_CONNECTION=sync` atau `dispatch(...)->afterResponse()` agar **tidak perlu** menyalakan container worker kedua yang menghabiskan jam/RAM free tier.
- **Tips Demo Asesmen:** Buka URL Render `1-2 menit` sebelum sesi presentasi untuk membangunkan container dari *cold start*.
- **Catatan Database Render:** Jangan gunakan Render Free Postgres (kedaluwarsa `30 hari`); gunakan **Neon PostgreSQL**.

**Profil C: Produksi Penuh `24 x 7` (Referensi Brief Hal. 29)**
- Tingkatkan ke instance compute *always-on* (>= 2 replika di belakang Load Balancer), Managed PostgreSQL dengan replikasi *primary-standby* + *automatic failover*, Redis/DB queue worker terpisah dengan Supervisor, backup terenkripsi harian, serta halaman statis fallback `503`.

---

## 10. Tech Stack

Seluruh pustaka aktif dipelihara, berlisensi open-source sah, dan bebas komponen *obsolete* (memenuhi rubrik LSP Bagian II poin 5 & 6).

| Lapisan | Teknologi | Lisensi | Alasan Pemilihan |
| :--- | :--- | :--- | :--- |
| **Backend Language** | **PHP 8.3+** | PHP License | Memenuhi syarat brief hal. 26 & 28, modern, *typed properties*, performa baik. |
| **Framework** | **Laravel 13** | MIT | Ekosistem lengkap: Blade, Eloquent ORM, Mail, Session, Localization, Policy, Validation, Migration, Seeder. |
| **Frontend View** | **Blade Templates + Alpine.js 3** | MIT | SSR cepat, ramah SEO, nol overhead SPA/CORS, interaktivitas ringan (`~22 KB` gzip). |
| **Styling** | **SCSS (Dart Sass via Vite 8)** | MIT | Sesuai permintaan stakeholder; modular (`@use`), CSS Custom Properties untuk Light/Dark mode instan. |
| **Ikon** | **Lucide Icons** (SVG inline Blade) | ISC | Satu set ikon konsisten, ringan, `currentColor` adaptif untuk dua tema. |
| **Database** | **PostgreSQL 16/17 (Neon)** | PostgreSQL License | Transaksi ACID, mendukung `READ ONLY` role, `statement_timeout`, `SET LOCAL` untuk isolasi AI Text-to-SQL. |
| **Object Storage** | **Flysystem S3** (`league/flysystem-aws-s3-v3`) | MIT | Kompatibel penuh dengan Neon Object Storage (terpilih), Supabase Storage, Cloudflare R2, MinIO, AWS S3. |
| **PDF Generator** | **barryvdh/laravel-dompdf** | MIT | Render HTML/CSS A4 ke `.pdf` ringan dalam container `512 MB RAM`. |
| **Email Transport** | **Laravel Mail + Symfony Brevo Mailer** (atau HTTP Client) | MIT | Kirim email lampiran PDF via HTTPS port `443` (anti blokir SMTP) + Mailpit di lokal. |
| **AI Chatbot Client** | **Laravel HTTP Client (Guzzle)** -> Groq / Gemini API | MIT | Nol ketergantungan SDK berat; mudah swap provider lewat `LlmProviderInterface`. |
| **Testing** | **Pest / PHPUnit** | MIT / BSD-3 | Uji otomatis split checkout, COD per vendor, pajak `+11%`, pembatalan, PDF, dan isolasi tenant AI. |
| **Lint & Format** | **Laravel Pint (PSR-12)** + **Dart Sass (`npm run build`)** | MIT | Memenuhi syarat *coding guidelines* LSP Bagian II poin 4. |
| **Auto-Docs** | **phpDocumentor** | MIT | Memenuhi syarat dokumentasi modul otomatis LSP Bagian II poin 7 & 8. |

### Ringkasan Keputusan Arsitektur (ADR)
- **ADR-001 (Blade + SCSS vs SPA Terpisah):** Memilih monolith **Laravel Blade + SCSS + Alpine.js** untuk memangkas kompleksitas 2 deploy, menghilangkan isu CORS, mempercepat delivery MVP (termasuk multi-vendor + 12 modul master + AI Chatbot), dan tetap hemat RAM di *free tier*.
- **ADR-002 (PostgreSQL Neon vs MySQL):** Brief hal. 28 mengizinkan *"MySQL, dll."* PostgreSQL dipilih karena dukungan *serverless free tier* Neon dan fitur keamanan kuat (`READ ONLY` role + `SET LOCAL` + `views`) untuk Text-to-SQL.
- **ADR-003 (Render/Railway Docker vs Cloudflare Workers):** Memilih Docker container standar agar runtime PHP + `pdo_pgsql` + `DomPDF` berjalan penuh tanpa eksperimen WASM atau paket berbayar Cloudflare Containers.
- **ADR-004 (HTTP Email API vs SMTP Direct):** Memilih **Brevo HTTP API** (port `443`) karena Render Free dan Railway Free memblokir port outbound SMTP (`25, 465, 587`).

---

## 11. Environment & Config Management

- `.env` **wajib** masuk `.gitignore` dan tidak pernah di-commit; `.env.example` berisi seluruh kunci terdokumentasi dengan nilai dummy aman.
- Kode aplikasi **wajib** membaca konfigurasi via `config('medifin.*')` (bukan `env()` langsung di luar `config/`), agar `php artisan config:cache` bekerja aman di produksi.
- Nilai bisnis yang sering diubah (**tarif PPN**, **durasi *idle auto-logout***, **toggle AI Chatbot**) disimpan di tabel `store_settings` (di-cache) dengan nilai `.env` sebagai fallback awal.

### Kunci `.env` Utama
- **App:** `APP_NAME=medif.in`, `APP_ENV`, `APP_DEBUG` (`false` di cloud), `APP_KEY`, `APP_URL`, `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=en`, `APP_DEMO_MODE=true|false`
- **Database (App & AI Read-Only):** `DB_CONNECTION=pgsql`, `DB_URL` (Neon pooled), `DB_DIRECT_URL` (Neon direct untuk migrate), `DB_SSLMODE=require`, `AI_DB_USERNAME=medifin_ai_ro`, `AI_DB_PASSWORD`, `AI_DB_HOST`, `AI_DB_PORT`, `AI_DB_DATABASE`
- **Session & Queue:** `SESSION_DRIVER=database`, `SESSION_LIFETIME=240`, `SESSION_SECURE_COOKIE=true`, `SESSION_IDLE_MINUTES_DEFAULT=30`, `SESSION_IDLE_WARNING_MINUTES_DEFAULT=2`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`
- **Storage:** `FILESYSTEM_DISK=local|s3`, `FILESYSTEM_PUBLIC_DISK=public|s3`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION=us-east-2` (sesuai region Neon Object Storage), `AWS_BUCKET`, `AWS_ENDPOINT` (Neon Object Storage S3 endpoint), `AWS_URL`, `AWS_USE_PATH_STYLE_ENDPOINT=false|true`
- **Mail:** `MAIL_MAILER=smtp|brevo|resend|log`, `BREVO_API_KEY`, `RESEND_API_KEY`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME="medif.in"`
- **Bisnis & Payment:** `PAYMENT_DRIVER=simulated`, `TAX_RATE_PERCENT_DEFAULT=11`
- **AI Chatbot:** `AI_CHATBOT_ENABLED=true`, `AI_LLM_PROVIDER=groq|gemini`, `AI_LLM_FALLBACK_PROVIDER=gemini`, `GROQ_API_KEY`, `GROQ_MODEL`, `GEMINI_API_KEY`, `GEMINI_MODEL`, `AI_SQL_TIMEOUT_MS=3000`, `AI_SQL_MAX_ROWS=25`
- **Demo Seeder:** `DEMO_DEFAULT_PASSWORD` (hanya dipakai saat `db:seed` di lingkungan non-produksi)

---

## 12. Error Handling & Logging Strategy

### Penanganan Error (*Error Handling*)
- **Mode SSR vs JSON Internal:** Request web menampilkan halaman error Blade ramah (`403`, `404`, `419`, `500`, `503`) yang tetap mendukung Light/Dark & ID/EN; request ke `/internal/*` selalu mengembalikan amplop JSON terstruktur + `request_id`.
- **Tanpa Kebocoran Stack Trace:** Saat `APP_DEBUG=false`, error `500` hanya menampilkan pesan generik + `request_id`.
- **Domain Exceptions:** `InsufficientStockException`, `CodCityMismatchException`, `OrderAlreadyShippedException`, `MasterDataInUseException`, `PaymentSimulationFailedException`, `VendorNotApprovedException`, `UnsafeSqlException`, `LlmQuotaExceededException`.
- **Degradasi Terkendali (*Graceful Degradation*):**
  - **Email API gagal:** Pesanan & PDF tetap tersimpan; `order_reports.email_status = 'failed'`; tombol `Unduh PDF` & `Kirim Ulang Email` tersedia.
  - **LLM API down / kuota `429`:** Mencoba provider fallback (jika aktif); bila tetap gagal, chatbot menampilkan pesan ramah tanpa mengganggu halaman belanja/admin.
  - **Neon DB down / timeout:** Mengembalikan `503 Service Unavailable` dengan view `errors/503.blade.php` yang **tidak** memanggil query DB atau `StoreSettingsService`.

### Strategi Logging
- **Saluran Cloud (*12-Factor*):** `LOG_CHANNEL=stderr` dalam format JSON terstruktur agar terbaca langsung oleh log viewer Render/Railway (karena disk lokal *ephemeral*). Di lokal memakai `daily` (retensi 14-30 hari).
- **Field Wajib:** `timestamp`, `level`, `request_id`, `user_id`, `role`, `method`, `path`, `status_code`, `duration_ms`, `message`.
- **Audit Log DB (`audit_logs`):** Mencatat login gagal, registrasi buyer/vendor, approval/reject/suspend vendor, checkout, pembatalan, update pengiriman, ubah tarif PPN / timeout idle, hapus feedback, dan ekspor backup.
- **AI Chat Log DB (`ai_chat_logs`):** Mencatat setiap pertanyaan, `role_scope`, provider LLM, SQL hasil generate, status (`ok`/`blocked`/`timeout`/`llm_error`), `row_count`, dan `duration_ms`.
- **Redaksi PII/Rahasia:** `password`, `password_confirmation`, `api_key`, `token`, cookie, dan input kartu dummy **tidak pernah** ditulis ke log.

---

## 13. Security Considerations

Disusun mengikuti syarat brief Section 7.1 (hal. 28) dan prinsip *OWASP ASVS / OWASP Top 10*:

| Area / Ancaman | Kontrol Teknis |
| :--- | :--- |
| **Enkripsi In-Transit (Brief 7.1.1 & 7.1.5)** | Wajib HTTPS (TLS 1.2/1.3), `URL::forceScheme('https')` di cloud, header `Strict-Transport-Security` (HSTS), koneksi Neon `sslmode=require`. |
| **Idle Auto-Logout (Brief 7.1.2)** | `IdleTimeoutMiddleware` server-side otoritatif (durasi dapat diatur Admin, default `30 menit`) + modal peringatan klien. |
| **Keamanan Cookie (Brief 7.1.3)** | Nol password/rahasia di cookie. Session ID terenkripsi dengan `HttpOnly`, `Secure`, `SameSite=Lax`. |
| **RBAC & Proteksi Panel (Brief 7.1.4)** | Middleware `auth` + `role:admin` / `role:vendor` + `vendor.approved` + Policy kepemilikan. |
| **Password & Kredensial** | Hash `Argon2id` (atau `bcrypt` cost `>= 12`). Kredensial demo hanya aktif lewat seeder non-produksi dan dapat diganti langsung. |
| **SQL Injection (Aplikasi)** | 100% Eloquent ORM / PDO *prepared statements* berparameter. |
| **Keamanan AI Text-to-SQL (6 Lapis)** | (1) Role DB `medifin_ai_ro` **hanya `SELECT`** pada view `v_ai_*`; (2) `SqlSafetyValidator` izinkan hanya 1 query `SELECT`/`WITH`, blokir `;`, `--`, `/*`, `\`, `E'...'`, `$tag$`, DDL/DML, `pg_*`, `information_schema`, serta comma-join implisit; (3) `BEGIN READ ONLY`; (4) `SET LOCAL statement_timeout = '3000ms'`; (5) Paksa pembungkus `LIMIT 25`; (6) Isolasi tenant via `SET LOCAL app.current_role`, `app.current_user_id`, dan `app.current_shop_id` di dalam definisi view sehingga *prompt injection* tidak bisa menembus data vendor/buyer/admin lain. |
| **Privasi Data ke Cloud LLM** | Kolom `password`, `email`, `contact_no`, `address`, `paypal_id`, dan `remember_token` **tidak ada** pada view `v_ai_*` sehingga tidak pernah terkirim ke Groq/Gemini (krusial untuk tier gratis). |
| **XSS & Header Keamanan** | Auto-escaping Blade `{{ }}` (larangan `{!! !!}` untuk input user/output LLM; render tabel teks AI lewat parser/escaping aman). Header `Content-Security-Policy`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`. |
| **CSRF** | Token `@csrf` Laravel pada seluruh form mutasi & `X-CSRF-TOKEN` pada endpoint `/internal/*`. |
| **IDOR / BOLA** | Policy memeriksa `order.user_id` (buyer) atau `order.shop_id` (vendor) pada detail, batal, update kirim, dan unduhan PDF dari bucket privat. |
| **Manipulasi Harga, PPN & COD** | `unit_price`, tarif PPN (`store_settings`), subtotal, grand total, dan cek `shipping_city_id === shop.city_id` selalu dihitung ulang di server dari database. |
| **Race Condition Stok** | Transaksi PostgreSQL ACID + `SELECT ... FOR UPDATE` (terurut by `product.id` untuk mencegah *deadlock*) + constraint `CHECK (stock >= 0)`. |
| **Rate Limiting** | Login (`5/menit`), Registrasi (`5/menit`), Guestbook (`5/jam`), Resend PDF (`3/10 menit/order`), AI Chatbot (`Visitor 10/jam`, `Buyer 20/jam`, `Vendor/Admin 40/jam`). |
| **Upload Foto Produk** | Validasi MIME aktual (`finfo`), maks `2 MB`, hanya `jpg/png/webp`, nama acak UUID, simpan ke object storage tanpa hak eksekusi skrip. |
| **Audit Dependensi** | Jalankan `composer audit` dan `npm audit` secara rutin sebelum rilis/demo. |
