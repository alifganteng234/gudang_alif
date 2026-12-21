<?php
require_once 'koneksi.php';

// Memanggil fungsi untuk mengecek apakah user sudah login (autentikasi)
checkAuth();

// Inisialisasi variabel untuk menampung pesan sukses ($msg) dan pesan error ($err)
$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_simpan_keluar']) && !csrf_valid()) { $err = 'Sesi tidak valid, silakan muat ulang halaman.'; }
// Mengecek apakah form dikirim menggunakan metode POST dan tombol 'btn_simpan_keluar' ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_simpan_keluar']) && csrf_valid()) {
    
    // Mengambil data dari form dan membersihkannya:
    // trim() untuk menghapus spasi berlebih di awal/akhir teks
    // intval() untuk memastikan input berupa angka bulat (keamanan dari input huruf)
    $kode_trx   = trim($_POST['kode_transaksi'] ?? '');
    $barang_id  = intval($_POST['barang_id'] ?? 0);
    $jumlah     = intval($_POST['jumlah'] ?? 0);
    $tgl_keluar = trim($_POST['tanggal_keluar'] ?? '');
    $tujuan     = trim($_POST['tujuan'] ?? '');
    // Operator '??' (Null Coalescing): jika keterangan kosong/tidak ada, diisi string kosong ''
    $keterangan = trim($_POST['keterangan'] ?? '');
    
    // Mengambil ID user yang sedang login dari SESSION untuk mencatat siapa petugasnya
    $pengguna_id = $_SESSION['user_id'];

    // Validasi awal: Jumlah barang yang keluar tidak boleh 0 atau minus
    if ($jumlah <= 0 || $barang_id <= 0 || $kode_trx === '' || $tujuan === ''
        || !DateTime::createFromFormat('Y-m-d', $tgl_keluar)) {
        $err = "Barang, kode, tujuan, tanggal valid, dan jumlah lebih dari 0 wajib diisi!";
    } else {
        // Menggunakan blok try-catch untuk menangani error database dengan aman
        try {
            $pdo->beginTransaction();

            // Mengecek stok barang saat ini di database.
            $stCheck = $pdo->prepare("SELECT stok, nama_barang, satuan FROM barang WHERE id = :id FOR UPDATE");
            $stCheck->execute([':id' => $barang_id]);
            $bData = $stCheck->fetch();

            // Jika ID barang tidak ada di database, lemparkan pesan error
            if (!$bData) {
                throw new Exception("Barang tidak ditemukan.");
            }

            // Validasi stok: Jika stok di gudang lebih sedikit dari jumlah yang diminta, batalkan!
            if ($bData['stok'] < $jumlah) {
                throw new Exception("Stok tidak mencukupi! Stok tersedia: {$bData['stok']} {$bData['satuan']}, diminta: $jumlah.");
            }

            // Tahap 1: Menyimpan data ke tabel riwayat 'transaksi_keluar'
            // Menggunakan Prepared Statement (:k, :b, dst) agar aman dari serangan SQL Injection
            $stmtTrx = $pdo->prepare("INSERT INTO transaksi_keluar (kode_transaksi, barang_id, pengguna_id, jumlah, tanggal_keluar, tujuan, keterangan) 
                                      VALUES (:k, :b, :p, :j, :t, :tuj, :ket)");
            $stmtTrx->execute([
                ':k'   => $kode_trx,
                ':b'   => $barang_id,
                ':p'   => $pengguna_id,
                ':j'   => $jumlah,
                ':t'   => $tgl_keluar,
                ':tuj' => $tujuan,
                ':ket' => $keterangan
            ]);

            // Tahap 2: Mengurangi jumlah stok di tabel 'barang' sesuai jumlah yang dikeluarkan
            $stmtStok = $pdo->prepare("UPDATE barang SET stok = stok - :j WHERE id = :b");
            $stmtStok->execute([':j' => $jumlah, ':b' => $barang_id]);

            // Jika Tahap 1 dan Tahap 2 berhasil tanpa error, simpan perubahan secara permanen ke database
            $pdo->commit();
            $msg = "Pengeluaran barang ($kode_trx) berhasil diproses. Stok berkurang -$jumlah {$bData['satuan']}!";
            
        } catch (Exception $e) {
            // Jika ada error di tengah jalan (misal stok kurang atau koneksi putus), 
            // batalkan semua perubahan database (kembalikan ke kondisi awal)
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $err = "Gagal memproses transaksi: " . $e->getMessage();
        }
    }
}

// ==========================================
// 2. MENGAMBIL DATA UNTUK DITAMPILKAN DI HALAMAN
// ==========================================

// Mengambil daftar semua barang (diurutkan sesuai abjad A-Z) untuk pilihan dropdown di form
$barangs = $pdo->query("SELECT id, kode_barang, nama_barang, stok, satuan FROM barang ORDER BY nama_barang ASC")->fetchAll();

// Mengambil 50 riwayat transaksi keluar terbaru
// - barang (b) untuk mengambil nama & satuan barang
// - pengguna (p) untuk mengambil nama lengkap petugas yang menginput
$sqlTrx = "SELECT tk.*, b.nama_barang, b.kode_barang, b.satuan, p.nama_lengkap as petugas 
           FROM transaksi_keluar tk
           JOIN barang b ON tk.barang_id = b.id
           JOIN pengguna p ON tk.pengguna_id = p.id
           ORDER BY tk.id DESC LIMIT 50";
$riwayat = $pdo->query($sqlTrx)->fetchAll();

// Membuat kode transaksi otomatis dengan format: TRX-OUT-TahunBulanTanggal-3AngkaAcak
// Contoh hasil: TRX-OUT-20261014-582
$nextKode = "TRX-OUT-" . date('Ymd') . "-" . rand(100, 999);

// Memanggil tampilan bagian atas website (biasanya berisi navigasi/sidebar dan tag pembuka HTML)
require_once 'header.php';
?>

<!-- ========================================== -->
<!-- 3. TAMPILAN ANTARMUKA (HTML & TAILWIND CSS) -->
<!-- ========================================== -->
<div class="space-y-5">
    <!-- Judul Halaman -->
    <div class="bg-white rounded border border-slate-300 p-5 shadow-sm">
        <h1 class="text-lg font-bold text-slate-800">Form Barang Keluar</h1>
        <p class="text-xs text-slate-500 mt-1">Pengeluaran barang ke divisi atau cabang dengan validasi stok real-time</p>
    </div>

    <!-- Menampilkan Notifikasi Sukses (Warna Hijau) jika variabel $msg ada isinya -->
    <!-- htmlspecialchars() digunakan untuk mencegah serangan XSS (Cross-Site Scripting) -->
    <?php if ($msg): ?>
        <div class="p-3 bg-emerald-50 border border-emerald-300 text-emerald-800 rounded text-xs font-bold">
            <?= htmlspecialchars($msg) ?>
        </div>
    <?php endif; ?>

    <!-- Menampilkan Notifikasi Error (Warna Merah) jika variabel $err ada isinya -->
    <?php if ($err): ?>
        <div class="p-3 bg-rose-50 border border-rose-300 text-rose-800 rounded text-xs font-bold">
            <?= htmlspecialchars($err) ?>
        </div>
    <?php endif; ?>

    <!-- Area Form Input Barang Keluar -->
    <div class="bg-white rounded border border-slate-300 p-5 shadow-sm">
        <h2 class="text-xs font-bold text-slate-700 uppercase pb-3 border-b border-slate-200 mb-4">Input Barang Keluar</h2>
        
        <!-- Form dikirim ke halaman ini sendiri (barang_keluar.php) dengan metode POST -->
        <form method="POST" action="barang_keluar.php" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                <?= csrf_field() ?>
            
            <!-- Input Kode Transaksi: diberi atribut 'readonly' agar tidak bisa diubah manual oleh user -->
            <div>
                <label class="block font-bold text-slate-700 mb-1">Kode Transaksi</label>
                <input type="text" name="kode_transaksi" readonly value="<?= $nextKode ?>"
                    class="w-full px-3 py-2 bg-slate-100 border border-slate-300 rounded font-mono font-bold text-slate-600">
            </div>

            <!-- Input Tanggal: otomatis terisi tanggal hari ini dengan fungsi date('Y-m-d') -->
            <div>
                <label class="block font-bold text-slate-700 mb-1">Tanggal Keluar</label>
                <input type="date" name="tanggal_keluar" required value="<?= date('Y-m-d') ?>"
                    class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition">
            </div>

            <!-- Dropdown Pilihan Barang: melakukan perulangan (foreach) dari data tabel barang -->
            <div>
                <label class="block font-bold text-slate-700 mb-1">Barang</label>
                <select name="barang_id" required
                    class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition">
                    <option value="">Pilih Barang...</option>
                    <?php foreach ($barangs as $b): ?>
                        <!-- Menampilkan nama barang beserta sisa stoknya agar petugas tahu sebelum memilih -->
                        <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['nama_barang']) ?> (Stok: <?= $b['stok'] ?> <?= $b['satuan'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Input Tujuan Pengeluaran Barang -->
            <div>
                <label class="block font-bold text-slate-700 mb-1">Tujuan / Peminta</label>
                <input type="text" name="tujuan" required placeholder="Contoh: Divisi IT / Cabang Surabaya..."
                    class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition">
            </div>

            <!-- Input Jumlah: dibatasi minimal 1 (min="1") dari sisi tampilan HTML -->
            <div>
                <label class="block font-bold text-slate-700 mb-1">Jumlah Keluar</label>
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
                <button type="submit" name="btn_simpan_keluar"
                    class="px-6 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded font-bold transition">
                    SIMPAN TRANSAKSI
                </button>
            </div>
        </form>
    </div>

    <!-- Area Tabel Riwayat Barang Keluar -->
    <div class="bg-white rounded border border-slate-300 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-100 flex items-center justify-between">
            <h2 class="text-xs font-bold text-slate-700 uppercase">Riwayat Barang Keluar</h2>
            <span class="text-xs text-slate-500 font-bold">50 data terbaru</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-200">
                        <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Kode</th>
                        <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Barang</th>
                        <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Tujuan</th>
                        <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px] text-center">Jumlah</th>
                        <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Tanggal</th>
                        <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Petugas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <!-- Jika belum ada data transaksi sama sekali, tampilkan pesan kosong -->
                    <?php if (empty($riwayat)): ?>
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada riwayat transaksi keluar.</td>
                        </tr>
                    <?php else: ?>
                        <!-- Jika data ada, lakukan perulangan (looping) untuk membuat baris tabel -->
                        <?php foreach ($riwayat as $r): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-4 py-3 font-mono text-slate-600"><?= htmlspecialchars($r['kode_transaksi']) ?></td>
                                <td class="px-4 py-3 font-bold text-slate-800"><?= htmlspecialchars($r['nama_barang']) ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($r['tujuan']) ?></td>
                                <td class="px-4 py-3 text-center font-bold text-sky-600">-<?= $r['jumlah'] ?> <?= htmlspecialchars($r['satuan']) ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= $r['tanggal_keluar'] ?></td>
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
// Memanggil tampilan bagian bawah website (penutup tag HTML / script tambahan)
require_once 'footer.php'; 
?>