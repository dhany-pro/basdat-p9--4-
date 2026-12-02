<?php
require_once 'config/database.php';
require_once 'includes/header.php';

$tid      = (int) ($_SESSION['toko_id'] ?? $_SESSION['user']['assigned_tokoid'] ?? 0);
$namaToko = $_SESSION['nama_toko'] ?? $_SESSION['user']['assigned_toko'] ?? 'Cabang';

if (isPusat()) {
    $sjAktif     = $pdo->query("SELECT COUNT(*) FROM SURAT_JALAN WHERE Status_pengiriman IN ('Proses', 'Kirim')")->fetchColumn();
    $unitTransit = $pdo->query("SELECT COUNT(*) FROM UNIT_IMEI WHERE Status_Unit = 'Transit'")->fetchColumn();
    $unitHilang  = $pdo->query("SELECT COUNT(*) FROM UNIT_IMEI WHERE Status_Unit = 'Hilang'")->fetchColumn();
    $stokMenipis = $pdo->query("SELECT COUNT(*) FROM PRODUK WHERE Jumlah <= 10")->fetchColumn();

    $stokToko = $pdo->query("
        SELECT t.Nama_toko, p.Display_name, p.Kategori, st.Jumlah_stok, st.Tgl_update_terakhir
        FROM STOK_TOKO st
        JOIN TOKO t ON st.TokoID = t.TokoID
        JOIN PRODUK p ON st.ProdukID = p.ProdukID
        ORDER BY t.Nama_toko, p.Display_name
    ")->fetchAll();
} else {
    // Filter ketat hanya untuk cabang milik Manager yang sedang login
    $q1 = $pdo->prepare("SELECT COUNT(*) FROM SURAT_JALAN WHERE TokoID = :tid AND Status_pengiriman IN ('Proses', 'Kirim')");
    $q1->execute([':tid' => $tid]);
    $sjAktif = $q1->fetchColumn();

    $q2 = $pdo->prepare("SELECT COUNT(*) FROM UNIT_IMEI WHERE TokoID = :tid AND Status_Unit = 'Transit'");
    $q2->execute([':tid' => $tid]);
    $unitTransit = $q2->fetchColumn();

    $q3 = $pdo->prepare("SELECT COUNT(*) FROM UNIT_IMEI WHERE TokoID = :tid AND Status_Unit = 'Toko'");
    $q3->execute([':tid' => $tid]);
    $unitToko = $q3->fetchColumn();

    $q4 = $pdo->prepare("SELECT COUNT(*) FROM UNIT_IMEI WHERE TokoID = :tid AND Status_Unit = 'Hilang'");
    $q4->execute([':tid' => $tid]);
    $unitHilang = $q4->fetchColumn();

    $qStok = $pdo->prepare("
        SELECT t.Nama_toko, p.Display_name, p.Kategori, st.Jumlah_stok, st.Tgl_update_terakhir
        FROM STOK_TOKO st
        JOIN TOKO t ON st.TokoID = t.TokoID
        JOIN PRODUK p ON st.ProdukID = p.ProdukID
        WHERE st.TokoID = :tid
        ORDER BY p.Display_name
    ");
    $qStok->execute([':tid' => $tid]);
    $stokToko = $qStok->fetchAll();
}

// Pencarian cepat IMEI (Manager hanya bisa melacak IMEI yang terikat dengan cabangnya)
$hasilImei = null;
$cariImei  = trim($_GET['imei'] ?? '');
if ($cariImei !== '') {
    $sqlCek = "
        SELECT u.IMEI, u.Status_Unit, p.Display_name, t.Nama_toko, sj.SuratJalanID, k.Nama_karyawan
        FROM UNIT_IMEI u
        JOIN PRODUK p ON u.ProdukID = p.ProdukID
        LEFT JOIN TOKO t ON u.TokoID = t.TokoID
        LEFT JOIN SURAT_JALAN sj ON u.SuratJalanID = sj.SuratJalanID
        LEFT JOIN KARYAWAN k ON sj.KaryawanID = k.KaryawanID
        WHERE u.IMEI = :imei
    ";
    $paramsCek = [':imei' => $cariImei];
    if (isManager()) {
        $sqlCek .= " AND u.TokoID = :tid";
        $paramsCek[':tid'] = $tid;
    }
    $stmtCek = $pdo->prepare($sqlCek);
    $stmtCek->execute($paramsCek);
    $hasilImei = $stmtCek->fetch();
}
?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?= htmlspecialchars($_GET['msg']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-0">
            <?= isPusat() ? 'Dashboard Operasional & Audit Stok' : 'Dashboard Cabang — ' . htmlspecialchars($namaToko) ?>
        </h3>
        <small class="text-muted">
            <?= isPusat()
                ? 'Visibilitas real-time stok gudang pusat, unit ber-IMEI dalam transit, dan seluruh cabang'
                : 'Monitoring stok fisik, pengiriman masuk, dan unit ber-IMEI khusus cabang Anda' ?>
        </small>
    </div>
    <form method="GET" class="d-flex" style="max-width: 320px;">
        <input type="text" name="imei" class="form-control me-2" placeholder="Lacak 15-digit IMEI..." value="<?= htmlspecialchars($cariImei) ?>">
        <button type="submit" class="btn btn-dark">Lacak</button>
    </form>
</div>

<?php if ($cariImei !== ''): ?>
    <div class="alert <?= $hasilImei ? 'alert-info' : 'alert-warning' ?> mb-4">
        <?php if ($hasilImei): ?>
            <strong>Hasil Pelacakan IMEI <?= htmlspecialchars($hasilImei['imei']) ?>:</strong>
            Unit <strong><?= htmlspecialchars($hasilImei['display_name']) ?></strong> berstatus
            <span class="badge bg-dark"><?= htmlspecialchars($hasilImei['status_unit']) ?></span>
            di <strong><?= htmlspecialchars($hasilImei['nama_toko'] ?? 'Gudang Pusat') ?></strong>
            <?= $hasilImei['suratjalanid'] ? '(Ref: SJ-' . str_pad($hasilImei['suratjalanid'], 3, '0', STR_PAD_LEFT) . ' - PIC: ' . htmlspecialchars($hasilImei['nama_karyawan']) . ')' : '' ?>.
        <?php else: ?>
            Nomor IMEI <strong><?= htmlspecialchars($cariImei) ?></strong> tidak ditemukan<?= isManager() ? ' pada inventaris cabang Anda' : '' ?>.
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-warning text-dark">
            <div class="card-body">
                <div class="small fw-semibold"><?= isPusat() ? 'Surat Jalan Aktif' : 'Pengiriman Masuk Aktif' ?></div>
                <h2 class="fw-bold my-1"><?= $sjAktif ?></h2>
                <div class="small">Status Proses / Kirim</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-info text-dark">
            <div class="card-body">
                <div class="small fw-semibold"><?= isPusat() ? 'Unit HP Dalam Transit' : 'Unit Dalam Perjalanan' ?></div>
                <h2 class="fw-bold my-1"><?= $unitTransit ?></h2>
                <div class="small">Terikat nomor IMEI</div>
            </div>
        </div>
    </div>
    <?php if (isPusat()): ?>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-danger text-white">
                <div class="card-body">
                    <div class="small fw-semibold">Unit IMEI Hilang</div>
                    <h2 class="fw-bold my-1"><?= $unitHilang ?></h2>
                    <div class="small">Perlu audit penanggung jawab</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-secondary text-white">
                <div class="card-body">
                    <div class="small fw-semibold">Stok Gudang Menipis</div>
                    <h2 class="fw-bold my-1"><?= $stokMenipis ?></h2>
                    <div class="small">Produk dengan stok &le; 10</div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-success text-white">
                <div class="card-body">
                    <div class="small fw-semibold">Unit IMEI Siap Jual</div>
                    <h2 class="fw-bold my-1"><?= $unitToko ?></h2>
                    <div class="small">Tersedia di <?= htmlspecialchars($namaToko) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-danger text-white">
                <div class="card-body">
                    <div class="small fw-semibold">Unit IMEI Hilang Cabang</div>
                    <h2 class="fw-bold my-1"><?= $unitHilang ?></h2>
                    <div class="small">Audit kehilangan cabang</div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
        <span>
            <?= isPusat()
                ? 'Visibilitas Stok Real-Time Seluruh Toko Cabang (Tabel STOK_TOKO)'
                : 'Stok Real-Time ' . htmlspecialchars($namaToko) . ' (Tabel STOK_TOKO)' ?>
        </span>
        <?php if (isPusat()): ?>
            <a href="surat_jalan/create.php" class="btn btn-sm btn-primary">+ Buat Surat Jalan Distribusi</a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Toko Cabang</th>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Jumlah Stok Cabang</th>
                    <th>Update Terakhir</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($stokToko)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada stok tercatat untuk cabang ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($stokToko as $s): ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($s['nama_toko']) ?></td>
                        <td><?= htmlspecialchars($s['display_name']) ?></td>
                        <td><?= htmlspecialchars($s['kategori']) ?></td>
                        <td><span class="badge bg-success fs-6"><?= $s['jumlah_stok'] ?> unit</span></td>
                        <td><?= htmlspecialchars($s['tgl_update_terakhir']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
