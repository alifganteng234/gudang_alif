<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);
$current_user_nama = $_SESSION['nama_lengkap'] ?? 'User';
$current_user_role = $_SESSION['role'] ?? 'staff_gudang';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Inventory Gudang - CV. Cipta Graha Software</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style_bnsp.css">
    <style>
        .nav-item-sidebar {
            transition: all 0.25s ease;
        }

        .nav-item-sidebar:hover {
            transform: translateX(4px);
        }

        .nav-item-sidebar .bi {
            font-size: 1.05rem;
            margin-right: 0.75rem;
            line-height: 1;
        }

        .icon-svg {
            width: 20px;
            height: 20px;
            stroke: currentColor;
            stroke-width: 2;
            fill: none;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
    </style>
</head>

<body class="bg-slate-100 min-h-screen text-slate-800 flex flex-col">

    <!-- Top Header Bar - Clean & Professional -->
    <header class="bg-white border-b-2 border-slate-200 sticky top-0 z-30 shadow-sm">
        <div class="px-6 py-3 flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 bg-sky-600 rounded flex items-center justify-center text-white font-bold text-sm">
                        📦
                    </div>
                    <div>
                        <div class="font-bold text-slate-800 text-base leading-tight">
                            GUDANG PRATAMA
                        </div>
                        <div class="text-[9px] text-slate-500 font-medium uppercase tracking-wide">
                            Warehouse Management System
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center space-x-4">
                <div class="text-right">
                    <div class="font-bold text-slate-800 text-sm"><?= htmlspecialchars($current_user_nama) ?></div>
                    <div class="text-[10px] text-slate-500 uppercase font-bold tracking-wide"><?= htmlspecialchars($current_user_role) ?></div>
                </div>
                <a href="logout.php" onclick="return confirm('Keluar dari sistem?');"
                    class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded text-xs font-bold border-2 border-slate-300 transition">
                    Logout
                </a>
            </div>
        </div>
    </header>

    <!-- Main Container (Dark Sidebar + Main Area) -->
    <div class="flex-1 flex min-h-[calc(100vh-65px)]">

        <!-- Sidebar Premium Dark -->
        <aside class="w-64 bg-gradient-to-b from-slate-800 to-slate-900 flex-shrink-0 flex flex-col justify-between shadow-2xl">
            <div class="p-5">
                <div class="mb-6">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-3 px-3">MENU UTAMA</div>
                    <nav class="space-y-1">
                        <a href="dashboard.php" class="nav-item-sidebar group flex items-center px-4 py-3 rounded text-sm font-medium transition-all duration-200 <?= $current_page === 'dashboard.php' ? 'bg-sky-600 text-white shadow-lg' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">
                            <i class="bi bi-speedometer2"></i>
                            Dashboard
                        </a>
                        <a href="data_barang.php" class="nav-item-sidebar group flex items-center px-4 py-3 rounded text-sm font-medium transition-all duration-200 <?= $current_page === 'data_barang.php' ? 'bg-sky-600 text-white shadow-lg' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">
                            <i class="bi bi-box-seam"></i>
                            Data Barang
                        </a>
                        <a href="kategori_barang.php" class="nav-item-sidebar group flex items-center px-4 py-3 rounded text-sm font-medium transition-all duration-200 <?= $current_page === 'kategori_barang.php' ? 'bg-sky-600 text-white shadow-lg' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">
                            <i class="bi bi-tags"></i>
                            Kategori Barang
                        </a>
                        <a href="barang_masuk.php" class="nav-item-sidebar group flex items-center px-4 py-3 rounded text-sm font-medium transition-all duration-200 <?= $current_page === 'barang_masuk.php' ? 'bg-sky-600 text-white shadow-lg' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">
                            <i class="bi bi-box-arrow-in-down"></i>
                            Barang Masuk
                        </a>
                        <a href="barang_keluar.php" class="nav-item-sidebar group flex items-center px-4 py-3 rounded text-sm font-medium transition-all duration-200 <?= $current_page === 'barang_keluar.php' ? 'bg-sky-600 text-white shadow-lg' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">
                            <i class="bi bi-box-arrow-up"></i>
                            Barang Keluar
                        </a>
                        <?php if ($current_user_role === 'admin'): ?>
                            <a href="supplier.php" class="nav-item-sidebar group flex items-center px-4 py-3 rounded text-sm font-medium transition-all duration-200 <?= $current_page === 'supplier.php' ? 'bg-sky-600 text-white shadow-lg' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">
                                <i class="bi bi-truck"></i>
                                Supplier
                            </a>
                            <a href="laporan.php" class="nav-item-sidebar group flex items-center px-4 py-3 rounded text-sm font-medium transition-all duration-200 <?= $current_page === 'laporan.php' ? 'bg-sky-600 text-white shadow-lg' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">
                                <i class="bi bi-bar-chart"></i>
                                Laporan
                            </a>
                            <a href="pengguna.php" class="nav-item-sidebar group flex items-center px-4 py-3 rounded text-sm font-medium transition-all duration-200 <?= $current_page === 'pengguna.php' ? 'bg-sky-600 text-white shadow-lg' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">
                                <i class="bi bi-people"></i>
                                Pengguna
                            </a>
                        <?php endif; ?>
                    </nav>
                </div>
            </div>

            <div class="p-4 border-t border-slate-700">
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1 p-6 overflow-y-auto bg-slate-100 space-y-6">
