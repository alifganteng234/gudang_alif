<?php

require_once 'koneksi.php';

checkAuth();
//variabel sukses msg kalau eror err
$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_simpan_masuk']) && !csrf_valid()) { $err = 'Sesi tidak valid, silakan muat ulang halaman.'; }


// Mengecek apakah form dikirim menggunakan metode POST dan tombol 'btn_simpan_masuk' ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_simpan_masuk']) && csrf_valid()) {
    
    // trim() untuk menghapus spasi berlebih di awal/akhir teks
    // intval() untuk memastikan ID dan jumlah berupa angka bulat (keamanan dari input huruf)
    $kode_trx    = trim($_POST['kode_transaksi'] ?? '');
    $barang_id   = intval($_POST['barang_id'] ?? 0);
    $supplier_id = intval($_POST['supplier_id'] ?? 0);
    $jumlah      = intval($_POST['jumlah'] ?? 0);
    $tgl_masuk   = trim($_POST['tanggal_masuk'] ?? '');
    // Operator '??' (Null Coalescing): jika keterangan kosong, diisi string kosong ''
    $keterangan  = trim($_POST['keterangan'] ?? '');
    
    // Mengambil ID user yang sedang login 
    $pengguna_id = $_SESSION['user_id'];

    // Validasi awal: Jumlah barang yang masuk tidak boleh 0 atau minus
    if ($jumlah <= 0 || $barang_id <= 0 || $supplier_id <= 0 || $kode_trx === ''
        || !DateTime::createFromFormat('Y-m-d', $tgl_masuk)) {
        $err = "Barang, supplier, kode, tanggal valid, dan jumlah lebih dari 0 wajib diisi!";
    } else {
        // Menggunakan blok try-catch untuk menangani error database dengan aman
        try {
            
            // Memastikan proses catat riwayat & tambah stok berhasil bersama-sama.
            $pdo->beginTransaction();

           
            // Menggunakan Prepared Statement (:k, :b, :s, dst) agar aman dari serangan SQL Injection
            $stmtTrx = $pdo->prepare("INSERT INTO transaksi_masuk (kode_transaksi, barang_id, supplier_id, pengguna_id, jumlah, tanggal_masuk, keterangan) 
                                      VALUES (:k, :b, :s, :p, :j, :t, :ket)");
            $stmtTrx->execute([
                ':k'   => $kode_trx,
                ':b'   => $barang_id,
                ':s'   => $supplier_id,
                ':p'   => $pengguna_id,
                ':j'   => $jumlah,
                ':t'   => $tgl_masuk,
                ':ket' => $keterangan
            ]);

            // Tahap 2: Menambah jumlah stok secara otomatis di tabel 'barang' (stok = stok + jumlah masuk)
            $stmtStok = $pdo->prepare("UPDATE barang SET stok = stok + :j WHERE id = :b");
            $stmtStok->execute([':j' => $jumlah, ':b' => $barang_id]);

            // Jika Tahap 1 dan Tahap 2 berhasil tanpa error, simpan perubahan secara permanen ke database
            $pdo->commit();
            $msg = "Transaksi barang masuk ($kode_trx) berhasil disimpan. Stok bertambah +$jumlah unit!";
            
        } catch (Exception $e) {
            // Jika ada error di tengah jalan (misal koneksi putus), 
            // batalkan semua perubahan database (kembalikan ke kondisi awal)
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $err = "Gagal memproses transaksi: " . $e->getMessage();
        }
    }
}


// Mengambil daftar semua barang (urut abjad A-Z) untuk pilihan dropdown barang
$barangs = $pdo->query("SELECT id, kode_barang, nama_barang, stok, satuan FROM barang ORDER BY nama_barang ASC")->fetchAll();

// Mengambil daftar semua supplier (urut abjad A-Z) untuk pilihan dropdown supplier
$suppliers = $pdo->query("SELECT id, nama_supplier FROM supplier ORDER BY nama_supplier ASC")->fetchAll();

// Menggunakan JOIN untuk menggabungkan 4 tabel sekaligus:
// - transaksi_masuk (tm) untuk data transaksinya
// - barang (b) untuk mengambil nama, kode, & satuan barang
// - supplier (s) untuk mengambil nama perusahaan pemasok/supplier
// - pengguna (p) untuk mengambil nama lengkap petugas yang menginput
$sqlTrx = "SELECT tm.*, b.nama_barang, b.kode_barang, b.satuan, s.nama_supplier, p.nama_lengkap as petugas 
           FROM transaksi_masuk tm
           JOIN barang b ON tm.barang_id = b.id
           JOIN supplier s ON tm.supplier_id = s.id
           JOIN pengguna p ON tm.pengguna_id = p.id
           ORDER BY tm.id DESC LIMIT 50";
$riwayat = $pdo->query($sqlTrx)->fetchAll();

// Membuat kode transaksi masuk otomatis dengan format: TRX-IN-TahunBulanTanggal-3AngkaAcak

$nextKode = "TRX-IN-" . date('Ymd') . "-" . rand(100, 999);


require_once 'header.php';
?>


<div class="space-y-5">
    <div class="bg-white rounded border border-slate-300 p-5 shadow-sm">
        <h1 class="text-lg font-bold text-slate-800">Form Barang Masuk</h1>
        <p class="text-xs text-slate-500 mt-1">Penerimaan barang dari supplier dengan penambahan stok otomatis</p>
    </div>

    <!-- Menampilkan Notifikasi Sukses (Warna Hijau) jika variabel $msg ada isinya -->
    <!-- htmlspecialchars() digunakan untuk mencegah serangan XSS (Cross-Site Scripting) -->
    <?php if ($msg): ?>
        <div class="p-3 bg-emerald-50 border border-emerald-300 text-emerald-800 rounded text-xs font-bold">
            <?= htmlspecialchars($msg) ?>
        </div>
    <?php endif; ?> 

    
    <?php if ($err): ?>
        <div class="p-3 bg-rose-50 border border-rose-300 text-rose-800 rounded text-xs font-bold">
            <?= htmlspecialchars($err) ?>
        </div>
    <?php endif; ?>

    <!-- Area Form Input Barang Masuk -->
    <div class="bg-white rounded border border-slate-300 p-5 shadow-sm">
        <h2 class="text-xs font-bold text-slate-700 uppercase pb-3 border-b border-slate-200 mb-4">Input Barang Masuk</h2>
        
        
        <form method="POST" action="barang_masuk.php" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                <?= csrf_field() ?>
            
            <!-- Input Kode Transaksi: diberi atribut 'readonly' agar tidak bisa diubah manual oleh user -->
            <div>
                <label class="block font-bold text-slate-700 mb-1">Kode Transaksi</label>
                <input type="text" name="kode_transaksi" readonly value="<?= $nextKode ?>"
                    class="w-full px-3 py-2 bg-slate-100 border border-slate-300 rounded font-mono font-bold text-slate-600">
            </div>

            <!-- Input Tanggal: otomatis terisi tanggal hari ini dengan fungsi date('Y-m-d') -->
            <div>
                <label class="block font-bold text-slate-700 mb-1">Tanggal Masuk</label>
                <input type="date" name="tanggal_masuk" required value="<?= date('Y-m-d') ?>"
                    class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition">
            </div>

            <!-- Dropdown Pilihan Barang: melakukan perulangan (foreach) dari data tabel barang -->
            <div>
                <label class="block font-bold text-slate-700 mb-1">Barang</label>
                <select name="barang_id" required
                    class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition">
                    <option value="">Pilih Barang...</option>
                    <?php foreach ($barangs as $b): ?>
                        <!-- Menampilkan nama barang beserta sisa stok saat ini -->
                        <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['nama_barang']) ?> (Sisa: <?= $b['stok'] ?> <?= $b['satuan'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Dropdown Pilihan Supplier: melakukan perulangan (foreach) dari data tabel supplier -->
            <div>
                <label class="block font-bold text-slate-700 mb-1">Supplier</label>
                <select name="supplier_id" required
                    class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition">
                    <option value="">Pilih Supplier...</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nama_supplier']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Input Jumlah Masuk: dibatasi minimal 1 (min="1") dari sisi tampilan HTML -->
            <div>
                <label class="block font-bold text-slate-700 mb-1">Jumlah</label>
                <input type="number" name="jumlah" min="1" required placeholder="0"
                    class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition">
            </div>

            <!-- Input Keterangan (Opsional, tidak pakai atribut 'required') -->
            <div>
                <label class="block font-bold text-slate-700 mb-1">Keterangan</label>
                <input type="text" name="keterangan" placeholder="Tambahkan catatan..."
                    class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition">
            </div>

            <!-- Tombol Submit untuk memicu proses penyimpanan di blok PHP paling atas -->
            <div class="md:col-span-3 pt-2">
                <button type="submit" name="btn_simpan_masuk"
                    class="px-6 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded font-bold transition">
                    SIMPAN TRANSAKSI
                </button>
            </div>
        </form>
    </div>

    <!-- Area Tabel Riwayat Barang Masuk -->
    <div class="bg-white rounded border border-slate-300 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-100 flex items-center justify-between">
            <h2 class="text-xs font-bold text-slate-700 uppercase">Riwayat Barang Masuk</h2>
            <span class="text-xs text-slate-500 font-bold">50 data terbaru</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-200">
                        <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Kode</th>
                        <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Barang</th>
                        <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Supplier</th>
                        <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px] text-center">Jumlah</th>
                        <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Tanggal</th>
                        <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Petugas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <!-- Jika belum ada data transaksi sama sekali, tampilkan pesan kosong -->
                    <?php if (empty($riwayat)): ?>
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada riwayat transaksi masuk.</td>
                        </tr>
                    <?php else: ?>
                        <!-- Jika data ada, lakukan perulangan (looping) untuk membuat baris tabel -->
                        <?php foreach ($riwayat as $r): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-4 py-3 font-mono text-slate-600"><?= htmlspecialchars($r['kode_transaksi']) ?></td>
                                <td class="px-4 py-3 font-bold text-slate-800"><?= htmlspecialchars($r['nama_barang']) ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['nama_supplier']) ?></td>
                                <!-- Tanda plus (+) dan warna hijau (emerald-600) menandakan penambahan stok -->
                                <td class="px-4 py-3 text-center font-bold text-emerald-600">+<?= $r['jumlah'] ?> <?= htmlspecialchars($r['satuan']) ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= $r['tanggal_masuk'] ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['petugas']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php 

require_once 'footer.php'; 
?>