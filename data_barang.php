<?php
// Memanggil file koneksi database (hanya sekali agar tidak bentrok)
require_once 'koneksi.php';

// Memanggil fungsi untuk mengecek apakah user sudah login (autentikasi)
checkAuth();

// Inisialisasi variabel untuk menampung pesan sukses ($msg) dan pesan error ($err)
$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_simpan_barang']) && !csrf_valid()) { $err = 'Sesi tidak valid, silakan muat ulang halaman.'; }

// ==========================================
// 1. PROSES TAMBAH & EDIT BARANG (CREATE & UPDATE)
// ==========================================
// Mengecek apakah form dikirim dengan metode POST dan tombol 'btn_simpan_barang' ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_simpan_barang']) && csrf_valid()) {
    
    // Jika input 'id' ada isinya, berarti sedang mode EDIT. Jika kosong, berarti mode TAMBAH BARU (null)
    $id          = !empty($_POST['id']) ? intval($_POST['id']) : null;
    
    // Mengambil dan membersihkan input dari form:
    // trim() = hapus spasi berlebih, intval() = angka bulat, floatval() = angka desimal/pecahan untuk harga
    $kode        = trim($_POST['kode_barang'] ?? '');
    $nama        = trim($_POST['nama_barang'] ?? '');
    $kategori_id = intval($_POST['kategori_id'] ?? 0);
    // Supplier bersifat opsional: jika tidak dipilih, simpan sebagai NULL di database
    $supplier_id = !empty($_POST['supplier_id']) ? intval($_POST['supplier_id']) : null;
    $satuan      = trim($_POST['satuan'] ?? '');
    $stok        = intval($_POST['stok'] ?? 0);
    $stok_min    = intval($_POST['stok_minimum'] ?? 0);
    $harga       = floatval($_POST['harga_satuan'] ?? 0);
    $lokasi      = trim($_POST['lokasi_rak'] ?? '');

    if ($kode === '' || $nama === '' || $satuan === '' || $kategori_id <= 0) { $err = 'Kode, nama, kategori, dan satuan wajib diisi.'; }
    elseif ($stok < 0 || $stok_min < 0 || $harga < 0) { $err = 'Stok, stok minimum, dan harga tidak boleh negatif.'; }
    else try {
        // Percabangan Logika: Jika variabel $id ada isinya, jalankan query UPDATE (Edit Data)
        if ($id) {
            // Menggunakan try-catch bersarang (nested) sebagai "Fallback" (cadangan) agar kompatibel 
            // dengan versi tabel database baru (yang punya kolom harga_beli & harga_jual) maupun versi lama
            try {
                $sql = "UPDATE barang SET kode_barang = :kode, nama_barang = :nama, kategori_id = :kat, supplier_id = :sup,
                    satuan = :sat, stok = :stok, stok_minimum = :min, harga_satuan = :harga, harga_beli = :hb, harga_jual = :hj, lokasi_rak = :lokasi WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':kode' => $kode, ':nama' => $nama, ':kat' => $kategori_id, ':sup' => $supplier_id,
                    ':sat' => $satuan, ':stok' => $stok, ':min' => $stok_min, ':harga' => $harga, ':hb' => $harga, ':hj' => $harga, ':lokasi' => $lokasi, ':id' => $id
                ]);
            } catch (PDOException $ex) {
                // Jika error karena kolom harga_beli/harga_jual tidak ditemukan ('Unknown column'), jalankan query versi ringkas
                if (strpos($ex->getMessage(), 'Unknown column') !== false) {
                    $sql = "UPDATE barang SET kode_barang = :kode, nama_barang = :nama, kategori_id = :kat, supplier_id = :sup,
                        satuan = :sat, stok = :stok, stok_minimum = :min, harga_satuan = :harga, lokasi_rak = :lokasi WHERE id = :id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':kode' => $kode, ':nama' => $nama, ':kat' => $kategori_id, ':sup' => $supplier_id,
                        ':sat' => $satuan, ':stok' => $stok, ':min' => $stok_min, ':harga' => $harga, ':lokasi' => $lokasi, ':id' => $id
                    ]);
                } else throw $ex;
            }
            $msg = "Data barang $kode berhasil diperbarui.";
            
        } else {
            // Jika variabel $id kosong (null), jalankan query INSERT (Tambah Barang Baru)
            try {
                $sql = "INSERT INTO barang (kode_barang, nama_barang, kategori_id, supplier_id, satuan, stok, stok_minimum, harga_satuan, harga_beli, harga_jual, lokasi_rak)
                    VALUES (:kode, :nama, :kat, :sup, :sat, :stok, :min, :harga, :hb, :hj, :lokasi)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':kode' => $kode, ':nama' => $nama, ':kat' => $kategori_id, ':sup' => $supplier_id,
                    ':sat' => $satuan, ':stok' => $stok, ':min' => $stok_min, ':harga' => $harga, ':hb' => $harga, ':hj' => $harga, ':lokasi' => $lokasi
                ]);
            } catch (PDOException $ex) {
                // Fallback jika kolom harga_beli/harga_jual tidak ada di tabel
                if (strpos($ex->getMessage(), 'Unknown column') !== false) {
                    $sql = "INSERT INTO barang (kode_barang, nama_barang, kategori_id, supplier_id, satuan, stok, stok_minimum, harga_satuan, lokasi_rak)
                        VALUES (:kode, :nama, :kat, :sup, :sat, :stok, :min, :harga, :lokasi)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':kode' => $kode, ':nama' => $nama, ':kat' => $kategori_id, ':sup' => $supplier_id,
                        ':sat' => $satuan, ':stok' => $stok, ':min' => $stok_min, ':harga' => $harga, ':lokasi' => $lokasi
                    ]);
                } else throw $ex;
            }
            $msg = "Data barang baru $kode berhasil disimpan.";
        }
    } catch (PDOException $e) {
        // Menangkap error jika gagal simpan (misalnya kode_barang kembar/duplikat)
        $err = "Gagal menyimpan data: " . $e->getMessage();
    }
}

// ==========================================
// 2. PROSES HAPUS BARANG (DELETE - KHUSUS ADMIN)
// ==========================================
// Mengecek apakah ada parameter URL ?aksi=hapus&id=...
if (isset($_GET['aksi']) && $_GET['aksi'] === 'hapus' && isset($_GET['id']) && csrf_valid()) {
    
    // Validasi Hak Akses (Role-Based Access Control): Hanya 'admin' yang boleh menghapus
    if ($_SESSION['role'] === 'admin') {
        $delId = intval($_GET['id']);
        try {
            $stmt = $pdo->prepare("DELETE FROM barang WHERE id = :id");
            $stmt->execute([':id' => $delId]);
            $msg = "Data barang berhasil dihapus.";
        } catch (PDOException $e) {
            // Jika barang sudah pernah dipakai di tabel transaksi_masuk / transaksi_keluar, 
            // Foreign Key di database akan menolak penghapusan agar riwayat tidak rusak
            $err = "Gagal menghapus: Barang masih terikat transaksi riwayat.";
        }
    } else {
        $err = "Hanya Administrator yang memiliki izin menghapus master data!";
    }
}

// ==========================================
// 3. MENGAMBIL DATA UNTUK FORM, PENCARIAN, & TABEL (READ)
// ==========================================

// Mengambil daftar kategori dan supplier untuk pilihan dropdown di form
$kategoris = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori ASC")->fetchAll();
$suppliers = $pdo->query("SELECT * FROM supplier ORDER BY nama_supplier ASC")->fetchAll();

// Mengambil kata kunci pencarian (search) dan filter kategori (kat) dari parameter URL (metode GET)
$search     = trim($_GET['search'] ?? '');
$filter_kat = trim($_GET['kat'] ?? 'all');

// Query dasar mengambil data barang.
// Menggunakan LEFT JOIN agar jika ada barang yang belum punya kategori/supplier, datanya tetap tampil di tabel
// "WHERE 1=1" adalah trik supaya mudah menyambung kondisi "AND" secara dinamis di bawahnya
$sqlList = "SELECT b.*, k.nama_kategori, s.nama_supplier 
            FROM barang b 
            LEFT JOIN kategori k ON b.kategori_id = k.id 
            LEFT JOIN supplier s ON b.supplier_id = s.id 
            WHERE 1=1";
$params = [];

// Jika user mengetik sesuatu di kolom pencarian, tambahkan filter LIKE pada nama atau kode barang
if (!empty($search)) {
    $sqlList .= " AND (b.nama_barang LIKE :q OR b.kode_barang LIKE :q)";
    $params[':q'] = "%$search%"; // Tanda % berarti mencari teks yang mengandung kata tersebut di posisi mana saja
}

// Jika user memilih kategori tertentu pada dropdown filter, tambahkan filter kategori_id
if ($filter_kat !== 'all' && !empty($filter_kat)) {
    $sqlList .= " AND b.kategori_id = :kat_id";
    $params[':kat_id'] = intval($filter_kat);
}

// Urutkan dari barang yang paling baru ditambahkan (id terbesar ke terkecil)
$sqlList .= " ORDER BY b.id DESC";

// Eksekusi query pencarian/filter dengan Prepared Statement
$stmt = $pdo->prepare($sqlList);
$stmt->execute($params);
$items = $stmt->fetchAll();

// Mengecek apakah tombol "Edit" pada tabel diklik (ada parameter ?edit=ID di URL)
// Jika iya, ambil 1 data barang tersebut untuk ditampilkan di dalam form sebelah kanan
$editItem = null;
if (isset($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    $stEdit = $pdo->prepare("SELECT * FROM barang WHERE id = :id");
    $stEdit->execute([':id' => $editId]);
    $editItem = $stEdit->fetch();
}

// Memanggil tampilan bagian atas website (header/navbar/sidebar)
require_once 'header.php';
?>

<!-- ========================================== -->
<!-- 4. TAMPILAN ANTARMUKA (HTML & TAILWIND CSS) -->
<!-- ========================================== -->
<div class="space-y-6">
    <!-- Judul Halaman & Tombol Pintas ke Form -->
    <div class="bg-white rounded border border-slate-300 p-6 shadow-[0_1px_2px_rgba(0,0,0,0.05)] flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-800">Master Data Barang</h1>
            <p class="text-xs text-slate-500 font-medium mt-1">Kelola data inventaris logistik, kategori, satuan, dan penentuan batas stok minimum</p>
        </div>
        <div>
            <a href="#form-barang"
                class="px-4 py-2.5 bg-sky-600 hover:bg-sky-700 text-white rounded text-xs font-bold transition shadow-sm inline-flex items-center space-x-1.5">
                <span>+ Tambah Barang Baru</span>
            </a>
        </div>
    </div>

    <!-- Notifikasi Pesan Sukses (Hijau) & Error (Merah) -->
    <?php if ($msg): ?>
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-2xl text-xs font-bold">
            <?= htmlspecialchars($msg) ?>
        </div>
    <?php endif; ?>

    <?php if ($err): ?>
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl text-xs font-bold">
            <?= htmlspecialchars($err) ?>
        </div>
    <?php endif; ?>

    <!-- Layout Grid: Kiri untuk Tabel Data (Lebar 2 Kolom), Kanan untuk Form Input/Edit (Lebar 1 Kolom) -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        
        <!-- KOLOM KIRI: Tabel Data Barang -->
        <div class="xl:col-span-2 bg-white rounded border border-slate-300 shadow-[0_1px_2px_rgba(0,0,0,0.05)] overflow-hidden">
            
            <!-- Bar Pencarian & Filter Kategori (Menggunakan metode GET agar filter terlihat di URL) -->
            <div class="p-4 border-b border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 bg-slate-50">
                <form method="GET" class="flex items-center space-x-2 w-full sm:w-auto">
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                        placeholder="Cari kode atau nama..."
                        class="px-3 py-1.5 text-xs bg-white border border-slate-300 rounded focus:ring-1 focus:ring-sky-500">
                    
                    <!-- onchange="this.form.submit()" membuat form otomatis mencari begitu kategori dipilih tanpa harus klik tombol Cari -->
                    <select name="kat" onchange="this.form.submit()"
                        class="px-3 py-1.5 text-xs bg-white border border-slate-300 rounded text-slate-700">
                        <option value="all">Semua Kategori</option>
                        <?php foreach ($kategoris as $k): ?>
                            <option value="<?= $k['id'] ?>" <?= $filter_kat == $k['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($k['nama_kategori']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit"
                        class="px-3 py-1.5 bg-sky-600 text-white rounded text-xs font-bold">Cari</button>
                    
                    <!-- Tombol Reset hanya muncul jika user sedang melakukan pencarian/filter -->
                    <?php if ($search || $filter_kat !== 'all'): ?>
                        <a href="data_barang.php" class="px-2 py-1.5 text-xs text-slate-500">Reset</a>
                    <?php endif; ?>
                </form>
                <div class="text-xs font-bold text-slate-500">Total: <?= count($items) ?> Barang</div>
            </div>

            <!-- Tabel Daftar Barang -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-100 border-b border-slate-300 text-slate-600 font-bold uppercase text-[10px] tracking-wider">
                            <th class="p-3.5">Kode & Nama</th>
                            <th class="p-3.5">Kategori</th>
                            <th class="p-3.5 text-center">Stok</th>
                            <th class="p-3.5 text-right">Harga Satuan</th>
                            <th class="p-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <?php if (empty($items)): ?>
                            <tr>
                                <td colspan="5" class="p-6 text-center text-slate-400">Tidak ada barang yang cocok.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($items as $it):
                                // Mengecek apakah stok barang ini berada di bawah atau sama dengan batas minimum
                                $isKritis = $it['stok'] <= $it['stok_minimum'];
                            ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="p-3.5">
                                        <span class="font-bold text-slate-800"><?= htmlspecialchars($it['nama_barang']) ?></span>
                                        <div class="text-[11px] text-slate-500"><?= htmlspecialchars($it['kode_barang']) ?>
                                            &bull; Rak: <?= htmlspecialchars($it['lokasi_rak'] ?: '-') ?></div>
                                    </td>
                                    <td class="p-3.5 text-slate-600">
                                        <span class="px-2.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[11px] font-bold border border-slate-200">
                                            <?= htmlspecialchars($it['nama_kategori'] ?? 'Umum') ?>
                                        </span>
                                    </td>
                                    <td class="p-3.5 text-center">
                                        <!-- Jika kritis ($isKritis = true), angka stok berwarna merah (text-rose-600) -->
                                        <span class="font-extrabold text-sm <?= $isKritis ? 'text-rose-600' : 'text-slate-800' ?>">
                                            <?= $it['stok'] ?>
                                        </span>
                                        <span class="text-[10px] text-slate-500 block"><?= htmlspecialchars($it['satuan']) ?>
                                            (Min: <?= $it['stok_minimum'] ?>)</span>
                                    </td>
                                    <td class="p-3.5 text-right font-bold text-slate-700">
                                        <!-- Format mata uang Rupiah dengan pemisah titik ribuan -->
                                        Rp <?= number_format($it['harga_satuan'], 0, ',', '.') ?>
                                    </td>
                                    <td class="p-3.5 text-center space-x-1">
                                        <!-- Tombol Edit: mengirim parameter ?edit=ID ke URL -->
                                        <a href="data_barang.php?edit=<?= $it['id'] ?>#form-barang"
                                            class="px-2 py-1 bg-slate-100 text-slate-700 hover:bg-sky-50 hover:text-sky-600 rounded border border-slate-200 font-bold text-[11px]">Edit</a>
                                        
                                        <!-- Tombol Hapus: Hanya dirender/ditampilkan jika yang login berstatus 'admin' -->
                                        <?php if ($_SESSION['role'] === 'admin'): ?>
                                            <a href="data_barang.php?aksi=hapus&id=<?= $it['id'] ?>&csrf=<?= csrf_token() ?>"
                                                onclick="return confirm('Hapus barang <?= htmlspecialchars($it['nama_barang']) ?>?');"
                                                class="px-2 py-1 bg-rose-50 text-rose-600 hover:bg-rose-100 rounded border border-rose-200 font-bold text-[11px]">Hapus</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- KOLOM KANAN: Form Dinamis (Bisa untuk Tambah Baru maupun Edit Barang) -->
        <div id="form-barang"
            class="bg-white rounded border border-slate-300 p-5 shadow-[0_1px_2px_rgba(0,0,0,0.05)] h-fit">
            <!-- Judul form otomatis berubah tergantung apakah variabel $editItem ada isinya atau tidak -->
            <h2 class="text-base font-bold text-slate-800 pb-3 border-b border-slate-200 mb-4">
                <?= $editItem ? '✏️ Edit Data Barang' : '➕ Tambah Barang Baru' ?>
            </h2>

            <form method="POST" action="data_barang.php" class="space-y-3 text-xs">
                <?= csrf_field() ?>
                <!-- Jika sedang mode Edit, sisipkan input tersembunyi (hidden) berisi ID barang yang diedit -->
                <?php if ($editItem): ?>
                    <input type="hidden" name="id" value="<?= $editItem['id'] ?>">
                <?php endif; ?>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kode Barang</label>
                    <!-- Jika mode Edit tampilkan kode lama, jika Tambah Baru buatkan kode acak BRG-XXX -->
                    <input type="text" name="kode_barang" required
                        value="<?= htmlspecialchars($editItem['kode_barang'] ?? 'BRG-' . rand(100, 999)) ?>"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:ring-1 focus:ring-sky-500">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Barang</label>
                    <input type="text" name="nama_barang" required
                        value="<?= htmlspecialchars($editItem['nama_barang'] ?? '') ?>"
                        placeholder="Nama barang logistik..."
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:ring-1 focus:ring-sky-500">
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kategori</label>
                        <select name="kategori_id" required
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded">
                            <?php foreach ($kategoris as $k): ?>
                                <option value="<?= $k['id'] ?>"
                                    <?= (isset($editItem) && $editItem['kategori_id'] == $k['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($k['nama_kategori']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Satuan</label>
                        <select name="satuan" required
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded">
                            <!-- Looping array satuan standar secara langsung -->
                            <?php foreach (['Unit', 'Pcs', 'Rim', 'Box', 'Roll', 'Kg', 'Meter'] as $sat): ?>
                                <option value="<?= $sat ?>"
                                    <?= (isset($editItem) && $editItem['satuan'] == $sat) ? 'selected' : '' ?>><?= $sat ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Supplier Mitra</label>
                    <select name="supplier_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded">
                        <option value="">-- Pilih Supplier --</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= $s['id'] ?>"
                                <?= (isset($editItem) && $editItem['supplier_id'] == $s['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s['nama_supplier']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Stok Awal</label>
                        <input type="number" name="stok" min="0" required value="<?= $editItem['stok'] ?? 10 ?>"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Stok Minimum</label>
                        <input type="number" name="stok_minimum" min="1" required
                            value="<?= $editItem['stok_minimum'] ?? 5 ?>"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Harga Satuan (Rp)</label>
                        <input type="number" name="harga_satuan" min="0" required
                            value="<?= $editItem['harga_satuan'] ?? 0 ?>"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Lokasi Rak</label>
                        <input type="text" name="lokasi_rak"
                            value="<?= htmlspecialchars($editItem['lokasi_rak'] ?? 'RAK-A1') ?>"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded">
                    </div>
                </div>

                <div class="pt-2 flex items-center space-x-2">
                    <button type="submit" name="btn_simpan_barang"
                        class="flex-1 py-2.5 bg-sky-600 hover:bg-sky-700 text-white rounded font-bold shadow-sm shadow-sky-600/20">
                        <?= $editItem ? 'UPDATE DATA' : 'SIMPAN BARANG' ?>
                    </button>
                    <!-- Tombol Batal untuk keluar dari mode Edit dan kembali ke mode Tambah Baru -->
                    <?php if ($editItem): ?>
                        <a href="data_barang.php"
                            class="px-3 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded font-bold border border-slate-200">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>