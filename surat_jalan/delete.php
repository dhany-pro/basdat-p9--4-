<?php
require_once '../config/database.php';
requirePusat();

$id = (int) ($_GET['id'] ?? 0);
if ($id > 0) {
    try {
        $pdo->beginTransaction();
        // Kembalikan status IMEI ke Gudang jika belum Selesai
        $pdo->prepare("UPDATE UNIT_IMEI SET Status_Unit = 'Gudang', SuratJalanID = NULL, TokoID = NULL WHERE SuratJalanID = :id AND Status_Unit = 'Transit'")->execute([':id' => $id]);
        $pdo->prepare("DELETE FROM DETAIL_SURAT_JALAN WHERE SuratJalanID = :id")->execute([':id' => $id]);
        $pdo->prepare("DELETE FROM SURAT_JALAN WHERE SuratJalanID = :id AND Status_pengiriman != 'Selesai'")->execute([':id' => $id]);
        $pdo->commit();
        header("Location: index.php?msg=" . urlencode("Surat Jalan berhasil dihapus & unit IMEI dikembalikan ke Gudang."));
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        header("Location: index.php?msg=" . urlencode("Gagal menghapus: " . $e->getMessage()));
        exit;
    }
}

header("Location: index.php");
exit;