<?php
require_once '../config/database.php';
requirePusat();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    header("Location: index.php");
    exit;
}

try {
    $cekProd = $pdo->prepare("SELECT ProdukID, Display_name FROM PRODUK WHERE ProdukID = :id");
    $cekProd->execute([':id' => $id]);
    $produk = $cekProd->fetch();

    if (!$produk) {
        header("Location: index.php?err=" . urlencode("Produk tidak ditemukan."));
        exit;
    }

    $nama = $produk['display_name'];

    // Cek relasi transaksi atau stok cabang yang tidak boleh dihapus sembarangan
    $blokir = [];
    $checks = [
        'Surat Jalan' => "SELECT COUNT(*) FROM DETAIL_SURAT_JALAN WHERE ProdukID = :id",
        'Purchase Order' => "SELECT COUNT(*) FROM DETAIL_PO WHERE ProdukID = :id",
        'Stok Toko Cabang' => "SELECT COUNT(*) FROM STOK_TOKO WHERE ProdukID = :id",
        'Unit IMEI di luar Gudang (Transit/Toko/Terjual/Hilang)' => "SELECT COUNT(*) FROM UNIT_IMEI WHERE ProdukID = :id AND Status_Unit != 'Gudang'",
    ];

    foreach ($checks as $label => $sqlCheck) {
        $st = $pdo->prepare($sqlCheck);
        $st->execute([':id' => $id]);
        if ((int) $st->fetchColumn() > 0) {
            $blokir[] = $label;
        }
    }

    if (!empty($blokir)) {
        $msg = "Produk \"$nama\" tidak dapat dihapus karena masih terhubung dengan: " . implode(', ', $blokir) . ".";
        header("Location: index.php?err=" . urlencode($msg));
        exit;
    }

    // Aman dihapus: bersihkan unit IMEI di Gudang & tabel subclass (DEVICE / ATRIBUT) terlebih dahulu
    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM UNIT_IMEI WHERE ProdukID = :id AND Status_Unit = 'Gudang'")->execute([':id' => $id]);
    $pdo->prepare("DELETE FROM DEVICE WHERE ProdukID = :id")->execute([':id' => $id]);
    $pdo->prepare("DELETE FROM ATRIBUT WHERE ProdukID = :id")->execute([':id' => $id]);
    $pdo->prepare("DELETE FROM PRODUK WHERE ProdukID = :id")->execute([':id' => $id]);
    $pdo->commit();

    header("Location: index.php?msg=" . urlencode("Produk \"$nama\" berhasil dihapus."));
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $msg = ($e->getCode() === '23503')
        ? "Produk tidak dapat dihapus karena masih direferensikan oleh data transaksi lain."
        : "Gagal menghapus produk: " . $e->getMessage();
    header("Location: index.php?err=" . urlencode($msg));
    exit;
}
