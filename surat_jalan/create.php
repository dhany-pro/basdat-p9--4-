<?php
require_once '../config/database.php';
requirePusat();

$tokoList = $pdo->query("SELECT TokoID, Nama_toko FROM TOKO ORDER BY Nama_toko")->fetchAll();

$imeiGudang = $pdo->query("
    SELECT u.IMEI, u.ProdukID, p.Display_name, p.Model
    FROM UNIT_IMEI u
    JOIN PRODUK p ON u.ProdukID = p.ProdukID
    WHERE u.Status_Unit = 'Gudang'
    ORDER BY p.Display_name, u.IMEI
")->fetchAll();

$aksesorisList = $pdo->query("
    SELECT ProdukID, Display_name, Jumlah
    FROM PRODUK
    WHERE Kategori != 'Smartphone' AND Jumlah > 0
    ORDER BY Display_name
")->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tokoId        = (int) ($_POST['toko_id'] ?? 0);
    $tglKirim      = trim($_POST['tanggal_kirim'] ?? date('Y-m-d'));
    $statusAwal    = trim($_POST['status_pengiriman'] ?? 'Kirim');
    $selectedImeis = array_values(array_unique(array_filter(array_map('trim', (array) ($_POST['imeis'] ?? [])))));
    $aksQtyInput   = (array) ($_POST['aks_qty'] ?? []);
    $karyawanId    = (int) ($_SESSION['user_id'] ?? $_SESSION['user']['karyawanid'] ?? 0);

    if ($tokoId <= 0) {
        $errors[] = 'Toko tujuan wajib dipilih.';
    }
    if ($tglKirim === '') {
        $errors[] = 'Tanggal kirim wajib diisi.';
    }
    if (!in_array($statusAwal, ['Proses', 'Kirim'], true)) {
        $statusAwal = 'Kirim';
    }

    // Kumpulkan aksesoris dengan jumlah > 0
    $aksSelected = [];
    foreach ($aksQtyInput as $pid => $qty) {
        $pid = (int) $pid;
        $qty = (int) $qty;
        if ($pid > 0 && $qty > 0) {
            $aksSelected[$pid] = $qty;
        }
    }

    if (empty($selectedImeis) && empty($aksSelected)) {
        $errors[] = 'Pilih minimal 1 unit smartphone (IMEI) atau 1 item aksesoris untuk dikirim.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $insSj = $pdo->prepare("
                INSERT INTO SURAT_JALAN (Tanggal_kirim, Status_pengiriman, TokoID, KaryawanID)
                VALUES (:tgl, :st, :tid, :kid)
                RETURNING SuratJalanID
            ");
            $insSj->execute([
                ':tgl' => $tglKirim,
                ':st'  => $statusAwal,
                ':tid' => $tokoId,
                ':kid' => $karyawanId,
            ]);
            $newSjId = (int) $insSj->fetchColumn();

            $detailCounts = [];

            // Lock dan pindahkan status setiap unit IMEI terpilih ke Transit
            if (!empty($selectedImeis)) {
                $cekImei = $pdo->prepare("SELECT ProdukID FROM UNIT_IMEI WHERE IMEI = :imei AND Status_Unit = 'Gudang' FOR UPDATE");
                $updImei = $pdo->prepare("
                    UPDATE UNIT_IMEI
                    SET Status_Unit = 'Transit', SuratJalanID = :sj_id, TokoID = :tid
                    WHERE IMEI = :imei
                ");

                foreach ($selectedImeis as $imei) {
                    $cekImei->execute([':imei' => $imei]);
                    $pid = $cekImei->fetchColumn();
                    if (!$pid) {
                        throw new Exception("Unit IMEI $imei sudah tidak tersedia di Gudang.");
                    }
                    $pid = (int) $pid;
                    $detailCounts[$pid] = ($detailCounts[$pid] ?? 0) + 1;
                    $updImei->execute([
                        ':sj_id' => $newSjId,
                        ':tid'   => $tokoId,
                        ':imei'  => $imei,
                    ]);
                }
            }

            // Validasi stok gudang aksesoris
            if (!empty($aksSelected)) {
                $cekAks = $pdo->prepare("SELECT Display_name, Jumlah FROM PRODUK WHERE ProdukID = :pid FOR UPDATE");
                foreach ($aksSelected as $pid => $qty) {
                    $cekAks->execute([':pid' => $pid]);
                    $prodRow = $cekAks->fetch();
                    if (!$prodRow || (int) $prodRow['jumlah'] < $qty) {
                        $namaProd = $prodRow ? $prodRow['display_name'] : "ID #$pid";
                        throw new Exception("Stok gudang untuk $namaProd tidak mencukupi.");
                    }
                    $detailCounts[$pid] = ($detailCounts[$pid] ?? 0) + $qty;
                }
            }

            // Simpan ke DETAIL_SURAT_JALAN
            $insDetail = $pdo->prepare("
                INSERT INTO DETAIL_SURAT_JALAN (SuratJalanID, ProdukID, Jumlah_kirim)
                VALUES (:sj_id, :pid, :qty)
            ");
            foreach ($detailCounts as $pid => $qty) {
                $insDetail->execute([
                    ':sj_id' => $newSjId,
                    ':pid'   => $pid,
                    ':qty'   => $qty,
                ]);
            }

            $pdo->commit();
            $kodeSj = 'SJ-' . str_pad((string) $newSjId, 3, '0', STR_PAD_LEFT);
            header("Location: index.php?msg=" . urlencode("Surat Jalan $kodeSj berhasil diterbitkan."));
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Gagal membuat Surat Jalan: ' . $e->getMessage();
        }
    }
}

// Kelompokkan daftar IMEI Gudang berdasarkan nama produk (Display_name)
$groupedImei = [];
foreach ($imeiGudang as $u) {
    $groupedImei[$u['display_name']][] = $u['imei'];
}

require_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Buat Surat Jalan Distribusi Baru</h3>
    <a href="index.php" class="btn btn-outline-secondary">Kembali</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST">
            <div class="row g-3 mb-4">
                <div class="col-md-5">
                    <label class="form-label">Toko Cabang Tujuan <span class="text-danger">*</span></label>
                    <select name="toko_id" class="form-select" required>
                        <option value="">-- Pilih Toko Cabang --</option>
                        <?php foreach ($tokoList as $t): ?>
                            <option value="<?= $t['tokoid'] ?>" <?= (int) ($_POST['toko_id'] ?? 0) === (int) $t['tokoid'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t['nama_toko']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tanggal Kirim <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_kirim" class="form-control" value="<?= htmlspecialchars($_POST['tanggal_kirim'] ?? date('Y-m-d')) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status Awal</label>
                    <select name="status_pengiriman" class="form-select">
                        <option value="Kirim" <?= ($_POST['status_pengiriman'] ?? 'Kirim') === 'Kirim' ? 'selected' : '' ?>>Kirim (Dalam Perjalanan)</option>
                        <option value="Proses" <?= ($_POST['status_pengiriman'] ?? '') === 'Proses' ? 'selected' : '' ?>>Proses (Persiapan)</option>
                    </select>
                </div>
            </div>

            <h5 class="fw-bold border-bottom pb-2">1. Pilih Unit Smartphone (Berdasarkan 15-Digit IMEI di Gudang)</h5>
            <div class="row g-3 mb-4">
                <?php if (empty($groupedImei)): ?>
                    <p class="text-muted">Tidak ada unit IMEI tersedia di Gudang.</p>
                <?php else: ?>
                    <?php foreach ($groupedImei as $namaProduk => $listImei): ?>
                    <div class="col-md-6">
                        <div class="card border">
                            <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                                <strong class="small"><?= htmlspecialchars($namaProduk) ?></strong>
                                <span class="badge bg-primary"><?= count($listImei) ?> unit tersedia</span>
                            </div>
                            <div class="card-body p-2" style="max-height: 170px; overflow-y: auto;">
                                <?php foreach ($listImei as $im): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="imeis[]" value="<?= htmlspecialchars($im) ?>" id="imei_<?= htmlspecialchars($im) ?>">
                                    <label class="form-check-label font-monospace small" for="imei_<?= htmlspecialchars($im) ?>">
                                        <?= htmlspecialchars($im) ?>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <h5 class="fw-bold border-bottom pb-2">2. Pilih Aksesoris / Non-IMEI (Opsional)</h5>
            <div class="row g-3 mb-4">
                <?php if (empty($aksesorisList)): ?>
                    <p class="text-muted">Tidak ada stok aksesoris tersedia di Gudang.</p>
                <?php else: ?>
                    <?php foreach ($aksesorisList as $aks): ?>
                    <div class="col-md-4">
                        <div class="border rounded p-2 bg-light d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <div class="small fw-semibold"><?= htmlspecialchars($aks['display_name']) ?></div>
                                <div class="text-muted" style="font-size: 0.75rem;">Tersedia: <?= (int) $aks['jumlah'] ?> unit</div>
                            </div>
                            <input type="number" name="aks_qty[<?= $aks['produkid'] ?>]" class="form-control form-control-sm" style="width: 85px;" min="0" max="<?= (int) $aks['jumlah'] ?>" value="0">
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Terbitkan Surat Jalan</button>
                <a href="index.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
