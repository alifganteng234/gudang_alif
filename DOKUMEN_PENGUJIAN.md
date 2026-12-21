# Dokumen Pengujian Sistem Informasi Gudang

## 1. Informasi Umum

| Item       | Keterangan                    |
| ---------- | ----------------------------- |
| Aplikasi   | Gudang Pratama                |
| Metode     | Black-box testing             |
| Lingkungan | XAMPP, Apache, MySQL, browser |
| Database   | `db_gudang`                   |
| Akun admin | `admin / admin123`            |
| Akun staff | `staff / staff123`            |

## 2. Tujuan

Memastikan login, hak akses, pengelolaan data, transaksi stok, dashboard, dan laporan berjalan sesuai kebutuhan serta menolak input yang tidak valid.

## 3. Persiapan Pengujian

- Nyalakan Apache dan MySQL pada XAMPP.
- Pastikan database `db_gudang` sudah tersedia.
- Siapkan kategori `Elektronik`, supplier `PT Sumber Jaya`, dan barang `Keyboard USB` dengan stok awal 10 serta stok minimum 5.
- Lakukan pengujian pada database uji, bukan database produksi.

## 4. Kasus Pengujian

| ID    | Modul         | Skenario                                                         | Hasil yang Diharapkan                                                  |
| ----- | ------------- | ---------------------------------------------------------------- | ---------------------------------------------------------------------- |
| TC-01 | Akses         | Buka aplikasi tanpa login                                        | Diarahkan ke halaman login.                                            |
| TC-02 | Login         | Login dengan akun admin yang benar                               | Masuk ke dashboard sebagai admin.                                      |
| TC-03 | Login         | Login dengan akun staff yang benar                               | Masuk ke dashboard sebagai staff.                                      |
| TC-04 | Login         | Username/password kosong atau salah                              | Login ditolak dan pesan kesalahan tampil.                              |
| TC-05 | Logout        | Klik Logout dan konfirmasi                                       | Sesi berakhir dan kembali ke halaman login.                            |
| TC-06 | Hak akses     | Staff membuka `supplier.php`, `laporan.php`, atau `pengguna.php` | Akses ditolak.                                                         |
| TC-07 | Hak akses     | Staff mencoba menghapus data barang                              | Penghapusan ditolak.                                                   |
| TC-08 | Dashboard     | Buka dashboard dengan data tersedia                              | Total barang, stok, stok kritis, supplier, dan transaksi tampil benar. |
| TC-09 | Kategori      | Tambah kategori dengan data valid                                | Kategori tersimpan dan tampil.                                         |
| TC-10 | Kategori      | Simpan kategori tanpa nama                                       | Data ditolak.                                                          |
| TC-11 | Kategori      | Tambah nama kategori yang sudah ada                              | Data ditolak sebagai duplikat.                                         |
| TC-12 | Kategori      | Edit dan cari kategori                                           | Perubahan tersimpan dan pencarian sesuai kata kunci.                   |
| TC-13 | Kategori      | Hapus kategori yang masih dipakai barang                         | Penghapusan ditolak.                                                   |
| TC-14 | Barang        | Tambah barang dengan data valid                                  | Barang tersimpan dan tampil pada daftar.                               |
| TC-15 | Barang        | Simpan barang dengan field wajib kosong                          | Data ditolak tanpa data parsial.                                       |
| TC-16 | Barang        | Edit, cari, dan filter barang                                    | Data berubah dan hasil filter sesuai.                                  |
| TC-17 | Barang        | Hapus barang tanpa transaksi sebagai admin                       | Barang terhapus.                                                       |
| TC-18 | Barang        | Hapus barang yang memiliki transaksi                             | Penghapusan ditolak.                                                   |
| TC-19 | Supplier      | Admin menambah atau mengubah supplier                            | Data supplier tersimpan dengan benar.                                  |
| TC-20 | Supplier      | Hapus supplier yang masih digunakan                              | Penghapusan ditolak dan data terkait tetap aman.                       |
| TC-21 | Barang masuk  | Simpan transaksi dengan jumlah positif                           | Transaksi tersimpan dan stok bertambah sesuai jumlah.                  |
| TC-22 | Barang masuk  | Masukkan jumlah nol atau negatif                                 | Transaksi ditolak dan stok tidak berubah.                              |
| TC-23 | Barang masuk  | Kosongkan barang, supplier, atau tanggal                         | Form ditolak dan tidak ada transaksi tersimpan.                        |
| TC-24 | Barang keluar | Keluarkan barang di bawah stok tersedia                          | Transaksi tersimpan dan stok berkurang sesuai jumlah.                  |
| TC-25 | Barang keluar | Keluarkan barang melebihi stok tersedia                          | Transaksi ditolak dan stok tidak menjadi negatif.                      |
| TC-26 | Barang keluar | Jumlah nol/negatif atau tujuan kosong                            | Transaksi ditolak.                                                     |
| TC-27 | Pengguna      | Admin menambah akun staff/admin baru                             | Akun tersimpan dan dapat digunakan login.                              |
| TC-28 | Pengguna      | Username duplikat atau field wajib kosong                        | Data ditolak.                                                          |
| TC-29 | Pengguna      | Hapus akun aktif sendiri                                         | Penghapusan ditolak.                                                   |
| TC-30 | Laporan       | Buka laporan stok, masuk, dan keluar                             | Data laporan tampil sesuai database.                                   |
| TC-31 | Laporan       | Gunakan filter kategori dan rentang tanggal                      | Hanya data sesuai filter yang tampil.                                  |
| TC-32 | Laporan       | Klik tombol Cetak                                                | Dialog cetak browser terbuka.                                          |
| TC-33 | Keamanan      | Masukkan HTML/script pada input teks                             | Script tidak dijalankan dan output aman.                               |
| TC-34 | Keamanan      | Akses halaman terlindungi setelah logout                         | Pengguna tetap diminta login.                                          |
| TC-35 | Tampilan      | Buka aplikasi pada desktop dan layar sempit                      | Form, tabel, dan navigasi tetap terbaca.                               |

## 5. Pencatatan Hasil

| ID Kasus         | Hasil Aktual | Status        | Bukti/Catatan |
| ---------------- | ------------ | ------------- | ------------- |
| TC-01 s.d. TC-35 |              | Lulus / Gagal |               |

**Status:** Lulus apabila hasil aktual sesuai harapan; Gagal apabila terjadi perbedaan atau error.

## 6. Kriteria Penerimaan

Aplikasi diterima apabila seluruh kasus kritis login, hak akses, transaksi masuk, dan transaksi keluar lulus. Stok tidak boleh berubah saat transaksi gagal, tidak boleh menjadi negatif, dan tidak boleh muncul fatal error.

## 7. Pengesahan

| Item                         | Isian |
| ---------------------------- | ----- |
| Nama penguji                 |       |
| Tanggal pengujian            |       |
| Jumlah lulus                 |       |
| Jumlah gagal                 |       |
| Persetujuan pemilik aplikasi |       |
