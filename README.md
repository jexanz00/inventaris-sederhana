# Inventaris Sederhana — Sistem Manajemen Inventaris Barang

Aplikasi web manajemen inventaris barang berbasis **PHP 8.5 murni** dengan arsitektur **Modular MVC**, keamanan sesi & RBAC berstandar produksi menggunakan **Tailwind CSS v4**. Dirancang tanpa ketergantungan framework berat maupun runtime Node.js saat dijalankan di produksi (*zero-dependency runtime overhead*) sehingga ringan.

---

## Fitur Utama

### 1. Keamanan, Audit & Kontrol Akses Berbasis Peran (RBAC)
- **Autentikasi Session Ketat:** Proteksi *Session Fixation* (`session_regenerate_id`), cookie `HttpOnly` & `SameSite=Strict`, serta hashing password menggunakan `PASSWORD_BCRYPT` (`cost: 12`).
- **Proteksi CSRF, XSS & Hardening Produksi:** Validasi token CSRF (`hash_equals`) pada setiap mutasi data (`POST`), *output escaping* terpusat (`View::escape`), pemisahan konfigurasi environment (`.env`), blokir akses direktori sensitif via `.htaccess`, serta halaman error HTTP kustom (`403`, `404`, `419`, `500`).
- **Audit Log Aktivitas Sistem (*System Activity Trail*):** Pencatatan otomatis aktivitas penting pengguna (login berhasil/gagal, perubahan master barang/supplier, *stock opname*, manajemen akun, hingga *backup* database) lengkap dengan alamat IP dan fitur pembersihan log lama (`> 90 hari`).
- **3 Tingkat Hak Akses:**
  - `superadmin`: Akses penuh ke seluruh modul, manajemen pengguna, audit log sistem, dan *backup* database SQL.
  - `admin`: Kelola master kategori, supplier, data barang, impor CSV, *stock opname*, label QR, laporan, dan cetak dokumen.
  - `user` (Staff): Monitoring stok barang, pencatatan transaksi stok masuk/keluar, cetak label QR & bukti transaksi, serta pengaturan profil mandiri.

### 2. Operasional Inventaris & Rantai Pasok
- **Master Kategori, Supplier & Barang:** Manajemen SKU barang terhubung dengan kategori, lokasi rak, batas stok minimum, harga satuan, serta data pemasok/vendor (`kode_supplier`, PIC, kontak, dan rekap riwayat pasokan).
- **Impor Massal CSV (*Bulk Import*):** Unggah ratusan data barang sekaligus dengan validasi atomik (*all-or-nothing*), deteksi pemisah otomatis (`;` / `,`), dan template CSV siap pakai.
- **Transaksi Stok Atomik:** Pencatatan barang masuk (terintegrasi dengan pilihan Supplier) dan barang keluar menggunakan `PDO::beginTransaction()` dan *Pessimistic Locking* (`SELECT ... FOR UPDATE`) untuk mencegah *race condition* atau stok minus.
- **Stock Opname (*Stock Adjustment*):** Penyelarasan stok sistem dengan hitung fisik gudang yang tercatat otomatis sebagai mutasi penyesuaian (`OPN-...`) di buku besar.
- **Cetak Label Stiker & QR Code Barang:** Generator stiker inventaris siap cetak (format grid kertas A4 2/3/4 kolom) yang memuat kode SKU, nama barang, lokasi rak, dan QR Code otomatis untuk pemindaian cepat di gudang.

### 3. Analitik, Navigasi Cepat & Pelaporan
- **Dashboard Real-Time:** Ringkasan total SKU, unit fisik, estimasi valuasi aset, peringatan stok menipis, serta grafik tren mutasi 6 bulan terakhir (Chart.js).
- **Global Quick Search (`Ctrl + K`):** Kolom pencarian cepat terpadu di *navbar* atas untuk mencari SKU barang, kode transaksi, maupun supplier dari halaman mana pun dengan navigasi keyboard.
- **Laporan & Ekspor:** Filter mutasi berdasarkan rentang tanggal, ekspor **CSV** kompatibel Excel (`UTF-8 BOM` + `sep=;`), serta tampilan cetak **PDF / A4 Print-Friendly** untuk laporan mutasi dan bukti serah terima barang.
- **Backup Database SQL Instan:** Generator *dump* `.sql` murni via PHP PDO (*streaming batched inserts*) tanpa bergantung pada CLI `mysqldump`.

---

## Spesifikasi Teknis & Struktur Direktori

- **Backend:** PHP `^8.5` (`declare(strict_types=1)`, PSR-4 Autoloading via Composer)
- **Database:** MySQL 8.0+ / MariaDB 10.6+ (InnoDB, `utf8mb4_unicode_ci`)
- **Frontend:** Tailwind CSS v4, Chart.js & QRCode.js

```text
inventaris-app/
├── app/
│   ├── Config/             # Konfigurasi aplikasi & kredensial database (.env aware)
│   ├── Core/               # Engine inti (Router, Controller, Database, Auth, Csrf, Session, Paginator, Env, ActivityLogger, ErrorHandler)
│   └── Modules/            # Pemisahan domain bisnis Modular MVC
│       ├── Auth/           # Login & autentikasi sesi
│       ├── Barang/         # CRUD master barang, impor massal CSV & cetak label QR
│       ├── Dashboard/      # Ringkasan metrik real-time, grafik tren & global quick search
│       ├── Kategori/       # CRUD master kategori barang
│       ├── Laporan/        # Laporan mutasi, ekspor CSV & cetak A4
│       ├── Profile/        # Pengaturan profil & ubah password mandiri
│       ├── Supplier/       # CRUD master supplier / pemasok
│       ├── Transaksi/      # Stok masuk/keluar, stock opname & cetak bukti
│       └── Users/          # Manajemen pengguna, audit log sistem & backup database SQL (Superadmin)
├── database/
│   └── schema.sql          # Skema lengkap tabel & seeder akun awal
├── public/                 # Document root aplikasi (index.php, .htaccess, assets)
├── resources/
│   ├── css/                # Sumber konfigurasi Tailwind CSS v4 (input.css)
│   └── views/              # Master layout (main, auth, print), partials & halaman error HTTP
├── .env.example            # Template konfigurasi environment lokal/produksi
├── .htaccess               # Proteksi akses direktori sensitif di root proyek
└── composer.json
```

## Catatan Tambahan

Karena proyek ini mengabaikan file hasil kompilasi dan kredensial lokal (vendor/, .env, dan public/assets/css/app.css) di dalam Git, ikuti langkah berikut:

### 1. Konfigurasi Environment & Database
1. Salin file .env.example menjadi .env
2. Buat database baru di MySQL/MariaDB (misalnya: `inventaris_db`).
3. Impor struktur tabel dan akun awal dari file `database/schema.sql`.
4. Sesuaikan nilai APP_ENV, APP_URL, serta kredensial database (DB_HOST, DB_NAME, DB_USER, DB_PASS) di dalam file .env (atau langsung pada app/Config/App.php & app/Config/Database.php).

### 2. Build Asset CSS (Tailwind v4)
Jalankan perintah berikut menggunakan `npx` untuk menghasilkan file `/public/assets/css/app.css`:

```bash
# Untuk mode pengembangan (Auto-compile saat ada perubahan)
npx @tailwindcss/cli -i ./resources/css/input.css -o ./public/assets/css/app.css --watch

# Untuk sekali build (Produksi / Minified)
npx @tailwindcss/cli -i ./resources/css/input.css -o ./public/assets/css/app.css --minify
```

### 3. Jalankan Aplikasi
Arahkan Document Root web server (Apache/Nginx/Laragon) ke folder public/, lalu akses melalui browser (misalnya http://localhost/inventaris-app/public).

---

## Akun Default (Seeder Awal)

Setelah mengimpor `database/schema.sql`, gunakan kredensial bawaan berikut untuk masuk pertama kali:

| Role | Username | Password | Hak Akses |
| :--- | :--- | :--- | :--- |
| **Superadmin** | `superadmin` | `Password123!` | Akses penuh + Manajemen User & Backup DB |
| **Admin** | `admin` | `Password123!` | Kelola Barang, Kategori, Opname & Laporan |
| **User (Staff)** | `staff` | `Password123!` | Monitoring stok & Transaksi masuk/keluar |