<?php
require_once 'koneksi.php';
checkAuth();

$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_simpan_kategori']) && !csrf_valid()) { $err = 'Sesi tidak valid, silakan muat ulang halaman.'; }

// Simpan (Tambah / Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_simpan_kategori']) && csrf_valid()) {
    $id = !empty($_POST['id']) ? intval($_POST['id']) : null;
    $nama = trim($_POST['nama_kategori'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');

    if ($nama === '') {
        $err = "Nama kategori wajib diisi.";
    } else {
        try {
            if ($id) {
                $stmt = $pdo->prepare("UPDATE kategori SET nama_kategori = :n, keterangan = :ket WHERE id = :id");
                $stmt->execute([':n' => $nama, ':ket' => $keterangan ?: null, ':id' => $id]);
                $msg = "Kategori \"$nama\" berhasil diperbarui.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO kategori (nama_kategori, keterangan) VALUES (:n, :ket)");
                $stmt->execute([':n' => $nama, ':ket' => $keterangan ?: null]);
                $msg = "Kategori baru \"$nama\" berhasil ditambahkan.";
            }
        } catch (PDOException $e) {
            // duplicate name atau error lain
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                $err = "Gagal menyimpan: Nama kategori \"$nama\" sudah ada.";
            } else {
                $err = "Gagal menyimpan: " . $e->getMessage();
            }
        }
    }
}

// Hapus
if (isset($_GET['aksi']) && $_GET['aksi'] === 'hapus' && isset($_GET['id']) && csrf_valid()) {
    $delId = intval($_GET['id']);
    try {
        // cek apakah masih dipakai barang
        $cek = $pdo->prepare("SELECT COUNT(*) FROM barang WHERE kategori_id = :id");
        $cek->execute([':id' => $delId]);
        if ($cek->fetchColumn() > 0) {
            $err = "Tidak dapat menghapus: Kategori masih dipakai oleh data barang.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM kategori WHERE id = :id");
            $stmt->execute([':id' => $delId]);
            $msg = "Kategori berhasil dihapus.";
        }
    } catch (PDOException $e) {
        $err = "Gagal menghapus: " . $e->getMessage();
    }
}

// Edit
$editData = null;
if (isset($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    $st = $pdo->prepare("SELECT * FROM kategori WHERE id = :id");
    $st->execute([':id' => $editId]);
    $editData = $st->fetch();
}

// Search
$search = trim($_GET['search'] ?? '');
$params = [];
$sql = "SELECT k.*, COUNT(b.id) as total_barang
        FROM kategori k
        LEFT JOIN barang b ON b.kategori_id = k.id
        WHERE 1=1";
if ($search !== '') {
    $sql .= " AND (k.nama_kategori LIKE :q OR k.keterangan LIKE :q)";
    $params[':q'] = "%$search%";
}
$sql .= " GROUP BY k.id, k.nama_kategori, k.keterangan ORDER BY k.nama_kategori ASC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $kategoris = $stmt->fetchAll();
} catch (PDOException $e) {
    // fallback tanpa GROUP BY strict atau COUNT jika error
    try {
        $sql2 = "SELECT * FROM kategori WHERE 1=1";
        $p2 = [];
        if ($search !== '') {
            $sql2 .= " AND (nama_kategori LIKE :q OR keterangan LIKE :q)";
            $p2[':q'] = "%$search%";
        }
        $sql2 .= " ORDER BY nama_kategori ASC";
        $st2 = $pdo->prepare($sql2);
        $st2->execute($p2);
        $kategoris = $st2->fetchAll();
        foreach ($kategoris as &$row) {
            $c = $pdo->prepare("SELECT COUNT(*) FROM barang WHERE kategori_id = :id");
            $c->execute([':id' => $row['id']]);
            $row['total_barang'] = $c->fetchColumn();
        }
        unset($row);
    } catch (PDOException $e2) {
        $kategoris = [];
        $err = "Gagal memuat kategori: " . $e2->getMessage();
    }
}

require_once 'header.php';
?>

<div class="space-y-5">
    <!-- Header -->
    <div class="bg-white rounded border border-slate-300 p-5 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-800">Kategori Barang</h1>
            <p class="text-xs text-slate-500 mt-1">Kelola kategori untuk pengelompokan master data barang</p>
        </div>
        <a href="#form-kategori" class="px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded text-xs font-bold transition">
            + Tambah Kategori
        </a>
    </div>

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

    <!-- Grid Table & Form -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
        <!-- Tabel Kategori (2 kolom) -->
        <div class="xl:col-span-2 bg-white rounded border border-slate-300 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <h2 class="text-xs font-bold text-slate-700 uppercase">Daftar Kategori</h2>
                <div class="flex items-center gap-2">
                    <form method="GET" class="flex items-center gap-1">
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari kategori..." class="px-3 py-1.5 text-xs bg-white border border-slate-300 rounded focus:ring-1 focus:ring-sky-500 w-40">
                        <button type="submit" class="px-3 py-1.5 bg-sky-600 text-white rounded text-xs font-bold">Cari</button>
                        <?php if ($search !== ''): ?>
                            <a href="kategori_barang.php" class="px-2 py-1.5 text-xs text-slate-500">Reset</a>
                        <?php endif; ?>
                    </form>
                    <span class="text-xs font-bold text-slate-500 whitespace-nowrap">Total: <?= count($kategoris) ?> kategori</span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-100 border-b border-slate-200">
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px] w-10">#</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Nama Kategori</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Keterangan</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px] text-center">Jml Barang</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px] text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <?php if (empty($kategoris)): ?>
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada kategori.</td></tr>
                        <?php else: ?>
                            <?php foreach ($kategoris as $i => $k): ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-4 py-3 text-slate-500"><?= $i + 1 ?></td>
                                    <td class="px-4 py-3 font-bold text-slate-800"><?= htmlspecialchars($k['nama_kategori']) ?></td>
                                    <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($k['keterangan'] ?: '-') ?></td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-700 font-bold text-[11px]"><?= intval($k['total_barang'] ?? 0) ?></span>
                                    </td>
                                    <td class="px-4 py-3 text-center space-x-1">
                                        <a href="kategori_barang.php?edit=<?= $k['id'] ?>#form-kategori" class="inline-block px-2 py-1 bg-slate-100 text-slate-700 hover:bg-sky-50 hover:text-sky-600 rounded border border-slate-200 font-bold text-[10px] transition">Edit</a>
                                        <a href="kategori_barang.php?aksi=hapus&id=<?= $k['id'] ?>&csrf=<?= csrf_token() ?>" onclick="return confirm('Hapus kategori <?= htmlspecialchars($k['nama_kategori']) ?>?');" class="inline-block px-2 py-1 bg-rose-50 text-rose-600 hover:bg-rose-100 rounded border border-rose-200 font-bold text-[10px] transition">Hapus</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Form Kategori (1 kolom) -->
        <div id="form-kategori" class="bg-white rounded border border-slate-300 p-5 shadow-sm h-fit">
            <h2 class="text-sm font-bold text-slate-800 pb-3 border-b border-slate-200 mb-4">
                <?= $editData ? 'Edit Kategori' : 'Tambah Kategori Baru' ?>
            </h2>
            <form method="POST" action="kategori_barang.php" class="space-y-3 text-xs">
                <?= csrf_field() ?>
                <?php if ($editData): ?>
                    <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                <?php endif; ?>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Kategori <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_kategori" required maxlength="50"
                        value="<?= htmlspecialchars($editData['nama_kategori'] ?? '') ?>"
                        placeholder="Contoh: Elektronik, ATK, Sparepart..."
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Keterangan</label>
                    <textarea name="keterangan" rows="3" maxlength="150" placeholder="Deskripsi singkat kategori (opsional)..."
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition"><?= htmlspecialchars($editData['keterangan'] ?? '') ?></textarea>
                    <div class="text-[10px] text-slate-400 mt-1">Maks 150 karakter</div>
                </div>

                <div class="pt-2 flex items-center space-x-2">
                    <button type="submit" name="btn_simpan_kategori"
                        class="flex-1 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded font-bold transition">
                        <?= $editData ? 'UPDATE KATEGORI' : 'SIMPAN KATEGORI' ?>
                    </button>
                    <?php if ($editData): ?>
                        <a href="kategori_barang.php" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded font-bold border border-slate-300 transition">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
            <div class="mt-4 p-3 bg-slate-50 border border-slate-200 rounded text-[11px] text-slate-500 leading-relaxed">
                Tips: Kategori dipakai di <a href="data_barang.php" class="text-sky-600 font-bold hover:underline">Data Barang</a>. Hapus kategori yang masih dipakai barang akan ditolak.
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
