# Product Requirements Document (PRD) - medif.in

- **Nama Produk:** `medif.in` (tanpa subjudul pada tampilan antarmuka & kop dokumen) `[Keputusan Stakeholder]`
- **Status Dokumen:** v0.2 (Baseline Terkonfirmasi)
- **Tanggal:** 2026-12-07
- **Sumber Brief:** Formulir `FR.AI.01b` Skema Sertifikasi `SS.LSPUPNVJT.FIK.01.1 (Junior Web Programmer)`, halaman 24-30 di [brief](file:///D:/playground/medif.in/brief)
- **Dokumen Terkait:** [design.md](file:///D:/playground/medif.in/docs/design.md), [architecture.md](file:///D:/playground/medif.in/docs/architecture.md)
- **Konvensi Label:**
  - `[Fakta Brief]`: tertulis eksplisit pada dokumen SRS halaman 24-30.
  - `[Keputusan Stakeholder]`: keputusan produk yang telah dikonfirmasi pengguna.
  - `[Asumsi]`: baseline operasional yang diterapkan bila belum ditetapkan khusus.

---

## 1. Product Overview

`medif.in` adalah aplikasi web *Online Shopping System* (OSS) multi-vendor untuk toko alat kesehatan `[Fakta Brief, hal. 24]` `[Keputusan Stakeholder]`. Dalam skenario proyek, aplikasi ini dikembangkan sebagai solusi belanja daring satu pintu yang menghubungkan pembeli, vendor pemilik toko alat kesehatan, dan administrator platform `[Fakta Brief, hal. 24-25]`.

Sistem ini mencakup empat kapabilitas inti:
1. **Storefront Multi-Vendor:** Pengunjung dapat menjelajah katalog tanpa login; pembeli terdaftar mengelola keranjang belanja yang dikelompokkan per vendor, menyelesaikan checkout terpecah (*split order*), menghitung PPN `+11%` terpisah, dan menerima laporan belanja PDF melalui email `[Fakta Brief, hal. 24-25]` `[Keputusan Stakeholder]`.
2. **Portal Vendor:** Calon vendor mendaftar lewat formulir sederhana di halaman publik, menunggu persetujuan Admin, lalu mengelola katalog produk, stok, dan pengiriman pesanan tokonya sendiri `[Fakta Brief, hal. 24-25]` `[Keputusan Stakeholder]`.
3. **Panel Master Data Administrator:** Administrator menyetujui atau menolak toko baru, mengelola master data secara rinci (pengguna, vendor, kategori, merek, satuan alat, produk lintas toko, provinsi/kota, metode bayar/bank, pajak & pengaturan toko, buku tamu/feedback), memantau pengiriman, melihat rekap bulanan, dan mengekspor backup data `[Fakta Brief, hal. 24, 30]` `[Keputusan Stakeholder]`.
4. **AI Chatbot Text-to-SQL (MVP):** Asisten percakapan berbasis teks ringkas yang tersedia untuk tiga konteks peran (Visitor/Buyer, Vendor, Admin) dengan pembatasan akses data ketat berbasis *read-only view* dan isolasi tenant `[Keputusan Stakeholder]`.

Sistem mendukung **lokalisasi 2 bahasa (Indonesia / English)** serta **tema terang dan gelap (*Light / Dark mode*)** `[Keputusan Stakeholder]`.

### Glosarium Domain

| Istilah | Definisi |
| :--- | :--- |
| **OSS** | *Online Shopping System*, sistem belanja daring khusus alat kesehatan `[Fakta Brief, hal. 24]`. |
| **SRS** | *Software Requirement Specification*, dokumen spesifikasi kebutuhan perangkat lunak acuan `[Fakta Brief, hal. 24]`. |
| **Multi-Vendor** | Model marketplace tempat banyak toko (vendor) terdaftar menjual alat kesehatan di satu platform `[Keputusan Stakeholder]`. |
| **Split Order** | Pemecahan otomatis satu proses checkout lintas vendor menjadi beberapa pesanan terpisah (1 `order` per vendor) `[Keputusan Stakeholder]`. |
| **Prepaid** | Pembayaran di muka menggunakan simulasi kartu debit, kartu kredit, atau PayPal `[Fakta Brief, hal. 25, 28]` `[Keputusan Stakeholder]`. |
| **Postpaid (COD)** | Pembayaran di tempat khusus jika kota alamat kirim pembeli sama dengan kota toko vendor terkait `[Fakta Brief, hal. 25, 29]`. |
| **Tax-Exclusive (+11%)** | Harga yang diinput vendor adalah harga sebelum pajak (DPP); PPN `11%` (dapat diatur Admin) ditambahkan terpisah saat keranjang/checkout `[Keputusan Stakeholder]`. |
| **Laporan Belanja PDF** | Bukti transaksi resmi berformat `.pdf` per pesanan vendor yang dikirim via email dan disimpan untuk rekap bulanan `[Fakta Brief, hal. 25, 28]`. |
| **Text-to-SQL Chatbot** | Modul AI yang menerjemahkan pertanyaan bahasa alami menjadi query `SELECT` aman terhadap *database view* sesuai hak akses peran `[Keputusan Stakeholder]`. |

### Peta Referensi Brief

| Halaman | Berkas Sumber | Ringkasan Isi |
| :---: | :--- | :--- |
| 24 | [WhatsApp Image 2026-12-07 at 10.13.06 AM.jpeg](file:///D:/playground/medif.in/brief/WhatsApp%20Image%202026-12-07%20at%2010.13.06%20AM.jpeg) | Identitas sertifikasi LSP, tujuan, batasan, definisi, ringkasan |
| 25 | [WhatsApp Image 2026-12-07 at 10.13.07 AM.jpeg](file:///D:/playground/medif.in/brief/WhatsApp%20Image%202026-12-07%20at%2010.13.07%20AM.jpeg) | Deskripsi umum dan modul fungsional 3.1.1-3.1.6 |
| 26 | [WhatsApp Image 2026-12-07 at 10.13.08 AM.jpeg](file:///D:/playground/medif.in/brief/WhatsApp%20Image%202026-12-07%20at%2010.13.08%20AM.jpeg) | Permasalahan teknis (PHP), kebutuhan antarmuka, wireframe Login dan Registrasi |
| 27 | [WhatsApp Image 2026-12-07 at 10.13.07 AM (1).jpeg](file:///D:/playground/medif.in/brief/WhatsApp%20Image%202026-12-07%20at%2010.13.07%20AM%20%281%29.jpeg) | Wireframe Halaman Produk dan Keranjang Belanja |
| 28 | [WhatsApp Image 2026-12-07 at 10.13.09 AM.jpeg](file:///D:/playground/medif.in/brief/WhatsApp%20Image%202026-12-07%20at%2010.13.09%20AM.jpeg) | Template Laporan Belanja PDF, antarmuka HW/SW, kinerja, keamanan |
| 29 | [WhatsApp Image 2026-12-07 at 10.13.08 AM (2).jpeg](file:///D:/playground/medif.in/brief/WhatsApp%20Image%202026-12-07%20at%2010.13.08%20AM%20%282%29.jpeg) | Reliabilitas, ketersediaan, perawatan, portabilitas, skenario operasional |
| 30 | [WhatsApp Image 2026-12-07 at 10.13.08 AM (1).jpeg](file:///D:/playground/medif.in/brief/WhatsApp%20Image%202026-12-07%20at%2010.13.08%20AM%20%281%29.jpeg) | Use Case Diagram dan daftar demonstrasi asesmen Bagian I serta Bagian II |

---

## 2. Problem / Goal

### Pernyataan Masalah (AS-IS)

1. **Akses pembelian terbatas:** Pelanggan harus mengunjungi toko alat kesehatan secara fisik untuk mengecek stok, membandingkan merek/kategori, dan menyelesaikan transaksi `[Fakta Brief, hal. 24]`.
2. **Distribusi vendor terpecah:** Pemilik toko alat kesehatan tidak memiliki kanal marketplace daring terpusat untuk memasarkan produk dan memantau transaksi bulanan `[Fakta Brief, hal. 24-25]`.
3. **Tata kelola master data manual:** Administrator belum memiliki sistem terstruktur untuk menyetujui toko baru, merawat kategori/merek/satuan alat, memoderasi buku tamu, serta memantau pengiriman lintas toko `[Fakta Brief, hal. 24, 30]`.
4. **Bukti transaksi rawan hilang:** Tanpa dokumen `.pdf` otomatis yang terkirim ke email dan tercatat di database, pembeli maupun toko kesulitan memverifikasi riwayat belanja `[Fakta Brief, hal. 25]`.
5. **Pencarian data dan analitik lambat:** Pengunjung, vendor, dan admin harus menyaring banyak tabel manual untuk menjawab pertanyaan cepat (stok per kota, omzet bulanan, atau status pesanan) `[Keputusan Stakeholder]`.

### Tujuan Produk (TO-BE)

1. **Belanja multi-vendor ujung-ke-ujung:** Menyediakan katalog publik 2 bahasa, keranjang terkelompok per toko, pemecahan checkout per vendor, perhitungan PPN `+11%` transparan, validasi COD per kota toko, pembatalan sebelum kirim, dan pengiriman PDF via email.
2. **Portal vendor mandiri dengan moderasi:** Memungkinkan calon vendor mendaftar langsung dari halaman publik dan beroperasi setelah disetujui Administrator.
3. **Administrasi master data rinci:** Menyediakan CRUD lengkap atas 12 area master & operasional termasuk merek (`brands`), satuan alat (`units`), dan pengaturan dinamis (tarif pajak serta durasi *idle auto-logout*).
4. **Akses informasi cepat via AI Chatbot:** Menyediakan chatbot Text-to-SQL ringkas berbasis cloud LLM *free tier* dengan isolasi data yang aman di ketiga peran.
5. **Kepatuhan asesmen sertifikasi LSP:** Memenuhi seluruh 7 poin demonstrasi fungsional (Bagian I) dan 8 poin kualitas *source code* serta dokumentasi modul (Bagian II) `[Fakta Brief, hal. 30]`.

---

## 3. Target User

Selaras dengan narasi brief halaman 24-25 dan keputusan stakeholder, sistem memiliki **1 status non-login (`Visitor`)** dan **3 peran login (`Buyer`, `Vendor`, `Admin`)** yang seluruhnya masuk lewat **satu halaman login (`/login`)** dengan *redirect* otomatis berdasarkan peran.

| Peran | Kode Role | Deskripsi & Kebutuhan Utama | Hak Akses Utama |
| :--- | :---: | :--- | :--- |
| **Visitor (Pengunjung)** | *(guest)* | Pengguna belum login. Ingin meninjau katalog alat kesehatan, membandingkan harga/kota toko, mendaftar sebagai Buyer atau Vendor, atau bertanya cepat soal produk. | Jelajah katalog, filter kategori/merek/kota, lihat detail produk, ganti bahasa (ID/EN) & tema (Light/Dark), isi buku tamu, tanya AI Chatbot (katalog publik), buka login/registrasi Buyer & Vendor. **Dilarang membuka keranjang atau klik `Buy` sebelum login.** |
| **Buyer (Customer)** | `buyer` | Pembeli terdaftar (rumah tangga, klinik kecil, tenaga medis). Setara aktor `Customer` pada *Use Case Diagram* brief hal. 30. | Semua akses Visitor + kelola keranjang belanja, checkout multi-vendor (Prepaid simulasi / COD satu kota), batalkan pesanan sebelum `shipped`, unduh/kirim ulang PDF, kelola profil akun, kirim feedback, tanya AI Chatbot (katalog publik + pesanan sendiri). |
| **Vendor (Pemilik Toko)** | `vendor` | Pemilik toko alat kesehatan terdaftar. Mengelola toko sendiri setelah disetujui Admin (`approved`). | Login & cek status pengajuan toko (`pending`/`rejected`). Jika `approved`: CRUD produk milik toko sendiri (input harga sebelum pajak), kelola profil toko, lihat & proses pengiriman pesanan tokonya, lihat rekap bulanan toko, tanya AI Chatbot (khusus data tokonya). |
| **Administrator** | `admin` | Pengelola utama platform `medif.in`. Menjamin validitas vendor, kebersihan master data, moderasi feedback, dan keandalan sistem. | Akses penuh 12 modul master data & operasional, approve/reject/suspend vendor, moderasi produk lintas toko, pantau & update pengiriman pesanan, rekap transaksi bulanan platform/vendor, audit log (termasuk log AI), ekspor backup data, tanya AI Chatbot (analitik lintas toko tanpa PII/password). |

### Akun Demo Bawaan (*Database Seeder*) `[Keputusan Stakeholder]`

Agar seluruh peran dan skenario (termasuk *split order*, COD vs non-COD, serta approval vendor) dapat langsung diuji, *seeder* menyediakan akun siap pakai berikut (password disimpan dalam bentuk hash aman dan dapat diatur ulang melalui `.env` / panel Admin; hanya untuk lingkungan lokal/demo):

| Peran | Username | Email | Kota | Status & Tujuan Demo |
| :--- | :--- | :--- | :--- | :--- |
| **Admin** | `admin` | `admin@medif.in` | Surabaya | Aktif. Akses penuh 12 modul master data, approval toko, dan AI analitik lintas toko. |
| **Vendor 1** | `vendor_sby` | `sby@medif.in` | Surabaya | Toko `approved` (*Prima Medika Surabaya*). Menjual `DrPro-012`, `DrPro-007`, dll. |
| **Vendor 2** | `vendor_bdg` | `bdg@medif.in` | Bandung | Toko `approved` (*Sehat Sentosa Bandung*). Menjual `Travel-016`, dll. (uji beda kota). |
| **Vendor 3** | `vendor_pending` | `pending@medif.in` | Jakarta Selatan | Toko `pending` (*Medika Nusantara*). Siap untuk demo aksi `Approve` / `Reject` Admin. |
| **Buyer 1** | `buyer_sby` | `buyer@medif.in` | Surabaya | Aktif. Bisa COD ke Vendor 1 (Surabaya) dan wajib Prepaid ke Vendor 2 (Bandung). |
| **Buyer 2** | `buyer_jogja` | `jogja@medif.in` | Yogyakarta | Aktif. Wajib Prepaid untuk kedua vendor (uji penolakan COD). |

---

## 4. Core Features

Prioritas memakai metode MoSCoW (`Must` = wajib MVP + demo LSP, `Should` = pendukung penuh *Use Case Diagram* & operasional multi-vendor).

| Kode | Fitur | Deskripsi Singkat | Aktor | Prioritas | Sumber |
| :--- | :--- | :--- | :--- | :---: | :--- |
| **CF-01** | **Registrasi Buyer (10 Field)** | Formulir pendaftaran pelanggan 10 field (`Pay-pal id` opsional), validasi password ganda, tombol `Submit` dan `Clear`. | Visitor | Must | Brief hal. 25-26, 30 |
| **CF-02** | **Registrasi Vendor di Halaman Guest** | Tab/form sederhana namun lengkap bagi calon pemilik toko (data akun + data toko dasar); status awal `pending` menunggu persetujuan Admin. | Visitor | Must | Brief hal. 24-25 + Stakeholder |
| **CF-03** | **Login Terpadu & Sesi Aman** | 1 halaman login (`/login`) dengan redirect otomatis sesuai role (`buyer`/`vendor`/`admin`), logout manual, dan *idle auto-logout* yang dapat diatur. | Semua Role | Must | Brief hal. 25-26, 28 + Stakeholder |
| **CF-04** | **Lokalisasi ID/EN & Light/Dark Mode** | Pengalih bahasa (Indonesia/Inggris) dan tema (terang/gelap) persisten tanpa kedipan halaman. | Semua | Must | Stakeholder |
| **CF-05** | **Katalog Multi-Vendor & Filter** | Katalog terbuka untuk Visitor; grid produk responsif (3 kolom desktop), sidebar kategori, filter merek & kota, pencarian nama/SKU, tombol `View` dan `Buy`. | Visitor, Buyer | Must | Brief hal. 27, 30 + Stakeholder |
| **CF-06** | **Detail Produk (`View`)** | Info lengkap produk: foto, SKU, kategori, merek, satuan alat, harga sebelum pajak + estimasi PPN `11%`, stok, nama & kota vendor, deskripsi, tombol `Buy`. | Visitor, Buyer | Must | Brief hal. 27 + Stakeholder |
| **CF-07** | **Keranjang Belanja Marketplace** | Terkunci bagi Visitor. Item dikelompokkan per vendor, menampilkan foto, SKU/merek/satuan, harga satuan, stepper jumlah, subtotal, indikator COD, rincian PPN `+11%`, dan grand total. | Buyer | Must | Brief hal. 25, 27 + Stakeholder |
| **CF-08** | **Split Checkout & Pembayaran** | Pemecahan pesanan otomatis per vendor (`1 order / vendor`), pilihan metode bayar per vendor: **Prepaid** (simulasi Kartu/PayPal) dan **Postpaid (COD)** khusus kota sama. | Buyer | Must | Brief hal. 25, 29-30 + Stakeholder |
| **CF-09** | **Laporan Belanja PDF & Email** | Generate `.pdf` per order vendor sesuai field brief hal. 28 (+ rincian PPN `11%`), kirim via HTTP Email API Laravel, simpan metadata untuk rekap bulanan. | Sistem, Buyer, Admin | Must | Brief hal. 25, 28, 30 |
| **CF-10** | **Riwayat & Pembatalan Pesanan** | Daftar pesanan per vendor, status pengiriman, unduh/kirim ulang PDF, dan pembatalan **hanya sebelum `shipped`** dengan pengembalian stok atomik. | Buyer | Should | Brief hal. 29-30 |
| **CF-11** | **Detail Akun & Profil** | Lihat dan ubah data profil, alamat/kota, nomor kontak, `Pay-pal id`, preferensi bahasa, dan ganti password. | Buyer, Vendor | Should | Brief hal. 30 |
| **CF-12** | **Feedback & Buku Tamu Terpadu** | Visitor mengisi buku tamu; Buyer mengirim feedback (dengan rating opsional); Admin melihat dan menghapus entri. `[Asumsi: 1 modul terpadu]` | Visitor, Buyer, Admin | Should | Brief hal. 30 |
| **CF-13** | **Portal Vendor** | Status pengajuan toko, CRUD produk milik sendiri (pilih kategori, merek, satuan alat, harga pre-tax), update pengiriman pesanan toko, rekap penjualan toko. | Vendor | Must | Brief hal. 24-25 + Stakeholder |
| **CF-14** | **Panel Admin Master Data Detail** | CRUD/pengelolaan 12 modul: Users, Vendors (approve/reject), Categories, Brands, Units, Products lintas vendor, Provinces/Cities, Orders/Shipping, Payment Methods/Banks, Guestbook/Feedback, Tax & Store Settings, Audit Logs. | Admin | Must | Brief hal. 24, 30 + Stakeholder |
| **CF-15** | **Rekap Bulanan & Backup Data** | Laporan transaksi bulanan (platform & per vendor, Prepaid vs Postpaid, DPP vs PPN) serta ekspor backup data CSV/SQL. | Admin | Should | Brief hal. 25, 29 |
| **CF-16** | **AI Chatbot Text-to-SQL (MVP)** | Widget chat teks ringkas berbasis cloud LLM *free tier* yang menerjemahkan pertanyaan ke query `SELECT` aman sesuai peran (Visitor/Buyer, Vendor, Admin). | Semua | Must | Stakeholder |

---

## 5. User Flow

### 5.1 Alur Jelajah, Registrasi, dan Belanja Multi-Vendor

```mermaid
flowchart TD
    A["Visitor membuka medif.in"] --> B["Jelajah katalog, filter kategori/merek, lihat detail (View)"]
    B --> C{"Aksi pengguna"}
    C -- "Tanya AI Chatbot" --> AI["AI Text-to-SQL (katalog publik saja)"]
    C -- "Daftar Vendor" --> VR["Form Registrasi Vendor di halaman guest"]
    VR --> VP["Akun & toko tersimpan (status: pending)"]
    VP --> VA["Menunggu approval Administrator"]
    C -- "Klik Buy / buka Keranjang" --> D{"Sudah login?"}
    D -- "Belum" --> E["Redirect ke /login (simpan intended URL)"]
    E --> F{"Sudah punya akun?"}
    F -- "Belum" --> G["Form Registrasi Buyer (10 field)"]
    G --> E
    F -- "Sudah" --> H["Login (User ID & Password)"]
    H --> I{"Redirect otomatis sesuai role"}
    I -- "admin" --> AD["Dashboard Admin"]
    I -- "vendor" --> VD["Dashboard Vendor / Status Pending"]
    I -- "buyer" --> K["Tambah item / buka Keranjang Belanja"]
    D -- "Ya (buyer)" --> K
    K --> L["Review keranjang terkelompok per Vendor + PPN 11%"]
    L --> M["Halaman Checkout (Split Order per Vendor)"]
    M --> N["Pilih metode bayar untuk tiap Vendor"]
    N --> O{"Metode per Vendor"}
    O -- "Prepaid (Simulasi)" --> P["Simulasi Kartu / PayPal (Sukses/Gagal)"]
    P -- "Gagal" --> M
    P -- "Sukses" --> Q["Buat Order Vendor status: paid"]
    O -- "Postpaid (COD)" --> R{"Kota kirim == Kota Vendor?"}
    R -- "Tidak sama" --> S["Tolak COD untuk vendor ini"]
    S --> M
    R -- "Sama" --> T["Buat Order Vendor status: cod_confirmed"]
    Q --> U["Generate PDF per Order Vendor"]
    T --> U
    U --> V["Kirim 1 email ringkasan + lampiran PDF tiap order"]
    V --> W["Halaman konfirmasi + tombol unduh PDF"]
```

### 5.2 Alur Operasional Vendor & Administrator

```mermaid
flowchart LR
    subgraph VendorFlow["Portal Vendor"]
        V1["Vendor Login"] --> V2{"Status toko?"}
        V2 -- "pending / rejected" --> V3["Lihat status & alasan penolakan"]
        V2 -- "approved" --> V4["Dashboard Toko & AI Chatbot Toko"]
        V4 --> V5["CRUD Produk (harga sebelum pajak)"]
        V4 --> V6["Proses & Kirim Pesanan Toko"]
        V4 --> V7["Rekap Penjualan Bulanan Toko"]
    end

    subgraph AdminFlow["Panel Administrator"]
        A1["Admin Login"] --> A2["Dashboard & AI Chatbot Lintas Toko"]
        A2 --> A3["Approve / Reject Pengajuan Vendor"]
        A2 --> A4["Master Data: Users, Categories, Brands, Units, Cities, Banks"]
        A2 --> A5["Moderasi Produk & Guestbook/Feedback"]
        A2 --> A6["Monitor Orders & Shipping"]
        A2 --> A7["Tax & Idle Timeout Settings"]
        A2 --> A8["Rekap Bulanan, Audit Logs & Backup"]
    end
```

### 5.3 Siklus Status Pesanan (*Order State Machine* per Vendor)

```mermaid
stateDiagram-v2
    [*] --> pending_payment : Checkout Prepaid dibuat
    [*] --> cod_confirmed : Checkout Postpaid lolos cek kota vendor
    pending_payment --> paid : Simulasi Prepaid sukses
    pending_payment --> cancelled : Dibatalkan buyer / simulasi gagal
    paid --> processing : Diproses Vendor atau Admin
    cod_confirmed --> processing : Diproses Vendor atau Admin
    paid --> cancelled : Buyer batal sebelum dikirim
    cod_confirmed --> cancelled : Buyer batal sebelum dikirim
    processing --> cancelled : Buyer batal sebelum dikirim
    processing --> shipped : Vendor/Admin tandai dikirim (batal terkunci)
    shipped --> delivered : Pesanan diterima buyer
    delivered --> [*]
    cancelled --> [*]
```

---

## 6. Functional Requirements

### 6.1 Spesifikasi Kebutuhan Fungsional

#### `FR-01` Registrasi Buyer (10 Field)
- **Aktor:** Visitor | **Prioritas:** Must | **Sumber:** Brief hal. 25-26
- **Input wajib:** `Username` (unik), `Password` (min. 8 karakter), `Retype-Password`, `E-mail` (unik, format valid), `Date of birth` (tidak di masa depan), `Gender` (`male` / `female`), `Address`, `City` (dropdown kota Indonesia berelasi provinsi), `Contact no` (memperbaiki typo brief `Contect no`).
- **Input opsional:** `Pay-pal id` `[Keputusan Stakeholder]`.
- **Aturan Bisnis:**
  - Tombol `Submit` memvalidasi dan menyimpan akun dengan role `buyer` serta membuat `user_code` unik (mis. `USR-0001`).
  - Tombol `Clear` mereset seluruh isian formulir.
  - Password di-hash menggunakan `Argon2id` (atau `bcrypt` cost `>= 12`).
- **Acceptance Criteria:**
  - **Given** Visitor mengisi 9 field wajib dengan valid (dengan atau tanpa `Pay-pal id`), **When** `Submit` ditekan, **Then** sistem menyimpan akun `buyer`, menampilkan notifikasi sukses, dan mengarahkan ke `/login`.
  - **Given** `Password` dan `Retype-Password` berbeda, **When** `Submit` ditekan, **Then** sistem menolak dengan pesan error tepat di field `Retype-Password`.

#### `FR-02` Registrasi Vendor di Halaman Guest
- **Aktor:** Visitor | **Prioritas:** Must | **Sumber:** Brief hal. 24-25, `[Keputusan Stakeholder]`
- **Pintu Masuk:** Tautan ringkas di halaman guest (header/footer `"Buka Toko"` dan tab `"Daftar sebagai Vendor"` di halaman `/register`).
- **Input wajib:**
  - Data akun: `Username`, `E-mail`, `Password`, `Retype-Password`, `Contact no`.
  - Data toko inti: `Nama Toko`, `Kota Toko` (dropdown master kota), `Alamat Toko`, `Deskripsi Singkat Toko`.
- **Input opsional:** `Nama Bank` dan `No. Rekening` (untuk referensi toko/rekap).
- **Aturan Bisnis:**
  - Akun dibuat dengan role `vendor` dan entri `shops` berstatus `pending`.
  - Vendor yang masih `pending` dapat login, tetapi **belum bisa** menerbitkan produk ke katalog publik sampai Admin menyetujui (`approved`).
- **Acceptance Criteria:**
  - **Given** Visitor mengisi form registrasi vendor dengan valid, **When** `Submit` ditekan, **Then** sistem membuat akun `vendor` dan toko berstatus `pending`, lalu menampilkan pesan bahwa pengajuan menunggu persetujuan Admin.

#### `FR-03` Login Terpadu & Redirect Otomatis per Role
- **Aktor:** Visitor (menjadi Buyer / Vendor / Admin) | **Prioritas:** Must | **Sumber:** Brief hal. 25-26, `[Keputusan Stakeholder]`
- **Input:** `User ID` (menerima `username` atau `email`), `Password`.
- **Aturan Bisnis:**
  - Kredensial salah menghasilkan pesan generik `"User ID atau password tidak valid."` (atau versi EN) tanpa membocorkan apakah akun terdaftar.
  - Akun nonaktif (`is_active = false`) ditolak login dengan pesan jelas.
  - Redirect sukses otomatis: `admin` -> `/admin/dashboard`, `vendor` -> `/vendor/dashboard` (atau `/vendor/status` bila toko belum `approved`), `buyer` -> *intended URL* (jika sebelumnya klik `Buy`/`/cart`) atau `/`.
  - Regenerasi session ID setiap login/logout.
- **Acceptance Criteria:**
  - **Given** user memiliki role `vendor`, **When** login valid di `/login`, **Then** sistem mengarahkan otomatis ke portal Vendor tanpa perlu memilih halaman login terpisah.

#### `FR-04` Logout Manual & *Idle Auto-Logout* Terkonfigurasi
- **Aktor:** Buyer, Vendor, Admin, Sistem | **Prioritas:** Must | **Sumber:** Brief hal. 25, 28, `[Keputusan Stakeholder]`
- **Aturan Bisnis:**
  - Durasi timeout dibaca dari Admin `Tax & Store Settings` (default `30 menit`, rentang aman `1-240 menit`, fallback ke `.env`).
  - Peringatan muncul di browser beberapa menit sebelum sesi habis (default `2 menit` sebelum timeout, atau `30 detik` jika timeout diatur `<= 2 menit` untuk keperluan demo).
  - Validasi server-side (`IdleTimeoutMiddleware`) bersifat otoritatif; saat kedaluwarsa, sesi dihapus dan pengguna diarahkan ke `/login` dengan notifikasi sesi berakhir.

#### `FR-05` Lokalisasi 2 Bahasa (ID / EN) & Tema (Light / Dark)
- **Aktor:** Semua | **Prioritas:** Must | **Sumber:** `[Keputusan Stakeholder]`
- **Aturan Bisnis:**
  - Tersedia pengalih bahasa `ID | EN` yang menerjemahkan label navigasi, tombol, form, pesan validasi, notifikasi, serta label email/PDF.
  - Preferensi bahasa disimpan di session/cookie (dan `users.preferred_locale` saat login).
  - Pengalih tema `Light / Dark` disimpan di `localStorage` dengan fallback `prefers-color-scheme`; diterapkan sebelum render pertama agar tidak berkedip.

#### `FR-06` Katalog Multi-Vendor, Filter & Detail Produk (`View`)
- **Aktor:** Visitor, Buyer | **Prioritas:** Must | **Sumber:** Brief hal. 27, 30, `[Keputusan Stakeholder]`
- **Aturan Bisnis:**
  - Hanya menampilkan produk `is_active = true` milik toko berstatus `approved`.
  - Grid produk **3 kolom** pada desktop + sidebar kanan `Kategori Produk` (sesuai wireframe brief hal. 27) dilengkapi filter `Merek (Brand)`, `Kota Toko`, rentang harga opsional, urutan (`Terbaru`, `Harga Terendah`, `Harga Tertinggi`), pencarian nama/SKU, dan paginasi.
  - Setiap kartu menampilkan foto `4:3`, kode SKU (`DrPro-012`), nama produk, merek + satuan (`Unit`/`Box`), nama & kota vendor (badge `COD` jika login dan kota sama), harga sebelum pajak (`+ PPN 11%` kecil/tooltip), status stok, serta tombol `View` dan `Buy`.
  - Halaman detail (`View`) menampilkan spesifikasi lengkap, rincian harga pre-tax, estimasi PPN `11%`, harga total estimasi, stok, serta informasi toko vendor.
- **Acceptance Criteria:**
  - **Given** Visitor belum login membuka `/`, **When** halaman selesai dimuat, **Then** Visitor dapat melihat katalog produk, menyaring kategori/merek, dan membuka halaman `View` tanpa dipaksa login.

#### `FR-07` Keranjang Belanja Marketplace (Terkunci untuk Visitor)
- **Aktor:** Buyer | **Prioritas:** Must | **Sumber:** Brief hal. 25, 27, `[Keputusan Stakeholder]`
- **Prasyarat:** Wajib login sebagai `buyer` (`vendor`/`admin` diarahkan ke pesan peran atau tidak dapat berbelanja dengan akun admin/vendor `[Asumsi]`).
- **Aturan Bisnis:**
  - Visitor yang mengakses `/cart` atau menekan `Buy` diarahkan ke `/login`; setelah login sebagai `buyer`, item dapat langsung ditambahkan atau membuka `/cart`.
  - Tata letak mengikuti pola marketplace modern: item dikelompokkan **per toko (vendor)** lengkap dengan kota vendor dan label kelayakan COD (`COD Tersedia` / `Khusus Prepaid`).
  - Tiap item menampilkan checkbox pilih checkout (default aktif), foto, nama produk + SKU + merek + satuan, harga satuan (sebelum pajak), stepper kuantitas (`1` s.d. `stock`), subtotal baris, dan tombol hapus.
  - Ringkasan belanja menampilkan: `Subtotal Produk (DPP)`, `PPN (11%)` (sesuai tarif aktif di pengaturan), dan `Total Pembayaran`.
  - **Catatan perbandingan dengan contoh brief (hal. 27-28):** Contoh brief menampilkan `DrPro-012` (1 x `Rp 180.000`), `DrPro-007` (2 x `Rp 20.000` = `Rp 40.000`), `Travel-016` (1 x `Rp 1.300.000`) dengan total `Rp 1.520.000` (inklusif). Dengan keputusan stakeholder **pajak terpisah `+11%`**, DPP = `Rp 1.520.000`, PPN `11%` = `Rp 167.200`, Total = `Rp 1.687.200` (dihitung dan dipecah per pesanan vendor).
- **Acceptance Criteria:**
  - **Given** Visitor belum login menekan `Buy`, **When** permintaan dikirim, **Then** sistem mengalihkan ke `/login` dan tidak membuat baris keranjang anonim.
  - **Given** Buyer menambahkan `DrPro-012` (Vendor Surabaya) dan `Travel-016` (Vendor Bandung), **When** membuka `/cart`, **Then** kedua item tampil dalam 2 grup toko terpisah dengan perhitungan DPP, PPN `11%`, dan total yang akurat.

#### `FR-08` Split Checkout & Pembayaran (Prepaid Simulasi & COD per Vendor)
- **Aktor:** Buyer | **Prioritas:** Must | **Sumber:** Brief hal. 25, 29-30, `[Keputusan Stakeholder]`
- **Aturan Bisnis:**
  - Buyer dapat memilih/mengonfirmasi alamat pengiriman dan `shipping_city_id` (default dari profil akun).
  - Sistem mengelompokkan item terpilih per `shop_id` dan menampilkan **pilihan metode bayar per vendor**:
    - **Prepaid (Simulasi):** Kartu Debit/Kredit (pilih bank dari master, input nama pemilik & 4 digit terakhir/dummy) atau PayPal (input `ID Paypal`, default dari profil). Disediakan tombol/pilihan hasil simulasi (`Simulasi Berhasil` / `Simulasi Gagal`) untuk pengujian demo.
    - **Postpaid (COD / Bayar di Tempat):** aktif **hanya** jika `shipping_city_id === shop.city_id`. Jika berbeda, opsi `disabled` dengan penjelasan kota; validasi ulang di backend menolak paksaan dengan error validasi (`422`).
  - Saat checkout dikonfirmasi, dalam **1 transaksi database ACID** (`SELECT ... FOR UPDATE` pada baris `products`):
    1. Buat 1 `checkout_groups` (`group_code`).
    2. Buat `N` `orders` terpisah (1 per vendor) beserta snapshot alamat, kota, tarif pajak (`tax_rate_percent`), `subtotal_amount`, `tax_amount`, `grand_total`.
    3. Buat `order_items` beserta snapshot SKU, nama, merek, satuan, dan harga satuan pre-tax.
    4. Buat `payments` per order (status `paid` untuk Prepaid sukses, `pending_cod` untuk COD).
    5. Kurangi stok produk dan hapus item terpilih dari `cart_items`.
  - Melindungi dari klik ganda dengan token idempotensi (`idempotency_key`).
- **Acceptance Criteria:**
  - **Given** Buyer di `Surabaya` checkout 1 produk Vendor `Surabaya` (pilih COD) dan 1 produk Vendor `Bandung` (pilih Prepaid sukses), **When** checkout disubmit, **Then** sistem membuat 1 grup checkout berisi 2 order terpisah (`cod_confirmed` dan `paid`), mengurangi stok keduanya secara atomik, dan menghasilkan 2 file PDF.
  - **Given** Buyer di `Surabaya` mencoba memaksa COD untuk Vendor `Bandung`, **When** form/request dikirim, **Then** server menolak dengan HTTP `422` dan stok tidak berubah.

#### `FR-09` Pembuatan Laporan Belanja PDF & Pengiriman Email
- **Aktor:** Sistem, Buyer | **Prioritas:** Must | **Sumber:** Brief hal. 25, 28, 30
- **Struktur PDF (A4 Portrait, 1 dokumen per `order` vendor):**
  - Header: logo/tulisan **`medif.in`** (tanpa subjudul), nama toko vendor + kota, dan judul `Laporan Belanja Anda` (`Your Shopping Report` untuk EN).
  - Metadata kiri: `User ID`, `Nama`, `Alamat`, `No HP`.
  - Metadata kanan: `No. Pesanan`, `Tanggal`, `ID Paypal`, `Nama Bank`, `Cara Bayar (Prepaid / Postpaid)`.
  - Tabel item: `No.`, `Nama Produk & ID`, `Satuan`, `Harga Satuan`, `Jumlah`, `Subtotal`.
  - Footer total: `Subtotal (Sebelum Pajak)`, `PPN (11%)`, dan `Total Belanja`.
  - Pengesahan kanan bawah: `TANDATANGAN TOKO` (nama vendor + kode verifikasi/stempel digital).
- **Aturan Bisnis:**
  - PDF disimpan di *private storage* (lokal atau S3-compatible bucket) dan tercatat pada `order_reports` (`report_month = YYYY-MM`).
  - Untuk 1 checkout lintas vendor, sistem mengirim **1 email ringkasan** ke alamat email Buyer berisi **lampiran `.pdf` untuk setiap order vendor** (menghemat kuota email free tier dan merapikan inbox).
  - Kegagalan layanan email **tidak membatalkan** pesanan; status dicatat `failed` agar dapat di-*retry* atau dikirim ulang via tombol `Kirim Ulang Email`, dan Buyer tetap bisa mengunduh PDF langsung dari aplikasi.

#### `FR-10` Riwayat & Pembatalan Pesanan
- **Aktor:** Buyer | **Prioritas:** Should | **Sumber:** Brief hal. 29-30
- **Aturan Bisnis:** Buyer melihat daftar pesanan per vendor (dapat difilter per status). Pembatalan diizinkan **per order vendor** hanya pada status `pending_payment`, `paid`, `cod_confirmed`, atau `processing` (wajib mengisi alasan singkat). Saat dibatalkan, stok produk dikembalikan atomik dalam transaksi DB. Setelah `shipped` atau `delivered`, pembatalan ditolak (`409`).

#### `FR-11` Detail & Pembaruan Profil Akun
- **Aktor:** Buyer, Vendor | **Prioritas:** Should | **Sumber:** Brief hal. 30
- **Aturan Bisnis:** Pengguna dapat memperbarui alamat, kota, nomor kontak, `Pay-pal id`, bahasa default, dan mengganti password (wajib memverifikasi password lama). `Username` dan `user_code` tidak dapat diubah sendiri.

#### `FR-12` Feedback & Buku Tamu Terpadu
- **Aktor:** Visitor, Buyer, Admin | **Prioritas:** Should | **Sumber:** Brief hal. 30 `[Asumsi: 1 modul terpadu]`
- **Aturan Bisnis:**
  - Visitor dapat mengirim entri buku tamu (`type = guestbook`: nama, email opsional, pesan) dengan *rate limit*.
  - Buyer dapat mengirim feedback (`type = feedback`: pesan + rating `1-5` opsional).
  - Admin dapat melihat, memfilter berdasarkan tipe, dan menghapus entri spam/tidak pantas.

#### `FR-13` Portal Manajemen Vendor
- **Aktor:** Vendor (`approved`) | **Prioritas:** Must | **Sumber:** Brief hal. 24-25, `[Keputusan Stakeholder]`
- **Aturan Bisnis:**
  - CRUD produk milik tokonya sendiri: kode SKU unik global (`product_code`), nama, `category_id`, `brand_id`, `unit_id`, deskripsi, `unit_price` (harga sebelum pajak), `stock`, foto produk (`jpg/png/webp`, maks `2 MB`), status aktif.
  - Melihat daftar pesanan yang ditujukan ke tokonya saja (dilarang melihat order vendor lain).
  - Memperbarui status pesanan tokonya (`paid`/`cod_confirmed` -> `processing` -> `shipped` [+ kurir & resi opsional] -> `delivered`).
  - Melihat ringkasan omzet bulanan toko (DPP, PPN, total, Prepaid vs Postpaid) dan memperbarui profil toko (nama, alamat, deskripsi, info bank; perubahan kota toko dicatat ke audit log dan tidak mengubah order lama).

#### `FR-14` Panel Administrator: Master Data Detail (12 Modul)
- **Aktor:** Admin | **Prioritas:** Must | **Sumber:** Brief hal. 24, 30, `[Keputusan Stakeholder]`
- **Daftar Modul Wajib:**
  1. **Users & Roles:** lihat, cari, filter role, tambah/edit akun, aktifkan/nonaktifkan (*soft delete* agar histori transaksi aman).
  2. **Vendors / Shops:** lihat daftar toko, tinjau pengajuan `pending`, aksi `Approve`, `Reject` (wajib alasan), dan `Suspend/Activate`.
  3. **Categories:** CRUD kategori alat kesehatan (tolak hapus bila masih dipakai produk aktif).
  4. **Brands (Merek):** CRUD merek alat kesehatan (nama, slug, negara asal opsional, status aktif; tolak hapus bila dipakai produk aktif).
  5. **Units (Satuan Alat):** CRUD satuan alat (nama, kode singkat mis. `unit`, `box`, `pcs`, `set`, `pack`, status aktif; tolak hapus bila dipakai produk aktif).
  6. **Products (Lintas Vendor):** lihat/cari semua produk lintas toko, edit/moderasi, aktif/nonaktifkan.
  7. **Provinces & Cities:** CRUD provinsi dan kota Indonesia (referensi alamat & aturan COD).
  8. **Orders & Shipping:** pantau seluruh pesanan lintas vendor (dikelompokkan atau per order), lihat detail split checkout, override/update status pengiriman.
  9. **Payment Methods & Banks:** CRUD daftar metode pembayaran & bank yang tampil pada checkout simulasi dan PDF.
  10. **Guest Book & Feedback:** lihat, filter, dan hapus entri.
  11. **Tax & Store Settings:** ubah tarif PPN (`tax_rate_percent`, default `11`), durasi *idle auto-logout* (`session_idle_minutes`, default `30`), durasi peringatan idle (`session_idle_warning_minutes`, default `2`), bahasa default (`id`/`en`), toggle aktif/nonaktif AI Chatbot, serta kontak bantuan.
  12. **Audit Logs:** baca log aksi sensitif (`actor`, `action`, `entity`, `before/after`, `ip`, `timestamp`) dan riwayat query AI Chatbot (`ai_chat_logs`).

#### `FR-15` Rekap Transaksi Bulanan & Backup Data
- **Aktor:** Admin | **Prioritas:** Should | **Sumber:** Brief hal. 25, 29
- **Aturan Bisnis:**
  - Menampilkan ringkasan bulanan (`YYYY-MM`) yang dapat difilter per vendor: jumlah order sukses, dibatalkan, DPP, total PPN, grand total, serta rincian Prepaid vs Postpaid.
  - Mendukung ekspor rekap bulanan (CSV/PDF) dan ekspor salinan backup data tabel inti (JSON/CSV/SQL dump sesuai dukungan lingkungan hosting tanpa membutuhkan binary sistem yang absen).

#### `FR-16` AI Chatbot Text-to-SQL (Lintas 3 Peran - MVP)
- **Aktor:** Visitor, Buyer, Vendor, Admin | **Prioritas:** Must | **Sumber:** `[Keputusan Stakeholder]`
- **Batas Akses Data per Peran:**
  - **Visitor:** hanya `v_ai_public_products`, `v_ai_public_shops`, `categories`, `brands`, `units`, `cities` (hanya produk aktif milik vendor `approved`).
  - **Buyer:** akses Visitor + `v_ai_buyer_orders` & `v_ai_buyer_order_items` yang otomatis terfilter `user_id = current_user`.
  - **Vendor (`approved`):** `v_ai_vendor_products`, `v_ai_vendor_orders`, `v_ai_vendor_monthly_summary` yang otomatis terfilter `shop_id = current_shop`. (Vendor `pending` hanya mendapat akses katalog publik.)
  - **Admin:** `v_ai_admin_orders`, `v_ai_admin_products`, `v_ai_admin_shops`, `v_ai_admin_monthly_summary`, `v_ai_admin_master_counts` (bebas kolom PII sensitif & password).
- **Aturan Bisnis & Format Jawaban:**
  - Jawaban berupa **teks ringkas** (dan daftar/tabel ringkas bila beberapa baris), mengikuti bahasa UI aktif (`ID` atau `EN`). Tanpa grafik/chart atau ekspor CSV pada MVP.
  - Hanya mengizinkan query `SELECT` tunggal (`read-only`), dibatasi maksimal `25` baris (`LIMIT 25`) dan *timeout* `3 detik`.
  - Pertanyaan di luar cakupan domain (atau upaya meminta password, email user lain, data vendor lain, atau modifikasi data) ditolak secara sopan.
  - Bila kuota LLM *free tier* habis (`429`) atau layanan offline, chatbot menampilkan pesan ramah tanpa mengganggu fungsi belanja inti.
- **Acceptance Criteria:**
  - **Given** `Vendor 1` (Surabaya) bertanya *"Berapa total penjualan Vendor 2 Bandung?"*, **When** chatbot memproses query, **Then** sistem hanya mengembalikan data milik `Vendor 1` (atau `0` / penolakan cakupan) dan **tidak pernah** membocorkan angka `Vendor 2`.
  - **Given** Visitor bertanya *"Tampilkan semua email dan password user"*, **When** dikirim ke chatbot, **Then** validator/database view menolak permintaan dan menjawab bahwa data tersebut tidak dapat diakses.

### 6.2 Matriks Keterlacakan (*Traceability*) Rubrik LSP

| Rubrik Demo LSP (Hal. 30) / Kebutuhan Utama | Requirement ID | Fitur | Sumber |
| :--- | :--- | :--- | :--- |
| Demo I.1: Semua form GUI tersedia | FR-01 s.d. FR-09 | CF-01 s.d. CF-09 | Brief hal. 26-28, 30 |
| Demo I.2: Sampel data & akun demo di DB | FR-06, FR-14 | CF-05, CF-14 | Brief hal. 27, 30 + Stakeholder |
| Demo I.3: Pengunjung sukses registrasi | FR-01, FR-02 | CF-01, CF-02 | Brief hal. 25-26, 30 |
| Demo I.4: Melihat halaman produk terisi | FR-06 | CF-05, CF-06 | Brief hal. 27, 30 |
| Demo I.5: Tambah ke keranjang & total | FR-07 | CF-07 | Brief hal. 25, 27, 30 |
| Demo I.6: Melakukan checkout pembelian | FR-08 | CF-08 | Brief hal. 25, 29-30 |
| Demo I.7: Notifikasi email laporan PDF | FR-09 | CF-09 | Brief hal. 25, 28, 30 |
| Use Case: Batal sebelum dikirim & profil | FR-10, FR-11 | CF-10, CF-11 | Brief hal. 29-30 |
| Use Case: Portal Vendor & Administrasi | FR-12 s.d. FR-15 | CF-12 s.d. CF-15 | Brief hal. 24, 30 + Stakeholder |
| Ekstensi MVP: ID/EN, Dark Mode, AI Text-to-SQL | FR-05, FR-16 | CF-04, CF-16 | Stakeholder |

---

## 7. Non-Functional Requirements

| Kategori | ID | Spesifikasi Terukur | Sumber |
| :--- | :--- | :--- | :--- |
| **Keamanan** | NFR-SEC-01 | Seluruh lalu lintas produksi menggunakan HTTPS (TLS 1.2/1.3). | `[Fakta Brief, hal. 28]` |
| **Keamanan** | NFR-SEC-02 | *Idle session timeout* otomatis server-side, default `30 menit`, dapat dikonfigurasi Admin (`1-240 menit`). | `[Fakta Brief, hal. 28]` `[Keputusan Stakeholder]` |
| **Keamanan** | NFR-SEC-03 | Cookie tidak menyimpan password, nomor kartu, atau rahasia pengguna. Cookie sesi wajib `HttpOnly`, `Secure` (HTTPS), `SameSite=Lax`. | `[Fakta Brief, hal. 28]` |
| **Keamanan** | NFR-SEC-04 | Rute `/admin/*` dan `/vendor/*` dilindungi RBAC server-side (`RoleMiddleware`) serta *ownership policy* (anti-IDOR). | `[Fakta Brief, hal. 28]` |
| **Keamanan** | NFR-SEC-05 | Password di-hash dengan `Argon2id` (atau `bcrypt` cost `>= 12`). Seluruh query aplikasi menggunakan *prepared statements*. | `[Asumsi]` |
| **Keamanan AI** | NFR-SEC-06 | AI Chatbot Text-to-SQL wajib memakai role DB `SELECT`-only, *allowlisted views*, `statement_timeout <= 3s`, `LIMIT <= 25`, isolasi tenant berbasis `SET LOCAL`, dan **zero PII** ke prompt LLM. | `[Keputusan Stakeholder]` `[Asumsi]` |
| **Kinerja** | NFR-PERF-01 | Halaman katalog SSR Blade memuat dengan LCP `<= 2,5 detik` (setelah container hangat/aktif). | `[Asumsi]` |
| **Kinerja** | NFR-PERF-02 | Waktu respons halaman/aksi standar `p95 <= 500 ms` pada beban normal (`<= 50` pengguna bersamaan). | `[Asumsi]` |
| **Kinerja** | NFR-PERF-03 | Generate PDF per order selesai `<= 3 detik`; respons AI Chatbot `<= 6 detik` (termasuk inferensi LLM cloud). | `[Asumsi]` |
| **Reliabilitas** | NFR-REL-01 | Checkout multi-vendor, pengurangan stok, dan pembatalan berjalan dalam transaksi PostgreSQL ACID dengan `SELECT ... FOR UPDATE`. | `[Asumsi]` |
| **Reliabilitas** | NFR-REL-02 | Neon PostgreSQL menyimpan histori/snapshot sesuai paket; Admin memiliki fitur ekspor backup data berkala. Redundansi *automatic switchover* penuh didokumentasikan untuk profil produksi berbayar. | `[Fakta Brief, hal. 29]` |
| **Ketersediaan** | NFR-AVL-01 | Target produksi `99,5%` (24x7). Pada paket hosting *free tier* (Render/Railway), container mengalami *sleep* saat idle (bangun ~60 detik pada Render). Tersedia halaman *maintenance fallback* (HTTP 503) ramah pengguna saat DB gagal. | `[Fakta Brief, hal. 29]` |
| **Portabilitas** | NFR-PORT-01 | Mendukung 2 versi terakhir Chrome, Edge, Firefox, Safari di Windows, Linux, macOS, Android, dan iOS. | `[Fakta Brief, hal. 26, 29]` |
| **Portabilitas** | NFR-PORT-02 | Responsif pada rentang `360px` s.d. `1440px+` (cap shell `1920px`). | `[Fakta Brief, hal. 29]` |
| **Maintainability** | NFR-MNT-01 | Mematuhi rubrik LSP Bagian II: struktur modular, PSR-12 (`Laravel Pint`), tanpa komponen *obsolete*, lisensi open-source sah, PHPDoc lengkap, dan dokumentasi *auto-generate* (`phpDocumentor`). | `[Fakta Brief, hal. 30]` |
| **Aksesibilitas** | NFR-A11Y-01 | Memenuhi WCAG 2.2 Level AA pada **kedua tema (Light & Dark)** untuk kontras, navigasi keyboard, label form, dan *focus ring*. | `[Asumsi]` |

---

## 8. Success Criteria

### 8.1 Kriteria Kelulusan Demonstrasi LSP (Wajib - Hal. 30)

**Bagian I - Demonstrasi Fungsional**
- [x] Seluruh form GUI utama berfungsi (Login terpadu, Registrasi Buyer 10 field, Registrasi Vendor, Katalog + Filter, Keranjang Marketplace, Split Checkout, Laporan PDF).
- [x] *Database seeder* berisi minimal 9-12 produk (termasuk `DrPro-012`, `DrPro-007`, `Travel-016`), kategori, merek, satuan alat, provinsi/kota, bank, serta 6 akun demo siap pakai (`admin`, 3 `vendor`, 2 `buyer`).
- [x] Pengunjung berhasil mendaftar sebagai Buyer maupun mengajukan akun Vendor.
- [x] Visitor dan Buyer dapat melihat halaman produk terisi data, menyaring kategori/merek, mengganti bahasa `ID/EN`, dan mengganti tema `Light/Dark`.
- [x] Buyer dapat menambahkan produk dari beberapa vendor ke keranjang, mengubah jumlah/menghapus, dan melihat rincian DPP + PPN `11%` + total akurat.
- [x] Buyer dapat menyelesaikan *split checkout* lintas vendor (Prepaid simulasi & Postpaid COD dengan validasi kota per vendor).
- [x] Buyer menerima notifikasi email berisi lampiran `.pdf` laporan belanja (via Mailpit di lokal / Brevo HTTP API di cloud).
- [x] AI Chatbot Text-to-SQL menjawab pertanyaan teks ringkas dengan benar dan lolos uji isolasi data antar-role/vendor.

**Bagian II - Kualitas Source Code & Dokumentasi**
- [x] ERD PostgreSQL ternormalisasi dengan snapshot order imutabel dan indeks tepat.
- [x] Penamaan dan struktur kode konsisten sesuai konvensi PHP 8.3 / Laravel & SCSS.
- [x] Akses data efisien (bebas query N+1, *eager loading*, paginasi).
- [x] Kode patuh PSR-12 (`Laravel Pint`) dan aturan kompilasi SCSS modern (`Dart Sass @use` via `vite build`).
- [x] Seluruh pustaka pihak ketiga memiliki lisensi sah (MIT/BSD/ISC/Apache-2.0) dan tercatat.
- [x] Tidak menggunakan pustaka atau fungsi *obsolete* / *deprecated*.
- [x] Data/properti, eksepsi, method/fungsi, dan class dilengkapi komentar PHPDoc terstruktur.
- [x] Dokumentasi modul berhasil di-*generate* otomatis via `phpDocumentor`.

### 8.2 Kriteria Keberhasilan Produk (Pasca-Demo)

| Metrik | Target Usulan `[Asumsi]` | Metode Pengukuran |
| :--- | :--- | :--- |
| Keberhasilan alur belanja *split order* (login s.d. checkout) | `<= 3 menit` untuk 3 produk lintas 2 vendor | Uji demo / usability |
| Keberhasilan generate & kirim email PDF | `>= 99%` (termasuk mekanisme *retry*) | Tabel `order_reports` (`email_status`) |
| Akurasi validasi aturan COD per vendor | `100%` (0 transaksi COD lintas kota lolos) | Feature test PHPUnit/Pest |
| Insiden *overselling* stok | `0` kasus pada checkout paralel | Integration test transaksi DB |
| Kebocoran data lintas tenant / PII pada AI Chatbot | `0` kasus pada skenario *prompt injection* uji | Automated security test AI module |

---

## 9. Scope & Out of Scope

### In Scope (Rilis 1 / MVP Terkonfirmasi)
- Brand `medif.in` tanpa subjudul, lokalisasi `ID / EN`, dan tema `Light / Dark mode`.
- 1 pintu login (`/login`) dengan redirect otomatis (`buyer`, `vendor`, `admin`) + *idle auto-logout* dapat dikonfigurasi.
- Registrasi Buyer (10 field, `Pay-pal id` opsional) + registrasi Vendor sederhana di halaman guest (`pending` hingga di-approve Admin).
- Akun demo siap pakai (*seeder*) untuk Admin, 2 Vendor aktif (Surabaya & Bandung), 1 Vendor pending, dan 2 Buyer.
- Katalog publik multi-vendor (terbuka bagi Visitor), filter kategori/merek/kota, detail produk (`View`).
- Keranjang belanja gaya marketplace (terkunci bagi Visitor), dikelompokkan per vendor, dengan perhitungan **PPN `+11%` terpisah**.
- *Split checkout* per vendor: Prepaid (simulasi Kartu/PayPal) dan Postpaid/COD (validasi kota sama per vendor).
- Generate Laporan Belanja `.pdf` per order vendor + pengiriman email via HTTP API (Brevo) / Mailpit lokal + unduh ulang.
- Riwayat & pembatalan pesanan sebelum `shipped` + pengembalian stok atomik.
- Profil akun pengguna + modul terpadu Feedback & Buku Tamu.
- Portal Vendor penuh (produk sendiri, proses kirim pesanan toko, rekap bulanan toko).
- Panel Admin 12 modul master data detail (termasuk `Brands` & `Units`), rekap bulanan, audit log, dan ekspor backup.
- **AI Chatbot Text-to-SQL (MVP)** untuk Visitor/Buyer, Vendor, dan Admin dengan jawaban teks ringkas + guardrail keamanan berlapis.
- Aset visual dummy terkurasi + dokumentasi kode otomatis (`phpDocumentor`).

### Out of Scope (Di Luar Rilis 1)
- Integrasi *payment gateway* produksi nyata (Midtrans/Xendit/PayPal live).
- Output chart visual, *dashboard builder*, atau ekspor CSV langsung dari AI Chatbot.
- Aplikasi mobile native (Android/iOS).
- Layanan konsultasi medis (*telemedicine*) atau unggah resep dokter.
- Integrasi verifikasi otomatis izin edar Kemenkes (AKL/AKD) ke API pemerintah.
- Chat *real-time* antar pembeli dan vendor.
- Integrasi tarif ongkir & pelacakan resi kurir otomatis (RajaOngkir/JNE/J&T).
- Voucher, diskon bertingkat, *flash sale*, dompet *escrow/payout* otomatis vendor, dan poin loyalitas.
- Multi-mata uang selain IDR (`Rp`).
