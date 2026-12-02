<?php
require_once '../config/database.php';
require_once '../includes/header.php';

$errors           = [];
$tid              = (int) ($_SESSION['toko_id'] ?? $_SESSION['user']['assigned_tokoid'] ?? 0);
$namaToko         = $_SESSION['nama_toko'] ?? $_SESSION['user']['assigned_toko'] ?? 'Cabang';
$rawInputImei     = '';
$selectedProdukId = 0;

// 1. Registrasi banyak unit fisik ber-IMEI sekaligus ke Gudang Pusat (Khusus Pusat)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_imei'])) {
    requirePusat();
    $selectedProdukId = (int) ($_POST['produk_id'] ?? 0);
    $rawInputImei     = trim($_POST['daftar_imei'] ?? '');

    if ($selectedProdukId <= 0) {
        $errors[] = 'Model smartphone wajib dipilih.';
    }

    // Pisahkan input berdasarkan baris baru, koma, titik koma, atau spasi
    $listImei = preg_split('/[\r\n,\s;]+/', $rawInputImei, -1, PREG_SPLIT_NO_EMPTY);

    if (empty($listImei)) {
        $errors[] = 'Masukkan minimal satu nomor IMEI (15 digit angka).';
    } else {
        $formatSalah = [];
        foreach ($listImei as $item) {
            if (!preg_match('/^\d{15}$/', $item)) {
                $formatSalah[] = $item;
            }
        }
        if (!empty($formatSalah)) {
            $errors[] = 'Format tidak valid (wajib tepat 15 digit angka): ' . implode(', ', $formatSalah);
        }

        // Cek duplikasi di dalam daftar yang baru diketik/ditempel
        $hitungDuplikat = array_count_values($listImei);
        $duplikatInput  = [];
        foreach ($hitungDuplikat as $imeiVal => $jml) {
            if ($jml > 1) {
                $duplikatInput[] = "$imeiVal ({$jml}x)";
            }
        }
        if (!empty($duplikatInput)) {
            $errors[] = 'Terdapat nomor IMEI ganda di dalam input Anda: ' . implode(', ', $duplikatInput);
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $cekProd = $pdo->prepare("SELECT Display_name FROM PRODUK WHERE ProdukID = :pid AND Kategori = 'Smartphone'");
            $cekProd->execute([':pid' => $selectedProdukId]);
            $namaProduk = $cekProd->fetchColumn();

            if (!$namaProduk) {
                throw new Exception('Model smartphone tidak ditemukan.');
            }

            // Cek apakah ada IMEI yang sudah terdaftar di database sebelum insert
            $placeholders = implode(',', array_fill(0, count($listImei), '?'));
            $cekDb        = $pdo->prepare("SELECT IMEI FROM UNIT_IMEI WHERE IMEI IN ($placeholders)");
            $cekDb->execute($listImei);
            $sudahAda = $cekDb->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($sudahAda)) {
                throw new Exception('Registrasi dibatalkan karena nomor IMEI berikut sudah terdaftar di sistem: ' . implode(', ', $sudahAda));
            }

            // Simpan seluruh unit baru ke UNIT_IMEI
            $ins = $pdo->prepare("INSERT INTO UNIT_IMEI (IMEI, ProdukID, Status_Unit) VALUES (:imei, :pid, 'Gudang')");
            foreach ($listImei as $imeiBaru) {
                $ins->execute([':imei' => $imeiBaru, ':pid' => $selectedProdukId]);
            }

            // Sinkronkan jumlah stok gudang pada tabel PRODUK
            $updStok = $pdo->prepare("
                UPDATE PRODUK
                SET Jumlah = (SELECT COUNT(*) FROM UNIT_IMEI WHERE ProdukID = :pid1 AND Status_Unit = 'Gudang')
                WHERE ProdukID = :pid2
            ");
            $updStok->execute([':pid1' => $selectedProdukId, ':pid2' => $selectedProdukId]);

            $pdo->commit();
            $totalBaru = count($listImei);
            header("Location: index.php?msg=" . urlencode("Berhasil mendaftarkan $totalBaru unit $namaProduk ke Gudang Pusat."));
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

// 2. Tandai unit sebagai Hilang (Pusat bisa semua unit; Manager hanya unit berstatus 'Toko' di cabangnya)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['laporkan_hilang'])) {
    $imeiTarget = trim($_POST['imei'] ?? '');
    if ($imeiTarget !== '') {
        try {
            $pdo->beginTransaction();

            $cek = $pdo->prepare("SELECT ProdukID, Status_Unit, TokoID FROM UNIT_IMEI WHERE IMEI = :imei FOR UPDATE");
            $cek->execute([':imei' => $imeiTarget]);
            $unitRow = $cek->fetch();

            if (!$unitRow) {
                throw new Exception('Unit IMEI tidak ditemukan.');
            }
            if (isManager() && ((int) $unitRow['tokoid'] !== $tid || $unitRow['status_unit'] !== 'Toko')) {
                throw new Exception('Akses ditolak: Anda hanya dapat melaporkan unit yang berstatus aktif di cabang Anda.');
            }

            if ($unitRow['status_unit'] !== 'Hilang') {
                $pdo->prepare("UPDATE UNIT_IMEI SET Status_Unit = 'Hilang' WHERE IMEI = :imei")->execute([':imei' => $imeiTarget]);

                if ($unitRow['status_unit'] === 'Gudang') {
                    $pdo->prepare("UPDATE PRODUK SET Jumlah = GREATEST(Jumlah - 1, 0) WHERE ProdukID = :pid")
                        ->execute([':pid' => $unitRow['produkid']]);
                } elseif ($unitRow['status_unit'] === 'Toko' && !empty($unitRow['tokoid'])) {
                    $pdo->prepare("UPDATE STOK_TOKO SET Jumlah_stok = GREATEST(Jumlah_stok - 1, 0), Tgl_update_terakhir = CURRENT_DATE WHERE ProdukID = :pid AND TokoID = :tid")
                        ->execute([':pid' => $unitRow['produkid'], ':tid' => $unitRow['tokoid']]);
                }
            }

            $pdo->commit();
            header("Location: index.php?msg=" . urlencode("Unit IMEI $imeiTarget ditandai HILANG untuk investigasi."));
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

$smartphoneList = isPusat()
    ? $pdo->query("
        SELECT p.ProdukID, p.Display_name, p.Model, d.RAM_Storage
        FROM PRODUK p
        LEFT JOIN DEVICE d ON p.ProdukID = d.ProdukID
        WHERE p.Kategori = 'Smartphone'
        ORDER BY p.Display_name, d.RAM_Storage
    ")->fetchAll()
    : [];

$q      = trim($_GET['q'] ?? '');
$where  = ["1=1"];
$params = [];

if (isManager()) {
    $where[]        = "u.TokoID = :tid";
    $params[':tid'] = $tid;
}
if ($q !== '') {
    $where[]       = "(u.IMEI ILIKE :q1 OR p.Display_name ILIKE :q2)";
    $params[':q1'] = "%$q%";
    $params[':q2'] = "%$q%";
}

$sql = "
    SELECT 
        u.IMEI,
        u.Status_Unit,
        u.TokoID,
        p.Display_name,
        p.Model,
        t.Nama_toko,
        sj.SuratJalanID,
        sj.Tanggal_kirim,
        k.Nama_karyawan AS penanggung_jawab
    FROM UNIT_IMEI u
    JOIN PRODUK p ON u.ProdukID = p.ProdukID
    LEFT JOIN TOKO t ON u.TokoID = t.TokoID
    LEFT JOIN SURAT_JALAN sj ON u.SuratJalanID = sj.SuratJalanID
    LEFT JOIN KARYAWAN k ON sj.KaryawanID = k.KaryawanID
    WHERE " . implode(' AND ', $where) . "
    ORDER BY u.Status_Unit, p.Display_name, u.IMEI
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$units = $stmt->fetchAll();

function badgeUnit($st) {
    return match ($st) {
        'Gudang'  => 'bg-primary',
        'Transit' => 'bg-warning text-dark',
        'Toko'    => 'bg-success',
        'Terjual' => 'bg-secondary',
        'Hilang'  => 'bg-danger',
        default   => 'bg-dark'
    };
}
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="fw-bold mb-0">
        <?= isPusat() ? 'Pelacakan Fisik Unit Ber-IMEI (15-Digit)' : 'Unit Ber-IMEI — ' . htmlspecialchars($namaToko) ?>
    </h3>
    <form method="GET" class="d-flex" style="max-width: 350px;">
        <input type="text" name="q" class="form-control me-2" placeholder="Cari IMEI / Nama HP..." value="<?= htmlspecialchars($q) ?>">
        <button type="submit" class="btn btn-primary">Cari</button>
        <?php if ($q !== ''): ?>
            <a href="index.php" class="btn btn-outline-secondary ms-1">Reset</a>
        <?php endif; ?>
    </form>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= htmlspecialchars($_GET['msg']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isPusat()): ?>
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <h6 class="fw-bold mb-3">Registrasi Unit Fisik Ber-IMEI Baru ke Gudang Pusat (Bisa Banyak Sekaligus)</h6>
        <form method="POST" class="row g-3 align-items-start">
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Model Smartphone</label>
                <select name="produk_id" class="form-select" required>
                    <option value="">-- Pilih Model HP --</option>
                    <?php foreach ($smartphoneList as $sp): ?>
                        <option value="<?= $sp['produkid'] ?>" <?= $selectedProdukId === (int)$sp['produkid'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($sp['display_name']) ?><?= !empty($sp['ram_storage']) ? ' — ' . htmlspecialchars($sp['ram_storage']) : '' ?> (<?= htmlspecialchars($sp['model']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Stok gudang otomatis bertambah sesuai jumlah baris IMEI yang didaftarkan.</div>
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold mb-1">Daftar Nomor IMEI (15 Digit per Unit)</label>
                <textarea name="daftar_imei" rows="4" class="form-control font-monospace" placeholder="Tempel satu atau banyak IMEI (pisahkan dengan Enter atau koma):&#10;357891042183948&#10;358420193746250" required><?= htmlspecialchars($rawInputImei) ?></textarea>
            </div>
            <div class="col-md-3 pt-md-4">
                <button type="submit" name="tambah_imei" class="btn btn-success w-100">+ Daftarkan Semua Unit</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Nomor IMEI</th>
                    <th>Produk</th>
                    <th>Status Lokasi</th>
                    <th>Posisi Cabang</th>
                    <th>Ref. Surat Jalan</th>
                    <th>Penanggung Jawab Terakhir</th>
                    <th class="text-center">Audit</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($units)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada unit ber-IMEI yang ditemukan.</td></tr>
                <?php else: ?>
                    <?php foreach ($units as $u): ?>
                    <?php
                        $bolehLaporHilang = isPusat()
                            ? !in_array($u['status_unit'], ['Hilang', 'Terjual'], true)
                            : ($u['status_unit'] === 'Toko' && (int) $u['tokoid'] === $tid);
                    ?>
                    <tr>
                        <td class="font-monospace fw-bold"><?= htmlspecialchars($u['imei']) ?></td>
                        <td><?= htmlspecialchars($u['display_name']) ?> <small class="text-muted">(<?= htmlspecialchars($u['model']) ?>)</small></td>
                        <td><span class="badge <?= badgeUnit($u['status_unit']) ?>"><?= htmlspecialchars($u['status_unit']) ?></span></td>
                        <td><?= $u['nama_toko'] ? htmlspecialchars($u['nama_toko']) : '<span class="text-muted">Gudang Pusat</span>' ?></td>
                        <td><?= $u['suratjalanid'] ? 'SJ-' . str_pad($u['suratjalanid'], 3, '0', STR_PAD_LEFT) . ' (' . $u['tanggal_kirim'] . ')' : '-' ?></td>
                        <td><?= $u['penanggung_jawab'] ? htmlspecialchars($u['penanggung_jawab']) : '-' ?></td>
                        <td class="text-center">
                            <?php if ($bolehLaporHilang): ?>
                                <form method="POST" onsubmit="return confirm('Tandai IMEI <?= htmlspecialchars($u['imei']) ?> sebagai HILANG?');">
                                    <input type="hidden" name="imei" value="<?= htmlspecialchars($u['imei']) ?>">
                                    <button type="submit" name="laporkan_hilang" class="btn btn-sm btn-outline-danger">Lapor Hilang</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted small">-</span>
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
