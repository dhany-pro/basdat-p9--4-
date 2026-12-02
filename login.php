<?php
require_once 'config/database.php';

$currentJabatan = $_SESSION['jabatan'] ?? $_SESSION['user']['jabatan'] ?? '';
if ((isset($_SESSION['user_id']) || isset($_SESSION['user'])) && $currentJabatan !== 'Staff') {
    header('Location: index.php');
    exit;
}

$error = '';
if (($_GET['err'] ?? '') === 'staff_denied') {
    $error = 'Akses ditolak: Staf Toko tidak memiliki hak akses ke sistem.';
} elseif (($_GET['err'] ?? '') === 'no_store') {
    $error = 'Akses ditolak: Akun Kepala Toko belum ditugaskan ke cabang mana pun.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $pass = trim($_POST['password'] ?? '');

    $stmt = $pdo->prepare("
        SELECT
            k.KaryawanID,
            k.Nama_karyawan,
            k.Username,
            k.Jabatan,
            k.Password,
            COALESCE(st.TokoID, t.TokoID) AS TokoID,
            t2.Nama_toko
        FROM KARYAWAN k
        LEFT JOIN STAF_TOKO st ON k.KaryawanID = st.KaryawanID
        LEFT JOIN TOKO t ON k.KaryawanID = t.KaryawanID
        LEFT JOIN TOKO t2 ON COALESCE(st.TokoID, t.TokoID) = t2.TokoID
        WHERE k.Username = :u
        LIMIT 1
    ");
    $stmt->execute([':u' => $user]);
    $row = $stmt->fetch();

    if ($row && ($pass === $row['password'] || password_verify($pass, $row['password']))) {
        if ($row['jabatan'] === 'Staff') {
            $error = 'Akses ditolak: Akun dengan jabatan Staf Toko tidak memiliki hak akses ke sistem.';
        } elseif ($row['jabatan'] === 'Manager' && empty($row['tokoid'])) {
            $error = 'Akses ditolak: Akun Kepala Toko belum terdaftar pada cabang toko mana pun.';
        } else {
            $isPusatRole = in_array($row['jabatan'], ['Admin', 'Supervisor'], true);
            $namaToko    = $isPusatRole ? 'Kantor & Gudang Pusat' : ($row['nama_toko'] ?? 'Cabang');

            $_SESSION['user_id']   = $row['karyawanid'];
            $_SESSION['nama']      = $row['nama_karyawan'];
            $_SESSION['jabatan']   = $row['jabatan'];
            $_SESSION['toko_id']   = $row['tokoid'];
            $_SESSION['nama_toko'] = $namaToko;

            $_SESSION['user'] = [
                'karyawanid'      => $row['karyawanid'],
                'nama_karyawan'   => $row['nama_karyawan'],
                'username'        => $row['username'],
                'jabatan'         => $row['jabatan'],
                'assigned_tokoid' => $row['tokoid'],
                'assigned_toko'   => $namaToko,
            ];

            header('Location: index.php');
            exit;
        }
    } else {
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PT Fonel Indonesia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center" style="min-height: 100vh;">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h4 class="fw-bold text-primary mb-1">PT Fonel Indonesia</h4>
                    <p class="text-muted small mb-4">Sistem Terpusat Mutasi Stok Ber-IMEI &amp; Distribusi</p>

                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Masuk ke Sistem</button>
                    </form>

                    <hr class="my-4">
                    <div class="small text-muted">
                        <strong>Matriks Hak Akses Akun:</strong>
                        <ul class="mb-0 mt-1">
                            <li><strong>Admin Pusat:</strong> <code>andi01</code> / <code>hash_andi01</code> (Akses Penuh)</li>
                            <li><strong>Manager Bogor:</strong> <code>budi02</code> / <code>hash_budi02</code> (Khusus Cabang Bogor)</li>
                            <li><strong>Staf Depok:</strong> <code>citra03</code> / <code>hash_citra03</code> (Diblokir / Tanpa Akses)</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
