<?php
require_once '../config/database.php';
requirePusat();
require_once '../includes/header.php';

$stmt = $pdo->query("
    SELECT 
        p.ProdukID,
        p.Display_name,
        p.Model,
        p.Kategori,
        p.Harga_jual,
        p.Jumlah,
        d.RAM_Storage,
        a.Tipe,
        s.nama_supplier,
        (SELECT COUNT(*) FROM UNIT_IMEI u WHERE u.ProdukID = p.ProdukID AND u.Status_Unit = 'Gudang') AS imei_gudang,
        (SELECT COUNT(*) FROM UNIT_IMEI u WHERE u.ProdukID = p.ProdukID AND u.Status_Unit IN ('Transit', 'Toko')) AS imei_cabang
    FROM PRODUK p
    LEFT JOIN DEVICE d ON p.ProdukID = d.ProdukID
    LEFT JOIN ATRIBUT a ON p.ProdukID = a.ProdukID
    LEFT JOIN SUPPLIER s ON p.SupplierID = s.SupplierID
    WHERE p.Jumlah > 0
    ORDER BY p.ProdukID ASC
");
$produks = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">Master Data Produk</h3>
    <a href="create.php" class="btn btn-primary">+ Tambah Produk</a>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= htmlspecialchars($_GET['msg']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_GET['err'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?= htmlspecialchars($_GET['err']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Nama Produk</th>
                    <th>Model</th>
                    <th>Kategori</th>
                    <th>Spesifikasi &amp; Pelacakan IMEI</th>
                    <th>Harga Jual</th>
                    <th>Stok Gudang</th>
                    <th>Supplier</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($produks)): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">Belum ada produk dengan stok tersedia di Gudang Pusat.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($produks as $p): ?>
                    <tr>
                        <td><?= $p['produkid'] ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars($p['display_name']) ?></td>
                        <td><?= htmlspecialchars($p['model'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($p['kategori']) ?></td>
                        <td>
                            <?php if ($p['kategori'] === 'Smartphone'): ?>
                                <div class="d-flex flex-wrap gap-1">
                                    <span class="badge bg-primary"><?= htmlspecialchars($p['ram_storage'] ?? '-') ?></span>
                                    <a href="../imei/index.php?q=<?= urlencode($p['display_name']) ?>" class="badge bg-dark text-decoration-none">
                                        <?= (int)$p['imei_gudang'] ?> IMEI Gudang
                                    </a>
                                    <?php if ((int)$p['imei_cabang'] > 0): ?>
                                        <span class="badge bg-success"><?= (int)$p['imei_cabang'] ?> Cabang</span>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <span class="badge bg-light text-dark border"><?= htmlspecialchars($p['tipe'] ?? 'Aksesoris') ?></span>
                            <?php endif; ?>
                        </td>
                        <td>Rp <?= number_format((float)$p['harga_jual'], 0, ',', '.') ?></td>
                        <td><strong><?= (int)$p['jumlah'] ?></strong> unit</td>
                        <td><?= htmlspecialchars($p['nama_supplier'] ?? '-') ?></td>
                        <td class="text-center">
                            <div class="btn-group-vertical btn-group-sm">
                                <a href="edit.php?id=<?= $p['produkid'] ?>" class="btn btn-warning">Edit</a>
                                <a href="delete.php?id=<?= $p['produkid'] ?>" class="btn btn-danger"
                                   onclick="return confirm('Yakin ingin menghapus produk ini?');">Hapus</a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
