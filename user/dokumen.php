<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';
requirePeserta();

$pageTitle = 'Kelengkapan Dokumen';
$userId = $_SESSION['user_id'];

// Auto-create tabel jika belum ada
$pdo->exec("CREATE TABLE IF NOT EXISTS dokumen_peserta (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_peserta INT NOT NULL,
    jenis_dokumen VARCHAR(100) NOT NULL,
    file_path VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_peserta) REFERENCES peserta(id) ON DELETE CASCADE
)");

// Cek status peserta
$stmt = $pdo->prepare("SELECT status, nama FROM peserta WHERE id=?");
$stmt->execute([$userId]);
$peserta = $stmt->fetch();

// Jika belum diterima, redirect
if ($peserta['status'] !== 'disetujui' && $peserta['status'] !== 'selesai') {
    setFlash('danger', 'Halaman ini hanya bisa diakses setelah pendaftaran Anda disetujui.');
    redirect('/magang/user/dashboard.php');
}

// Daftar dokumen wajib
$dokumenWajib = [
    'Foto KTP'          => 'Scan atau foto KTP yang jelas dan terbaca.',
    'Foto 2x3'          => 'Pas foto ukuran 2x3 dengan latar belakang merah.',
    'Kartu Mahasiswa'   => 'Scan atau foto Kartu Tanda Mahasiswa / Kartu Pelajar.',
    'Kartu BPJS'        => 'Scan atau foto Kartu BPJS Kesehatan aktif.',
];

// Proses Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload') {
    $jenis = sanitize($_POST['jenis_dokumen']);

    // Validasi jenis dokumen
    if (!array_key_exists($jenis, $dokumenWajib)) {
        setFlash('danger', 'Jenis dokumen tidak valid!');
        redirect('/magang/user/dokumen.php');
    }

    if (!isset($_FILES['file_dokumen']) || $_FILES['file_dokumen']['error'] !== UPLOAD_ERR_OK) {
        setFlash('danger', 'Gagal mengunggah file. Pastikan file dipilih dengan benar.');
        redirect('/magang/user/dokumen.php');
    }

    $allowedExt = ['jpg', 'jpeg', 'png', 'pdf'];
    $ext = strtolower(pathinfo($_FILES['file_dokumen']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt)) {
        setFlash('danger', 'Format file tidak diizinkan. Gunakan JPG, PNG, atau PDF.');
        redirect('/magang/user/dokumen.php');
    }

    if ($_FILES['file_dokumen']['size'] > 5 * 1024 * 1024) {
        setFlash('danger', 'Ukuran file maksimal 5MB.');
        redirect('/magang/user/dokumen.php');
    }

    $uploadDir = __DIR__ . '/../uploads/dokumen/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    $safeJenis = preg_replace('/[^a-z0-9]/', '_', strtolower($jenis));
    $filename = 'dok_' . $userId . '_' . $safeJenis . '_' . time() . '.' . $ext;
    $filepath = $uploadDir . $filename;

    if (move_uploaded_file($_FILES['file_dokumen']['tmp_name'], $filepath)) {
        // Cek apakah sudah pernah upload jenis ini
        $existing = $pdo->prepare("SELECT id, file_path FROM dokumen_peserta WHERE id_peserta=? AND jenis_dokumen=?");
        $existing->execute([$userId, $jenis]);
        $existingRow = $existing->fetch();

        if ($existingRow) {
            // Hapus file lama
            $oldFile = __DIR__ . '/../uploads/dokumen/' . $existingRow['file_path'];
            if (file_exists($oldFile)) unlink($oldFile);

            $pdo->prepare("UPDATE dokumen_peserta SET file_path=?, updated_at=NOW() WHERE id=?")
                ->execute([$filename, $existingRow['id']]);
        } else {
            $pdo->prepare("INSERT INTO dokumen_peserta (id_peserta, jenis_dokumen, file_path) VALUES (?, ?, ?)")
                ->execute([$userId, $jenis, $filename]);
        }

        logAktivitas($pdo, $userId, 'peserta', "Mengunggah dokumen: $jenis");
        setFlash('success', "Dokumen \"$jenis\" berhasil diunggah!");
    } else {
        setFlash('danger', 'Gagal menyimpan file. Coba lagi.');
    }
    redirect('/magang/user/dokumen.php');
}

// Ambil semua dokumen peserta ini
$stmtDok = $pdo->prepare("SELECT jenis_dokumen, file_path, updated_at FROM dokumen_peserta WHERE id_peserta=?");
$stmtDok->execute([$userId]);
$uploadedDocs = [];
foreach ($stmtDok->fetchAll() as $row) {
    $uploadedDocs[$row['jenis_dokumen']] = $row;
}

// Ambil global note
$stmtNote = $pdo->query("SELECT setting_value FROM settings WHERE key_name = 'global_note'");
$globalNote = $stmtNote ? $stmtNote->fetchColumn() : '';

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelengkapan Dokumen - MagangKu</title>
    <link rel="stylesheet" href="/magang/assets/css/style.css?v=<?= time() ?>">
    <style>
        .dokumen-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .dokumen-card {
            background: var(--card-bg);
            border: 2px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .dokumen-card.uploaded {
            border-color: #22c55e;
            background: linear-gradient(135deg, #f0fdf4 0%, #fff 100%);
        }
        .dokumen-card.not-uploaded {
            border-color: #f97316;
            background: linear-gradient(135deg, #fff7ed 0%, #fff 100%);
        }
        .dokumen-card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }
        .dokumen-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .dokumen-icon.uploaded { background: #dcfce7; }
        .dokumen-icon.not-uploaded { background: #ffedd5; }
        .dokumen-title {
            font-weight: 700;
            font-size: 0.95rem;
            color: var(--text-primary);
        }
        .dokumen-desc {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-bottom: 14px;
            line-height: 1.5;
        }
        .dokumen-status {
            font-size: 0.78rem;
            margin-bottom: 12px;
        }
        .status-uploaded {
            color: #16a34a;
            font-weight: 600;
        }
        .status-empty {
            color: #ea580c;
            font-weight: 600;
        }
        .upload-form {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .upload-form input[type="file"] {
            font-size: 0.8rem;
            padding: 6px 8px;
        }
        .upload-btn {
            font-size: 0.82rem;
            padding: 8px 14px;
        }
        .progress-bar-wrap {
            background: var(--border);
            border-radius: 99px;
            height: 8px;
            margin-top: 10px;
            overflow: hidden;
        }
        .progress-bar-fill {
            height: 100%;
            border-radius: 99px;
            background: linear-gradient(90deg, #22c55e, #16a34a);
            transition: width 0.6s ease;
        }
        .notice-box {
            background: linear-gradient(135deg, #fff7ed, #ffedd5);
            border: 1.5px solid #f97316;
            border-radius: 12px;
            padding: 18px 22px;
            margin-bottom: 24px;
            display: flex;
            gap: 14px;
            align-items: flex-start;
        }
        .notice-icon { flex-shrink: 0; margin-top: 2px; }
        .notice-text h4 { color: #c2410c; font-size: 0.95rem; margin-bottom: 4px; }
        .notice-text p { color: #7c2d12; font-size: 0.85rem; line-height: 1.6; margin: 0; }
        .view-link {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.78rem;
            color: #16a34a;
            text-decoration: none;
            margin-bottom: 10px;
        }
        .view-link:hover { text-decoration: underline; }
    </style>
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

                <!-- Progress Summary -->
                <?php
                $totalDok = count($dokumenWajib);
                $uploaded = count($uploadedDocs);
                $percent = $totalDok > 0 ? round(($uploaded / $totalDok) * 100) : 0;
                ?>
                <div class="card" style="margin-bottom: 24px;">
                    <div class="card-body" style="padding: 20px 24px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                            <span style="font-weight: 600; font-size: 0.9rem;">Progres Kelengkapan Dokumen</span>
                            <span style="font-weight: 700; color: <?= $uploaded === $totalDok ? '#16a34a' : '#ea580c' ?>; font-size: 0.9rem;">
                                <?= $uploaded ?>/<?= $totalDok ?> dokumen diunggah
                            </span>
                        </div>
                        <div class="progress-bar-wrap">
                            <div class="progress-bar-fill" style="width: <?= $percent ?>%;"></div>
                        </div>
                        <?php if ($uploaded === $totalDok): ?>
                            <p style="margin-top: 8px; font-size: 0.82rem; color: #16a34a; font-weight: 600;">
                                <img src="/magang/assets/images/centang.png" style="width:14px;height:14px;vertical-align:middle;margin-right:4px;">
                                Semua dokumen sudah lengkap! Terima kasih.
                            </p>
                        <?php else: ?>
                            <p style="margin-top: 8px; font-size: 0.82rem; color: #ea580c;">
                                Masih ada <?= $totalDok - $uploaded ?> dokumen yang belum diunggah.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($globalNote)): ?>
                <!-- Global Note -->
                <div style="background: linear-gradient(135deg, #e0f2fe, #bae6fd); border: 1.5px solid #0284c7; border-radius: 12px; padding: 18px 22px; margin-bottom: 24px; display: flex; gap: 14px; align-items: flex-start;">
                    <div style="flex-shrink: 0; margin-top: 2px;">

                    </div>
                    <div style="flex:1;">
                        <h4 style="color:#0369a1; font-size:0.95rem; margin:0 0 4px 0;">Pengumuman Admin</h4>
                        <p style="color:#0c4a6e; font-size:0.85rem; line-height:1.6; margin:0; white-space: pre-wrap;"><?= htmlspecialchars($globalNote) ?></p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Notice Box -->
                <div class="notice-box">
                    <div class="notice-icon">
                    </div>
                    <div class="notice-text">
                        <h4>Perhatian — Konfirmasi Kesediaan Magang</h4>
                        <p>Setelah menerima surat balasan diterima, peserta wajib mengirimkan data berikut ini sebagai konfirmasi bersedia mengikuti magang di PT Tanjungenim Lestari Pulp and Paper (PT TeL). Pastikan semua dokumen yang diunggah jelas, lengkap, dan terbaca.</p>
                    </div>
                </div>

                <!-- Grid Dokumen -->
                <div class="dokumen-grid">
                    <?php foreach ($dokumenWajib as $jenis => $deskripsi):
                        $isUploaded = isset($uploadedDocs[$jenis]);
                        $cardClass = $isUploaded ? 'uploaded' : 'not-uploaded';
                        $iconClass = $isUploaded ? 'uploaded' : 'not-uploaded';
                        $safeId = preg_replace('/[^a-z0-9]/', '_', strtolower($jenis));
                    ?>
                    <div class="dokumen-card <?= $cardClass ?>">
                        <div class="dokumen-card-header">
                            <div class="dokumen-icon <?= $iconClass ?>">
                                <?php if ($isUploaded): ?>
                                    <img src="/magang/assets/images/centang.png" alt="" style="width:24px;height:24px;">
                                <?php else: ?>
                                    <img src="/magang/assets/images/file.png" alt="" style="width:24px;height:24px;opacity:0.6;">
                                <?php endif; ?>
                            </div>
                            <div class="dokumen-title"><?= htmlspecialchars($jenis) ?></div>
                        </div>

                        <p class="dokumen-desc"><?= htmlspecialchars($deskripsi) ?></p>

                        <div class="dokumen-status">
                            <?php if ($isUploaded): ?>
                                <span class="status-uploaded">
                                    <img src="/magang/assets/images/centang.png" style="width:12px;height:12px;vertical-align:middle;margin-right:3px;">
                                    Sudah diunggah &bull; <?= formatTanggalSingkat(date('Y-m-d', strtotime($uploadedDocs[$jenis]['updated_at']))) ?>
                                </span><br>
                                <a href="/magang/uploads/dokumen/<?= htmlspecialchars($uploadedDocs[$jenis]['file_path']) ?>" target="_blank" class="view-link">
                                    <img src="/magang/assets/images/lihat.png" style="width:12px;height:12px;"> Lihat file
                                </a>
                            <?php else: ?>
                                <span class="status-empty">
                                    Belum diunggah
                                </span>
                            <?php endif; ?>
                        </div>

                        <form method="POST" enctype="multipart/form-data" class="upload-form">
                            <input type="hidden" name="action" value="upload">
                            <input type="hidden" name="jenis_dokumen" value="<?= htmlspecialchars($jenis) ?>">
                            <input type="file" name="file_dokumen" id="file_<?= $safeId ?>"
                                   accept=".jpg,.jpeg,.png,.pdf"
                                   class="form-control" required>
                            <small style="color: var(--text-muted); font-size: 0.75rem;">JPG, PNG, atau PDF. Maks. 5MB.</small>
                            <button type="submit" class="btn btn-sm <?= $isUploaded ? 'btn-secondary' : 'btn-primary' ?> upload-btn">
                                <img src="/magang/assets/images/<?= $isUploaded ? 'edit' : 'tambah' ?>.png" alt="" style="width:14px;height:14px;vertical-align:middle;margin-right:4px;">
                                <?= $isUploaded ? 'Ganti File' : 'Upload Sekarang' ?>
                            </button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                </div>

            </div>
        </div>
    </div>

    <script src="/magang/assets/js/script.js"></script>
</body>
</html>
