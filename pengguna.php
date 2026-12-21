<?php
require_once 'koneksi.php';
requireAdmin();

$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_tambah_pengguna']) && !csrf_valid()) { $err = 'Sesi tidak valid, silakan muat ulang halaman.'; }

// Tambah Pengguna Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_tambah_pengguna']) && csrf_valid()) {
    $username = trim($_POST['username'] ?? '');
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $role = in_array($_POST['role'] ?? '', ['admin','staff_gudang'], true) ? $_POST['role'] : 'staff_gudang';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password) || empty($nama)) {
        $err = "Semua bidang wajib diisi!";
    } elseif (strlen($password) < 6) {
        $err = "Password minimal 6 karakter!";
    } else {
        try {
            // Cek username kembar
            $cek = $pdo->prepare("SELECT id FROM pengguna WHERE username = :u");
            $cek->execute([':u' => $username]);
            if ($cek->fetch()) {
                $err = "Username '$username' sudah terdaftar di sistem!";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                // isi kolom `nama` (NOT NULL) + `nama_lengkap` agar kompatibel dengan schema lama/baru
                $stmt = $pdo->prepare("INSERT INTO pengguna (nama, nama_lengkap, username, password, role) VALUES (:nama, :n, :u, :p, :r)");
                $stmt->execute([':nama' => $nama, ':n' => $nama, ':u' => $username, ':p' => $hash, ':r' => $role]);
                $msg = "Pengguna baru '$username' berhasil didaftarkan.";
            }
        } catch (PDOException $e) {
            $err = "Gagal mendaftarkan pengguna: " . $e->getMessage();
        }
    }
}

// Hapus Pengguna
if (isset($_GET['aksi']) && $_GET['aksi'] === 'hapus' && isset($_GET['id']) && csrf_valid()) {
    $delId = intval($_GET['id']);
    if ($delId == $_SESSION['user_id']) {
        $err = "Tidak dapat menghapus akun Anda sendiri yang sedang aktif!";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM pengguna WHERE id = :id");
            $stmt->execute([':id' => $delId]);
            $msg = "Akun pengguna berhasil dihapus.";
        } catch (PDOException $e) {
            $err = "Gagal menghapus pengguna karena memiliki riwayat input transaksi.";
        }
    }
}

$users = $pdo->query("SELECT id, username, COALESCE(NULLIF(nama_lengkap,''), nama) AS nama_lengkap, role, created_at FROM pengguna ORDER BY id ASC")->fetchAll();

require_once 'header.php';
?>

<div class="space-y-6">
    <div
        class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_3px_rgba(0,0,0,0.03)] flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-xl font-black text-slate-800 tracking-tight">Manajemen Pengguna (RBAC)</h1>
            <p class="text-xs text-slate-400 font-medium mt-1">Pengaturan hak akses otentikasi login: Administrator &
                Staff Gudang</p>
        </div>
        <div>
            <a href="#form-pengguna"
                class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition shadow-sm shadow-indigo-600/20">
                + Tambah Pengguna Baru
            </a>
        </div>
    </div>

    <?php if ($msg): ?><div
            class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-2xl text-xs font-bold">
            <?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="p-4 bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl text-xs font-bold">
            <?= htmlspecialchars($err) ?></div><?php endif; ?>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <!-- Tabel Pengguna -->
        <div
            class="xl:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_3px_rgba(0,0,0,0.03)] overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-base font-extrabold text-slate-800">Daftar Akun Pengguna</h2>
                <span class="text-xs text-slate-400 font-bold"><?= count($users) ?> Akun Terdaftar</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr
                            class="bg-slate-50 border-b border-slate-100 text-slate-400 font-extrabold uppercase text-[10px] tracking-wider">
                            <th class="p-3.5">Nama & Username</th>
                            <th class="p-3.5">Peran / Hak Akses</th>
                            <th class="p-3.5">Terdaftar Sejak</th>
                            <th class="p-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($users as $u): ?>
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="p-3.5 font-bold text-slate-800">
                                    <?= htmlspecialchars($u['nama_lengkap']) ?>
                                    <span
                                        class="text-[11px] text-slate-400 block font-normal">@<?= htmlspecialchars($u['username']) ?></span>
                                </td>
                                <td class="p-3.5">
                                    <span
                                        class="px-2.5 py-0.5 rounded-full font-bold text-[10px] uppercase <?= $u['role'] === 'admin' ? 'bg-indigo-50 text-indigo-700' : 'bg-cyan-50 text-cyan-700' ?>">
                                        <?= htmlspecialchars($u['role']) ?>
                                    </span>
                                </td>
                                <td class="p-3.5 text-slate-500"><?= htmlspecialchars($u['created_at'] ?? '-') ?></td>
                                <td class="p-3.5 text-center">
                                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                        <a href="pengguna.php?aksi=hapus&id=<?= $u['id'] ?>&csrf=<?= csrf_token() ?>"
                                            onclick="return confirm('Hapus akun <?= htmlspecialchars($u['username']) ?>?');"
                                            class="px-2 py-1 bg-rose-50 text-rose-600 hover:bg-rose-100 rounded-lg font-bold text-[11px]">Hapus</a>
                                    <?php else: ?>
                                        <span class="text-slate-400 text-[11px] italic">Sedang Aktif</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Form Tambah Pengguna -->
        <div id="form-pengguna"
            class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_3px_rgba(0,0,0,0.03)] h-fit">
            <h2 class="text-base font-extrabold text-slate-800 pb-3 border-b border-slate-100 mb-4">➕ Pendaftaran
                Pengguna</h2>
            <form method="POST" action="pengguna.php" class="space-y-3 text-xs">
                <?= csrf_field() ?>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Lengkap Petugas</label>
                    <input type="text" name="nama_lengkap" required placeholder="Budi Santoso..."
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Username Login</label>
                    <input type="text" name="username" required placeholder="budi_gudang..."
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Password</label>
                    <input type="password" name="password" required placeholder="Minimal 6 karakter..."
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Hak Akses (Role)</label>
                    <select name="role" required
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                        <option value="staff_gudang">Staff Gudang (Transaksi Masuk & Keluar)</option>
                        <option value="admin">Administrator (Akses Penuh & Laporan)</option>
                    </select>
                </div>

                <div class="pt-2">
                    <button type="submit" name="btn_tambah_pengguna"
                        class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold shadow-sm shadow-indigo-600/20">
                        SIMPAN PENGGUNA
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>