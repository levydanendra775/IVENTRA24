# INVENTRA — Inventory Tracking A24 Warkop

Sistem informasi inventori bahan baku berbasis web untuk **A24 Warkop** dengan penerapan metode **FEFO (First Expired First Out)**, **Reorder Point (ROP)**, **Safety Stock**, notifikasi persediaan & kedaluwarsa, serta dashboard analitik multi-role.

## Teknologi
- **Backend**: PHP 8.1+ / Laravel 10
- **Database**: MySQL 8
- **Frontend**: Tailwind CSS v4 + Chart.js (Vite)

## Fitur Utama
- **Multi-Role & RBAC**: Owner, Admin Gudang/Operasional, Purchasing, Karyawan/Barista
- **Master Bahan & Supplier**: Data bahan baku Jenis Bar (`BAR-001`–`BAR-079`), database supplier, dan katalog referensi supplier
- **Perhitungan Otomatis**: Z-Score (`NORMSINV`), Safety Stock, Reorder Point (ROP), Kelompok Umur Simpan, Status Stok (`KRITIS`, `PESAN ULANG`, `MENIPIS`, `AMAN`), dan Status Kedaluwarsa (`H-7`, `H-3`, `KEDALUWARSA`)
- **Barang Masuk & Pemakaian FEFO**: Pencatatan batch masuk dengan tanggal kedaluwarsa dan pemotongan otomatis urutan FEFO saat pemakaian bahan
- **Stock Opname & Waste**: Penyesuaian stok fisik per batch dan pelacakan waste bahan kedaluwarsa/rusak
- **Rekomendasi Pembelian**: Daftar bahan di bawah ROP beserta saran jumlah beli, kontak supplier, dan status `"Sudah Dipesan"`
- **Dashboard & Laporan**: Grafik analitik Chart.js dan ekspor laporan CSV

## Cara Instalasi Lokal
1. Clone repository dan masuk ke folder proyek:
   ```bash
   git clone https://github.com/levydanendra775/IVENTRA24.git
   cd IVENTRA24
   ```
2. Install dependensi PHP dan frontend:
   ```bash
   composer install
   npm install
   npm run build
   ```
3. Salin `.env.example` menjadi `.env`, generate key, lalu sesuaikan konfigurasi database MySQL (`inventra_a24`):
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Buat database `inventra_a24` di MySQL, lalu jalankan migrasi & seeder (atau impor `database/sql/inventra_a24.sql`):
   ```bash
   php artisan migrate --seed
   ```
5. Jalankan server lokal:
   ```bash
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di browser.

## Akun Uji Coba (Password: `password123`)
| Role | Email |
| --- | --- |
| Owner | `owner@a24warkop.id` |
| Admin Gudang / Operasional | `admin@a24warkop.id` |
| Purchasing | `purchasing@a24warkop.id` |
| Karyawan / Barista | `barista@a24warkop.id` |
