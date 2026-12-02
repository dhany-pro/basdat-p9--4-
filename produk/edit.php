<?php
require_once '../config/database.php';
requirePusat();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT p.*, d.RAM_Storage, a.Tipe
    FROM PRODUK p
    LEFT JOIN DEVICE d ON p.ProdukID = d.ProdukID
    LEFT JOIN ATRIBUT a ON p.ProdukID = a.ProdukID
    WHERE p.ProdukID = :id
");
$stmt->execute([':id' => $id]);
$produk = $stmt->fetch();

if (!$produk) {
    header("Location: index.php?msg=" . urlencode("Produk tidak ditemukan."));
    exit;
}

// Pisahkan nilai awal "8GB / 512GB" menjadi RAM dan Storage
$pecahSpec = array_map('trim', explode('/', $produk['ram_storage'] ?? '8GB / 256GB', 2));
$ram     = $pecahSpec[0] ?? '8GB';
$storage = $pecahSpec[1] ?? '256GB';

$suppliers = $pdo->query("SELECT SupplierID, nama_supplier FROM SUPPLIER ORDER BY nama_supplier")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $display_name = trim(preg_replace('/\s+/', ' ', $_POST['display_name'] ?? ''));
    $model        = trim($_POST['model'] ?? '');
    $harga_jual   = (float) ($_POST['harga_jual'] ?? 0);
    $poset_produk = trim($_POST['poset_produk'] ?? '');
    $supplier_id  = (int) ($_POST['supplier_id'] ?? 0);
    $ram          = strtoupper(trim($_POST['ram'] ?? ''));
    $storage      = strtoupper(trim($_POST['storage'] ?? ''));
    $tipe_aks     = trim($_POST['tipe_aksesoris'] ?? '');
    $jumlah       = (int) ($_POST['jumlah'] ?? $produk['jumlah']);
    $ram_storage  = ($ram !== '' && $storage !== '') ? "$ram / $storage" : '';

    if ($display_name === '') {
        $errors[] = 'Nama produk wajib diisi.';
    }

    if ($produk['kategori'] === 'Smartphone') {
        if ($ram === '' || $storage === '') {
            $errors[] = 'Pasangan RAM dan Storage wajib diisi.';
        } elseif ($display_name !== '') {
            $cekVarian = $pdo->prepare("
                SELECT p.Display_name, d.RAM_Storage
                FROM PRODUK p
                JOIN DEVICE d ON p.ProdukID = d.ProdukID
                WHERE p.Kategori = 'Smartphone'
                  AND p.ProdukID <> :id
                  AND LOWER(TRIM(p.Display_name)) = LOWER(TRIM(:name))
                  AND LOWER(REPLACE(TRIM(d.RAM_Storage), ' ', '')) = LOWER(REPLACE(:ram_storage, ' ', ''))
                LIMIT 1
            ");
            $cekVarian->execute([
                ':id'          => $id,
                ':name'        => $display_name,
                ':ram_storage' => $ram_storage,
            ]);
            $bentrok = $cekVarian->fetch();

            if ($bentrok) {
                $errors[] = "Ditolak: Varian \"{$bentrok['display_name']}\" ({$bentrok['ram_storage']}) sudah ada di baris produk lain.";
            }
        }
    } elseif ($display_name !== '') {
        $cekNama = $pdo->prepare("
            SELECT Display_name
            FROM PRODUK
            WHERE Kategori = 'Aksesoris'
              AND LOWER(TRIM(Display_name)) = LOWER(TRIM(:name))
              AND ProdukID <> :id
            LIMIT 1
        ");
        $cekNama->execute([':name' => $display_name, ':id' => $id]);
        $bentrok = $cekNama->fetchColumn();

        if ($bentrok) {
            $errors[] = "Ditolak: Nama aksesoris \"$bentrok\" sudah digunakan oleh produk lain.";
        }
    }

    if ($harga_jual <= 0) $errors[] = 'Harga jual harus lebih dari 0.';
    if ($produk['kategori'] !== 'Smartphone' && $jumlah < 0) $errors[] = 'Jumlah stok tidak boleh negatif.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            if ($produk['kategori'] === 'Smartphone') {
                $cnt = $pdo->prepare("SELECT COUNT(*) FROM UNIT_IMEI WHERE ProdukID = :id AND Status_Unit = 'Gudang'");
                $cnt->execute([':id' => $id]);
                $jumlah = (int) $cnt->fetchColumn();

                $pdo->prepare("
                    INSERT INTO DEVICE (ProdukID, RAM_Storage) VALUES (:id, :ram)
                    ON CONFLICT (ProdukID) DO UPDATE SET RAM_Storage = EXCLUDED.RAM_Storage
                ")->execute([':id' => $id, ':ram' => $ram_storage]);
            } else {
                $pdo->prepare("
                    INSERT INTO ATRIBUT (ProdukID, Tipe) VALUES (:id, :tipe)
                    ON CONFLICT (ProdukID) DO UPDATE SET Tipe = EXCLUDED.Tipe
                ")->execute([':id' => $id, ':tipe' => $tipe_aks !== '' ? $tipe_aks : 'Aksesoris']);
            }

            $upd = $pdo->prepare("
                UPDATE PRODUK
                SET Display_name = :name, Model = :model, Harga_jual = :harga,
                    Poset_Produk = :poset, Jumlah = :jumlah, SupplierID = :supplier
                WHERE ProdukID = :id
            ");
            $upd->execute([
                ':name'     => $display_name,
                ':model'    => $model,
                ':harga'    => $harga_jual,
                ':poset'    => $poset_produk,
                ':jumlah'   => $jumlah,
                ':supplier' => $supplier_id > 0 ? $supplier_id : null,
                ':id'       => $id,
            ]);

            $pdo->commit();
            header("Location: index.php?msg=" . urlencode("Data produk berhasil diperbarui."));
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Gagal mengubah data: " . $e->getMessage();
        }
    }
}

require_once '../includes/header.php';
?>

<h3 class="fw-bold mb-3">Edit Produk #<?= $id ?> (<?= htmlspecialchars($produk['kategori']) ?>)</h3>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label">Nama Produk / Tipe HP <span class="text-danger">*</span></label>
                    <input type="text" name="display_name" class="form-control" value="<?= htmlspecialchars($produk['display_name']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Kode Model</label>
                    <input type="text" name="model" class="form-control" value="<?= htmlspecialchars($produk['model'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Harga Jual (Rp) <span class="text-danger">*</span></label>
                    <input type="number" name="harga_jual" class="form-control" min="1" value="<?= htmlspecialchars((string)$produk['harga_jual']) ?>" required>
                </div>

                <?php if ($produk['kategori'] === 'Smartphone'): ?>
                    <div class="col-md-3">
                        <label class="form-label">Kapasitas RAM <span class="text-danger">*</span></label>
                        <input type="text" name="ram" list="opsiRam" class="form-control" value="<?= htmlspecialchars($ram) ?>" required>
                        <datalist id="opsiRam">
                            <option value="4GB">
                            <option value="6GB">
                            <option value="8GB">
                            <option value="12GB">
                            <option value="16GB">
                        </datalist>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Memori Internal (Storage) <span class="text-danger">*</span></label>
                        <input type="text" name="storage" list="opsiStorage" class="form-control" value="<?= htmlspecialchars($storage) ?>" required>
                        <datalist id="opsiStorage">
                            <option value="64GB">
                            <option value="128GB">
                            <option value="256GB">
                            <option value="512GB">
                            <option value="1TB">
                        </datalist>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Stok Gudang (Otomatis IMEI)</label>
                        <input type="text" class="form-control bg-light" value="<?= $produk['jumlah'] ?> unit" disabled>
                    </div>
                <?php else: ?>
                    <div class="col-md-4">
                        <label class="form-label">Tipe Aksesoris</label>
                        <input type="text" name="tipe_aksesoris" class="form-control" value="<?= htmlspecialchars($produk['tipe'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Stok Gudang <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah" class="form-control" min="0" value="<?= htmlspecialchars((string)$produk['jumlah']) ?>" required>
                    </div>
                <?php endif; ?>

                <div class="col-md-3">
                    <label class="form-label">Supplier</label>
                    <select name="supplier_id" class="form-select">
                        <option value="">-- Pilih Supplier --</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= $s['supplierid'] ?>" <?= (int)$produk['supplierid'] === (int)$s['supplierid'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s['nama_supplier']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Deskripsi / Posisi Produk</label>
                    <textarea name="poset_produk" class="form-control" rows="2"><?= htmlspecialchars($produk['poset_produk'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="index.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
