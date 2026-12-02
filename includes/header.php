<?php
require_once __DIR__ . '/../config/database.php';
requireLogin();

$namaUser = $_SESSION['nama'] ?? $_SESSION['user']['nama_karyawan'] ?? '';
$jabatan  = $_SESSION['jabatan'] ?? $_SESSION['user']['jabatan'] ?? '';
$namaToko = $_SESSION['nama_toko'] ?? $_SESSION['user']['assigned_toko'] ?? 'Kantor & Gudang Pusat';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PT Fonel Indonesia - Inventory &amp; Distribusi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="/index.php">PT Fonel Indonesia</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="/index.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="/surat_jalan/index.php">Distribusi (Surat Jalan)</a></li>
                <li class="nav-item"><a class="nav-link" href="/imei/index.php">
                    <?= isPusat() ? 'Pelacakan Unit IMEI' : 'Unit IMEI Cabang' ?>
                </a></li>
                <?php if (isPusat()): ?>
                    <li class="nav-item"><a class="nav-link" href="/produk/index.php">Master Produk &amp; Stok</a></li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center text-white small">
                <span class="me-3">
                    <strong><?= htmlspecialchars($namaUser) ?></strong>
                    <span class="badge bg-light text-primary ms-1">
                        <?= htmlspecialchars($jabatan) ?> - <?= htmlspecialchars($namaToko) ?>
                    </span>
                </span>
                <a href="/logout.php" class="btn btn-sm btn-outline-light">Keluar</a>
            </div>
        </div>
    </div>
</nav>
<div class="container pb-5">
