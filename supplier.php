<?php
require_once 'koneksi.php';
requireAdmin();

$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_simpan_supplier']) && !csrf_valid()) { $err = 'Sesi tidak valid, silakan muat ulang halaman.'; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_simpan_supplier']) && csrf_valid()) {
    $id = !empty($_POST['id']) ? intval($_POST['id']) : null;
    $kode_supplier = trim($_POST['kode_supplier'] ?? 'SPL-' . rand(100, 999));
    $nama = trim($_POST['nama_supplier'] ?? '');
    $kontak = trim($_POST['kontak'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($nama === '') { $err = 'Nama supplier wajib diisi.'; }
    elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { $err = 'Format email tidak valid.'; }
    else try {
        if ($id) {
            // coba update lengkap (kode_supplier + email), fallback jika kolom belum ada
            try {
                $stmt = $pdo->prepare("UPDATE supplier SET kode_supplier = :ks, nama_supplier = :n, kontak = :k, telepon = :t, email = :e, alamat = :a WHERE id = :id");
                $stmt->execute([':ks' => $kode_supplier, ':n' => $nama, ':k' => $kontak, ':t' => $telepon, ':e' => $email, ':a' => $alamat, ':id' => $id]);
            } catch (PDOException $ex) {
                if (strpos($ex->getMessage(), 'Unknown column') !== false) {
                    $stmt = $pdo->prepare("UPDATE supplier SET nama_supplier = :n, kontak = :k, telepon = :t, alamat = :a WHERE id = :id");
                    $stmt->execute([':n' => $nama, ':k' => $kontak, ':t' => $telepon, ':a' => $alamat, ':id' => $id]);
                } else throw $ex;
            }
            $msg = "Data supplier $nama berhasil diperbarui.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO supplier (kode_supplier, nama_supplier, kontak, telepon, email, alamat) VALUES (:ks, :n, :k, :t, :e, :a)");
                $stmt->execute([':ks' => $kode_supplier, ':n' => $nama, ':k' => $kontak, ':t' => $telepon, ':e' => $email, ':a' => $alamat]);
            } catch (PDOException $ex) {
                if (strpos($ex->getMessage(), 'Unknown column') !== false) {
                    $stmt = $pdo->prepare("INSERT INTO supplier (nama_supplier, kontak, telepon, alamat) VALUES (:n, :k, :t, :a)");
                    $stmt->execute([':n' => $nama, ':k' => $kontak, ':t' => $telepon, ':a' => $alamat]);
                } else throw $ex;
            }
            $msg = "Supplier baru $nama berhasil ditambahkan.";
        }
    } catch (PDOException $e) {
        $err = "Gagal menyimpan: " . $e->getMessage();
    }
}

// Hapus Supplier
if (isset($_GET['aksi']) && $_GET['aksi'] === 'hapus' && isset($_GET['id']) && csrf_valid()) {
    $delId = intval($_GET['id']);
    try {
        $stmt = $pdo->prepare("DELETE FROM supplier WHERE id = :id");
        $stmt->execute([':id' => $delId]);
        $msg = "Data supplier berhasil dihapus.";
    } catch (PDOException $e) {
        $err = "Tidak dapat menghapus: Supplier ini sudah memiliki riwayat transaksi/barang.";
    }
}

// Edit Supplier
$editData = null;
if (isset($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    $st = $pdo->prepare("SELECT * FROM supplier WHERE id = :id");
    $st->execute([':id' => $editId]);
    $editData = $st->fetch();
}

$suppliers = [];
try {
    $suppliers = $pdo->query("SELECT s.*, COUNT(b.id) as total_barang
                          FROM supplier s
                          LEFT JOIN barang b ON s.id = b.supplier_id
                          GROUP BY s.id
                          ORDER BY s.nama_supplier ASC")->fetchAll();
} catch (PDOException $e) {
    // fallback: tanpa GROUP BY kompatibel ONLY_FULL_GROUP_BY
    $suppliers = $pdo->query("SELECT * FROM supplier ORDER BY nama_supplier ASC")->fetchAll();
    foreach ($suppliers as &$row) { $row['total_barang'] = 0; }
    unset($row);
}

require_once 'header.php';
?>

<div class="space-y-5">
    <!-- Header -->
    <div class="bg-white rounded border border-slate-300 p-5 shadow-sm flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-800">Data Supplier</h1>
            <p class="text-xs text-slate-500 mt-1">Kelola data vendor dan supplier pengadaan barang</p>
        </div>
        <a href="#form-supplier"
            class="px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded text-xs font-bold transition">
            + Tambah Supplier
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
        <!-- Tabel Supplier (2 kolom) -->
        <div class="xl:col-span-2 bg-white rounded border border-slate-300 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 bg-slate-100 flex items-center justify-between">
                <h2 class="text-xs font-bold text-slate-700 uppercase">Daftar Supplier</h2>
                <span class="text-xs font-bold text-slate-500">Total: <?= count($suppliers) ?> vendor</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-100 border-b border-slate-200">
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Kode</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Nama Supplier</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Kontak</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Email</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px] text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <?php foreach ($suppliers as $s): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-4 py-3 font-mono text-slate-600"><?= htmlspecialchars($s['kode_supplier'] ?? '-') ?></td>
                                <td class="px-4 py-3 font-bold text-slate-800"><?= htmlspecialchars($s['nama_supplier']) ?></td>
                                <td class="px-4 py-3 text-slate-600">
                                    <?= htmlspecialchars($s['kontak'] ?: '-') ?>
                                </td>
                                <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($s['email'] ?: '-') ?></td>
                                <td class="px-4 py-3 text-center space-x-1">
                                    <a href="supplier.php?edit=<?= $s['id'] ?>#form-supplier"
                                        class="inline-block px-2 py-1 bg-slate-100 text-slate-700 hover:bg-sky-50 hover:text-sky-600 rounded border border-slate-200 font-bold text-[10px] transition">Edit</a>
                                    <a href="supplier.php?aksi=hapus&id=<?= $s['id'] ?>&csrf=<?= csrf_token() ?>"
                                        onclick="return confirm('Hapus supplier <?= htmlspecialchars($s['nama_supplier']) ?>?');"
                                        class="inline-block px-2 py-1 bg-rose-50 text-rose-600 hover:bg-rose-100 rounded border border-rose-200 font-bold text-[10px] transition">Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Form Supplier (1 kolom) -->
        <div id="form-supplier" class="bg-white rounded border border-slate-300 p-5 shadow-sm h-fit">
            <h2 class="text-sm font-bold text-slate-800 pb-3 border-b border-slate-200 mb-4">
                <?= $editData ? 'Edit Data Supplier' : 'Tambah Supplier Baru' ?>
            </h2>
            <form method="POST" action="supplier.php" class="space-y-3 text-xs">
                <?= csrf_field() ?>
                <?php if ($editData): ?>
                    <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                <?php endif; ?>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kode Supplier</label>
                    <input type="text" name="kode_supplier"
                        value="<?= htmlspecialchars($editData['kode_supplier'] ?? 'SPL-' . rand(100, 999)) ?>"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Perusahaan</label>
                    <input type="text" name="nama_supplier" required
                        value="<?= htmlspecialchars($editData['nama_supplier'] ?? '') ?>"
                        placeholder="PT. Supplier Logistik..."
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Kontak (PIC)</label>
                    <input type="text" name="kontak" value="<?= htmlspecialchars($editData['kontak'] ?? '') ?>"
                        placeholder="Nama sales/admin..."
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nomor Telepon</label>
                    <input type="text" name="telepon" value="<?= htmlspecialchars($editData['telepon'] ?? '') ?>"
                        placeholder="0812xxxxxxxx"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($editData['email'] ?? '') ?>"
                        placeholder="supplier@email.com"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Alamat Kantor</label>
                    <textarea name="alamat" rows="3" placeholder="Alamat lengkap..."
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition"><?= htmlspecialchars($editData['alamat'] ?? '') ?></textarea>
                </div>

                <div class="pt-2 flex items-center space-x-2">
                    <button type="submit" name="btn_simpan_supplier"
                        class="flex-1 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded font-bold transition">
                        <?= $editData ? 'UPDATE DATA' : 'SIMPAN SUPPLIER' ?>
                    </button>
                    <?php if ($editData): ?>
                        <a href="supplier.php"
                            class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded font-bold border border-slate-300 transition">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>