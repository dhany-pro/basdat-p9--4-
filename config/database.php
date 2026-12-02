<?php
// config/database.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host     = 'localhost';
$port     = '5432';
$dbname   = 'FONEL';
$username = 'postgres'; // Sesuaikan dengan user PostgreSQL Anda
$password = 'Z1dhany896sql'; // Sesuaikan dengan password PostgreSQL Anda

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die("Koneksi ke database PostgreSQL gagal: " . htmlspecialchars($e->getMessage()));
}

function isPusat(): bool {
    $jabatan = $_SESSION['jabatan'] ?? $_SESSION['user']['jabatan'] ?? '';
    return in_array($jabatan, ['Admin', 'Supervisor'], true);
}

function isManager(): bool {
    $jabatan = $_SESSION['jabatan'] ?? $_SESSION['user']['jabatan'] ?? '';
    return $jabatan === 'Manager';
}

function requireLogin(): void {
    if (!isset($_SESSION['user_id']) && !isset($_SESSION['user'])) {
        header('Location: /login.php');
        exit;
    }
    $jabatan = $_SESSION['jabatan'] ?? $_SESSION['user']['jabatan'] ?? '';
    // Pastikan Staf Toko tidak pernah memiliki sesi aktif
    if ($jabatan === 'Staff') {
        session_destroy();
        header('Location: /login.php?err=staff_denied');
        exit;
    }
    // Pastikan Manager terikat pada satu TokoID cabang
    $tokoId = $_SESSION['toko_id'] ?? $_SESSION['user']['assigned_tokoid'] ?? null;
    if (isManager() && empty($tokoId)) {
        session_destroy();
        header('Location: /login.php?err=no_store');
        exit;
    }
}

function requirePusat(): void {
    requireLogin();
    if (!isPusat()) {
        header('Location: /index.php?msg=' . urlencode('Akses ditolak: Halaman ini khusus Admin / Supervisor Pusat.'));
        exit;
    }
}
