<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';
requirePeserta();
requireApprovedPeserta($pdo);

$pageTitle = 'Laporan Kegiatan';
$userId = $_SESSION['user_id'];

// Data peserta
$stmtPeserta = $pdo->prepare("SELECT jenjang, tingkat, departemen, tgl_mulai_magang, tgl_selesai_magang, tgl_daftar, tgl_selesai FROM peserta WHERE id=?");
$stmtPeserta->execute([$userId]);
$peserta = $stmtPeserta->fetch();

// Daftar Jabatan/Departemen PIC untuk dropdown laporan
$stmtJabatan = $pdo->query("SELECT DISTINCT jabatan FROM pic WHERE jabatan IS NOT NULL AND jabatan != '' ORDER BY jabatan ASC");
$jabatanList = $stmtJabatan->fetchAll(PDO::FETCH_COLUMN);

// Proses
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $judul = sanitize($_POST['judul']);
        $departemen_laporan = sanitize($_POST['departemen']);
        $jenjang = $peserta['jenjang'];
        $tingkat = $peserta['tingkat'];
        
        $tgl_mulai = ($peserta['tgl_mulai_magang'] && $peserta['tgl_mulai_magang'] !== '0000-00-00') ? $peserta['tgl_mulai_magang'] : $peserta['tgl_daftar'];
        $tgl_selesai = ($peserta['tgl_selesai_magang'] && $peserta['tgl_selesai_magang'] !== '0000-00-00') ? $peserta['tgl_selesai_magang'] : $peserta['tgl_selesai'];
        
        $file_laporan = null;

        // Upload file
        if (isset($_FILES['file_laporan']) && $_FILES['file_laporan']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
            $maxSize = 10 * 1024 * 1024; // 10MB
            $fileType = $_FILES['file_laporan']['type'];
            $fileSize = $_FILES['file_laporan']['size'];

            if (!in_array($fileType, $allowedTypes)) {
                setFlash('danger', 'Format file tidak didukung! Gunakan format Word (.doc atau .docx).');
                redirect('/magang/user/laporan.php');
            }
            if ($fileSize > $maxSize) {
                setFlash('danger', 'Ukuran file maksimal 10MB!');
                redirect('/magang/user/laporan.php');
            }

            $ext = pathinfo($_FILES['file_laporan']['name'], PATHINFO_EXTENSION);
            $file_laporan = 'laporan_' . $userId . '_' . time() . '.' . $ext;
            $uploadDir = __DIR__ . '/../uploads/laporan/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            move_uploaded_file($_FILES['file_laporan']['tmp_name'], $uploadDir . $file_laporan);
        }

        $stmt = $pdo->prepare("INSERT INTO laporan (id_peserta, judul, departemen, jenjang, tingkat, tgl_mulai, tgl_selesai, file_laporan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $judul, $departemen_laporan, $jenjang, $tingkat, $tgl_mulai, $tgl_selesai, $file_laporan]);
        logAktivitas($pdo, $userId, 'peserta', "Mengupload laporan: $judul");
        setFlash('success', "Laporan berhasil dikirim! Menunggu validasi admin.");
        redirect('/magang/user/laporan.php');
    }

    if ($action === 'edit') {
        $id = (int)$_POST['id'];
        $judul = sanitize($_POST['judul']);
        $departemen_laporan = sanitize($_POST['departemen']);
        
        $tgl_mulai = ($peserta['tgl_mulai_magang'] && $peserta['tgl_mulai_magang'] !== '0000-00-00') ? $peserta['tgl_mulai_magang'] : $peserta['tgl_daftar'];
        $tgl_selesai = ($peserta['tgl_selesai_magang'] && $peserta['tgl_selesai_magang'] !== '0000-00-00') ? $peserta['tgl_selesai_magang'] : $peserta['tgl_selesai'];

        // Pastikan hanya bisa edit laporan sendiri yang belum divalidasi atau yang butuh revisi (invalid)
        $stmtCek = $pdo->prepare("SELECT * FROM laporan WHERE id=? AND id_peserta=? AND status IN ('menunggu', 'invalid')");
        $stmtCek->execute([$id, $userId]);
        $currentData = $stmtCek->fetch();

        if ($currentData) {
            $newFile = null;
            // Upload file baru (opsional)
            if (isset($_FILES['file_laporan']) && $_FILES['file_laporan']['error'] === UPLOAD_ERR_OK) {
                $allowedTypes = ['application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
                $maxSize = 10 * 1024 * 1024;
                $fileType = $_FILES['file_laporan']['type'];
                $fileSize = $_FILES['file_laporan']['size'];

                if (in_array($fileType, $allowedTypes) && $fileSize <= $maxSize) {
                    $ext = pathinfo($_FILES['file_laporan']['name'], PATHINFO_EXTENSION);
                    $newFile = 'laporan_' . $userId . '_' . time() . '.' . $ext;
                    $uploadDir = __DIR__ . '/../uploads/laporan/';
                    move_uploaded_file($_FILES['file_laporan']['tmp_name'], $uploadDir . $newFile);
                }
            }

            // Jika statusnya INVALID dan ada file baru -> INSERT SEBAGAI LOG BARU
            if ($currentData['status'] === 'invalid' && $newFile) {
                $parent_id = $currentData['parent_id'] ?? $currentData['id'];
                $new_revisi_ke = $currentData['revisi_ke'] + 1;
                
                $stmt = $pdo->prepare("INSERT INTO laporan (parent_id, id_peserta, judul, departemen, jenjang, tingkat, tgl_mulai, tgl_selesai, file_laporan, status, revisi_ke) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu', ?)");
                $stmt->execute([$parent_id, $userId, $judul, $departemen_laporan, $currentData['jenjang'], $currentData['tingkat'], $tgl_mulai, $tgl_selesai, $newFile, $new_revisi_ke]);
                
                logAktivitas($pdo, $userId, 'peserta', "Mengirim perbaikan laporan: $judul (Revisi ke-$new_revisi_ke)");
                setFlash('success', "Perbaikan laporan berhasil dikirim sebagai log progres baru!");
            } else {
                // UPDATE BIASA (hanya ganti teks atau masih status menunggu)
                $status_update = "";
                $params = [$judul, $departemen_laporan, $tgl_mulai, $tgl_selesai];
                
                if ($newFile) {
                    // Hapus file lama jika ada upload baru di status 'menunggu'
                    if ($currentData['file_laporan'] && file_exists(__DIR__ . '/../uploads/laporan/' . $currentData['file_laporan'])) {
                        unlink(__DIR__ . '/../uploads/laporan/' . $currentData['file_laporan']);
                    }
                    $status_update = ", file_laporan=?";
                    $params[] = $newFile;
                }
                
                $params[] = $id;
                $stmt = $pdo->prepare("UPDATE laporan SET judul=?, departemen=?, tgl_mulai=?, tgl_selesai=? $status_update WHERE id=?");
                $stmt->execute($params);
                setFlash('success', "Data laporan berhasil diperbarui!");
            }
        } else {
            setFlash('danger', "Laporan tidak ditemukan atau sudah divalidasi.");
        }
        redirect('/magang/user/laporan.php');
    }

    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $cek = $pdo->prepare("SELECT id FROM laporan WHERE id=? AND id_peserta=? AND status IN ('menunggu', 'invalid')");
        $cek->execute([$id, $userId]);
        if ($cek->fetch()) {
            // Hapus semua file dalam riwayat revisi ini
            $files = $pdo->prepare("SELECT file_laporan, file_pdf, file_revisi FROM laporan WHERE id=? OR parent_id=?");
            $files->execute([$id, $id]);
            while ($f = $files->fetch()) {
                foreach (['file_laporan', 'file_pdf', 'file_revisi'] as $key) {
                    if ($f[$key] && file_exists(__DIR__ . '/../uploads/laporan/' . $f[$key])) {
                        unlink(__DIR__ . '/../uploads/laporan/' . $f[$key]);
                    }
                }
            }

            $pdo->prepare("DELETE FROM laporan WHERE id=? OR parent_id=?")->execute([$id, $id]);
            setFlash('danger', "Laporan dan seluruh riwayat revisinya telah dihapus.");
        } else {
            setFlash('danger', "Tidak dapat menghapus laporan yang sudah di-ACC.");
        }
        redirect('/magang/user/laporan.php');
    }

    if ($action === 'upload_pdf') {
        $id = (int)$_POST['id'];
        
        $cek = $pdo->prepare("SELECT id FROM laporan WHERE id=? AND id_peserta=? AND status='valid'");
        $cek->execute([$id, $userId]);

        if ($cek->fetch()) {
            if (isset($_FILES['file_pdf']) && $_FILES['file_pdf']['error'] === UPLOAD_ERR_OK) {
                if ($_FILES['file_pdf']['type'] === 'application/pdf') {
                    $ext = pathinfo($_FILES['file_pdf']['name'], PATHINFO_EXTENSION);
                    $newPdf = 'final_pdf_' . $userId . '_' . time() . '.' . $ext;
                    $uploadDir = __DIR__ . '/../uploads/laporan/';
                    move_uploaded_file($_FILES['file_pdf']['tmp_name'], $uploadDir . $newPdf);
                    $pdo->prepare("UPDATE laporan SET file_pdf=? WHERE id=?")->execute([$newPdf, $id]);
                    setFlash('success', "File PDF Final berhasil diupload!");
                } else {
                    setFlash('danger', "File harus berformat PDF!");
                }
            } else {
                setFlash('danger', "Tidak ada file yang diunggah.");
            }
        }
        redirect('/magang/user/laporan.php');
    }
}

$sqlLaporan = "SELECT l.*, p.tgl_daftar, p.tgl_selesai AS p_tgl_selesai, p.tgl_mulai_magang, p.tgl_selesai_magang FROM laporan l JOIN peserta p ON l.id_peserta = p.id WHERE l.id_peserta = ?";
$paramsLaporan = [$userId];

$stmtLaporan = $pdo->prepare($sqlLaporan . " ORDER BY COALESCE(l.parent_id, l.id) DESC, l.created_at ASC");
$stmtLaporan->execute($paramsLaporan);
$laporanList = $stmtLaporan->fetchAll();

// Ambil semua laporan dari seluruh peserta (untuk referensi, hanya yang Valid dan sudah upload PDF)
$stmtSemua = $pdo->query("SELECT l.*, p.nama AS nama_peserta, p.nim, p.instansi, p.jenjang, p.tgl_daftar, p.tgl_selesai AS p_tgl_selesai, p.tgl_mulai_magang, p.tgl_selesai_magang
    FROM laporan l 
    JOIN peserta p ON l.id_peserta = p.id 
    WHERE l.status = 'valid' AND l.file_pdf IS NOT NULL
    ORDER BY l.created_at DESC");
$semuaLaporan = $stmtSemua->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - MagangKu</title>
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

                <!-- Toolbar -->
                <div class="toolbar">
                    <h3><img src="/magang/assets/images/file.png" alt="File" style="width: 24px; height: 24px; vertical-align: middle; margin-right: 8px;"> Daftar Laporan Saya</h3>
                    <button class="btn btn-primary" onclick="openModal('modalTambahLaporan')">
                        <img src="/magang/assets/images/tambah.png" alt="Upload" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Upload Laporan
                    </button>
                </div>

                <!-- Tabel Laporan -->
                <div class="card">
                    <div class="card-body no-padding">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Judul Laporan</th>
                                        <th>Departemen</th>
                                        <th>Jenjang</th>
                                        <th>Tingkat</th>
                                        <th>Periode Pengajuan</th>
                                        <th>Periode Aktual</th>
                                        <th>Tgl Upload</th>
                                        <th>File</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($laporanList)): ?>
                                    <tr>
                                        <td colspan="8">
                                            <div class="empty-state">
                                                <div class="empty-icon"><img src="/magang/assets/images/file.png" alt="File" style="width: 48px; height: 48px;"></div>
                                                <h4>Belum ada laporan</h4>
                                                <p>Klik "Upload Laporan" untuk mengirim laporan baru</p>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($laporanList as $i => $l): ?>
                                        <tr>
                                            <td><?= $i + 1 ?></td>
                                            <td><?= htmlspecialchars($l['judul']) ?></td>
                                            <td><?= htmlspecialchars($l['departemen'] ?: '-') ?></td>
                                            <td><?= htmlspecialchars($l['jenjang']) ?></td>
                                            <td>
                                                <span class="badge badge-<?= $l['jenjang'] === 'Kuliah' ? 'primary' : 'info' ?>">
                                                    <?= htmlspecialchars($l['tingkat']) ?>
                                                </span>
                                            </td>
                                            <td><?= formatTanggalSingkat($l['tgl_daftar']) ?> - <?= formatTanggalSingkat($l['p_tgl_selesai']) ?></td>
                                            <td><?= ($l['tgl_mulai_magang'] && $l['tgl_selesai_magang'] && $l['tgl_mulai_magang'] !== '0000-00-00') ? formatTanggalSingkat($l['tgl_mulai_magang']) . ' - ' . formatTanggalSingkat($l['tgl_selesai_magang']) : 'Belum diset' ?></td>
                                            <td><?= formatTanggalSingkat(date('Y-m-d', strtotime($l['created_at']))) ?></td>
                                            <td>
                                                <?php if ($l['file_laporan']): ?>
                                                    <a href="/magang/uploads/laporan/<?= htmlspecialchars($l['file_laporan']) ?>" 
                                                       target="_blank" class="btn btn-sm btn-secondary" title="Download">
                                                        <img src="/magang/assets/images/file.png" alt="File" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> <?= strtoupper(pathinfo($l['file_laporan'], PATHINFO_EXTENSION)) ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted" style="font-size:0.8rem;">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= badgeLaporan($l['status']) ?></td>
                                            <td>
                                                <div class="action-btns">
                                                    <?php if ($l['status'] === 'invalid' && $l['file_revisi']): ?>
                                                        <a href="/magang/uploads/laporan/<?= htmlspecialchars($l['file_revisi']) ?>" 
                                                           target="_blank" class="btn btn-sm btn-primary">
                                                            <img src="/magang/assets/images/donwload.png" alt="Download" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Download Revisi Admin
                                                        </a>
                                                    <?php endif; ?>

                                                    <?php if ($l['status'] === 'menunggu'): ?>
                                                        <button class="btn btn-sm btn-info" 
                                                                onclick="editLaporanUser(<?= htmlspecialchars(json_encode($l)) ?>)"><img src="/magang/assets/images/edit.png" alt="Edit" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Edit</button>
                                                    <?php endif; ?>

                                                    <?php if ($l['revisi_ke'] == 0 && ($l['status'] === 'menunggu' || $l['status'] === 'invalid')): ?>
                                                    <form method="POST" style="display:inline" onsubmit="return confirm('Yakin menghapus laporan ini? Seluruh riwayat revisi akan ikut terpengaruh.')">
                                                        <input type="hidden" name="action" value="hapus">
                                                        <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger"><img src="/magang/assets/images/sampah.png" alt="Hapus" style="width: 16px; height: 16px; vertical-align: middle;"></button>
                                                    </form>
                                                    <?php endif; ?>

                                                    <?php if ($l['status'] === 'valid'): ?>
                                                        <span class="badge badge-success" style="font-size:0.75rem;">Laporan Selesai</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php if ($l['status'] === 'valid'): ?>
                                        <tr style="background-color: #f8fafc;">
                                            <td colspan="9" style="padding: 12px 16px; border-bottom: 2px solid #e2e8f0; border-top: 1px dashed #cbd5e1;">
                                                <div style="display: flex; align-items: center; gap: 12px;">
                                                    <span style="color: var(--success); font-weight: 600;"><img src="/magang/assets/images/centang.png" alt="Centang" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Laporan Telah Di-ACC!</span>
                                                    <?php if (empty($l['file_pdf'])): ?>
                                                        <span class="text-muted" style="font-size: 0.85rem;">Silakan upload versi final dalam format PDF.</span>
                                                        <button class="btn btn-sm btn-success" onclick="uploadPdfLaporan(<?= $l['id'] ?>)">Upload Final PDF <img src="/magang/assets/images/file.png" alt="File" style="width: 14px; height: 14px; vertical-align: middle; margin-left: 4px;"></button>
                                                    <?php else: ?>
                                                        <span class="text-muted" style="font-size: 0.85rem;">File Final (PDF) berhasil diunggah.</span>
                                                        <a href="/magang/user/view_pdf.php?file=<?= urlencode($l['file_pdf']) ?>" 
                                                           target="_blank" class="btn btn-sm btn-primary" style="font-size: 0.8rem;">
                                                           <img src="/magang/assets/images/lihat.png" alt="Lihat" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Lihat PDF Final
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endif; ?>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Riwayat Laporan Semua Peserta -->
                <div style="margin-top: 32px;">
                    <div class="toolbar">
                        <h3><img src="/magang/assets/images/laporan.png" alt="Riwayat" style="width: 24px; height: 24px; vertical-align: middle; margin-right: 8px;"> Riwayat Laporan Semua Peserta Magang</h3>
                    </div>
                    <div class="card">
                        <div class="card-body no-padding">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Nama Peserta</th>
                                            <th>NIM / NIS</th>
                                            <th>Instansi</th>
                                            <th>Judul Laporan</th>
                                            <th>Departemen</th>
                                            <th>Jenjang</th>
                                            <th>Periode Pengajuan</th>
                                            <th>Periode Aktual</th>
                                            <th>Tgl Upload</th>
                                            <th>File</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($semuaLaporan)): ?>
                                        <tr>
                                            <td colspan="9">
                                                <div class="empty-state">
                                                    <div class="empty-icon"><img src="/magang/assets/images/laporan.png" alt="Riwayat" style="width: 48px; height: 48px;"></div>
                                                    <h4>Belum ada riwayat laporan</h4>
                                                    <p>Belum ada peserta yang mengirim laporan</p>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php else: ?>
                                            <?php foreach ($semuaLaporan as $i => $sl): ?>
                                            <tr>
                                                <td><?= $i + 1 ?></td>
                                                <td><strong><?= htmlspecialchars($sl['nama_peserta']) ?></strong></td>
                                                <td><?= htmlspecialchars($sl['nim'] ?? '-') ?></td>
                                                <td><?= htmlspecialchars($sl['instansi']) ?></td>
                                                <td><?= htmlspecialchars($sl['judul']) ?></td>
                                                <td><?= htmlspecialchars($sl['departemen'] ?: '-') ?></td>
                                                <td><span class="badge badge-<?= $sl['jenjang'] === 'SMK' ? 'info' : 'primary' ?>"><?= $sl['jenjang'] ?></span></td>
                                                <td><?= formatTanggalSingkat($sl['tgl_daftar']) ?> - <?= formatTanggalSingkat($sl['p_tgl_selesai']) ?></td>
                                                <td><?= ($sl['tgl_mulai_magang'] && $sl['tgl_selesai_magang'] && $sl['tgl_mulai_magang'] !== '0000-00-00') ? formatTanggalSingkat($sl['tgl_mulai_magang']) . ' - ' . formatTanggalSingkat($sl['tgl_selesai_magang']) : 'Belum diset' ?></td>
                                                <td><?= formatTanggalSingkat(date('Y-m-d', strtotime($sl['created_at']))) ?></td>
                                                <td>
                                                    <a href="/magang/user/view_pdf.php?file=<?= urlencode($sl['file_pdf']) ?>" 
                                                       target="_blank" class="btn btn-sm btn-primary" title="Lihat Dokumen">
                                                        <img src="/magang/assets/images/lihat.png" alt="Lihat" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Lihat PDF
                                                    </a>
                                                </td>
                                                <td><?= badgeLaporan($sl['status']) ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Laporan -->
    <div class="modal-overlay" id="modalTambahLaporan">
        <div class="modal">
            <div class="modal-header">
                <h3><img src="/magang/assets/images/tambah.png" alt="Upload" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Upload Laporan Baru</h3>
                <button class="modal-close" onclick="closeModal('modalTambahLaporan')">✕</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="tambah">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Judul Laporan</label>
                        <input type="text" name="judul" class="form-control" placeholder="Masukkan judul laporan" required>
                    </div>
                    <div class="form-group">
                        <label>Departemen (PIC)</label>
                        <select name="departemen" class="form-control" required>
                            <option value="">-- Pilih Departemen --</option>
                            <?php foreach ($jabatanList as $j): ?>
                                <option value="<?= htmlspecialchars($j) ?>" <?= ($peserta['departemen'] == $j) ? 'selected' : '' ?>><?= htmlspecialchars($j) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small style="color: var(--text-muted); font-size: 0.78rem;">Laporan akan dikirim ke PIC pada departemen ini.</small>
                    </div>

                    <div class="form-group">
                        <label><img src="/magang/assets/images/file.png" alt="File" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Upload File Laporan (Word)</label>
                        <input type="file" name="file_laporan" class="form-control" accept=".doc,.docx" required>
                        <small style="color: var(--text-muted); font-size: 0.78rem;">Format: DOC, DOCX. Maks 10MB</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalTambahLaporan')">Batal</button>
                    <button type="submit" class="btn btn-primary">Kirim Laporan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Laporan -->
    <div class="modal-overlay" id="modalEditLaporan">
        <div class="modal">
            <div class="modal-header">
                <h3><img src="/magang/assets/images/edit.png" alt="Edit" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Edit Laporan</h3>
                <button class="modal-close" onclick="closeModal('modalEditLaporan')">✕</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editUserLaporanId">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Judul Laporan</label>
                        <input type="text" name="judul" id="editUserLaporanJudul" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Departemen (PIC)</label>
                        <select name="departemen" id="editUserLaporanDepartemen" class="form-control" required>
                            <option value="">-- Pilih Departemen --</option>
                            <?php foreach ($jabatanList as $j): ?>
                                <option value="<?= htmlspecialchars($j) ?>"><?= htmlspecialchars($j) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><img src="/magang/assets/images/file.png" alt="File" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Ganti File Laporan (Word - Opsional)</label>
                        <input type="file" name="file_laporan" class="form-control" accept=".doc,.docx">
                        <small style="color: var(--text-muted); font-size: 0.78rem;">Hanya format Word (.doc, .docx). Kosongkan jika tidak ingin mengganti file</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalEditLaporan')">Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Upload PDF -->
    <div class="modal-overlay" id="modalUploadPdf">
        <div class="modal">
            <div class="modal-header">
                <h3><img src="/magang/assets/images/file.png" alt="File" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Upload PDF Final</h3>
                <button class="modal-close" onclick="closeModal('modalUploadPdf')">✕</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload_pdf">
                <input type="hidden" name="id" id="uploadPdfId">
                <div class="modal-body">
                    <p style="margin-bottom: 15px; font-size: 0.9rem; color: var(--text-muted);">
                        Laporan Anda telah di-ACC. Silakan upload versi akhir laporan ini dalam bentuk <strong>PDF</strong>. File ini akan menjadi file permanen yang tampil di Riwayat Laporan dan tidak dapat diedit lagi.
                    </p>
                    <div class="form-group">
                        <label><img src="/magang/assets/images/file.png" alt="File" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> File PDF</label>
                        <input type="file" name="file_pdf" class="form-control" accept=".pdf" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalUploadPdf')">Batal</button>
                    <button type="submit" class="btn btn-success">Upload PDF</button>
                </div>
            </form>
        </div>
    </div>

    <script src="/magang/assets/js/script.js"></script>
    <script>
    function editLaporanUser(data) {
        document.getElementById('editUserLaporanId').value = data.id;
        document.getElementById('editUserLaporanJudul').value = data.judul;
        
        const departemenSelect = document.getElementById('editUserLaporanDepartemen');
        let depFound = false;
        for (let i = 0; i < departemenSelect.options.length; i++) {
            if (departemenSelect.options[i].value === data.departemen) {
                depFound = true;
                break;
            }
        }
        if (!depFound && data.departemen) {
            const opt = document.createElement('option');
            opt.value = data.departemen;
            opt.text = data.departemen;
            departemenSelect.add(opt);
        }
        departemenSelect.value = data.departemen || '';
        

        openModal('modalEditLaporan');
    }

    function uploadPdfLaporan(id) {
        document.getElementById('uploadPdfId').value = id;
        openModal('modalUploadPdf');
    }
    </script>
</body>
</html>
