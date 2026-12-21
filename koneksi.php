<?php
/**
 * File: koneksi.php (PERBAIKAN)
 * Deskripsi: Koneksi PDO untuk db_gudang + helper auth
 * Support: $pdo dan $koneksi (alias) agar kompatibel dengan semua file
 */

// Konfigurasi Database - XAMPP default
$host    = getenv('DB_HOST') ?: "localhost";
$dbname  = getenv('DB_NAME') ?: "db_gudang";
$user    = getenv('DB_USER') ?: "root";
$pass    = getenv('DB_PASS') ?: "";
$charset = "utf8mb4";

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    // Alias untuk kompatibilitas file lama yang pakai $koneksi
    $koneksi = $pdo;
} catch (PDOException $e) {
    die("<strong>Koneksi Database Gagal:</strong> " . htmlspecialchars($e->getMessage()) . "<br>Pastikan MySQL di XAMPP sudah Start dan database <code>db_gudang</code> sudah di-import.");
}

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/** Token CSRF untuk form & link hapus */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}
function csrf_valid(): bool {
    $t = $_POST['csrf_token'] ?? $_GET['csrf'] ?? '';
    return is_string($t) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $t);
}

/**
 * Cek login - redirect ke login.php jika belum login
 */
function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php?pesan=belum_login");
        exit;
    }
}

/**
 * Cek role admin - hanya admin yang boleh akses
 */
function requireAdmin() {
    checkAuth();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        die("<div style='font-family:sans-serif;padding:40px;text-align:center'><h2 style='color:#e11d48'>Akses Ditolak</h2><p>Hanya Administrator yang boleh mengakses halaman ini.</p><a href='dashboard.php'>Kembali ke Dashboard</a></div>");
    }
}
