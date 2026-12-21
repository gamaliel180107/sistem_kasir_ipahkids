# Sistem Kasir Penjualan Toko Pakaian (Ipah Kids)

Aplikasi web Point of Sale (POS) berbasis **PHP 8+ MVC**. Mode kasir dan simulasi QRIS memakai koneksi database **MySQL** yang sama sesuai konfigurasi lingkungan. Skrip `Start-QRIS-Demo.ps1` memakai MySQL dan mencatat transaksi uji di database lokal yang dikonfigurasi.

## 1. Struktur Direktori
- `config/` — Konfigurasi aplikasi (`app.php`) dan database (`database.php`).
- `database/` — Skema DDL & *seed data* untuk MySQL (`schema_mysql.sql`) dan SQLite (`schema_sqlite.sql`).
- `app/Core/` — `Database`, `Router`, `Response`, `Session`.
- `app/Middleware/` — `AuthMiddleware` dan `RoleMiddleware` (RBAC `KASIR` vs `PEMILIK`).
- `app/Models/` — `User`, `Product`, `Transaction`.
- `app/Services/` — `TransactionService` (transaksi atomik + pengurangan stok bersyarat), `EscPosPrinterService` (ESC/POS + sinyal RJ-11 cash drawer), `ReportExportService` (ekspor Excel `.xls` & PDF `.pdf`).
- `app/Controllers/` — `AuthController`, `PosController`, `EmergencyTransactionController`, `ProductController`, `ReportController`.
- `views/` — Tampilan antarmuka responsif (Login, Kasir POS, Nota Susulan Darurat, Master Barang, Laporan Pendapatan).
- `public/` — Entry point (`index.php`) dan stylesheet (`assets/style.css`).
- `tests/` — Pengujian otomatis (`run_tests.php`).

## 2. Cara Menjalankan di Lokal
### Opsi A: SQLite (opsional)
```powershell
$env:DB_CONNECTION="sqlite"
php -S localhost:8000 -t public
```
Buka browser ke `http://localhost:8000`. Database `storage/database.sqlite` otomatis dibuat dan diisi *seed data* saat pertama kali diakses.

### Opsi B: MySQL (default)
1. Jalankan MySQL di XAMPP. Jika memakai instalasi baru dan database belum tersedia, impor `database/schema_mysql.sql`.
2. Set variabel lingkungan sebelum menjalankan server:
   ```powershell
   $env:DB_CONNECTION="mysql"
   $env:DB_HOST="127.0.0.1"
   $env:DB_DATABASE="ipah_kids_kasir"
   $env:DB_USERNAME="root"
   $env:DB_PASSWORD=""
   php -S localhost:8000 -t public
   ```

## 3. Akun Demo & RBAC
| Peran | Username | Password | Hak Akses |
| :--- | :--- | :--- | :--- |
| `KASIR` | `kasir1` | `kasir123` | Kasir POS, Nota Susulan Darurat. Ditolak (`403`) di `/products` dan `/reports`. |
| `PEMILIK` | `pemilik1` | `pemilik123` | Akses penuh termasuk Master Barang, Pembatalan/Koreksi Transaksi, & Laporan PDF/Excel. |

## 4. Panduan Singkat Pengujian
Jalankan pengujian otomatis:
```powershell
php tests/run_tests.php
```
Skenario pengujian manual di browser:
1. **Login & RBAC:** Login sebagai `kasir1`, coba buka `http://localhost:8000/reports` atau `/products` — sistem akan memblokir dengan **HTTP 403**. Login ulang sebagai `pemilik1` untuk mengakses seluruh menu.
2. **Scan / Input Barang:** Di `/pos`, ketik `ANK-SET-01` lalu tekan `Enter`, atau pilih barang dari *drop-down list* manual.
3. **Uang Kurang vs Cukup:** Masukkan nominal bayar lebih kecil dari total belanja — sistem menolak transaksi. Masukkan nominal >= total — transaksi tersimpan, stok berkurang, kembalian tampil, serta payload ESC/POS & sinyal RJ-11 (`\x1bp\x00\x19\xfa`) dibuat di `storage/printer_spool/`.
4. **Input Nota Susulan (SOP Darurat):** Buka `/emergency`, isi nomor nota manual (mis. `NOTA-DRT-001`), waktu aktual, item, dan pembayaran tunai, lalu simpan.
5. **Filter Laporan & Ekspor:** Login sebagai `pemilik1`, buka `/reports`, pilih preset `Harian`/`Bulanan`/`Tahunan` atau *date picker*, lalu klik **Ekspor Excel (.xls)** atau **Ekspor PDF (.pdf)**.
