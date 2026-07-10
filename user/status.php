<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';
requirePeserta();

$pageTitle = 'Status Pendaftaran';
$userId = $_SESSION['user_id'];

// Data peserta
$stmt = $pdo->prepare("SELECT * FROM peserta WHERE id=?");
$stmt->execute([$userId]);
$peserta = $stmt->fetch();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pendaftaran - MagangKu</title>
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

                <div class="card">
                    <div class="card-header">
                        <h3><img src="/magang/assets/images/cari.png" alt="Cari" style="width: 16px; height: 16px; vertical-align: middle;"> Detail Status Pendaftaran</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($peserta['status'] === 'menunggu'): ?>
                            <div class="status-box text-center py-5">
                                <div style="font-size: 4rem; margin-bottom: 20px;"><img src="/magang/assets/images/timer.png" alt="Menunggu" style="width: 16px; height: 16px; vertical-align: middle;"></div>
                                <h2 style="margin-bottom: 15px;">Pendaftaran Sedang Ditinjau</h2>
                                <p style="color: var(--text-secondary); max-width: 600px; margin: 0 auto; line-height: 1.6;">
                                    Halo <strong><?= htmlspecialchars($peserta['nama']) ?></strong>, saat ini pendaftaran magang Anda sedang dalam tahap peninjauan oleh admin. 
                                    Silakan cek kembali halaman ini secara berkala untuk melihat hasil seleksi.
                                </p>
                            </div>
                        <?php elseif ($peserta['status'] === 'ditolak'): ?>
                            <div class="status-info-box" style="border-radius: 8px; margin-bottom: 20px; background: transparent; border: 1px solid var(--danger); color: var(--text-body); padding: 25px;">
                                <div style="display: flex; align-items: flex-start; gap: 20px;">
                                    <div style="font-size: 3rem; line-height: 1;">❌</div>
                                    <div>
                                        <h3 style="margin-bottom: 15px; color: var(--danger);">Pendaftaran Belum Diterima</h3>
                                        <div style="line-height: 1.8; font-size: 1rem;">
                                            <p>Yth. Saudara/i <strong><?= htmlspecialchars($peserta['nama']) ?></strong>,</p>
                                            <p style="margin-top: 10px;">Berdasarkan hasil seleksi dan pertimbangan dari pihak perusahaan, dengan ini kami menyampaikan bahwa permohonan magang Saudara/i di <strong>PT Tanjungenim Lestari</strong> belum dapat kami terima pada periode ini.</p>
                                            <p style="margin-top: 10px;">Kami mengucapkan terima kasih atas minat dan partisipasi Saudara/i untuk mengikuti program magang di perusahaan kami. Semoga Saudara/i mendapatkan kesempatan terbaik pada kesempatan berikutnya.</p>
                                            <p style="margin-top: 10px;">Demikian informasi ini kami sampaikan. Atas perhatian dan pengertiannya, kami ucapkan terima kasih.</p>
                                        </div>
                                        <?php if ($peserta['surat_balasan']): ?>
                                            <div style="margin-top: 25px; padding: 20px; background: var(--bg-body); border-radius: 8px; border: 1px dashed var(--danger);">
                                                <p style="font-size: 0.9rem; margin-bottom: 12px; color: var(--text-muted);">Unduh surat balasan resmi untuk informasi lebih lengkap:</p>
                                                <a href="/magang/uploads/surat_balasan/<?= htmlspecialchars($peserta['surat_balasan']) ?>" target="_blank" class="btn btn-danger">
                                                    <img src="/magang/assets/images/donwload.png" alt="Download" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Download Surat Balasan Resmi
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php elseif ($peserta['status'] === 'disetujui'): ?>
                            <div class="status-info-box" style="border-radius: 8px; margin-bottom: 20px; background: transparent; border: 1px solid var(--success); color: var(--text-body); padding: 25px;">
                                <div style="display: flex; align-items: flex-start; gap: 20px;">
                                    <div style="font-size: 3rem; line-height: 1;">✅</div>
                                    <div>
                                        <h3 style="margin-bottom: 15px; color: var(--success);">Selamat! Pendaftaran Diterima</h3>
                                        <div style="line-height: 1.8; font-size: 1rem;">
                                            <p>Yth. Saudara/i <strong><?= htmlspecialchars($peserta['nama']) ?></strong>,</p>
                                            <p style="margin-top: 10px;">Berdasarkan hasil seleksi dan pertimbangan dari pihak perusahaan, dengan ini kami menyatakan bahwa Saudara/i diterima sebagai peserta magang di <strong>PT Tanjungenim Lestari</strong>.</p>
                                            <p style="margin-top: 10px;">Kami berharap Saudara/i dapat mengikuti kegiatan magang dengan disiplin, bertanggung jawab, dan mematuhi seluruh peraturan yang berlaku di perusahaan.</p>
                                        </div>
                                        <?php if ($peserta['surat_balasan']): ?>
                                            <div style="margin-top: 25px; padding: 20px; background: var(--bg-body); border-radius: 8px; border: 1px dashed var(--success);">
                                                <p style="font-size: 0.9rem; margin-bottom: 12px; color: var(--text-muted);">Silakan unduh surat penerimaan resmi Anda sebagai bukti:</p>
                                                <a href="/magang/uploads/surat_balasan/<?= htmlspecialchars($peserta['surat_balasan']) ?>" target="_blank" class="btn btn-success">
                                                    <img src="/magang/assets/images/donwload.png" alt="Download" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Download Surat Penerimaan Resmi
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                        <div style="margin-top: 25px;">
                                            <a href="/magang/user/dashboard.php" class="btn btn-primary">Mulai Gunakan Dashboard</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="/magang/assets/js/script.js"></script>
</body>
</html>
