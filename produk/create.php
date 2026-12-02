<?php
require_once '../config/database.php';
requirePusat();

$suppliers = $pdo->query("SELECT SupplierID, nama_supplier FROM SUPPLIER ORDER BY nama_supplier")->fetchAll();
$errors = [];

$display_name = '';
$model        = '';
$kategori     = 'Smartphone';
$harga_jual   = '';
$supplier_id  = 0;
$ram          = '8GB';
$storage      = '256GB';
$tipe_aks     = '';
$jumlah_aks   = 0;
$raw_imei     = '';
$poset_produk = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $display_name = trim(preg_replace('/\s+/', ' ', $_POST['display_name'] ?? ''));
    $model        = trim($_POST['model'] ?? '');
    $kategori     = $_POST['kategori'] ?? 'Smartphone';
    $harga_jual   = (float) ($_POST['harga_jual'] ?? 0);
    $supplier_id  = (int) ($_POST['supplier_id'] ?? 0);
    $ram          = strtoupper(trim($_POST['ram'] ?? ''));
    $storage      = strtoupper(trim($_POST['storage'] ?? ''));
    $tipe_aks     = trim($_POST['tipe_aksesoris'] ?? '');
    $jumlah_aks   = (int) ($_POST['jumlah'] ?? 0);
    $raw_imei     = trim($_POST['daftar_imei'] ?? '');
    $poset_produk = trim($_POST['poset_produk'] ?? '');

    $ram_storage = ($ram !== '' && $storage !== '') ? "$ram / $storage" : '';

    if ($display_name === '') {
        $errors[] = 'Nama produk wajib diisi.';
    }

    if ($kategori === 'Smartphone') {
        if ($ram === '' || $storage === '') {
            $errors[] = 'Pasangan spesifikasi RAM dan Storage wajib diisi untuk Smartphone.';
        } elseif ($display_name !== '') {
            // Cek apakah kombinasi Nama Produk + Pasangan RAM/Storage sudah ada
            $cekVarian = $pdo->prepare("
                SELECT p.Display_name, d.RAM_Storage
                FROM PRODUK p
                JOIN DEVICE d ON p.ProdukID = d.ProdukID
                WHERE p.Kategori = 'Smartphone'
                  AND LOWER(TRIM(p.Display_name)) = LOWER(TRIM(:name))
                  AND LOWER(REPLACE(TRIM(d.RAM_Storage), ' ', '')) = LOWER(REPLACE(:ram_storage, ' ', ''))
                LIMIT 1
            ");
            $cekVarian->execute([
                ':name'        => $display_name,
                ':ram_storage' => $ram_storage,
            ]);
            $varianAda = $cekVarian->fetch();

            if ($varianAda) {
                $errors[] = "Ditolak: Produk \"{$varianAda['display_name']}\" varian {$varianAda['ram_storage']} sudah terdaftar. Silakan tambah unit baru melalui menu Pelacakan Unit IMEI.";
            }
        }
    } elseif ($display_name !== '') {
        // Untuk Aksesoris, nama produk harus unik
        $cekAks = $pdo->prepare("
            SELECT Display_name
            FROM PRODUK
            WHERE Kategori = 'Aksesoris'
              AND LOWER(TRIM(Display_name)) = LOWER(TRIM(:name))
            LIMIT 1
        ");
        $cekAks->execute([':name' => $display_name]);
        $aksAda = $cekAks->fetchColumn();

        if ($aksAda) {
            $errors[] = "Ditolak: Aksesoris \"$aksAda\" sudah terdaftar. Silakan perbarui stok lewat tombol Edit.";
        }
    }

    if ($harga_jual <= 0) {
        $errors[] = 'Harga jual harus lebih dari 0.';
    }

    $listImei = [];
    if ($kategori === 'Smartphone') {
        $listImei = preg_split('/[\r\n,\s;]+/', $raw_imei, -1, PREG_SPLIT_NO_EMPTY);
        if (empty($listImei)) {
            $errors[] = 'Minimal 1 nomor IMEI (15 digit) wajib diisi untuk kategori Smartphone.';
        } else {
            foreach ($listImei as $imei) {
                if (!preg_match('/^\d{15}$/', $imei)) {
                    $errors[] = "Format IMEI tidak valid ($imei) — wajib tepat 15 digit angka.";
                }
            }
            if (count($listImei) !== count(array_unique($listImei))) {
                $errors[] = 'Terdapat nomor IMEI ganda di dalam daftar input Anda.';
            }
        }
    } else {
        if ($jumlah_aks < 0) {
            $errors[] = 'Jumlah stok aksesoris tidak boleh negatif.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            if ($kategori === 'Smartphone' && !empty($listImei)) {
                $placeholders = implode(',', array_fill(0, count($listImei), '?'));
                $cekImei = $pdo->prepare("SELECT IMEI FROM UNIT_IMEI WHERE IMEI IN ($placeholders)");
                $cekImei->execute($listImei);
                $imeiBentrok = $cekImei->fetchAll(PDO::FETCH_COLUMN);

                if (!empty($imeiBentrok)) {
                    throw new Exception('Nomor IMEI berikut sudah terdaftar di sistem: ' . implode(', ', $imeiBentrok));
                }
            }

            $stokAwal = ($kategori === 'Smartphone') ? count($listImei) : $jumlah_aks;

            $insProd = $pdo->prepare("
                INSERT INTO PRODUK (Display_name, Model, Kategori, Harga_jual, Poset_Produk, Jumlah, SupplierID)
                VALUES (:name, :model, :kat, :harga, :poset, :jumlah, :supplier)
                RETURNING ProdukID
            ");
            $insProd->execute([
                ':name'     => $display_name,
                ':model'    => $model,
                ':kat'      => $kategori,
                ':harga'    => $harga_jual,
                ':poset'    => $poset_produk,
                ':jumlah'   => $stokAwal,
                ':supplier' => $supplier_id > 0 ? $supplier_id : null,
            ]);
            $newProdukId = (int) $insProd->fetchColumn();

            if ($kategori === 'Smartphone') {
                $pdo->prepare("
                    INSERT INTO DEVICE (ProdukID, Jenis_Garansi, RAM_Storage)
                    VALUES (:pid, 'Resmi 1 Tahun', :ram)
                ")->execute([
                    ':pid' => $newProdukId,
                    ':ram' => $ram_storage,
                ]);

                $insImei = $pdo->prepare("
                    INSERT INTO UNIT_IMEI (IMEI, ProdukID, Status_Unit)
                    VALUES (:imei, :pid, 'Gudang')
                ");
                foreach ($listImei as $imei) {
                    $insImei->execute([':imei' => $imei, ':pid' => $newProdukId]);
                }
            } else {
                $pdo->prepare("
                    INSERT INTO ATRIBUT (ProdukID, Tipe)
                    VALUES (:pid, :tipe)
                ")->execute([
                    ':pid'  => $newProdukId,
                    ':tipe' => $tipe_aks !== '' ? $tipe_aks : 'Aksesoris',
                ]);
            }

            $pdo->commit();
            $labelVarian = ($kategori === 'Smartphone') ? " ($ram_storage)" : '';
            header("Location: index.php?msg=" . urlencode("Produk \"$display_name$labelVarian\" berhasil ditambahkan ($stokAwal unit)."));
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '23505') {
                $errors[] = "Ditolak: Data produk atau nomor IMEI sudah terdaftar di database.";
            } else {
                $errors[] = "Gagal menyimpan produk: " . $e->getMessage();
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

require_once '../includes/header.php';
?>

<h3 class="fw-bold mb-3">Tambah Produk Baru</h3>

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
                    <input type="text" name="display_name" class="form-control" placeholder="Contoh: iPhone 16" value="<?= htmlspecialchars($display_name) ?>" required>
                    <div class="form-text">Nama HP sama diperbolehkan jika pasangan RAM &amp; Storage berbeda.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Kode Model</label>
                    <input type="text" name="model" class="form-control" placeholder="Contoh: A3287" value="<?= htmlspecialchars($model) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kategori <span class="text-danger">*</span></label>
                    <select name="kategori" id="kategoriSelect" class="form-select" onchange="toggleKategori()">
                        <option value="Smartphone" <?= $kategori === 'Smartphone' ? 'selected' : '' ?>>Smartphone (Ber-IMEI)</option>
                        <option value="Aksesoris" <?= $kategori === 'Aksesoris' ? 'selected' : '' ?>>Aksesoris</option>
                    </select>
                </div>

                <!-- Pasangan RAM & Storage khusus Smartphone -->
                <div class="col-md-3 field-smartphone">
                    <label class="form-label">Kapasitas RAM <span class="text-danger">*</span></label>
                    <input type="text" name="ram" list="opsiRam" class="form-control" placeholder="Contoh: 8GB" value="<?= htmlspecialchars($ram) ?>">
                    <datalist id="opsiRam">
                        <option value="4GB">
                        <option value="6GB">
                        <option value="8GB">
                        <option value="12GB">
                        <option value="16GB">
                    </datalist>
                </div>
                <div class="col-md-3 field-smartphone">
                    <label class="form-label">Memori Internal (Storage) <span class="text-danger">*</span></label>
                    <input type="text" name="storage" list="opsiStorage" class="form-control" placeholder="Contoh: 128GB" value="<?= htmlspecialchars($storage) ?>">
                    <datalist id="opsiStorage">
                        <option value="64GB">
                        <option value="128GB">
                        <option value="256GB">
                        <option value="512GB">
                        <option value="1TB">
                    </datalist>
                </div>

                <!-- Field khusus Aksesoris -->
                <div class="col-md-3 field-aksesoris" style="display:none;">
                    <label class="form-label">Tipe Aksesoris</label>
                    <input type="text" name="tipe_aksesoris" class="form-control" placeholder="Contoh: Charger / Kabel Data" value="<?= htmlspecialchars($tipe_aks) ?>">
                </div>
                <div class="col-md-3 field-aksesoris" style="display:none;">
                    <label class="form-label">Stok Awal Gudang <span class="text-danger">*</span></label>
                    <input type="number" name="jumlah" class="form-control" min="0" value="<?= htmlspecialchars((string)$jumlah_aks) ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Harga Jual (Rp) <span class="text-danger">*</span></label>
                    <input type="number" name="harga_jual" class="form-control" min="1" value="<?= htmlspecialchars((string)$harga_jual) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Supplier</label>
                    <select name="supplier_id" class="form-select">
                        <option value="">-- Pilih Supplier --</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= $s['supplierid'] ?>" <?= $supplier_id === (int)$s['supplierid'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s['nama_supplier']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 field-smartphone">
                    <label class="form-label">Daftar 15-Digit IMEI Unit Fisik <span class="text-danger">*</span></label>
                    <textarea name="daftar_imei" rows="4" class="form-control font-monospace" placeholder="Masukkan 1 nomor IMEI per baris (otomatis menghitung stok gudang)"><?= htmlspecialchars($raw_imei) ?></textarea>
                </div>

                <div class="col-12">
                    <label class="form-label">Deskripsi / Posisi Produk</label>
                    <textarea name="poset_produk" class="form-control" rows="2"><?= htmlspecialchars($poset_produk) ?></textarea>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Simpan Produk</button>
                <a href="index.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<script>
function toggleKategori() {
    const isHp = document.getElementById('kategoriSelect').value === 'Smartphone';
    document.querySelectorAll('.field-smartphone').forEach(el => el.style.display = isHp ? '' : 'none');
    document.querySelectorAll('.field-aksesoris').forEach(el => el.style.display = isHp ? 'none' : '');
}
toggleKategori();
</script>

<?php require_once '../includes/footer.php'; ?>
