<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    setFlash('danger', 'ID peserta tidak valid.');
    redirect('/magang/admin/peserta.php');
}

// Ambil data peserta
$stmt = $pdo->prepare("SELECT id, nama, nim, instansi, jurusan, status FROM peserta WHERE id=?");
$stmt->execute([$id]);
$peserta = $stmt->fetch();

if (!$peserta) {
    setFlash('danger', 'Peserta tidak ditemukan.');
    redirect('/magang/admin/peserta.php');
}

// Daftar dokumen wajib
$dokumenWajib = ['Foto KTP', 'Foto 2x3', 'Kartu Mahasiswa', 'Kartu BPJS'];

// Ambil dokumen yang sudah diupload
$stmtDok = $pdo->prepare("SELECT jenis_dokumen, file_path, updated_at FROM dokumen_peserta WHERE id_peserta=?");
$stmtDok->execute([$id]);
$uploadedDocs = [];
foreach ($stmtDok->fetchAll() as $row) {
    $uploadedDocs[$row['jenis_dokumen']] = $row;
}

$uploaded = count($uploadedDocs);
$total = count($dokumenWajib);
$percent = $total > 0 ? round(($uploaded / $total) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dokumen Peserta - MagangKu</title>
    <link rel="stylesheet" href="/magang/assets/css/style.css?v=<?= time() ?>">
    <style>
        .dokumen-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 18px;
            margin-top: 20px;
        }
        .dok-card {
            border: 2px solid var(--border);
            border-radius: 12px;
            padding: 18px;
            background: var(--card-bg);
        }
        .dok-card.done { border-color: #22c55e; background: #f0fdf4; }
        .dok-card.missing { border-color: #f97316; background: #fff7ed; }
        .dok-title { font-weight: 700; font-size: 0.9rem; margin-bottom: 8px; }
        .dok-info { font-size: 0.8rem; color: var(--text-muted); margin-bottom: 12px; }
        .progress-bar-wrap { background: var(--border); border-radius: 99px; height: 8px; overflow: hidden; }
        .progress-bar-fill { height: 100%; border-radius: 99px; background: linear-gradient(90deg, #22c55e, #16a34a); transition: width 0.6s; }
        .file-preview { width: 100%; border-radius: 8px; object-fit: cover; max-height: 160px; cursor: pointer; border: 1px solid var(--border); }
    </style>
</head>
<body>
<div class="app-layout">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="main-content">
        <?php include __DIR__ . '/includes/header.php'; ?>
        <div class="page-content">

            <!-- Header Info -->
            <div class="card" style="margin-bottom: 24px;">
                <div class="card-body" style="padding: 20px 24px;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px;">
                        <div>
                            <h3 style="margin:0 0 4px;"><?= htmlspecialchars($peserta['nama']) ?></h3>
                            <p style="margin:0; font-size:0.85rem; color:var(--text-muted);">
                                <?= htmlspecialchars($peserta['nim'] ?? '-') ?> &bull;
                                <?= htmlspecialchars($peserta['instansi']) ?> &bull;
                                <?= htmlspecialchars($peserta['jurusan']) ?>
                            </p>
                        </div>
                        <a href="/magang/admin/peserta.php" class="btn btn-sm btn-secondary">← Kembali</a>
                    </div>

                    <!-- Progress -->
                    <div style="margin-top: 18px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                            <span style="font-size:0.85rem; font-weight:600;">Kelengkapan Dokumen</span>
                            <span style="font-size:0.85rem; font-weight:700; color: <?= $uploaded === $total ? '#16a34a' : '#ea580c' ?>;">
                                <?= $uploaded ?>/<?= $total ?> dokumen
                            </span>
                        </div>
                        <div class="progress-bar-wrap">
                            <div class="progress-bar-fill" style="width: <?= $percent ?>%;"></div>
                        </div>
                        <?php if ($uploaded === $total): ?>
                            <p style="margin-top:6px; font-size:0.8rem; color:#16a34a; font-weight:600;">
                                <img src="/magang/assets/images/centang.png" style="width:12px;height:12px;vertical-align:middle;margin-right:3px;">
                                Semua dokumen sudah lengkap.
                            </p>
                        <?php else: ?>
                            <p style="margin-top:6px; font-size:0.8rem; color:#ea580c;">
                                Masih <?= $total - $uploaded ?> dokumen belum diunggah oleh peserta.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Grid Dokumen -->
            <div class="dokumen-grid">
                <?php foreach ($dokumenWajib as $jenis):
                    $isUploaded = isset($uploadedDocs[$jenis]);
                    $ext = $isUploaded ? strtolower(pathinfo($uploadedDocs[$jenis]['file_path'], PATHINFO_EXTENSION)) : '';
                    $fileUrl = $isUploaded ? '/magang/uploads/dokumen/' . htmlspecialchars($uploadedDocs[$jenis]['file_path']) : '';
                ?>
                <div class="dok-card <?= $isUploaded ? 'done' : 'missing' ?>">
                    <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
                        <img src="/magang/assets/images/<?= $isUploaded ? 'centang' : 'file' ?>.png" style="width:22px;height:22px;">
                        <div class="dok-title"><?= htmlspecialchars($jenis) ?></div>
                    </div>

                    <?php if ($isUploaded): ?>
                        <div class="dok-info">
                            Diunggah: <?= formatTanggalSingkat(date('Y-m-d', strtotime($uploadedDocs[$jenis]['updated_at']))) ?>
                        </div>

                        <?php if (in_array($ext, ['jpg','jpeg','png'])): ?>
                            <img src="<?= $fileUrl ?>" class="file-preview" onclick="window.open('<?= $fileUrl ?>', '_blank')" alt="<?= htmlspecialchars($jenis) ?>">
                            <a href="<?= $fileUrl ?>" target="_blank" class="btn btn-sm btn-info" style="display:flex;align-items:center;gap:4px;margin-top:10px;">
                                <img src="/magang/assets/images/lihat.png" style="width:14px;height:14px;"> Lihat Full
                            </a>
                        <?php elseif ($ext === 'pdf'): ?>
                            <a href="<?= $fileUrl ?>" target="_blank" class="btn btn-sm btn-primary" style="display:flex;align-items:center;gap:4px;">
                                <img src="/magang/assets/images/file.png" style="width:14px;height:14px;"> Buka PDF
                            </a>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="dok-info" style="color:#ea580c; font-weight:600;">Belum diunggah oleh peserta.</div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>

        </div>
    </div>
</div>
<script src="/magang/assets/js/script.js"></script>
</body>
</html>
