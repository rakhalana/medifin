# Design System & UI Specification - medif.in

- **Nama Produk:** `medif.in` (tanpa subjudul pada logo, header, halaman login, footer, maupun kop PDF) `[Keputusan Stakeholder]`
- **Status Dokumen:** v0.2 (Baseline Terkonfirmasi)
- **Tanggal:** 2026-12-07
- **Stack Styling:** **Laravel Blade + SCSS (Dart Sass via Vite)** + CSS Custom Properties (`:root` / `[data-theme="dark"]`) + Alpine.js ringan `[Keputusan Stakeholder]`
- **Tema & Bahasa:** **Light Mode & Dark Mode** (switchable) + **Lokalisasi 2 Bahasa (`ID` / `EN`)** `[Keputusan Stakeholder]`
- **Referensi Brief:** Wireframe GUI dan template PDF halaman 26-29 di [brief](file:///D:/playground/medif.in/brief)
- **Dokumen Terkait:** [prd.md](file:///D:/playground/medif.in/docs/prd.md), [architecture.md](file:///D:/playground/medif.in/docs/architecture.md)
- **Konvensi Label:** `[Fakta Brief]` = struktur dari SRS; `[Keputusan Stakeholder]` = keputusan final pengguna; `[Asumsi]` = standar teknis UI yang diusulkan.

---

## 1. Design Concept

`medif.in` dirancang dengan konsep **Presisi Klinis yang Tenang (*Calm Clinical Precision*)**. Alat kesehatan menuntut rasa percaya, keterbacaan angka harga dan pajak (`+11% PPN`), kejelasan kota vendor untuk syarat COD, serta antarmuka yang tenang di mode terang maupun gelap.

### Mode Permukaan (*Surface Mode*)

| Permukaan / Layar | Surface Mode | Prioritas Utama |
| :--- | :--- | :--- |
| **Katalog & Detail Produk (Multi-Vendor)** | Operate-Hybrid | Pemindaian cepat foto produk dummy terkurasi, nama + SKU, merek & satuan, harga sebelum pajak (`+ PPN 11%`), nama/kota vendor, filter sidebar, serta aksi `View` dan `Buy`. |
| **Login Terpadu & Registrasi (Buyer / Vendor)** | Operate | Satu pintu masuk `/login` (redirect otomatis sesuai role), tab registrasi Buyer (10 field) & Vendor sederhana, validasi langsung, minim gangguan visual. |
| **Keranjang Marketplace & Split Checkout** | Operate | Pengelompokan item per toko vendor, angka `tabular-nums`, rincian DPP + PPN `11%` + Total, dan selector metode bayar Prepaid/COD per vendor. |
| **Portal Vendor & Panel Master Admin (12 Modul)** | Operate | Tabel master padat namun lega, aksi cepat CRUD, moderasi toko `Approve`/`Reject`, dan pencegahan aksi destruktif. |
| **Widget AI Chatbot (Text-to-SQL)** | Operate (Compact) | Panel teks ringkas dengan indikator cakupan role aktif (`Katalog Publik` / `Data Toko` / `Analitik Admin`), bebas elemen grafik berat. |
| **Laporan Belanja PDF** | Read / Print-First | Kertas A4 putih murni (`#FFFFFF`), selalu mode terang agar hemat tinta & tajam saat dicetak, memuat seluruh field brief hal. 28. |

### Prinsip Pengambilan Keputusan Desain

1. **Identitas bersih:** Logo dan wordmark menampilkan **`medif.in`** saja (titik `.` pada `medif.in` dapat memakai aksen `--color-brand-primary` atau `--color-brand-link` di dark mode) **tanpa subjudul**.
2. **Pola marketplace modern, syarat brief terpenuhi:** Keranjang dan checkout menggunakan pola pengelompokan per toko yang lazim di marketplace, sambil mempertahankan seluruh field wajib brief pada registrasi, katalog, dan laporan PDF.
3. **Satu aksi utama per area:** Setiap kartu, modal, dan ringkasan hanya memiliki satu tombol primary agar pengguna cepat bertindak.
4. **Dukungan dwibahasa (`ID / EN`) sejak awal:** Komponen navigasi, tombol, dan header tabel menyediakan ruang ekspansi teks `~25%` agar perpindahan bahasa tidak memotong atau mematahkan baris secara canggung.
5. **Tanpa bukti palsu (*Zero Fabricated Proof*):** Tidak memasang klaim statistik pemasaran, testimoni fiktif, atau logo mitra palsu. Aset produk & logo menggunakan *placeholder* dummy yang rapi dan jujur untuk kebutuhan demo.

---

## 2. Visual Direction

- **Arah Estetika:** *Technical Precision + Warm Tactile Trust*, memanfaatkan netral berona teal tipis (*tinted neutrals*) sehingga peralihan **Light Mode** dan **Dark Mode** terasa menyatu, tidak silau, dan bukan hitam pekat `#000000`.
- **Pola yang Secara Eksplisit Ditolak:**
  - Gradien biru-ke-ungu generik, teks judul bergradien, dan *neon glow*.
  - Label *eyebrow/kicker* huruf kapital berjarak lebar di atas setiap judul.
  - Kartu bersarang berlebihan (*nested card*) dan panel *glassmorphism* dekoratif.
  - Penomoran hiasan `01 / 02 / 03` tanpa makna urutan atau strip KPI pemasaran fiktif.
  - Emoji / karakter Unicode mentah sebagai pengganti ikon UI.
- **Identitas & Aset Terkurasi `[Keputusan Stakeholder]`:**
  - **Logo (`Optical Reticle Notch` + `Surgical Bevel`):** Sistem logo SVG vektor murni (*path outline* penuh, tanpa ketergantungan font, tanpa subjudul) yang terdiri atas:
    - *Primary Mark `1:1` (`96x96`):* Notched monogram `m` dengan bevel `45°` halus dan lensa *optical split-ring reticle* pada kaki kanan (`public/images/brand/medifin-mark[-dark|-mono].svg`).
    - *Wordmark Teks:* `medif.in` bergaya *Surgical Bevel* dengan *micro-notch* palang `f` dan titik `.` berbentuk *optical split-ring reticle* (`public/images/brand/medifin-wordmark[-dark|-mono].svg`).
    - *Horizontal Lockup:* Gabungan `Mark 1:1` + `Wordmark` untuk header, halaman login, dan kop PDF (`public/images/brand/medifin-lockup[-dark|-mono].svg`).
    - *Favicon:* Ikon squircle `#0F5C54` dengan monogram `#FFFFFF` dan aksen `#7CE0D3` (`public/favicon.svg`).
    - Seluruh SVG memuat kelas `.brand-ink` (`#0F1E1D` light / `#ECF3F1` dark) dan `.brand-accent` (`#0F5C54` light / `#4FD1C2` dark) agar kompatibel dengan `<img>`, DomPDF A4, maupun inline SVG Blade.
  - **Foto Produk Dummy:** Ilustrasi/foto studio berlatar netral seragam (`--color-bg-subtle`, rasio `4:3`, `object-fit: contain`, *padding* aman `16px`) untuk minimal 9-12 produk sampel termasuk `DrPro-012` (Tensimeter Digital), `DrPro-007` (Termometer Digital), dan `Travel-016` (Kursi Roda Travel). Pada dark mode, kontainer foto memakai latar lembut `#E9EFEF` atau `#192B28` (disesuaikan dengan latar gambar transparan/SVG agar instrumen tetap jelas).

---

## 3. Color Palette

Seluruh warna dideklarasikan sebagai **CSS Custom Properties** di dalam file SCSS (`resources/scss/abstracts/_tokens.scss`). Komponen SCSS **dilarang** menuliskan kode hex langsung agar pergantian tema (`[data-theme="light"]` <-> `[data-theme="dark"]`) berlangsung instan tanpa duplikasi aturan gaya.

### 3.1 Token Light Mode (`:root`, default) - Rasio Kontras Terverifikasi (WCAG 2.2)

| Token CSS | Hex | Peran | Pasangan Uji | Rasio Kontras | Status WCAG |
| :--- | :--- | :--- | :--- | :---: | :---: |
| `--color-bg-canvas` | `#F6F8F7` | Latar utama halaman | - | - | - |
| `--color-bg-surface` | `#FFFFFF` | Latar kartu, tabel, form, modal | - | - | - |
| `--color-bg-subtle` | `#EEF3F2` | Latar tray foto produk, header/hover tabel | - | - | - |
| `--color-bg-elevated` | `#FFFFFF` | Dropdown, popover, widget chatbot | - | - | - |
| `--color-text-primary` | `#0F1E1D` | Judul, teks utama, angka harga | di `#FFFFFF` / `#F6F8F7` | `17.16:1` / `16.09:1` | AAA |
| `--color-text-secondary` | `#3F5451` | Deskripsi, label sekunder, sel tabel | di `#FFFFFF` / `#F6F8F7` | `8.08:1` / `7.58:1` | AAA |
| `--color-text-muted` | `#526764` | Teks bantu form, *placeholder*, timestamp | di `#FFFFFF` / `#F6F8F7` | `6.03:1` / `5.65:1` | AA |
| `--color-brand-primary` | `#0F5C54` | Tombol utama (`Buy`, `Login`, `Submit`) | teks `#FFFFFF` di atasnya | `7.84:1` | AAA |
| `--color-brand-hover` | `#0B4640` | State hover tombol utama | teks `#FFFFFF` di atasnya | `10.69:1` | AAA |
| `--color-brand-ink` | `#FFFFFF` | Warna teks di atas `--color-brand-primary` | di `#0F5C54` | `7.84:1` | AAA |
| `--color-brand-link` | `#0F5C54` | Tautan inline, tab aktif, titik logo | di `#FFFFFF` | `7.84:1` | AAA |
| `--color-brand-soft` | `#E6F1EF` | Latar kategori aktif, chip COD valid | teks `#0F5C54` di atasnya | `6.79:1` | AA |
| `--color-brand-soft-text` | `#0F5C54` | Teks pada chip/badge brand soft | di `#E6F1EF` | `6.79:1` | AA |
| `--color-border-subtle` | `#C6D2D0` | Garis pemisah dekoratif, tepi kartu | di `#FFFFFF` | `1.55:1` | Dekoratif |
| `--color-border-strong` | `#7E928F` | Tepi input form, checkbox, radio, select | di `#FFFFFF` | `3.28:1` | AA Non-Text |
| `--color-success` | `#157347` | Aksi konfirmasi sukses | teks `#FFFFFF` di atasnya | `5.87:1` | AA |
| `--color-success-soft` | `#E8F5EE` | Badge `paid`, `approved`, `delivered` | teks `#0F5132` di atasnya | `8.35:1` | AAA |
| `--color-warning-soft` | `#FEF3C7` | Badge `pending`, stok menipis, idle warning | teks `#92400E` di atasnya | `6.37:1` | AA |
| `--color-danger` | `#B42318` | Aksi hapus/batal/tolak | teks `#FFFFFF` di atasnya | `6.57:1` | AA |
| `--color-danger-text` | `#B42318` | Teks error inline di atas surface | di `#FFFFFF` | `6.57:1` | AA |
| `--color-danger-soft` | `#FEECEB` | Badge `cancelled`, `rejected`, banner error | teks `#912018` di atasnya | `7.60:1` | AAA |
| `--color-info-soft` | `#EFF6FF` | Badge `processing`, `shipped` | teks `#1D4ED8` di atasnya | `6.16:1` | AA |

### 3.2 Token Dark Mode (`[data-theme="dark"]`) - Rasio Kontras Terverifikasi (WCAG 2.2)

| Token CSS | Hex | Peran | Pasangan Uji | Rasio Kontras | Status WCAG |
| :--- | :--- | :--- | :--- | :---: | :---: |
| `--color-bg-canvas` | `#0B1413` | Latar utama halaman gelap berona teal | - | - | - |
| `--color-bg-surface` | `#12201E` | Latar kartu, tabel, form, modal | - | - | - |
| `--color-bg-subtle` | `#192B28` | Header/hover tabel, chip netral | - | - | - |
| `--color-bg-elevated` | `#1E3330` | Dropdown, popover, widget chatbot | - | - | - |
| `--color-text-primary` | `#ECF3F1` | Judul, teks utama, angka harga | di `#12201E` / `#0B1413` | `14.91:1` / `16.60:1` | AAA |
| `--color-text-secondary` | `#B5C7C3` | Deskripsi, label sekunder, sel tabel | di `#12201E` / `#0B1413` | `9.53:1` / `10.61:1` | AAA |
| `--color-text-muted` | `#8FA5A0` | Teks bantu form, *placeholder*, timestamp | di `#12201E` / `#0B1413` | `6.44:1` / `7.17:1` | AA / AAA |
| `--color-brand-primary` | `#2FA89B` | Tombol utama mode gelap | teks `#071614` di atasnya | `6.35:1` | AA |
| `--color-brand-hover` | `#43BEB0` | State hover tombol utama | teks `#071614` di atasnya | `8.14:1` | AAA |
| `--color-brand-ink` | `#071614` | Warna teks di atas `--color-brand-primary` | di `#2FA89B` | `6.35:1` | AA |
| `--color-brand-link` | `#4FD1C2` | Tautan inline, tab aktif, focus ring | di `#12201E` | `8.98:1` | AAA |
| `--color-brand-soft` | `#143531` | Latar kategori aktif, chip COD valid | teks `#7CE0D3` di atasnya | `8.50:1` | AAA |
| `--color-brand-soft-text` | `#7CE0D3` | Teks pada chip/badge brand soft | di `#143531` | `8.50:1` | AAA |
| `--color-border-subtle` | `#253A37` | Garis pemisah dekoratif, tepi kartu | di `#12201E` | `1.39:1` | Dekoratif |
| `--color-border-strong` | `#5E7A75` | Tepi input form, checkbox, radio, select | di `#12201E` | `3.61:1` | AA Non-Text |
| `--color-success` | `#34B37E` | Aksi konfirmasi sukses | teks `#071614` di atasnya | `6.96:1` | AA |
| `--color-success-soft` | `#123325` | Badge `paid`, `approved`, `delivered` | teks `#7EE2B8` di atasnya | `8.82:1` | AAA |
| `--color-warning-soft` | `#382A0E` | Badge `pending`, stok menipis, idle warning | teks `#FCD34D` di atasnya | `9.67:1` | AAA |
| `--color-danger` | `#B42318` | Aksi hapus/batal/tolak | teks `#FFFFFF` di atasnya | `6.57:1` | AA |
| `--color-danger-text` | `#FDA29B` | Teks error inline di atas surface gelap | di `#12201E` | `8.65:1` | AAA |
| `--color-danger-soft` | `#3A1716` | Badge `cancelled`, `rejected`, banner error | teks `#FDA29B` di atasnya | `8.23:1` | AAA |
| `--color-info-soft` | `#152847` | Badge `processing`, `shipped` | teks `#93C5FD` di atasnya | `8.16:1` | AAA |

### 3.3 Deklarasi Token SCSS & Pencegahan FOUC

```scss
// resources/scss/abstracts/_tokens.scss
:root,
[data-theme='light'] {
  color-scheme: light;
  --color-bg-canvas: #f6f8f7;
  --color-bg-surface: #ffffff;
  --color-bg-subtle: #eef3f2;
  --color-bg-elevated: #ffffff;
  --color-text-primary: #0f1e1d;
  --color-text-secondary: #3f5451;
  --color-text-muted: #526764;
  --color-brand-primary: #0f5c54;
  --color-brand-hover: #0b4640;
  --color-brand-ink: #ffffff;
  --color-brand-link: #0f5c54;
  --color-brand-soft: #e6f1ef;
  --color-brand-soft-text: #0f5c54;
  --color-border-subtle: #c6d2d0;
  --color-border-strong: #7e928f;
  --color-focus-ring: #0f5c54;
  --color-success: #157347;
  --color-success-ink: #ffffff;
  --color-success-soft: #e8f5ee;
  --color-success-text: #0f5132;
  --color-warning-soft: #fef3c7;
  --color-warning-text: #92400e;
  --color-danger: #b42318;
  --color-danger-ink: #ffffff;
  --color-danger-text: #b42318;
  --color-danger-soft: #feeceb;
  --color-danger-soft-text: #912018;
  --color-info-soft: #eff6ff;
  --color-info-text: #1d4ed8;
}

[data-theme='dark'] {
  color-scheme: dark;
  --color-bg-canvas: #0b1413;
  --color-bg-surface: #12201e;
  --color-bg-subtle: #192b28;
  --color-bg-elevated: #1e3330;
  --color-text-primary: #ecf3f1;
  --color-text-secondary: #b5c7c3;
  --color-text-muted: #8fa5a0;
  --color-brand-primary: #2fa89b;
  --color-brand-hover: #43beb0;
  --color-brand-ink: #071614;
  --color-brand-link: #4fd1c2;
  --color-brand-soft: #143531;
  --color-brand-soft-text: #7ce0d3;
  --color-border-subtle: #253a37;
  --color-border-strong: #5e7a75;
  --color-focus-ring: #4fd1c2;
  --color-success: #34b37e;
  --color-success-ink: #071614;
  --color-success-soft: #123325;
  --color-success-text: #7ee2b8;
  --color-warning-soft: #382a0e;
  --color-warning-text: #fcd34d;
  --color-danger: #b42318;
  --color-danger-ink: #ffffff;
  --color-danger-text: #fda29b;
  --color-danger-soft: #3a1716;
  --color-danger-soft-text: #fda29b;
  --color-info-soft: #152847;
  --color-info-text: #93c5fd;
}
```

- **Script anti-FOUC:** Sisipkan `<script>` sinkron mini (`< 10` baris) di `<head>` layout Blade untuk membaca `localStorage.getItem('medifin_theme')` (atau `window.matchMedia('(prefers-color-scheme: dark)')`) dan menetapkan `document.documentElement.dataset.theme` sebelum CSS selesai di-paint.
- **Permukaan browser:** `::selection` memakai `var(--color-brand-soft)` & `var(--color-text-primary)`, `caret-color: var(--color-brand-link)`, `text-underline-offset: 0.2em`.

---

## 4. Typography

Menggunakan **2 keluarga font** dummy/terkurasi (self-hosted atau Google Fonts dengan `font-display: swap`):
- **Utama (Heading & Body UI):** `Plus Jakarta Sans` (`system-ui, -apple-system, "Segoe UI", sans-serif`).
- **Monospace Khusus Data/Kode:** `IBM Plex Mono` (`ui-monospace, SFMono-Regular, monospace`), **hanya** untuk kode SKU (`DrPro-012`), nomor pesanan (`ORD-...`), nomor grup checkout (`CHK-...`), dan cuplikan kode audit Admin.
- **Laporan PDF (DomPDF):** `DejaVu Sans` / `Plus Jakarta Sans` TTF lokal di `storage/fonts/` agar render konsisten tanpa koneksi eksternal.

### Skala Tipografi

| Token | Ukuran (Desktop / Mobile) | Line Height | Bobot | Tracking | Penggunaan |
| :--- | :--- | :---: | :---: | :---: | :--- |
| `--text-display` | `2rem (32px)` / `1.625rem (26px)` | `1.2` | `700` | `-0.025em` | Judul halaman utama, sambutan Login |
| `--text-h1` | `1.5rem (24px)` / `1.375rem (22px)` | `1.25` | `700` | `-0.02em` | Judul layar (`Katalog`, `Keranjang`, `Master Produk`) |
| `--text-h2` | `1.25rem (20px)` / `1.125rem (18px)` | `1.3` | `600` | `-0.015em` | Judul grup vendor, panel ringkasan, bagian form |
| `--text-h3` | `1.0625rem (17px)` | `1.35` | `600` | `-0.01em` | Nama produk pada kartu dan tabel |
| `--text-body` | `1rem (16px)` | `1.55` | `400` | `0` | Deskripsi produk, input form, balasan chatbot |
| `--text-body-sm` | `0.875rem (14px)` | `1.5` | `400 / 500` | `0` | Label form, header tabel, item sidebar, tombol |
| `--text-caption` | `0.75rem (12px)` | `1.4` | `500` | `0` | Info `+ PPN 11%`, teks bantu/error, badge status |
| `--text-code` | `0.8125rem (13px)` | `1.4` | `500` | `0` | SKU (`DrPro-012`), ID transaksi, `user_code` |

### Disiplin Tipografi
- **Panjang baris:** Paragraf deskripsi dan isi buku tamu dibatasi `65ch-75ch`.
- **Angka tabular:** Seluruh harga `Rp`, DPP, PPN `11%`, kuantitas, subtotal, dan angka tabel menggunakan `font-variant-numeric: tabular-nums`.
- **Gaya huruf:** Gunakan *sentence case* untuk navigasi, label, tombol, dan header tabel (baik ID maupun EN).
- **Anti-overflow teks:** `text-wrap: balance` pada heading dan `overflow-wrap: break-word; min-width: 0` pada item flex/grid.

---

## 5. Spacing

Menggunakan grid dasar **4px** (`0.25rem`) melalui variabel CSS & mixin SCSS (`@use`):

| Token | Nilai | Penggunaan Utama |
| :--- | :---: | :--- |
| `--space-1` | `4px` | Jarak ikon dengan teks rapat, celah mikro label |
| `--space-2` | `8px` | Jarak label ke input, jarak antar chip/badge |
| `--space-3` | `12px` | *Padding* tombol vertikal, jarak elemen dalam kartu |
| `--space-4` | `16px` | *Padding* kartu kompak, *gap* form standar, margin sisi mobile |
| `--space-5` | `20px` | *Padding* kartu produk, jarak baris grup vendor |
| `--space-6` | `24px` | *Gap* grid produk desktop, *padding* panel form/sidebar |
| `--space-8` | `32px` | Jarak antar bagian dalam satu halaman |
| `--space-12` | `48px` | Jarak vertikal atas/bawah halaman utama |

- Rasio jarak atas vs bawah heading minimal `1.5:1` (mis. `margin-block: 32px 12px`).
- Lebar konten utama storefront: `max-width: 1280px`; batas shell layar lebar: `max-width: 1920px`.
- Area konten panel Admin & Vendor: `max-width: 1440px` di sebelah sidebar `256px` agar tabel master data tetap lega.

---

## 6. Border Radius

| Token | Nilai | Penggunaan |
| :--- | :---: | :--- |
| `--radius-xs` | `4px` | Checkbox, tag SKU / satuan kecil |
| `--radius-sm` | `6px` | Input teks, dropdown, tombol kecil, item sidebar aktif, *switcher* `ID/EN` |
| `--radius-md` | `8px` | Tombol standar (`Buy`, `View`, `Login`), alert inline, gelembung pesan chatbot |
| `--radius-lg` | `12px` | Kartu produk, grup keranjang vendor, kontainer tabel, panel login |
| `--radius-xl` | `16px` | Modal konfirmasi, panel widget AI Chatbot, drawer |
| `--radius-full` | `9999px` | Badge status (*pill*), tombol FAB chatbot, tombol radio |

**Aturan Radius Bersarang:** `radius_dalam = max(4px, radius_luar - padding_jarak)` (mis. kartu `12px` dengan padding `12px` menggunakan bingkai foto `6px-8px`).

---

## 7. Shadows / Blur

Pemisahan permukaan bertumpu pada kontras warna lapisan dan border `1px solid var(--color-border-subtle)`. Pada **Dark Mode**, bayangan diperkuat tipis dan ditambah tepi border jelas agar panel melayang tidak tenggelam.

| Token | Light Mode | Dark Mode | Penggunaan |
| :--- | :--- | :--- | :--- |
| `--shadow-none` | `none` | `none` | Tabel, sidebar statis, tampilan cetak PDF |
| `--shadow-xs` | `0 1px 2px rgba(15, 30, 29, 0.05)` | `0 1px 2px rgba(0, 0, 0, 0.30)` | Kartu produk default, grup keranjang |
| `--shadow-sm` | `0 4px 12px rgba(15, 30, 29, 0.07)` | `0 4px 14px rgba(0, 0, 0, 0.38)` | Hover kartu, dropdown menu |
| `--shadow-md` | `0 12px 28px rgba(15, 30, 29, 0.12)` | `0 14px 32px rgba(0, 0, 0, 0.50)` | Modal, drawer mobile, panel AI Chatbot, toast |

### Aturan Blur (Hanya Layering Fungsional)
- **Sticky header:** `backdrop-filter: blur(8px)` dengan latar semi-transparan (`rgba(255, 255, 255, 0.90)` di light; `rgba(18, 32, 30, 0.90)` di dark).
- **Backdrop modal/drawer:** `background: rgba(11, 20, 19, 0.52); backdrop-filter: blur(2px);`.
- **Dilarang:** *Glassmorphism* pada kartu produk/form, *neon glow*, atau *hard-offset shadow*.

---

## 8. Components

Konvensi penamaan kelas SCSS memakai **BEM ringkas** (`mf-` *prefix* opsional atau nama blok jelas, mis. `.product-card`, `.product-card__media`, `.product-card--out-of-stock`) dan dibungkus sebagai **Blade Components** (`<x-ui.button>`, `<x-ui.badge>`, `<x-ui.input>`, `<x-ui.modal>`, `<x-product.card>`).

### 8.1 Navigasi & Shell
- **Header Storefront (`height: 64px`):**
  - Kiri: Logo **`medif.in`** (tanpa subjudul).
  - Tengah: Kolom pencarian produk (nama, SKU, merek).
  - Kanan: Tautan `Katalog`, tautan `Buka Toko` (khusus Visitor, mengarah ke tab daftar Vendor), *switcher* bahasa `ID | EN`, tombol *toggle* tema `Light / Dark`, tombol `Keranjang` dengan penghitung `tabular-nums`, serta `Login` / menu akun (`Pesanan Saya`, `Profil`, `Feedback`, `Logout`).
- **Sidebar Vendor (`width: 248px`):** `Dashboard`, `Produk Saya`, `Pesanan & Pengiriman`, `Rekap Bulanan`, `Profil Toko`, plus pintasan `Lihat Storefront`.
- **Sidebar Admin (`width: 256px`, 4 kelompok rapi agar tidak penuh):**
  - *Utama:* `Dashboard`, `Rekap Bulanan`.
  - *Transaksi & Toko:* `Persetujuan & Daftar Vendor`, `Pesanan & Pengiriman`, `Produk Lintas Vendor`.
  - *Master Data:* `Users & Roles`, `Kategori`, `Merek (Brands)`, `Satuan Alat (Units)`, `Provinsi & Kota`, `Metode Bayar & Bank`.
  - *Sistem:* `Buku Tamu & Feedback`, `Pajak & Pengaturan`, `Audit Logs & Backup`.

### 8.2 Tombol (*Buttons*)
- **Primary (`--color-brand-primary`, teks `--color-brand-ink`):** Satu aksi utama per area (`Login`, `Submit`, `Buy`, `Checkout`, `Approve`). Tinggi min `40px` (`44px` di sentuh).
- **Secondary (Outline `--color-border-strong`):** `View`, `Lanjut Belanja`, `Unduh PDF`, `Reset Filter`.
- **Ghost / Subtle:** `Clear`, *toggle* tema, *toggle* bahasa, tutup drawer.
- **Destructive (`--color-danger`):** Hapus item, batalkan pesanan, tolak vendor, hapus entri buku tamu (wajib modal konfirmasi untuk aksi permanen).

### 8.3 Halaman Login Terpadu (`/login`, Ref: Brief Hal. 26)
- Kartu terpusat (`max-width: 440px`), muat nyaman di viewport `1280x800`.
- Elemen: Wordmark **`medif.in`** (tanpa subjudul), judul sambutan (ID: *Masuk ke akun Anda* / EN: *Sign in to your account*), input `User ID` (username/email), input `Password` + *toggle* tampil/sembunyi, tombol penuh `Login`, tautan sekunder ke `Daftar sebagai Buyer` dan `Buka Toko (Vendor)`.
- **Panel Bantuan Akun Demo (`APP_DEMO_MODE=true`):** Accordion lipat halus di bawah kartu yang menampilkan daftar akun demo (`admin`, `vendor_sby`, `vendor_bdg`, `vendor_pending`, `buyer_sby`) untuk memudahkan pengujian/asesmen (otomatis tersembunyi di mode produksi).

### 8.4 Form Registrasi Guest (`/register`, Ref: Brief Hal. 26)
- Kartu bersih (`max-width: 720px`) dengan **2 tab terstruktur**:
  1. **Tab Buyer (default, 10 field brief):** `Username`, `Password`, `Retype-Password`, `E-mail`, `Date of birth`, `Gender` (radio), `Address` (textarea), `City` (select kota Indonesia), `Contact no`, `Pay-pal id` (ditandai `Opsional`). Aksi bawah: `Submit` & `Clear`.
  2. **Tab Vendor (sederhana & masuk akal):** *Bagian 1 - Akun:* `Username`, `E-mail`, `Password`, `Retype-Password`, `Contact no`. *Bagian 2 - Info Toko:* `Nama Toko`, `Kota Toko`, `Alamat Toko`, `Deskripsi Singkat`, `Bank & No. Rekening` (opsional). Info banner lembut: *"Pengajuan toko akan ditinjau Administrator sebelum produk dapat tayang."* Aksi bawah: `Ajukan Toko` & `Clear`.

### 8.5 Kartu Produk & Sidebar Filter (Ref: Brief Hal. 27)
- **Layout Katalog:** Area kiri `minmax(0, 1fr)` berisi grid **3 kolom** desktop (`repeat(3, minmax(0, 1fr))`), sidebar kanan `264px` (*sticky*) berisi: `Kategori Produk`, filter `Merek`, filter `Kota Toko`, dan tombol `Reset Filter`.
- **Isi Kartu Produk:**
  1. Foto `4:3` terkurasi di atas `--color-bg-subtle`.
  2. Baris meta: SKU monospaced (`DrPro-012`) + merek (`DrPro`).
  3. Nama produk (maks. 2 baris `line-clamp`).
  4. Baris vendor: ikon toko + nama toko singkat + kota (chip `COD` bila kota user sama).
  5. Harga sebelum pajak (`Rp 180.000`, `tabular-nums`, tebal) + satuan (`/ unit`) + caption `+ PPN 11%` + indikator stok.
  6. Dua tombol sejajar: `View` (Secondary) dan `Buy` (Primary, `disabled` jika stok `0`).

### 8.6 Keranjang Belanja Gaya Marketplace (`/cart`)
- Tata letak 2 kolom di desktop: daftar keranjang kiri (`minmax(0, 1fr)`) + panel ringkasan kanan (`340px`, *sticky*).
- **Kartu Grup per Vendor:**
  - Header toko: checkbox pilih semua item toko, nama vendor, badge kota (`Surabaya`), dan indikator COD (`COD Tersedia` / `Khusus Prepaid`).
  - Baris item: checkbox item, thumbnail `64x64`, Nama Produk + SKU (`IBM Plex Mono`) + merek + satuan, Harga Satuan (pre-tax), stepper kuantitas (`-` `[n]` `+` sesuai stok), Subtotal baris, dan tombol ikon `Hapus`.
- **Panel Ringkasan Belanja:**
  - Jumlah item terpilih & jumlah pesanan yang akan dibuat (mis. `3 produk dari 2 toko`).
  - `Subtotal Produk (DPP): Rp 1.520.000`
  - `PPN (11%): Rp 167.200`
  - Garis pemisah + `Total Pembayaran: Rp 1.687.200`
  - Tombol penuh `Lanjut ke Checkout`.

### 8.7 Split Checkout (`/checkout`)
- Bagian atas: konfirmasi `Alamat Pengiriman` & `Kota Pengiriman` (default dari profil, bisa diubah per checkout; mengubah kota langsung memperbarui status kelayakan COD setiap vendor).
- Kartu terpisah **per Vendor** (`Pesanan 1 dari 2 - Prima Medika Surabaya`, dst.):
  - Ringkasan item + subtotal vendor + PPN `11%` vendor + total vendor.
  - 2 kartu radio metode bayar:
    1. **Prepaid (Simulasi):** pilih sub-metode (`Kartu Debit/Kredit` + pilih bank master + 4 digit dummy, atau `PayPal` + input ID), serta pilihan skenario demo (`Simulasi Sukses` / `Simulasi Gagal`).
    2. **Postpaid (COD / Bayar di Tempat):** aktif jika `kota kirim == kota vendor`; jika beda, `disabled` dengan teks alasan eksplisit.
- Panel kanan: total gabungan seluruh vendor + tombol `Konfirmasi & Buat Pesanan` (dilengkapi pencegahan klik ganda).

### 8.8 Widget AI Chatbot Text-to-SQL (Floating Drawer)
- **Tombol pemicu:** Tombol melayang di kanan bawah (`48x48px` atau *pill* kompak bertuliskan `Tanya AI` / `Ask AI` dengan ikon `message-square-text`), aman dari elemen footer & tidak menutupi tombol checkout di mobile.
- **Panel Chat (`width: 380px`, `max-height: 560px` di desktop; full-width sheet di mobile):**
  - Header: judul `Asisten Data`, badge cakupan role aktif (`Katalog Publik`, `Katalog & Pesanan Saya`, `Data Toko Anda`, atau `Analitik Admin`), tombol `Reset` & `Tutup`.
  - Isi pesan: teks ringkas bersih (dukungan daftar bernomor & tabel teks kompak scroll horizontal untuk hasil multi-baris, **tanpa chart**).
  - Starter chips (2-3 contoh pertanyaan sesuai role aktif, mis. Visitor: *"Termometer di Surabaya?"*; Vendor: *"Stok di bawah 5?"*; Admin: *"Omzet bulan ini per vendor?"*).
  - Footer: input teks `1` baris (maks. 300 karakter) + tombol kirim.

### 8.9 Template Laporan Belanja PDF (A4 Print-First, Ref: Brief Hal. 28)
- Selalu latar putih `#FFFFFF`, tinta `#0F1E1D`, garis `#7E928F` (tidak terpengaruh dark mode browser).
- Margin `16mm`, ukuran **A4 Portrait**, 1 file per order vendor.
- Header: wordmark **`medif.in`** (tanpa subjudul), nama toko vendor + kota di kanan, judul `Laporan Belanja Anda` (`Your Shopping Report` untuk EN).
- Grid metadata 2 kolom:
  - Kiri: `User ID`, `Nama`, `Alamat`, `No HP`.
  - Kanan: `No. Pesanan`, `Tanggal`, `ID Paypal`, `Nama Bank`, `Cara Bayar (Prepaid/Postpaid)`.
- Tabel item: `No.`, `Nama Produk & ID`, `Satuan`, `Harga Satuan`, `Jumlah`, `Subtotal`.
- Footer rincian angka: `Subtotal (Sebelum Pajak)`, `PPN (11%)`, `Total Belanja`.
- Kanan bawah: `TANDATANGAN TOKO` (nama vendor + kode stempel digital).

---

## 9. Interaction Principles

1. **Label aksi spesifik:** Gunakan kata kerja jelas (`Tambah ke Keranjang`, `Setujui Toko`, `Kirim Ulang PDF`, `Batalkan Pesanan`).
2. **Validasi tepat waktu:** Validasi HTML5/klien saat *blur* + validasi otoritatif Laravel `FormRequest` saat *submit*, dengan fokus otomatis ke field error pertama dan daftar ringkasan error aksesibel.
3. **Konfirmasi khusus aksi berisiko:** Tambah/ubah qty keranjang langsung berjalan; hapus produk/master data, tolak/suspend vendor, batalkan pesanan, dan hapus buku tamu wajib dialog konfirmasi dengan dampak eksplisit.
4. **Cegah kirim ganda:** Tombol `Login`, `Submit`, `Konfirmasi & Buat Pesanan`, dan tombol kirim chat beralih ke `disabled` + status *loading* selama permintaan berlangsung.
5. **Umpan balik *idle auto-logout*:** Modal peringatan muncul sebelum sesi habis (sesuai pengaturan Admin, default 2 menit sebelum timeout) dengan hitung mundur `tabular-nums`, tombol `Perpanjang Sesi`, dan `Logout`.
6. **Switch bahasa & tema tanpa kehilangan konteks:** Mengganti tema terjadi langsung di klien tanpa reload; mengganti bahasa mengarahkan kembali (`redirect()->back()`) ke URL yang sama dengan query filter tetap terjaga.

---

## 10. Animation / Transition

### Token Durasi & Easing

| Token | Nilai | Penggunaan |
| :--- | :--- | :--- |
| `--duration-fast` | `120ms` | Hover tombol, fokus input, switch tab/bahasa/tema |
| `--duration-base` | `180ms` | Hover kartu produk, buka dropdown, muncul toast |
| `--duration-slow` | `240ms` | Buka/tutup drawer filter mobile, modal konfirmasi, panel AI Chatbot |
| `--ease-standard` | `cubic-bezier(0.2, 0, 0, 1)` | Seluruh transisi standar |

### Aturan Teknis Animasi
- Hanya animasikan `transform`, `opacity`, `clip-path`, `color`, `background-color`, dan `border-color`.
- **Dilarang** menggunakan `transition: all` atau menganimasikan properti *layout* (`width`, `height`, `top`, `left`, `margin`).
- Matikan transisi sesaat saat inisialisasi tema pertama kali agar tidak terjadi efek *fade* acak saat page load.
- Wajib menyertakan aturan global aksesibilitas gerak:

```scss
@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.01ms !important;
    scroll-behavior: auto !important;
  }
}
```

---

## 11. Responsive Behavior

### Breakpoints (Mixin SCSS `respond-to($bp)`)

| Nama | Rentang Lebar | Grid Produk | Sidebar Filter / Admin | Keranjang & Tabel |
| :--- | :--- | :---: | :--- | :--- |
| **Mobile** | `360px - 639px` | `1 kolom` | Drawer penuh via tombol `Filter` / `Menu` | Baris keranjang jadi kartu kompak bertumpuk; ringkasan total di bawah |
| **Tablet** | `640px - 1023px` | `2 kolom` | Drawer geser samping | Tabel master scroll horizontal halus dengan kolom aksi mudah dijangkau |
| **Desktop** | `1024px - 1439px` | `3 kolom` | Sidebar kanan tetap (`264px`, *sticky*) | Keranjang 2 kolom (daftar + ringkasan sticky); tabel penuh |
| **Wide Desktop** | `>= 1440px` (cap `1920px`) | `3 kolom` (konten `1280px`) | Sidebar tetap (`264px` / `256px`) | Gutter membesar proporsional tanpa meregangkan teks |

### Aturan Anti-Overflow
- Gunakan `overflow-x: clip` pada `html, body` (menjaga `position: sticky` tetap aktif).
- Hindari `width: 100vw`.
- Gunakan `minmax(0, 1fr)` pada seluruh track CSS Grid.

---

## 12. Accessibility

Target kepatuhan: **WCAG 2.2 Level AA** untuk **Light Mode** maupun **Dark Mode**.

1. **HTML Semantik:** Gunakan `<header>`, `<nav>`, `<main>`, `<aside>`, `<button>`, `<a href>`, `<table>` + `<th scope="col">`, `<form>`, `<fieldset>`, `<legend>`.
2. **Label & Error Form:** Semua kontrol form wajib memiliki `<label for="...">`, `aria-describedby`, dan `aria-invalid="true"` saat gagal validasi.
3. **Navigasi Keyboard:** Seluruh alur belanja, portal vendor, master admin, switcher `ID/EN` & `Light/Dark`, serta panel AI Chatbot dapat diakses penuh via `Tab`, `Shift+Tab`, `Enter`, `Space`, dan `Escape`. Sediakan tautan *skip-to-content*.
4. **Indikator Fokus:** `:focus-visible { outline: 2px solid var(--color-focus-ring); outline-offset: 2px; }` (kontras `7.84:1` di light, `8.98:1` di dark).
5. **Target Sentuh:** Minimum `40x40px` di desktop dan `44x44px` di mobile.
6. **Status Dinamis:** Toast, update total keranjang, peringatan *idle timeout*, dan balasan baru AI Chatbot diumumkan dengan `aria-live="polite"` (error kritis memakai `role="alert"`).
7. **Tidak Bergantung Warna Saja:** Setiap badge status dan indikator COD wajib memadukan warna, teks lokal (`ID`/`EN`), dan ikon pembeda.
8. **Atribut Bahasa Dokumen:** `<html lang="{{ app()->getLocale() }}">` diperbarui dinamis agar *screen reader* membaca pelafalan `id` atau `en` dengan benar.

---

## 13. Empty State / Loading State / Error State

| Layar / Komponen | Empty State | Loading State | Error State |
| :--- | :--- | :--- | :--- |
| **Katalog Produk** | *"Belum ada produk sesuai filter."* + tombol `Reset Filter`. | State loading halus / transisi filter tanpa *layout shift*. | Alert inline + tombol `Muat Ulang`. |
| **Keranjang Belanja** | *"Keranjang Anda masih kosong."* + tombol `Jelajahi Katalog`. | Disabled stepper + spinner mini `16px` pada item yang diperbarui. | Highlight baris item + pesan stok aktual bila stok berkurang. |
| **Split Checkout & Email PDF** | Redirect aman ke `/cart` jika tidak ada item terpilih. | Tombol `Memproses pesanan...` (*disabled*) selama transaksi & render PDF. | Prepaid gagal: opsi ulangi bayar. Email API gagal: *"Pesanan tersimpan, email PDF tertunda."* + tombol `Unduh PDF` & `Kirim Ulang Email`. |
| **Portal Vendor (Pending/Rejected)** | Halaman status bersih menampilkan badge `Menunggu Persetujuan` (atau alasan penolakan dari Admin). | - | Banner info bila produk tidak bisa ditambah sebelum toko `approved`. |
| **Panel Admin Master Data** | *"Belum ada data [entitas]."* + tombol `+ Tambah`. | Disabled tombol aksi saat submit. | Alert inline penyebab (mis. gagal menghapus merek/satuan karena masih dipakai produk). |
| **AI Chatbot Text-to-SQL** | Pesan sambutan singkat + 2-3 chip contoh pertanyaan sesuai role. | Indikator teks *"Menganalisis data..."* (`aria-live="polite"`). | Pesan sopan untuk: (a) luar cakupan/akses ditolak, (b) kuota LLM sedang penuh (`429`), (c) query timeout (`> 3s`). |
| **Gangguan Server / DB (Brief Hal. 29)** | - | - | Halaman fallback penuh `503` (tanpa bergantung koneksi DB, tetap menghormati tema tersimpan) + tombol `Coba Lagi`. |

---

## 14. Iconography

- **Set Ikon Tunggal:** **Lucide Icons** (lisensi **ISC**, sah untuk rubrik LSP Bagian II poin 5), dirender sebagai **Blade SVG Component inline** (`<x-ui.icon name="shopping-cart" />`) agar ringan tanpa bundle JS besar dan otomatis mengikuti `currentColor` di Light & Dark Mode.
- **Spesifikasi Visual:** `stroke-width: 1.75` (`16-20px`), `1.5` (`>= 24px`), `stroke-linecap: round`, `stroke-linejoin: round`, `fill: none`.
- **Skala Ukuran:** `16px` (tombol, badge, input error), `20px` (header, sidebar, aksi tabel, switcher tema), `24px` (header panel, kartu metode bayar), `40-48px` (empty state & halaman `503`).
- **Aksesibilitas:** Ikon pendamping teks memakai `aria-hidden="true"`; tombol khusus ikon wajib memiliki `aria-label` dwibahasa (`ID`/`EN`). Dilarang mencampur gaya ikon berbeda atau emoji.
