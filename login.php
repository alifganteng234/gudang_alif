<?php
require_once 'koneksi.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$success = '';

if (isset($_GET['pesan']) && $_GET['pesan'] === 'belum_login') {
    $error = 'Silakan login terlebih dahulu.';
}
if (isset($_GET['pesan']) && $_GET['pesan'] === 'logout') {
    $success = 'Anda telah logout.';
}

// Proses Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_login']) && !csrf_valid()) {
    $error = 'Sesi tidak valid, silakan coba lagi.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_login']) && csrf_valid()) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi!';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM pengguna WHERE username = :u LIMIT 1");
        $stmt->execute([':u' => $username]);
        $user = $stmt->fetch();

        // Hanya hash password_hash() yang diterima (tanpa plaintext/md5)
        $isValid = $user && password_verify($password, $user['password']);

        if ($isValid) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'] ?: ($user['nama'] ?? $user['username']);
            $_SESSION['role'] = $user['role'];
            header("Location: dashboard.php");
            exit;
        } else {
            $error = 'Username atau password salah!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Gudang Pratama</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Inter', 'Segoe UI', sans-serif; }
    </style>
</head>
<body class="bg-[#f1f5f9] min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-sm">
        <!-- Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8">
            <!-- Header -->
            <div class="text-center mb-7">
                <div class="w-12 h-12 bg-sky-600 rounded-xl flex items-center justify-center mx-auto mb-3 text-white text-xl">📦 </div>
                <h1 class="text-[15px] font-bold tracking-wide text-slate-800">GUDANG PRATAMA</h1>
                <p class="text-xs text-slate-400 mt-1">Warehouse Management System</p>
            </div>

            <!-- Alert -->
            <?php if (!empty($error)): ?>
                <div class="mb-4 px-3 py-2.5 bg-rose-50 border border-rose-200 text-rose-600 text-xs rounded-lg text-center">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <div class="mb-4 px-3 py-2.5 bg-emerald-50 border border-emerald-200 text-emerald-600 text-xs rounded-lg text-center">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <!-- Form -->
            <form method="POST" action="login.php" class="space-y-4">
                <?= csrf_field() ?>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Username</label>
                    <input type="text" name="username" required autofocus placeholder="Masukkan username"
                        class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Password</label>
                    <input type="password" name="password" required placeholder="Masukkan password"
                        class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition">
                </div>
                <button type="submit" name="btn_login"
                    class="w-full py-2.5 bg-sky-600 hover:bg-sky-700 active:bg-sky-800 text-white rounded-lg text-sm font-semibold transition mt-2">
                    Masuk
                </button>
            </form>

            <!-- Akun uji - minimal -->
            <div class="mt-6 pt-5 border-t border-slate-100">
                <p class="text-[10px] font-semibold tracking-widest text-slate-400 text-center uppercase mb-2.5">Akun Uji</p>
                <div class="grid grid-cols-2 gap-2">
                    <div class="bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-center">
                        <div class="text-xs font-semibold text-slate-700">Admin</div>
                        <div class="text-[11px] text-slate-500 font-mono">admin / admin123</div>
                    </div>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-center">
                        <div class="text-xs font-semibold text-slate-700">Staff</div>
                        <div class="text-[11px] text-slate-500 font-mono">staff / staff123</div>
                    </div>
                </div>
            </div>
        </div>

        <p class="text-center text-[11px] text-slate-400 mt-4">© <?= date('Y') ?> Gudang Pratama</p>
    </div>

</body>
</html>
