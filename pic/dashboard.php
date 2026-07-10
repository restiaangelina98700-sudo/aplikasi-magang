<?php
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../helpers/functions.php';

requirePIC();

// Statistik PIC
$picJabatan = getPICJabatan($pdo);

// Peserta aktif (yang sedang magang dan status disetujui)
$stmtPeserta = $pdo->prepare("SELECT COUNT(*) FROM peserta WHERE status = 'disetujui' AND LOWER(departemen) = LOWER(?)");
$stmtPeserta->execute([$picJabatan]);
$pesertaAktif = $stmtPeserta->fetchColumn();

// Laporan menunggu validasi
$stmtLaporan = $pdo->prepare("SELECT COUNT(*) FROM laporan l JOIN peserta p ON l.id_peserta = p.id WHERE l.status = 'menunggu' AND LOWER(p.departemen) = LOWER(?)");
$stmtLaporan->execute([$picJabatan]);
$laporanMenunggu = $stmtLaporan->fetchColumn();

// Absensi hari ini (jumlah peserta yang sudah absen hari ini)
$today = date('Y-m-d');
$stmtAbsensi = $pdo->prepare("SELECT COUNT(*) FROM absensi a JOIN peserta p ON a.id_peserta = p.id WHERE a.tanggal = ? AND LOWER(p.departemen) = LOWER(?)");
$stmtAbsensi->execute([$today, $picJabatan]);
$absensiHariIni = $stmtAbsensi->fetchColumn();

// Laporan terbaru (menunggu validasi)
$stmtRecentLaporan = $pdo->prepare("
    SELECT l.*, p.nama 
    FROM laporan l 
    JOIN peserta p ON l.id_peserta = p.id 
    WHERE l.status = 'menunggu' AND LOWER(p.departemen) = LOWER(?) 
    ORDER BY l.created_at DESC 
    LIMIT 5
");
$stmtRecentLaporan->execute([$picJabatan]);
$recentLaporan = $stmtRecentLaporan->fetchAll();

// Aktivitas absensi terbaru
$stmtRecentAbsensi = $pdo->prepare("
    SELECT a.*, p.nama 
    FROM absensi a 
    JOIN peserta p ON a.id_peserta = p.id 
    WHERE LOWER(p.departemen) = LOWER(?) 
    ORDER BY a.tanggal DESC, a.created_at DESC 
    LIMIT 5
");
$stmtRecentAbsensi->execute([$picJabatan]);
$recentAbsensi = $stmtRecentAbsensi->fetchAll();

$pageTitle = 'Dashboard PIC';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - MagangKu</title>
    <link rel="stylesheet" href="/magang/assets/css/style.css?v=<?= time() ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            background: var(--primary-light);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        .stat-info h3 {
            margin: 0;
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        .stat-info .number {
            margin: 5px 0 0;
            font-size: 1.8rem;
            color: var(--text-color);
            font-weight: 700;
        }
        .dashboard-content {
            padding: 20px;
        }
    </style>
</head>
<body class="bg-light">
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <?php include 'includes/header.php'; ?>

        <div class="dashboard-content">
            <?php if ($flash = getFlash()): ?>
                <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div>
            <?php endif; ?>

            <div class="welcome-banner">
                <h2>Selamat Datang, <?= htmlspecialchars($_SESSION['user_nama']) ?>!</h2>
                <p>Ini adalah panel kontrol PIC. Pantau absensi peserta dan validasi laporan kemajuan mereka.</p>
            </div>

            <div class="dashboard-stats">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Peserta Aktif</h3>
                        <p class="number"><?= $pesertaAktif ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Laporan Menunggu</h3>
                        <p class="number"><?= $laporanMenunggu ?></p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Absensi Hari Ini</h3>
                        <p class="number"><?= $absensiHariIni ?></p>
                    </div>
                </div>
            </div>

            <div class="dashboard-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <!-- Laporan Menunggu -->
                <div class="card">
                    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                        <h3 style="margin: 0; font-size: 1.1rem;">Laporan Menunggu Validasi</h3>
                        <a href="/magang/pic/laporan.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                    </div>
                    <div class="card-body no-padding">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Peserta</th>
                                    <th>Judul Laporan</th>
                                    <th>Tanggal Upload</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentLaporan)): ?>
                                <tr><td colspan="3" class="text-center text-muted">Tidak ada laporan yang menunggu validasi</td></tr>
                                <?php else: ?>
                                    <?php foreach ($recentLaporan as $l): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($l['nama']) ?></td>
                                        <td><?= htmlspecialchars($l['judul']) ?></td>
                                        <td><?= formatTanggalSingkat(date('Y-m-d', strtotime($l['created_at']))) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Aktivitas Terbaru -->
                <div class="card">
                    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                        <h3 style="margin: 0; font-size: 1.1rem;">Aktivitas Absensi Terbaru</h3>
                        <a href="/magang/pic/absensi.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                    </div>
                    <div class="card-body no-padding">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Peserta</th>
                                    <th>Status</th>
                                    <th>Keterangan / Kegiatan</th>
                                    <th>Waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentAbsensi)): ?>
                                <tr><td colspan="4" class="text-center text-muted">Belum ada aktivitas absensi</td></tr>
                                <?php else: ?>
                                    <?php foreach ($recentAbsensi as $a): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($a['nama']) ?></td>
                                        <td><?= badgeAbsensi($a['status']) ?></td>
                                        <td>
                                            <?php if ($a['status'] === 'hadir'): ?>
                                                <small class="text-muted"><?= htmlspecialchars($a['deskripsi_kegiatan'] ?? '-') ?></small>
                                            <?php else: ?>
                                                <small class="text-muted"><?= htmlspecialchars($a['keterangan'] ?? '-') ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><small class="text-muted"><?= formatTanggalSingkat($a['tanggal']) ?> <?= $a['jam'] ? htmlspecialchars($a['jam']) : '' ?></small></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('active');
            document.querySelector('.sidebar-overlay').classList.toggle('active');
        }
    </script>
</body>
</html>
