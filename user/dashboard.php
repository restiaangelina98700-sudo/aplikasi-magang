<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';
requirePeserta();

$pageTitle = 'Dashboard';
$userId = $_SESSION['user_id'];

// Data peserta
$stmt = $pdo->prepare("SELECT * FROM peserta WHERE id=?");
$stmt->execute([$userId]);
$peserta = $stmt->fetch();

// Statistik pribadi
$totalAbsensi = $pdo->prepare("SELECT COUNT(*) FROM absensi WHERE id_peserta=?");
$totalAbsensi->execute([$userId]);
$totalAbsensi = $totalAbsensi->fetchColumn();

// Ambil global note
$stmtNote = $pdo->query("SELECT setting_value FROM settings WHERE key_name = 'global_note'");
$globalNote = $stmtNote ? $stmtNote->fetchColumn() : '';

// Cek kelengkapan dokumen
$pdo->exec("CREATE TABLE IF NOT EXISTS dokumen_peserta (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_peserta INT NOT NULL,
    jenis_dokumen VARCHAR(100) NOT NULL,
    file_path VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_peserta) REFERENCES peserta(id) ON DELETE CASCADE
)");
$stmtDok = $pdo->prepare("SELECT COUNT(*) FROM dokumen_peserta WHERE id_peserta=?");
$stmtDok->execute([$userId]);
$jumlahDokUploaded = (int)$stmtDok->fetchColumn();
$totalDokWajib = 4; // KTP, Foto 2x3, Kartu Mhs, BPJS

$totalHadir = $pdo->prepare("SELECT COUNT(*) FROM absensi WHERE id_peserta=? AND status='hadir'");
$totalHadir->execute([$userId]);
$totalHadir = $totalHadir->fetchColumn();

$totalLaporan = $pdo->prepare("SELECT COUNT(*) FROM laporan WHERE id_peserta=?");
$totalLaporan->execute([$userId]);
$totalLaporan = $totalLaporan->fetchColumn();

$laporanValid = $pdo->prepare("SELECT COUNT(*) FROM laporan WHERE id_peserta=? AND status='valid'");
$laporanValid->execute([$userId]);
$laporanValid = $laporanValid->fetchColumn();

// Riwayat absensi terbaru
$stmtAbsensi = $pdo->prepare("SELECT * FROM absensi WHERE id_peserta=? ORDER BY tanggal DESC LIMIT 5");
$stmtAbsensi->execute([$userId]);
$absensiTerbaru = $stmtAbsensi->fetchAll();

// Laporan terbaru
$stmtLaporan = $pdo->prepare("SELECT * FROM laporan WHERE id_peserta=? ORDER BY created_at DESC LIMIT 5");
$stmtLaporan->execute([$userId]);
$laporanTerbaru = $stmtLaporan->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Peserta - MagangKu</title>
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

                <!-- Welcome Banner -->
                <div class="welcome-banner">
                    <h2>Halo, <?= htmlspecialchars($peserta['nama']) ?>!</h2>
                    <p>
                        Status pendaftaran Anda: <?= badgeStatus($peserta['status']) ?>
                        &nbsp;|&nbsp; <?= $peserta['instansi'] ?> - <?= $peserta['jurusan'] ?>
                    </p>
                </div>

                <?php if ($peserta['status'] === 'disetujui' || $peserta['status'] === 'selesai'): ?>

                <?php if (!empty($globalNote)): ?>
                <div style="background: linear-gradient(135deg, #e0f2fe, #bae6fd); border: 1.5px solid #0284c7; border-radius: 12px; padding: 16px 20px; margin-bottom: 20px; display: flex; gap: 14px; align-items: flex-start;">
                    <div style="flex:1;">
                        <strong style="color:#0369a1; font-size:1rem;">Pengumuman Admin</strong>
                        <div style="margin:4px 0 0; font-size:0.85rem; color:#0c4a6e; white-space: pre-wrap;"><?= htmlspecialchars($globalNote) ?></div>
                    </div>
                </div>
                <?php endif; ?>
                <!-- Banner Kelengkapan Dokumen -->
                <?php if ($jumlahDokUploaded < $totalDokWajib): ?>
                <div style="background: linear-gradient(135deg, #fff7ed, #ffedd5); border: 1.5px solid #f97316; border-radius: 12px; padding: 16px 20px; margin-bottom: 20px; display: flex; gap: 14px; align-items: center;">
                   
                    <div style="flex:1;">
                        <strong style="color:#c2410c; font-size:0.9rem;">Dokumen Belum Lengkap!</strong>
                        <p style="margin:4px 0 0; font-size:0.82rem; color:#7c2d12;">
                            Anda baru mengunggah <strong><?= $jumlahDokUploaded ?>/<?= $totalDokWajib ?></strong> dokumen wajib.
                            Lengkapi segera sebagai konfirmasi kesediaan magang di PT TeL.
                        </p>
                    </div>
                    <a href="/magang/user/dokumen.php" class="btn btn-sm btn-primary" style="white-space:nowrap; flex-shrink:0;">Lengkapi Sekarang</a>
                </div>
                <?php else: ?>
                <div style="background: linear-gradient(135deg, #f0fdf4, #dcfce7); border: 1.5px solid #22c55e; border-radius: 12px; padding: 14px 20px; margin-bottom: 20px; display: flex; gap: 12px; align-items: center;">
                    <img src="/magang/assets/images/centang.png" alt="" style="width:28px;height:28px;flex-shrink:0;">
                    <p style="margin:0; font-size:0.85rem; color:#15803d; font-weight:600;">Semua dokumen kelengkapan sudah diunggah. Terima kasih!</p>
                </div>
                <?php endif; ?>



                <!-- Stats -->
                <div class="stats-grid animate-children">
                    <div class="stat-card card-primary">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Total Absensi</div>
                                <div class="stat-value"><?= $totalAbsensi ?></div>
                                <div class="stat-change">Total hari</div>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card card-success">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Total Hadir</div>
                                <div class="stat-value"><?= $totalHadir ?></div>
                                <div class="stat-change">Hari hadir</div>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card card-info">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Total Laporan</div>
                                <div class="stat-value"><?= $totalLaporan ?></div>
                                <div class="stat-change">Laporan dikirim</div>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card card-warning">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Laporan Valid</div>
                                <div class="stat-value"><?= $laporanValid ?></div>
                                <div class="stat-change">Divalidasi admin</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Content Grid -->
                <div class="content-grid">
                    <!-- Riwayat Absensi -->
                    <div class="card">
                        <div class="card-header">
                            <h3>Riwayat Absensi Terbaru</h3>
                            <a href="/magang/user/absensi.php" class="btn btn-sm btn-secondary">Lihat Semua</a>
                        </div>
                        <div class="card-body no-padding">
                            <?php if (empty($absensiTerbaru)): ?>
                                <div class="empty-state">
                                    <h4>Belum ada data absensi</h4>
                                    <p>Mulai lakukan absensi harian Anda</p>
                                </div>
                            <?php else: ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Status</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($absensiTerbaru as $a): ?>
                                        <tr>
                                            <td><?= formatTanggalSingkat($a['tanggal']) ?></td>
                                            <td><?= badgeAbsensi($a['status']) ?></td>
                                            <td><?= htmlspecialchars($a['keterangan'] ?: '-') ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Laporan Terbaru -->
                    <div class="card">
                        <div class="card-header">
                            <h3>Laporan Terbaru</h3>
                            <a href="/magang/user/laporan.php" class="btn btn-sm btn-secondary">Lihat Semua</a>
                        </div>
                        <div class="card-body no-padding">
                            <?php if (empty($laporanTerbaru)): ?>
                                <div class="empty-state">
                                    <h4>Belum ada laporan</h4>
                                    <p>Upload laporan kegiatan magang Anda</p>
                                </div>
                            <?php else: ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Judul</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($laporanTerbaru as $l): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($l['judul']) ?></td>
                                            <td><?= badgeLaporan($l['status']) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="/magang/assets/js/script.js"></script>
</body>
</html>
