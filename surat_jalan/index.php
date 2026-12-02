<?php
require_once '../config/database.php';
require_once '../includes/header.php';

$where = "";
$params = [];
if (isManager()) {
    $where = "WHERE sj.TokoID = :tid";
    $params[':tid'] = (int) ($_SESSION['toko_id'] ?? $_SESSION['user']['assigned_tokoid'] ?? 0);
}

$sql = "
    SELECT 
        sj.SuratJalanID,
        sj.Tanggal_kirim,
        sj.Tanggal_terima,
        sj.Status_pengiriman,
        t.Nama_toko,
        k.Nama_karyawan,
        STRING_AGG(p.Display_name || ' (' || dsj.Jumlah_kirim || ' unit)', ', ') AS daftar_produk
    FROM SURAT_JALAN sj
    JOIN TOKO t ON sj.TokoID = t.TokoID
    JOIN KARYAWAN k ON sj.KaryawanID = k.KaryawanID
    LEFT JOIN DETAIL_SURAT_JALAN dsj ON sj.SuratJalanID = dsj.SuratJalanID
    LEFT JOIN PRODUK p ON dsj.ProdukID = p.ProdukID
    $where
    GROUP BY sj.SuratJalanID, t.Nama_toko, k.Nama_karyawan
    ORDER BY sj.SuratJalanID DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

function badgeStatus($status) {
    return match ($status) {
        'Selesai' => 'bg-success',
        'Kirim'   => 'bg-info text-dark',
        'Proses'  => 'bg-warning text-dark',
        'Batal'   => 'bg-danger',
        default   => 'bg-secondary'
    };
}
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Daftar Distribusi (Surat Jalan)</h3>
    <?php if (isPusat()): ?>
        <a href="create.php" class="btn btn-primary">+ Buat Surat Jalan Baru</a>
    <?php endif; ?>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= htmlspecialchars($_GET['msg']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>No. SJ</th>
                    <th>Tgl Kirim</th>
                    <th>Tgl Terima</th>
                    <th>Toko Tujuan</th>
                    <th>Admin Pengirim</th>
                    <th>Rincian Barang</th>
                    <th>Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="8" class="text-center py-4 text-muted">Tidak ada data surat jalan.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                    <tr>
                        <td class="fw-bold">SJ-<?= str_pad($row['suratjalanid'], 3, '0', STR_PAD_LEFT) ?></td>
                        <td><?= htmlspecialchars($row['tanggal_kirim']) ?></td>
                        <td><?= $row['tanggal_terima'] ? htmlspecialchars($row['tanggal_terima']) : '<span class="text-muted">-</span>' ?></td>
                        <td><?= htmlspecialchars($row['nama_toko']) ?></td>
                        <td><?= htmlspecialchars($row['nama_karyawan']) ?></td>
                        <td><?= htmlspecialchars($row['daftar_produk'] ?? '-') ?></td>
                        <td>
                            <span class="badge <?= badgeStatus($row['status_pengiriman']) ?>">
                                <?= htmlspecialchars($row['status_pengiriman']) ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <a href="edit.php?id=<?= $row['suratjalanid'] ?>" class="btn btn-sm btn-warning">
                                <?= $row['status_pengiriman'] === 'Selesai' ? 'Detail' : 'Verifikasi / Edit' ?>
                            </a>
                            <?php if (isPusat() && $row['status_pengiriman'] !== 'Selesai'): ?>
                                <a href="delete.php?id=<?= $row['suratjalanid'] ?>"
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Hapus Surat Jalan SJ-<?= str_pad($row['suratjalanid'], 3, '0', STR_PAD_LEFT) ?> dan kembalikan status IMEI ke Gudang?');">
                                   Hapus
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>