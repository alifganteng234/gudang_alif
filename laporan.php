<?php
require_once 'koneksi.php';
requireAdmin();

$tab = in_array($_GET['tab'] ?? '', ['stok','masuk','keluar'], true) ? $_GET['tab'] : 'stok';
$date_from = DateTime::createFromFormat('Y-m-d', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-01');
$date_to = DateTime::createFromFormat('Y-m-d', $_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d');
$kat_filter = $_GET['kat'] ?? 'all';

$kategoris = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori ASC")->fetchAll();

// Data Laporan Stok
if ($tab === 'stok') {
    $sql = "SELECT b.*, k.nama_kategori, s.nama_supplier 
            FROM barang b 
            LEFT JOIN kategori k ON b.kategori_id = k.id 
            LEFT JOIN supplier s ON b.supplier_id = s.id 
            WHERE 1=1";
    $params = [];
    if ($kat_filter !== 'all') {
        $sql .= " AND b.kategori_id = :kat";
        $params[':kat'] = intval($kat_filter);
    }
    $sql .= " ORDER BY b.nama_barang ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $dataReport = $stmt->fetchAll();
} elseif ($tab === 'masuk') {
    $sql = "SELECT tm.*, b.nama_barang, b.kode_barang, b.satuan, s.nama_supplier, p.nama_lengkap as petugas 
            FROM transaksi_masuk tm
            JOIN barang b ON tm.barang_id = b.id
            JOIN supplier s ON tm.supplier_id = s.id
            JOIN pengguna p ON tm.pengguna_id = p.id
            WHERE tm.tanggal_masuk BETWEEN :from AND :to
            ORDER BY tm.tanggal_masuk DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':from' => $date_from, ':to' => $date_to]);
    $dataReport = $stmt->fetchAll();
} else { // keluar
    $sql = "SELECT tk.*, b.nama_barang, b.kode_barang, b.satuan, p.nama_lengkap as petugas 
            FROM transaksi_keluar tk
            JOIN barang b ON tk.barang_id = b.id
            JOIN pengguna p ON tk.pengguna_id = p.id
            WHERE tk.tanggal_keluar BETWEEN :from AND :to
            ORDER BY tk.tanggal_keluar DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':from' => $date_from, ':to' => $date_to]);
    $dataReport = $stmt->fetchAll();
}

require_once 'header.php';
?>

<div id="report-content" class="space-y-5">
    <!-- Header -->
    <div class="bg-white rounded border border-slate-300 p-5 shadow-sm flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-800">Laporan & Rekapitulasi</h1>
            <p class="text-xs text-slate-500 mt-1">Laporan mutasi persediaan, barang masuk, dan barang keluar</p>
        </div>
        <button onclick="window.print()"
            class="print-hidden px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded text-xs font-bold transition">
            Cetak
        </button>
    </div>

    <!-- Filter & Tabs -->
    <div class="print-hidden bg-white rounded border border-slate-300 p-4 shadow-sm">
        <div class="flex space-x-2 border-b border-slate-200 pb-3 mb-4">
            <a href="laporan.php?tab=stok"
                class="px-4 py-2 text-xs font-bold rounded transition <?= $tab === 'stok' ? 'bg-sky-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                Laporan Stok
            </a>
            <a href="laporan.php?tab=masuk"
                class="px-4 py-2 text-xs font-bold rounded transition <?= $tab === 'masuk' ? 'bg-sky-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                Barang Masuk
            </a>
            <a href="laporan.php?tab=keluar"
                class="px-4 py-2 text-xs font-bold rounded transition <?= $tab === 'keluar' ? 'bg-sky-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                Barang Keluar
            </a>
        </div>

        <form method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
            <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">

            <?php if ($tab !== 'stok'): ?>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Dari Tanggal</label>
                    <input type="date" name="from" value="<?= htmlspecialchars($date_from) ?>"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Sampai Tanggal</label>
                    <input type="date" name="to" value="<?= htmlspecialchars($date_to) ?>"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded focus:outline-none focus:border-sky-500 transition">
                </div>
            <?php else: ?>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kategori Barang</label>
                    <select name="kat" class="w-full px-3 py-2 bg-slate-50 border border-slate-300 rounded">
                        <option value="all">Semua Kategori</option>
                        <?php foreach ($kategoris as $k): ?>
                            <option value="<?= $k['id'] ?>" <?= $kat_filter == $k['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($k['nama_kategori']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="sm:self-end">
                <button type="submit" class="w-full py-2 bg-sky-600 text-white font-bold rounded transition">
                    Terapkan
                </button>
            </div>
        </form>
    </div>

    <!-- Ringkasan -->
    <?php if ($tab === 'stok'): ?>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded border border-slate-300 p-4 shadow-sm">
                <div class="text-xs font-bold text-slate-500 uppercase">Total Stok</div>
                <div class="text-2xl font-bold text-slate-800 mt-1"><?= $pdo->query("SELECT COALESCE(SUM(stok),0) FROM barang")->fetchColumn() ?> Unit</div>
            </div>
            <div class="bg-white rounded border border-slate-300 p-4 shadow-sm">
                <div class="text-xs font-bold text-slate-500 uppercase">Jenis Barang</div>
                <div class="text-2xl font-bold text-slate-800 mt-1"><?= $pdo->query("SELECT COUNT(*) FROM barang")->fetchColumn() ?> Stock Unit</div>
            </div>
            <div class="bg-white rounded border border-rose-300 p-4 shadow-sm">
                <div class="text-xs font-bold text-rose-600 uppercase">Stok Kritis</div>
                <div class="text-2xl font-bold text-rose-600 mt-1"><?= $pdo->query("SELECT COUNT(*) FROM barang WHERE stok <= stok_minimum")->fetchColumn() ?> Item</div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Tabel Hasil -->
    <div class="bg-white rounded border border-slate-300 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-800">
                <?= $tab === 'stok' ? 'Rekap Posisi Stok Barang' : ($tab === 'masuk' ? 'Rekapitulasi Barang Masuk' : 'Rekapitulasi Barang Keluar') ?>
            </h2>
            <span class="text-xs font-bold text-slate-500">Total: <?= count($dataReport) ?> Data</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-200">
                        <?php if ($tab === 'stok'): ?>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Kode</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Nama Barang</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Kategori</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px] text-center">Stok</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px] text-center">Status</th>
                        <?php elseif ($tab === 'masuk'): ?>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Kode</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Tanggal</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Nama Barang</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Supplier</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px] text-center">Qty</th>
                        <?php else: ?>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Kode</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Tanggal</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Nama Barang</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px]">Tujuan</th>
                            <th class="px-4 py-3 text-slate-600 font-bold uppercase text-[10px] text-center">Qty</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php if (empty($dataReport)): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">Data laporan kosong untuk parameter ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dataReport as $row): ?>
                            <tr class="hover:bg-slate-50 transition">
                                <?php if ($tab === 'stok'):
                                    $isKritis = $row['stok'] <= $row['stok_minimum'];
                                ?>
                                    <td class="px-4 py-3 font-mono text-slate-600"><?= htmlspecialchars($row['kode_barang']) ?></td>
                                    <td class="px-4 py-3 font-bold text-slate-800"><?= htmlspecialchars($row['nama_barang']) ?></td>
                                    <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($row['nama_kategori'] ?? '-') ?></td>
                                    <td class="px-4 py-3 text-center font-bold <?= $isKritis ? 'text-rose-600' : 'text-slate-800' ?>"><?= $row['stok'] ?> <?= htmlspecialchars($row['satuan']) ?></td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2 py-1 rounded text-[10px] font-bold <?= $isKritis ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' ?>">
                                            <?= $isKritis ? 'KRITIS' : 'AMAN' ?>
                                        </span>
                                    </td>
                                <?php elseif ($tab === 'masuk'): ?>
                                    <td class="px-4 py-3 font-mono text-slate-600"><?= htmlspecialchars($row['kode_transaksi']) ?></td>
                                    <td class="px-4 py-3 text-slate-600"><?= $row['tanggal_masuk'] ?></td>
                                    <td class="px-4 py-3 font-bold text-slate-800"><?= htmlspecialchars($row['nama_barang']) ?></td>
                                    <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($row['nama_supplier']) ?></td>
                                    <td class="px-4 py-3 text-center font-bold text-emerald-600">+<?= $row['jumlah'] ?></td>
                                <?php else: ?>
                                    <td class="px-4 py-3 font-mono text-slate-600"><?= htmlspecialchars($row['kode_transaksi']) ?></td>
                                    <td class="px-4 py-3 text-slate-600"><?= $row['tanggal_keluar'] ?></td>
                                    <td class="px-4 py-3 font-bold text-slate-800"><?= htmlspecialchars($row['nama_barang']) ?></td>
                                    <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($row['tujuan']) ?></td>
                                    <td class="px-4 py-3 text-center font-bold text-sky-600">-<?= $row['jumlah'] ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>