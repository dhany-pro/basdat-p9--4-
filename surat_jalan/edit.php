<?php
require_once '../config/database.php';
requireLogin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT sj.*, t.Nama_toko, k.Nama_karyawan
    FROM SURAT_JALAN sj
    JOIN TOKO t ON sj.TokoID = t.TokoID
    JOIN KARYAWAN k ON sj.KaryawanID = k.KaryawanID
    WHERE sj.SuratJalanID = :id
");
$stmt->execute([':id' => $id]);
$sj = $stmt->fetch();

if (!$sj) {
    header("Location: index.php?msg=" . urlencode("Surat Jalan tidak ditemukan."));
    exit;
}
if (isManager() && (int) $sj['tokoid'] !== (int) ($_SESSION['toko_id'] ?? $_SESSION['user']['assigned_tokoid'] ?? 0)) {
    header("Location: index.php?msg=" . urlencode("Akses ditolak: Surat Jalan ini bukan tujuan cabang Anda."));
    exit;
}

// Ambil rincian item & daftar nomor IMEI yang dikirim
$details = $pdo->prepare("
    SELECT dsj.*, p.Display_name, p.Kategori, p.Jumlah AS stok_gudang
    FROM DETAIL_SURAT_JALAN dsj
    JOIN PRODUK p ON dsj.ProdukID = p.ProdukID
    WHERE dsj.SuratJalanID = :id
");
$details->execute([':id' => $id]);
$itemList = $details->fetchAll();

$imeis = $pdo->prepare("
    SELECT u.IMEI, u.Status_Unit, p.Display_name
    FROM UNIT_IMEI u
    JOIN PRODUK p ON u.ProdukID = p.ProdukID
    WHERE u.SuratJalanID = :id
");
$imeis->execute([':id' => $id]);
$imeiList = $imeis->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $sj['status_pengiriman'] !== 'Selesai') {
    $newStatus  = trim($_POST['status_pengiriman'] ?? '');
    $tglTerima  = trim($_POST['tanggal_terima'] ?? '');

    if (!in_array($newStatus, ['Proses', 'Kirim', 'Selesai', 'Batal'], true)) {
        $errors[] = 'Status pengiriman tidak valid.';
    }
    if (isManager() && $newStatus !== 'Selesai') {
        $errors[] = 'Akses ditolak: Kepala Toko hanya dapat memverifikasi status menjadi Selesai.';
    }
    if ($newStatus === 'Selesai' && $tglTerima === '') {
        $tglTerima = date('Y-m-d');
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // JIKA STATUS BERUBAH MENJADI SELESAI -> EKSEKUSI MUTASI STOK OTOMATIS (FASE 1)
            if ($newStatus === 'Selesai') {
                $updGudang = $pdo->prepare("UPDATE PRODUK SET Jumlah = Jumlah - :qty WHERE ProdukID = :pid AND Jumlah >= :qty");
                $upsertToko = $pdo->prepare("
                    INSERT INTO STOK_TOKO (Tgl_update_terakhir, Jumlah_stok, ProdukID, TokoID)
                    VALUES (:tgl, :qty, :pid, :tid)
                    ON CONFLICT (ProdukID, TokoID)
                    DO UPDATE SET Jumlah_stok = STOK_TOKO.Jumlah_stok + EXCLUDED.Jumlah_stok,
                                  Tgl_update_terakhir = EXCLUDED.Tgl_update_terakhir
                ");

                foreach ($itemList as $item) {
                    $updGudang->execute([':qty' => $item['jumlah_kirim'], ':pid' => $item['produkid']]);
                    if ($updGudang->rowCount() === 0) {
                        throw new Exception("Stok gudang untuk {$item['display_name']} tidak mencukupi.");
                    }

                    $upsertToko->execute([
                        ':tgl' => $tglTerima,
                        ':qty' => $item['jumlah_kirim'],
                        ':pid' => $item['produkid'],
                        ':tid' => $sj['tokoid']
                    ]);
                }

                // Pindahkan status kepemilikan unit IMEI ke Toko Cabang
                $pdo->prepare("
                    UPDATE UNIT_IMEI
                    SET Status_Unit = 'Toko', TokoID = :tid
                    WHERE SuratJalanID = :sj_id AND Status_Unit = 'Transit'
                ")->execute([':tid' => $sj['tokoid'], ':sj_id' => $id]);
            }

            // JIKA DIBATALKAN -> KEMBALIKAN UNIT IMEI KE GUDANG
            if ($newStatus === 'Batal') {
                $pdo->prepare("
                    UPDATE UNIT_IMEI
                    SET Status_Unit = 'Gudang', SuratJalanID = NULL, TokoID = NULL
                    WHERE SuratJalanID = :sj_id AND Status_Unit = 'Transit'
                ")->execute([':sj_id' => $id]);
            }

            // Update header SURAT_JALAN (jangan ubah KaryawanID agar Admin Pengirim Pusat tetap tercatat)
            $pdo->prepare("
                UPDATE SURAT_JALAN
                SET Status_pengiriman = :st,
                    Tanggal_terima = :tgl_terima
                WHERE SuratJalanID = :id
            ")->execute([
                ':st'         => $newStatus,
                ':tgl_terima' => ($newStatus === 'Selesai') ? $tglTerima : null,
                ':id'         => $id
            ]);

            $pdo->commit();
            $pesan = ($newStatus === 'Selesai')
                ? "Verifikasi berhasil! Stok Gudang berkurang & Stok {$sj['nama_toko']} otomatis bertambah."
                : "Status Surat Jalan berhasil diperbarui menjadi $newStatus.";
            header("Location: index.php?msg=" . urlencode($pesan));
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Gagal memproses mutasi: " . $e->getMessage();
        }
    }
}

require_once '../includes/header.php';
?>

<h3 class="fw-bold mb-3">Detail &amp; Verifikasi Surat Jalan #SJ-<?= str_pad($id, 3, '0', STR_PAD_LEFT) ?></h3>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold">Informasi Dokumen Pengiriman</div>
            <div class="card-body">
                <p class="mb-2"><strong>Toko Tujuan:</strong> <?= htmlspecialchars($sj['nama_toko']) ?></p>
                <p class="mb-2"><strong>Admin Pengirim:</strong> <?= htmlspecialchars($sj['nama_karyawan']) ?></p>
                <p class="mb-2"><strong>Tanggal Kirim:</strong> <?= htmlspecialchars($sj['tanggal_kirim']) ?></p>
                <p class="mb-3"><strong>Status Saat Ini:</strong> <span class="badge bg-primary"><?= htmlspecialchars($sj['status_pengiriman']) ?></span></p>

                <?php if ($sj['status_pengiriman'] === 'Selesai'): ?>
                    <div class="alert alert-success mb-0">
                        Dokumen ini telah diverifikasi selesai pada <strong><?= htmlspecialchars($sj['tanggal_terima']) ?></strong>. Mutasi stok telah tercatat permanen.
                    </div>
                <?php else: ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Ubah Status Pengiriman</label>
                            <select name="status_pengiriman" class="form-select">
                                <?php if (isPusat()): ?>
                                    <option value="Proses" <?= $sj['status_pengiriman'] === 'Proses' ? 'selected' : '' ?>>Proses</option>
                                    <option value="Kirim" <?= $sj['status_pengiriman'] === 'Kirim' ? 'selected' : '' ?>>Kirim</option>
                                    <option value="Batal" <?= $sj['status_pengiriman'] === 'Batal' ? 'selected' : '' ?>>Batal</option>
                                <?php endif; ?>
                                <option value="Selesai">Selesai (Verifikasi Barang Diterima Cabang)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tanggal Terima (Wajib jika Selesai)</label>
                            <input type="date" name="tanggal_terima" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <button type="submit" class="btn btn-success">Simpan &amp; Proses Mutasi Stok</button>
                        <a href="index.php" class="btn btn-secondary">Kembali</a>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold">Rincian Item &amp; Serial IMEI Terlampir</div>
            <div class="card-body">
                <h6>Ringkasan Kuantitas:</h6>
                <ul>
                    <?php foreach ($itemList as $it): ?>
                        <li><?= htmlspecialchars($it['display_name']) ?> — <strong><?= $it['jumlah_kirim'] ?> unit</strong></li>
                    <?php endforeach; ?>
                </ul>

                <?php if (!empty($imeiList)): ?>
                    <h6 class="mt-3">Nomor Seri 15-Digit IMEI:</h6>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($imeiList as $im): ?>
                            <li class="list-group-item px-0 d-flex justify-content-between">
                                <span class="font-monospace"><?= htmlspecialchars($im['imei']) ?> (<?= htmlspecialchars($im['display_name']) ?>)</span>
                                <span class="badge bg-secondary"><?= htmlspecialchars($im['status_unit']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>