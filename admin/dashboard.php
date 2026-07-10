<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';
requireAdmin();

$pageTitle = 'Dashboard';

// Proses Update Note
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_note') {
    $note = $_POST['global_note'];
    $pdo->prepare("REPLACE INTO settings (key_name, setting_value) VALUES ('global_note', ?)")->execute([$note]);
    setFlash('success', 'Catatan global berhasil diperbarui.');
    redirect('/magang/admin/dashboard.php');
}

// Ambil Catatan Global
$globalNoteStmt = $pdo->query("SELECT setting_value FROM settings WHERE key_name = 'global_note'");
$globalNote = $globalNoteStmt->fetchColumn() ?: '';

// Statistik
$totalPeserta = $pdo->query("SELECT COUNT(*) FROM peserta WHERE status = 'disetujui'")->fetchColumn();
$totalHadir = $pdo->query("SELECT COUNT(*) FROM absensi WHERE tanggal = CURDATE() AND status = 'hadir'")->fetchColumn();
$totalLaporan = $pdo->query("SELECT COUNT(*) FROM laporan")->fetchColumn();
$menunggu = $pdo->query("SELECT COUNT(*) FROM peserta WHERE status = 'menunggu'")->fetchColumn();
$totalPIC = $pdo->query("SELECT COUNT(*) FROM pic")->fetchColumn();
$totalAdmin = $pdo->query("SELECT COUNT(*) FROM admin")->fetchColumn();

// Riwayat absensi terbaru
$absensiTerbaru = $pdo->query("
    SELECT a.*, p.nama 
    FROM absensi a 
    JOIN peserta p ON a.id_peserta = p.id 
    ORDER BY a.created_at DESC 
    LIMIT 8
")->fetchAll();



$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - MagangKu</title>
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
                    <h2>Selamat Datang, <?= htmlspecialchars($_SESSION['user_nama']) ?>!</h2>
                    <p>Berikut ringkasan aktivitas sistem manajemen magang hari ini.</p>
                </div>

                <!-- Global Note Config -->
                <div class="card mb-3">
                    <div class="card-header">
                        <h3><img src="/magang/assets/images/edit.png" alt="" style="width: 20px; height: 20px; vertical-align: middle; margin-right: 8px;"> Pengumuman / Catatan untuk Peserta Disetujui</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_note">
                            <div class="form-group">
                                <label>Catatan ini akan muncul di dashboard peserta (yang sudah disetujui) dan di halaman Kelengkapan Dokumen.</label>
                                <textarea name="global_note" class="form-control" rows="4" placeholder="Ketikkan pengumuman atau instruksi dokumen..."><?= htmlspecialchars($globalNote) ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary"><img src="/magang/assets/images/centang.png" alt="" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Simpan Catatan</button>
                        </form>
                    </div>
                </div>

                <!-- Stat Cards -->
                <div class="stats-grid animate-children" style="grid-template-columns: repeat(6, 1fr);">
                    <div class="stat-card card-primary">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Total Peserta</div>
                                <div class="stat-value"><?= $totalPeserta ?></div>
                                <div class="stat-change">Peserta aktif</div>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card card-warning">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Akun PIC</div>
                                <div class="stat-value"><?= $totalPIC ?></div>
                                <div class="stat-change">Total penanggung jawab</div>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card card-danger">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Akun Admin</div>
                                <div class="stat-value"><?= $totalAdmin ?></div>
                                <div class="stat-change">Total administrator</div>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card card-success">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Kehadiran Hari Ini</div>
                                <div class="stat-value"><?= $totalHadir ?></div>
                                <div class="stat-change">Peserta hadir</div>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card card-info">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Laporan Terupload</div>
                                <div class="stat-value"><?= $totalLaporan ?></div>
                                <div class="stat-change">Total laporan</div>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card card-warning">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Menunggu Persetujuan</div>
                                <div class="stat-value"><?= $menunggu ?></div>
                                <div class="stat-change">Perlu tindakan</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Content Grid: Pendaftaran Terbaru + Aktivitas Terbaru -->
                <div class="content-grid" style="grid-template-columns: 1fr;">
                    <!-- Pendaftaran Peserta Terbaru -->
                    <div class="card">
                        <div class="card-header">
                            <h3>Pendaftaran Terbaru</h3>
                            <a href="/magang/admin/peserta.php" class="btn btn-sm btn-secondary">Lihat Semua</a>
                        </div>
                        <div class="card-body no-padding">
                            <?php 
                            $pendaftaranTerbaru = $pdo->query("SELECT * FROM peserta ORDER BY created_at DESC LIMIT 5")->fetchAll();
                            if (empty($pendaftaranTerbaru)): 
                            ?>
                                <div class="empty-state">
                                    <h4>Belum ada pendaftaran</h4>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Peserta</th>
                                                <th>Proposal</th>
                                                <th>Surat Pengantar</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($pendaftaranTerbaru as $p): ?>
                                            <tr>
                                                <td style="text-align: left;">
                                                    <div class="user-info" style="justify-content: flex-start; text-align: left;">
                                                        <div class="user-avatar"><?= strtoupper(substr($p['nama'], 0, 1)) ?></div>
                                                        <div class="user-name" style="text-align: left;"><?= htmlspecialchars($p['nama']) ?></div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if ($p['proposal_magang']): ?>
                                                        <a href="/magang/<?= $p['proposal_magang'] ?>" target="_blank" class="btn btn-sm btn-info"><img src="/magang/assets/images/lihat.png" alt="Lihat" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Lihat</a>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($p['surat_pengantar']): ?>
                                                        <a href="/magang/<?= $p['surat_pengantar'] ?>" target="_blank" class="btn btn-sm btn-info"><img src="/magang/assets/images/lihat.png" alt="Lihat" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Lihat</a>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= badgeStatus($p['status']) ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>


                </div>
            </div>
        </div>
    </div>

    <script src="/magang/assets/js/script.js"></script>
</body>
</html>
