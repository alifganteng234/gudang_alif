<?php
// Memanggil file koneksi database (hanya sekali agar tidak bentrok)
require_once 'koneksi.php';

// Memanggil fungsi untuk mengecek apakah user sudah login (autentikasi)
checkAuth();

// ==========================================
// 1. MENGHITUNG DATA RINGKASAN (KPI CARDS)
// ==========================================

// Menghitung total jenis barang yang terdaftar menggunakan fungsi agregat COUNT(*)
// fetchColumn() digunakan karena kita hanya mengambil 1 nilai angka saja (baris pertama, kolom pertama)
$totalBarang   = $pdo->query("SELECT COUNT(*) FROM barang")->fetchColumn();

// Menghitung jumlah seluruh unit stok digabungkan menggunakan SUM(stok)
// COALESCE(..., 0) berfungsi: jika tabel kosong dan hasilnya NULL, otomatis diubah menjadi angka 0
$totalStok     = $pdo->query("SELECT COALESCE(SUM(stok),0) FROM barang")->fetchColumn();

// Menghitung berapa jenis barang yang stoknya sudah menyentuh atau di bawah batas stok minimum
$stokKritis    = $pdo->query("SELECT COUNT(*) FROM barang WHERE stok <= stok_minimum")->fetchColumn();

// Mengambil tanggal hari ini dengan format Tahun-Bulan-Tanggal (contoh: 2026-10-15)
$today         = date('Y-m-d');

// Menghitung total unit barang yang MASUK khusus hari ini
$stMasuk = $pdo->prepare("SELECT COALESCE(SUM(jumlah),0) FROM transaksi_masuk WHERE tanggal_masuk = :t");
$stMasuk->execute([':t' => $today]);
$masukHariIni = $stMasuk->fetchColumn();

// Menghitung total unit barang yang KELUAR khusus hari ini
$stKeluar = $pdo->prepare("SELECT COALESCE(SUM(jumlah),0) FROM transaksi_keluar WHERE tanggal_keluar = :t");
$stKeluar->execute([':t' => $today]);
$keluarHariIni = $stKeluar->fetchColumn();

// Menghitung total mitra supplier yang terdaftar
$totalSupplier = $pdo->query("SELECT COUNT(*) FROM supplier")->fetchColumn();


// ==========================================
// 2. MENGAMBIL DAFTAR DATA UNTUK PANEL BAWAH
// ==========================================

// Mengambil 5 daftar barang yang stoknya kritis, diurutkan dari yang paling sedikit (ASC = terkecil ke terbesar)
$kritisList = $pdo->query("SELECT kode_barang, nama_barang, stok, stok_minimum FROM barang WHERE stok <= stok_minimum ORDER BY stok ASC LIMIT 5")->fetchAll();

// Mengambil 6 aktivitas transaksi terbaru (gabungan dari tabel transaksi_masuk dan transaksi_keluar)
// UNION ALL berfungsi menggabungkan hasil dari 2 tabel yang berbeda ke dalam 1 daftar, lalu diurutkan berdasarkan tanggal terbaru (DESC)
$recent = $pdo->query("
    SELECT * FROM (
        SELECT 'MASUK' as tipe, b.nama_barang, b.kode_barang, tm.jumlah, tm.tanggal_masuk as tgl FROM transaksi_masuk tm JOIN barang b ON tm.barang_id = b.id
        UNION ALL
        SELECT 'KELUAR' as tipe, b.nama_barang, b.kode_barang, tk.jumlah, tk.tanggal_keluar as tgl FROM transaksi_keluar tk JOIN barang b ON tk.barang_id = b.id
    ) AS gabungan
    ORDER BY tgl DESC LIMIT 6
")->fetchAll();

// Memanggil tampilan bagian atas website (header/navbar/sidebar)
require_once 'header.php';
?>

<!-- ========================================== -->
<!-- 3. TAMPILAN ANTARMUKA (HTML & TAILWIND CSS) -->
<!-- ========================================== -->

<!-- Bagian Header Sambutan (Welcome) -->
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
    <div>
        <h1 class="text-[22px] font-extrabold tracking-tight text-slate-800">Dashboard</h1>
        <!-- Menampilkan nama user yang sedang login dengan aman menggunakan htmlspecialchars() -->
        <p class="text-xs text-slate-400 mt-1">Selamat datang, <span class="font-semibold text-slate-600"><?= htmlspecialchars($current_user_nama) ?></span> — ringkasan gudang hari ini.</p>
    </div>
    <div class="flex items-center gap-2 text-xs">
        <!-- Indikator status sistem dengan efek titik berkedip (animate-pulse) -->
        <span class="px-3 py-1.5 bg-white border border-slate-200 rounded-full text-slate-600 font-medium flex items-center gap-1.5">
            <span class="w-2 h-2 bg-emerald-500 rounded-full animate-pulse"></span> Operasional Normal
        </span>
        <!-- Menampilkan tanggal hari ini dengan format: 15 Oct 2026 -->
        <span class="px-3 py-1.5 bg-white border border-slate-200 rounded-full text-slate-500 hidden sm:inline">
            <?= date('d M Y') ?>
        </span>
    </div>
</div>

<!-- Bagian 4 Kartu Ringkasan Utama (KPI Cards) -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <!-- Kartu 1: Total Barang (number_format memberi titik pemisah ribuan otomatis, misal 1,000) -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-center hover:shadow-md transition">
        <div class="text-[28px] font-black tracking-tight text-slate-800 leading-none"><?= number_format($totalBarang) ?></div>
        <div class="text-xs font-semibold text-slate-500 mt-1">Total barang</div>
        <div class="text-[11px] text-slate-400 mt-0.5">Terdaftar di sistem</div>
    </div>

    <!-- Kartu 2: Total Seluruh Stok -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-center hover:shadow-md transition">
        <div class="text-[28px] font-black tracking-tight text-slate-800 leading-none"><?= number_format($totalStok) ?></div>
        <div class="text-xs font-semibold text-slate-500 mt-1">Total Stok</div>
        <div class="text-[11px] text-slate-400 mt-0.5">Unit tersedia</div>
    </div>

    <!-- Kartu 3: Stok Kritis (Menggunakan Operator Ternary ? : untuk mengubah warna kartu jadi merah jika ada stok kritis) -->
    <div class="rounded-2xl p-5 flex flex-col justify-center border transition hover:shadow-md <?= $stokKritis > 0 ? 'bg-gradient-to-br from-rose-50 to-white border-rose-200' : 'bg-white border-slate-200' ?>">
        <div class="text-[28px] font-black tracking-tight leading-none <?= $stokKritis > 0 ? 'text-rose-600' : 'text-slate-800' ?>"><?= number_format($stokKritis) ?></div>
        <div class="text-xs font-semibold mt-1 <?= $stokKritis > 0 ? 'text-rose-600' : 'text-slate-500' ?>">Stok Kritis</div>
        <div class="text-[11px] mt-0.5 <?= $stokKritis > 0 ? 'text-rose-400' : 'text-slate-400' ?>"><?= $stokKritis > 0 ? 'Segera lakukan pengadaan' : 'Tidak ada barang kritis' ?></div>
    </div>

    <!-- Kartu 4: Total Unit Transaksi Hari Ini (Masuk + Keluar) -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-center hover:shadow-md transition">
        <div class="flex items-baseline gap-2 leading-none">
            <span class="text-[28px] font-black tracking-tight text-slate-800"><?= number_format($masukHariIni + $keluarHariIni) ?></span>
            <span class="text-[11px] font-bold text-slate-400">trx</span>
        </div>
        <div class="text-xs font-semibold text-slate-500 mt-1">Transaksi Hari Ini</div>
        <div class="text-[11px] text-slate-400 mt-0.5"><span class="text-emerald-600 font-bold">+<?= $masukHariIni ?></span> masuk • <span class="text-sky-600 font-bold"><?= $keluarHariIni ?></span> keluar</div>
    </div>
</div>

<!-- Bagian Grafik Lingkaran (Pie Chart) & Ringkasan Visual -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    <!-- Grafik 1: Distribusi Transaksi Hari Ini -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                <i class="bi bi-pie-chart-fill text-indigo-500"></i> Distribusi Transaksi Hari Ini
            </h2>
            <span class="text-[11px] font-bold text-slate-400 bg-slate-50 border border-slate-200 px-2 py-1 rounded-full"><?= date('d M Y') ?></span>
        </div>
        <!-- Elemen Canvas tempat Chart.js menggambar grafik lingkaran pertama -->
        <div class="relative h-[220px] flex items-center justify-center">
            <canvas id="pieTransaksi"></canvas>
        </div>
        <div class="flex items-center justify-center gap-4 mt-4 text-[11px] font-semibold text-slate-600">
            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-emerald-500"></span> Masuk (<?= $masukHariIni ?>)</span>
            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-sky-500"></span> Keluar (<?= $keluarHariIni ?>)</span>
        </div>
        <!-- Jika belum ada transaksi hari ini, tampilkan teks pemberitahuan -->
        <?php if ($masukHariIni == 0 && $keluarHariIni == 0): ?>
        <p class="text-center text-[11px] text-slate-400 mt-2">Belum ada transaksi hari ini</p>
        <?php endif; ?>
    </div>

    <!-- Grafik 2: Komposisi Stok (Aman vs Kritis) -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                <i class="bi bi-pie-chart-fill text-rose-500"></i> Komposisi Stok
            </h2>
            <span class="text-[11px] font-bold text-slate-400 bg-slate-50 border border-slate-200 px-2 py-1 rounded-full"><?= number_format($totalBarang) ?> jenis</span>
        </div>
        <!-- Elemen Canvas tempat Chart.js menggambar grafik lingkaran kedua -->
        <div class="relative h-[220px] flex items-center justify-center">
            <canvas id="pieStok"></canvas>
        </div>
        <div class="flex items-center justify-center gap-4 mt-4 text-[11px] font-semibold text-slate-600">
            <!-- Menghitung jumlah barang aman: Total Barang dikurangi Barang Kritis -->
            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-emerald-500"></span> Aman (<?= $totalBarang - $stokKritis ?>)</span>
            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-rose-500"></span> Kritis (<?= $stokKritis ?>)</span>
        </div>
    </div>

    <!-- Panel Kanan Grafik: Ringkasan Visual Angka -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-center">
        <h2 class="text-sm font-extrabold text-slate-800 flex items-center gap-2 mb-4">
            <i class="bi bi-bar-chart-line text-amber-500"></i> Ringkasan Visual
        </h2>
        <div class="space-y-3 text-xs">
            <div class="flex justify-between items-center p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="font-semibold text-slate-600">Total Stok</span>
                <span class="font-black text-slate-800"><?= number_format($totalStok) ?> unit</span>
            </div>
            <div class="flex justify-between items-center p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="font-semibold text-slate-600">Total Barang</span>
                <span class="font-black text-slate-800"><?= number_format($totalBarang) ?> jenis</span>
            </div>
            <div class="flex justify-between items-center p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="font-semibold text-slate-600">Supplier</span>
                <span class="font-black text-slate-800"><?= number_format($totalSupplier) ?> mitra</span>
            </div>
            <p class="text-[11px] text-slate-400 text-center mt-2">Grafik pie pakai Chart.js — update otomatis dari DB</p>
        </div>
    </div>
</div>

<!-- Banner Peringatan (Alert) Stok Kritis: Hanya muncul jika ada barang kritis ($stokKritis > 0) -->
<?php if ($stokKritis > 0): ?>
<div class="bg-amber-50 border border-amber-200 rounded-2xl px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div class="flex items-start gap-3">
        <div class="w-8 h-8 rounded-full bg-amber-500 text-white flex items-center justify-center shrink-0 mt-0.5">
            <i class="bi bi-exclamation-triangle-fill text-sm"></i>
        </div>
        <div>
            <div class="text-sm font-bold text-amber-900">Perlu perhatian — <?= $stokKritis ?> barang di bawah stok minimum</div>
            <div class="text-xs text-amber-700 mt-0.5">Lakukan pengadaan agar operasional tidak terganggu.</div>
        </div>
    </div>
    <!-- Tombol pintasan menuju halaman laporan stok -->
    <a href="laporan.php?tab=stok" class="shrink-0 inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-xs font-bold transition">
        Cek sekarang <i class="bi bi-arrow-right"></i>
    </a>
</div>
<?php endif; ?>

<!-- Bagian Bawah (Bottom Row): Daftar Transaksi Terbaru & Daftar Stok Kritis -->
<div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
    
    <!-- Kolom Kiri (Lebar 3 Kolom): 6 Transaksi Terbaru -->
    <div class="lg:col-span-3 bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 flex items-center justify-between border-b border-slate-100">
            <h2 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                <i class="bi bi-clock-history text-slate-400"></i> Transaksi Terbaru
            </h2>
            <!-- count($recent) menghitung jumlah baris data yang berhasil diambil -->
            <span class="text-[11px] font-bold text-slate-400 bg-slate-50 border border-slate-200 px-2 py-1 rounded-full"><?= count($recent) ?> terbaru</span>
        </div>
        
        <?php if (empty($recent)): ?>
            <div class="p-10 text-center">
                <div class="w-12 h-12 bg-slate-50 border border-slate-200 rounded-2xl flex items-center justify-center mx-auto text-slate-400">
                    <i class="bi bi-inbox text-xl"></i>
                </div>
                <p class="text-xs text-slate-400 mt-3">Belum ada transaksi</p>
            </div>
        <?php else: ?>
            <!-- Looping daftar transaksi gabungan (MASUK & KELUAR) -->
            <div class="divide-y divide-slate-100">
                <?php foreach ($recent as $r): ?>
                    <div class="px-5 py-3.5 flex items-center justify-between hover:bg-slate-50/70 transition">
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-slate-800 truncate"><?= htmlspecialchars($r['nama_barang']) ?></div>
                            <div class="text-[11px] text-slate-400 flex items-center gap-2 mt-0.5">
                                <span class="font-mono bg-slate-50 border border-slate-200 px-1.5 py-0.5 rounded text-[10px]"><?= htmlspecialchars($r['kode_barang']) ?></span>
                                <span>• <?= htmlspecialchars($r['tgl']) ?></span>
                                <span>• <?= $r['jumlah'] ?> unit</span>
                            </div>
                        </div>
                        <!-- Badge Label: Warna hijau jika MASUK, warna biru jika KELUAR -->
                        <span class="ml-3 shrink-0 px-2.5 py-1 rounded-full text-[10px] font-black tracking-widest border <?= $r['tipe'] === 'MASUK' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-sky-50 text-sky-700 border-sky-200' ?>">
                            <?= $r['tipe'] ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <!-- Link navigasi cepat ke halaman transaksi -->
        <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex gap-2">
            <a href="barang_masuk.php" class="text-xs font-bold text-sky-600 hover:text-sky-700">Lihat Barang Masuk →</a>
            <span class="text-slate-300">|</span>
            <a href="barang_keluar.php" class="text-xs font-bold text-sky-600 hover:text-sky-700">Lihat Barang Keluar →</a>
        </div>
    </div>

    <!-- Kolom Kanan (Lebar 2 Kolom): Ringkasan Hari Ini & Daftar 5 Barang Kritis -->
    <div class="lg:col-span-2 space-y-6">
        
        <!-- Kotak 1: Ringkasan Hari Ini -->
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                    <i class="bi bi-pie-chart text-slate-400"></i> Ringkasan Hari Ini
                </h2>
            </div>
            <div class="p-5 space-y-3">
                <div class="flex items-center justify-between p-3 rounded-xl bg-emerald-50 border border-emerald-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-white border border-emerald-100 flex items-center justify-center text-emerald-600"><i class="bi bi-box-arrow-in-down text-sm"></i></div>
                        <span class="text-xs font-semibold text-slate-700">Barang Masuk</span>
                    </div>
                    <span class="text-sm font-black text-slate-800"><?= $masukHariIni ?> <span class="text-[11px] font-bold text-slate-400">unit</span></span>
                </div>
                <div class="flex items-center justify-between p-3 rounded-xl bg-sky-50 border border-sky-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-white border border-sky-100 flex items-center justify-center text-sky-600"><i class="bi bi-box-arrow-up text-sm"></i></div>
                        <span class="text-xs font-semibold text-slate-700">Barang Keluar</span>
                    </div>
                    <span class="text-sm font-black text-slate-800"><?= $keluarHariIni ?> <span class="text-[11px] font-bold text-slate-400">unit</span></span>
                </div>
                <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-slate-600"><i class="bi bi-truck text-sm"></i></div>
                        <span class="text-xs font-semibold text-slate-700">Supplier Aktif</span>
                    </div>
                    <span class="text-sm font-black text-slate-800"><?= number_format($totalSupplier) ?> <span class="text-[11px] font-bold text-slate-400">mitra</span></span>
                </div>
                <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                    <span class="text-xs font-medium text-slate-500">Status sistem</span>
                    <span class="px-2.5 py-1 bg-emerald-100 border border-emerald-200 text-emerald-700 rounded-full text-[10px] font-black tracking-widest">NORMAL</span>
                </div>
            </div>
        </div>

        <!-- Kotak 2: Daftar 5 Barang dengan Stok Kritis -->
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                    <i class="bi bi-exclamation-circle text-rose-400"></i> Stok Kritis
                </h2>
                <?php if ($stokKritis > 0): ?>
                    <span class="w-2 h-2 bg-rose-500 rounded-full animate-pulse"></span>
                <?php endif; ?>
            </div>
            <?php if (empty($kritisList)): ?>
                <div class="p-6 text-center">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center mx-auto text-emerald-600">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                    <p class="text-xs font-semibold text-slate-600 mt-2">Semua stok aman</p>
                    <p class="text-[11px] text-slate-400">Tidak ada barang di bawah minimum</p>
                </div>
            <?php else: ?>
                <div class="divide-y divide-slate-100">
                    <?php foreach ($kritisList as $k): ?>
                        <div class="px-5 py-3 flex items-center justify-between">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 truncate"><?= htmlspecialchars($k['nama_barang']) ?></div>
                                <div class="text-[11px] text-slate-400 font-mono"><?= htmlspecialchars($k['kode_barang']) ?></div>
                            </div>
                            <div class="text-right ml-3 shrink-0">
                                <!-- Jika stok 0 warna merah (rose), jika masih ada tapi di bawah minimum warna kuning/oranye (amber) -->
                                <div class="text-xs font-black <?= $k['stok'] == 0 ? 'text-rose-600' : 'text-amber-600' ?>"><?= $k['stok'] ?> / <?= $k['stok_minimum'] ?></div>
                                <div class="text-[10px] font-bold tracking-widest text-slate-400 uppercase">Stok / Min</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="px-5 py-3 bg-rose-50/50 border-t border-slate-100">
                    <a href="data_barang.php" class="text-xs font-bold text-rose-600 hover:text-rose-700">Kelola stok →</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 4. SCRIPT JAVASCRIPT UNTUK GRAFIK (CHART.JS) -->
<!-- ========================================== -->
<!-- Memanggil library Chart.js dari CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    // Mengirim nilai variabel dari PHP ke variabel JavaScript agar bisa digambar oleh Chart.js
    var masuk  = <?= (int)$masukHariIni ?>;
    var keluar = <?= (int)$keluarHariIni ?>;
    var aman   = <?= (int)($totalBarang - $stokKritis) ?>;
    var kritis = <?= (int)$stokKritis ?>;

    // Menggambar Pie Chart 1: Distribusi Transaksi (Masuk vs Keluar)
    var el1 = document.getElementById('pieTransaksi');
    if (el1) {
        new Chart(el1, {
            type: 'pie',
            data: {
                labels: ['Barang Masuk', 'Barang Keluar'],
                datasets: [{
                    data: [masuk, keluar],
                    backgroundColor: ['#10b981', '#0ea5e9'], // Hijau & Biru
                    borderColor: '#fff',
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } } // Menyembunyikan legenda bawaan karena sudah dibuat manual dengan HTML
            }
        });
    }

    // Menggambar Pie Chart 2: Komposisi Stok (Aman vs Kritis)
    var el2 = document.getElementById('pieStok');
    if (el2) {
        new Chart(el2, {
            type: 'pie',
            data: {
                labels: ['Stok Aman', 'Stok Kritis'],
                datasets: [{
                    data: [aman, kritis],
                    backgroundColor: ['#10b981', '#f43f5e'], // Hijau & Merah
                    borderColor: '#fff',
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });
    }
})();
</script>

<?php require_once 'footer.php'; ?>