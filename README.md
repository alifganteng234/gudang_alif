# Gudang Pratama — Sistem Informasi Gudang

Aplikasi web manajemen gudang berbasis PHP (PDO/MySQL) untuk tugas/sertifikasi BNSP Pemrogram Junior: login dengan hak akses (admin & staff gudang), data barang, kategori, supplier, transaksi barang masuk/keluar dengan stok otomatis, dashboard, dan laporan.

## Fitur

- Login aman (`password_hash`/`password_verify`, session, CSRF token)
- Dashboard: total barang, stok, stok kritis, transaksi hari ini, grafik
- Master data: barang, kategori, supplier (khusus admin), pengguna (khusus admin)
- Barang masuk: stok bertambah otomatis (transaksi database)
- Barang keluar: validasi stok tidak boleh minus, stok berkurang otomatis
- Laporan stok, barang masuk, barang keluar + filter tanggal/kategori + cetak

## Cara Menjalankan (XAMPP / Laragon)

1. Nyalakan **Apache** dan **MySQL**.
2. Salin folder project ini ke `htdocs` (XAMPP) atau `www` (Laragon), misalnya `htdocs/gudang_alif`.
3. Buka phpMyAdmin (`http://localhost/phpmyadmin`), lalu **Import** file `database.sql`. Database `db_gudang` beserta tabel dan data awal akan dibuat otomatis.
4. Buka `http://localhost/gudang_alif` di browser.
5. Login dengan akun uji:
   - Admin: `admin` / `admin123`
   - Staff: `staff` / `staff123`

> Ganti password akun uji di atas sebelum aplikasi dipakai di luar pengujian.

## Konfigurasi Database

Default di `koneksi.php` mengikuti XAMPP: host `localhost`, database `db_gudang`, user `root`, password kosong. Bisa diubah lewat environment variable `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, atau edit langsung nilai default di `koneksi.php`.

## Struktur File

| File | Keterangan |
| --- | --- |
| `index.php` | Redirect ke dashboard/login |
| `login.php` / `logout.php` | Autentikasi |
| `dashboard.php` | Ringkasan gudang |
| `data_barang.php` | CRUD master barang |
| `kategori_barang.php` | CRUD kategori |
| `supplier.php` | CRUD supplier (admin) |
| `barang_masuk.php` | Transaksi barang masuk |
| `barang_keluar.php` | Transaksi barang keluar |
| `laporan.php` | Laporan & cetak (admin) |
| `pengguna.php` | Manajemen pengguna (admin) |
| `koneksi.php` | Koneksi PDO, session, helper auth & CSRF |
| `header.php` / `footer.php` | Layout |
| `database.sql` | Skema database + data awal |
| `DOKUMEN_PENGUJIAN.md` | Dokumen pengujian black-box |
