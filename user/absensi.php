<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';
requirePeserta();
requireApprovedPeserta($pdo);

$pageTitle = 'Absensi';
$userId = $_SESSION['user_id'];

// Ambil data peserta untuk pre-fill
$stmtUser = $pdo->prepare("SELECT * FROM peserta WHERE id = ?");
$stmtUser->execute([$userId]);
$userData = $stmtUser->fetch();

// Ambil daftar departemen unik
$stmtDeps = $pdo->query("
    SELECT DISTINCT dept FROM (
        SELECT jabatan as dept FROM pic WHERE jabatan IS NOT NULL AND jabatan != ''
        UNION
        SELECT departemen as dept FROM peserta WHERE departemen IS NOT NULL AND departemen != ''
    ) as combined_dept
    ORDER BY dept ASC
");
$allDepartemen = $stmtDeps->fetchAll(PDO::FETCH_COLUMN);


// Proses absensi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'absen_masuk') {
        $tanggal = date('Y-m-d');
        $jam = date('H:i:s');
        $nama = $_POST['nama'];
        $instansi = $_POST['instansi'];
        $departemen = $_POST['departemen'];
        $status = 'hadir';

        $currentHour = (int)date('H');
        
        if ($currentHour < 8) {
            setFlash('danger', "Absen masuk hanya dapat dilakukan mulai pukul 08:00.");
        } else {
            // Cek apakah sudah absen masuk hari ini
            $cek = $pdo->prepare("SELECT id FROM absensi WHERE id_peserta=? AND tanggal=? AND tipe='masuk'");
            $cek->execute([$userId, $tanggal]);

            if ($cek->fetch()) {
                setFlash('warning', "Anda sudah melakukan absen masuk hari ini!");
            } else {
                $stmt = $pdo->prepare("INSERT INTO absensi (id_peserta, tanggal, jam, tipe, nama, instansi, departemen, status) VALUES (?, ?, ?, 'masuk', ?, ?, ?, ?)");
                $stmt->execute([$userId, $tanggal, $jam, $nama, $instansi, $departemen, $status]);
                logAktivitas($pdo, $userId, 'peserta', "Melakukan absen masuk");
                setFlash('success', "Absen masuk berhasil dicatat!");
            }
        }
        redirect('/magang/user/absensi.php');
    }

    if ($action === 'absen_pulang') {
        $tanggal = date('Y-m-d');
        $jam = date('H:i:s');
        // Untuk absen pulang, kita juga ambil data profil
        $nama = $_POST['nama'] ?? $userData['nama'];
        $instansi = $_POST['instansi'] ?? $userData['instansi'];
        $departemen = $_POST['departemen'] ?? $userData['departemen'];
        $status = 'hadir';
        $deskripsi_kegiatan = $_POST['deskripsi_kegiatan'] ?? '';

        $currentHour = (int)date('H');

        if ($currentHour < 16) {
            setFlash('danger', "Absen pulang hanya dapat dilakukan mulai pukul 16:00.");
        } else {
            // Cek apakah sudah absen masuk hari ini
            $cekMasuk = $pdo->prepare("SELECT id FROM absensi WHERE id_peserta=? AND tanggal=? AND tipe='masuk'");
            $cekMasuk->execute([$userId, $tanggal]);
            
            // Cek apakah sudah absen pulang hari ini
            $cekPulang = $pdo->prepare("SELECT id FROM absensi WHERE id_peserta=? AND tanggal=? AND tipe='pulang'");
            $cekPulang->execute([$userId, $tanggal]);

            if (!$cekMasuk->fetch()) {
                setFlash('danger', "Anda belum melakukan absen masuk hari ini!");
            } elseif ($cekPulang->fetch()) {
                setFlash('warning', "Anda sudah melakukan absen pulang hari ini!");
            } else {
                $stmt = $pdo->prepare("INSERT INTO absensi (id_peserta, tanggal, jam, tipe, nama, instansi, departemen, status, deskripsi_kegiatan) VALUES (?, ?, ?, 'pulang', ?, ?, ?, ?, ?)");
                $stmt->execute([$userId, $tanggal, $jam, $nama, $instansi, $departemen, $status, $deskripsi_kegiatan]);
                logAktivitas($pdo, $userId, 'peserta', "Melakukan absen pulang");
                setFlash('success', "Absen pulang dan kegiatan hari ini berhasil dicatat!");
            }
        }
        redirect('/magang/user/absensi.php');
    }
}

// Cek status hari ini
$cekMasuk = $pdo->prepare("SELECT * FROM absensi WHERE id_peserta=? AND tanggal=CURDATE() AND tipe='masuk'");
$cekMasuk->execute([$userId]);
$absenMasuk = $cekMasuk->fetch();

$cekPulang = $pdo->prepare("SELECT * FROM absensi WHERE id_peserta=? AND tanggal=CURDATE() AND tipe='pulang'");
$cekPulang->execute([$userId]);
$absenPulang = $cekPulang->fetch();

// Riwayat absensi — dikelompokkan per tanggal
$stmtRiwayat = $pdo->prepare("SELECT * FROM absensi WHERE id_peserta=? ORDER BY tanggal DESC, jam ASC");
$stmtRiwayat->execute([$userId]);
$logbookRows = [];
foreach ($stmtRiwayat->fetchAll() as $r) {
    $tgl = $r['tanggal'];
    if (!isset($logbookRows[$tgl])) {
        $logbookRows[$tgl] = ['masuk' => null, 'pulang' => null];
    }
    if ($r['tipe'] === 'masuk')  $logbookRows[$tgl]['masuk']  = $r;
    if ($r['tipe'] === 'pulang') $logbookRows[$tgl]['pulang'] = $r;
}

// Statistik
$stmtStats = $pdo->prepare("SELECT status, COUNT(*) as total FROM absensi WHERE id_peserta=? AND tipe='masuk' GROUP BY status");
$stmtStats->execute([$userId]);
$stats = [];
foreach ($stmtStats->fetchAll() as $s) {
    $stats[$s['status']] = $s['total'];
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi - MagangKu</title>
    <link rel="stylesheet" href="/magang/assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <div class="app-layout">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <div class="main-content">
            <?php include __DIR__ . '/includes/header.php'; ?>

            <div class="page-content">
                <?php if ($flash): ?>
                    <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div>
                <?php endif; ?>

                <!-- Stats -->
                <div class="stats-grid animate-children">
                    <div class="stat-card card-success">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Hadir</div>
                                <div class="stat-value"><?= $stats['hadir'] ?? 0 ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card card-warning">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Sakit</div>
                                <div class="stat-value"><?= $stats['sakit'] ?? 0 ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card card-info">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Izin</div>
                                <div class="stat-value"><?= $stats['izin'] ?? 0 ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card card-danger">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Tanpa Keterangan</div>
                                <div class="stat-value"><?= $stats['tanpa_keterangan'] ?? 0 ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Absensi Hari Ini -->
                <div class="card mb-3">
                    <div class="card-header">
                        <h3><img src="/magang/assets/images/kegiatan.png" alt="" style="width: 24px; height: 24px; vertical-align: middle; margin-right: 8px;"> Absensi Hari Ini - <?= formatTanggal(date('Y-m-d')) ?></h3>
                    </div>
                    <div class="card-body">
                        <?php if ($absenMasuk && $absenPulang): ?>
                            <div class="alert alert-success">
                                <img src="/magang/assets/images/centang.png" alt="Centang" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Anda sudah melakukan absen masuk (<?= $absenMasuk['jam'] ?>) dan absen pulang (<?= $absenPulang['jam'] ?>) hari ini.
                            </div>
                        <?php elseif ($absenMasuk): ?>
                            <div class="alert alert-info mb-3">
                                <img src="/magang/assets/images/timer.png" alt="" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Anda sudah absen masuk pada jam: <strong><?= $absenMasuk['jam'] ?></strong>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="absen_pulang">
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label>Nama Lengkap</label>
                                        <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($absenMasuk['nama'] ?? $userData['nama'] ?? '') ?>" required>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Asal Instansi</label>
                                        <input type="text" name="instansi" class="form-control" value="<?= htmlspecialchars($absenMasuk['instansi'] ?? $userData['instansi'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <select name="departemen" class="form-control" required>
                                            <option value="">-- Pilih Departemen --</option>
                                            <?php foreach ($allDepartemen as $dept): ?>
                                                <option value="<?= htmlspecialchars($dept) ?>" <?= (($absenMasuk['departemen'] ?? $userData['departemen'] ?? '') == $dept) ? 'selected' : '' ?>><?= htmlspecialchars($dept) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Kegiatan Hari Ini</label>
                                    <textarea name="deskripsi_kegiatan" class="form-control" rows="3" placeholder="Jelaskan secara singkat kegiatan yang Anda lakukan hari ini..." required></textarea>
                                </div>
                                <?php if ((int)date('H') < 16): ?>
                                    <div class="alert alert-warning text-center">
                                        Absen pulang baru bisa dilakukan setelah pukul 16:00.
                                    </div>
                                    <button type="submit" class="btn btn-secondary btn-lg w-100" disabled>Absen Pulang Sekarang</button>
                                <?php else: ?>
                                    <button type="submit" class="btn btn-warning btn-lg w-100">Absen Pulang Sekarang</button>
                                <?php endif; ?>
                            </form>

                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="action" value="absen_masuk">
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label>Nama Lengkap</label>
                                        <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($userData['nama'] ?? '') ?>" required>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Asal Instansi</label>
                                        <input type="text" name="instansi" class="form-control" value="<?= htmlspecialchars($userData['instansi'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <select name="departemen" class="form-control" required>
                                            <option value="">-- Pilih Departemen --</option>
                                            <?php foreach ($allDepartemen as $dept): ?>
                                                <option value="<?= htmlspecialchars($dept) ?>" <?= (($userData['departemen'] ?? '') == $dept) ? 'selected' : '' ?>><?= htmlspecialchars($dept) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <?php if ((int)date('H') < 8): ?>
                                    <div class="alert alert-warning text-center">
                                        Absen masuk baru bisa dilakukan setelah pukul 08:00.
                                    </div>
                                    <button type="submit" class="btn btn-secondary btn-lg w-100" disabled>Absen Masuk Sekarang</button>
                                <?php else: ?>
                                    <button type="submit" class="btn btn-primary btn-lg w-100">Absen Masuk Sekarang</button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>


                <div class="mb-3 text-right">
                    <a href="export-logbook.php" class="btn btn-success" target="_blank">
                        <img src="/magang/assets/images/export.png" alt="Export" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Export Logbook Magang
                    </a>
                </div>

                <!-- Riwayat Logbook Harian -->
                <div class="card">
                    <div class="card-header">
                        <h3><img src="/magang/assets/images/kegiatan.png" alt="" style="width:20px;height:20px;vertical-align:middle;margin-right:6px;"> Riwayat Absensi &amp; Kegiatan Harian</h3>
                    </div>
                    <div class="card-body no-padding">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Hari / Tanggal</th>
                                        <th>Jam Masuk</th>
                                        <th>Jam Pulang</th>
                                        <th>Kegiatan Harian</th>
                                        <th>Tanda Tangan Pembimbing</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($logbookRows)): ?>
                                    <tr><td colspan="6" class="text-center" style="padding:20px;">Belum ada data absensi</td></tr>
                                    <?php else: $no = 1; foreach ($logbookRows as $tgl => $row): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= formatTanggal($tgl) ?></td>
                                        <td><?= $row['masuk'] ? $row['masuk']['jam'] : '<span class="text-muted">-</span>' ?></td>
                                        <td><?= $row['pulang'] ? $row['pulang']['jam'] : '<span class="text-muted">-</span>' ?></td>
                                        <td style="max-width:280px;">
                                            <?php $kegiatan = $row['pulang']['deskripsi_kegiatan'] ?? ''; ?>
                                            <?php if ($kegiatan): ?>
                                                <div style="font-size:0.85rem;line-height:1.5;"><?= nl2br(htmlspecialchars($kegiatan)) ?></div>
                                            <?php else: ?>
                                                <span class="text-muted" style="font-size:0.82rem;">Belum diisi</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="min-width:120px;"></td>
                                    </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>


            </div>
        </div>
    </div>

    <script src="/magang/assets/js/script.js"></script>
</body>
</html>
