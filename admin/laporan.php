<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';
requireAdmin();

$pageTitle = 'Manajemen Laporan';

// Proses aksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $id_peserta = (int)$_POST['id_peserta'];
        $judul = sanitize($_POST['judul']);
        $jenjang = sanitize($_POST['jenjang']);
        $tingkat = ($jenjang === 'Kuliah') ? sanitize($_POST['tingkat'] ?? '-') : '-';
        $tgl_mulai = sanitize($_POST['tgl_mulai']);
        $tgl_selesai = sanitize($_POST['tgl_selesai']);
        
        $stmt = $pdo->prepare("INSERT INTO laporan (id_peserta, judul, jenjang, tingkat, tgl_mulai, tgl_selesai) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id_peserta, $judul, $jenjang, $tingkat, $tgl_mulai, $tgl_selesai]);
        
        $nama = $pdo->query("SELECT nama FROM peserta WHERE id=$id_peserta")->fetchColumn();
        logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Menambahkan laporan untuk: $nama - $judul");
        setFlash('success', "Laporan berhasil ditambahkan!");
        redirect('/magang/admin/laporan.php');
    }

    if ($action === 'edit') {
        $id = (int)$_POST['id'];
        $id_peserta = (int)$_POST['id_peserta'];
        
        // Data Peserta
        $nama = sanitize($_POST['nama']);
        $nim = sanitize($_POST['nim']);
        $jurusan = sanitize($_POST['jurusan']);

        // Data Laporan
        $judul = sanitize($_POST['judul']);
        $jenjang = sanitize($_POST['jenjang']);
        $tingkat = ($jenjang === 'Kuliah') ? sanitize($_POST['tingkat'] ?? '-') : '-';
        $tgl_mulai = sanitize($_POST['tgl_mulai']);
        $tgl_selesai = sanitize($_POST['tgl_selesai']);
        $created_at = sanitize($_POST['created_at']) . ' 12:00:00';
        $status = sanitize($_POST['status']);

        // Update Peserta
        $stmtPeserta = $pdo->prepare("UPDATE peserta SET nama=?, nim=?, jurusan=? WHERE id=?");
        $stmtPeserta->execute([$nama, $nim, $jurusan, $id_peserta]);

        // Update Laporan & File
        $file_laporan_query = "";
        $params = [$judul, $jenjang, $tingkat, $tgl_mulai, $tgl_selesai, $created_at, $status];

        $departemen_laporan = sanitize($_POST['departemen']);
        
        if (isset($_FILES['file_laporan']) && $_FILES['file_laporan']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['file_laporan']['name'], PATHINFO_EXTENSION);
            $newFileName = 'laporan_' . $id_peserta . '_' . time() . '.' . $ext;
            $uploadDir = __DIR__ . '/../uploads/laporan/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            move_uploaded_file($_FILES['file_laporan']['tmp_name'], $uploadDir . $newFileName);
            
            $file_laporan_query = ", file_laporan=?";
            $params[] = $newFileName;
        }

        $params[] = $departemen_laporan;
        $params[] = $id;

        $stmt = $pdo->prepare("UPDATE laporan SET judul=?, jenjang=?, tingkat=?, tgl_mulai=?, tgl_selesai=?, created_at=?, status=? $file_laporan_query, departemen=? WHERE id=?");
        $stmt->execute($params);

        logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Mengedit laporan dan data peserta ID: $id_peserta");
        setFlash('success', "Seluruh data laporan berhasil diperbarui!");
        redirect('/magang/admin/laporan.php');
    }

    if ($action === 'validasi') {
        $id = (int)$_POST['id'];
        $status = sanitize($_POST['status']);
        $catatan = sanitize($_POST['catatan'] ?? '');

        if ($status === 'invalid') {
            $file_revisi = null;
            if (isset($_FILES['file_revisi']) && $_FILES['file_revisi']['error'] === UPLOAD_ERR_OK) {
                $ext = pathinfo($_FILES['file_revisi']['name'], PATHINFO_EXTENSION);
                $file_revisi = 'revisi_' . $id . '_' . time() . '.' . $ext;
                $uploadDir = __DIR__ . '/../uploads/laporan/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                move_uploaded_file($_FILES['file_revisi']['tmp_name'], $uploadDir . $file_revisi);
            }
            $pdo->prepare("UPDATE laporan SET status=?, file_revisi=? WHERE id=?")->execute([$status, $file_revisi, $id]);
        } else {
            // Jika valid, kita tidak perlu file_revisi lagi
            $pdo->prepare("UPDATE laporan SET status=?, file_revisi=NULL WHERE id=?")->execute([$status, $id]);
        }

        logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Mengubah status laporan ID: $id menjadi $status");
        setFlash('success', "Status laporan berhasil diperbarui menjadi $status!");
        redirect('/magang/admin/laporan.php');
    }

    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $pdo->prepare("DELETE FROM laporan WHERE id=?")->execute([$id]);
        logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Menghapus laporan ID: $id");
        setFlash('danger', "Laporan telah dihapus.");
        redirect('/magang/admin/laporan.php');
    }
}

// Ambil data laporan
$search = $_GET['search'] ?? '';
$filterKategori = $_GET['jenjang'] ?? '';
$filterStatus = $_GET['status'] ?? '';

$sql = "SELECT l.*, p.nama, p.nim, p.jurusan 
        FROM laporan l 
        JOIN peserta p ON l.id_peserta = p.id 
        WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (p.nama LIKE ? OR l.judul LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($filterKategori) {
    if (in_array($filterKategori, ['D1','D2','D3','D4','S1','S2'])) {
        $sql .= " AND l.tingkat = ?";
    } else {
        $sql .= " AND l.jenjang = ?";
    }
    $params[] = $filterKategori;
}
if ($filterStatus) {
    $sql .= " AND l.status = ?";
    $params[] = $filterStatus;
}

$sql .= " ORDER BY COALESCE(l.parent_id, l.id) DESC, l.created_at ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$laporanList = $stmt->fetchAll();

// Daftar Departemen gabungan dari PIC dan Peserta untuk dropdown
$stmtJabatan = $pdo->query("
    SELECT DISTINCT dept FROM (
        SELECT jabatan as dept FROM pic WHERE jabatan IS NOT NULL AND jabatan != ''
        UNION
        SELECT departemen as dept FROM peserta WHERE departemen IS NOT NULL AND departemen != ''
    ) as combined_dept
    ORDER BY dept ASC
");
$jabatanList = $stmtJabatan->fetchAll(PDO::FETCH_COLUMN);

// Kategorikan laporan
$laporanPending = [];
$laporanSelesai = [];
foreach ($laporanList as $l) {
    if ($l['status'] === 'valid') {
        $laporanSelesai[] = $l;
    } else {
        $laporanPending[] = $l;
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Laporan - MagangKu</title>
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
                    <div class="toolbar-left">
                        <div class="search-box">
                            <span class="search-icon"><img src="/magang/assets/images/cari.png" alt="Cari" style="width: 16px; height: 16px; vertical-align: middle;"></span>
                            <input type="text" placeholder="Cari nama / judul..." 
                                   value="<?= htmlspecialchars($search) ?>"
                                   onkeyup="searchLaporan(this.value)">
                        </div>
                        <select class="filter-select" onchange="filterLaporan('jenjang', this.value)">
                            <option value="">Semua Jenjang</option>
                            <option value="SMK" <?= $filterKategori === 'SMK' ? 'selected' : '' ?>>SMK</option>
                            <option value="D1" <?= $filterKategori === 'D1' ? 'selected' : '' ?>>D1</option>
                            <option value="D2" <?= $filterKategori === 'D2' ? 'selected' : '' ?>>D2</option>
                            <option value="D3" <?= $filterKategori === 'D3' ? 'selected' : '' ?>>D3</option>
                            <option value="D4" <?= $filterKategori === 'D4' ? 'selected' : '' ?>>D4</option>
                            <option value="S1" <?= $filterKategori === 'S1' ? 'selected' : '' ?>>S1</option>
                            <option value="S2" <?= $filterKategori === 'S2' ? 'selected' : '' ?>>S2</option>
                        </select>

                        <select class="filter-select" onchange="filterLaporan('status', this.value)">
                            <option value="">Semua Status</option>
                            <option value="valid" <?= $filterStatus === 'valid' ? 'selected' : '' ?>>Valid</option>
                            <option value="invalid" <?= $filterStatus === 'invalid' ? 'selected' : '' ?>>Invalid</option>
                            <option value="menunggu" <?= $filterStatus === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                        </select>
                    </div>
                </div>

                <!-- Tabel Laporan Pending & Revisi -->
                <div class="card" style="margin-bottom: 40px;">
                    <div class="card-header" style="background: #fff8f1;">
                        <h3 style="text-align: left; margin: 0;">Daftar Laporan Perlu Diproses (Menunggu & Jenjang Revisi)</h3>
                    </div>
                    <div class="card-body no-padding">
                        <div class="table-responsive">
                            <table class="table" id="tableLaporanPending">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Peserta</th>
                                        <th>NIM / NIS</th>
                                        <th>Jurusan</th>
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
                                    <?php if (empty($laporanPending)): ?>
                                    <tr>
                                        <td colspan="10">
                                            <div class="empty-state">
                                                <div class="empty-icon"><img src="/magang/assets/images/centang.png" alt="Selesai" style="width: 48px; height: 48px;"></div>
                                                <h4>Semua laporan sudah diproses</h4>
                                                <p>Tidak ada laporan yang menunggu validasi saat ini.</p>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($laporanPending as $i => $l): ?>
                                        <tr>
                                            <td><?= $i + 1 ?></td>
                                            <td>
                                                <div class="user-info">
                                                    <div class="user-avatar"><?= strtoupper(substr($l['nama'], 0, 1)) ?></div>
                                                    <div>
                                                        <div class="user-name"><?= htmlspecialchars($l['nama']) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars($l['nim'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($l['jurusan']) ?></td>
                                            <td><?= htmlspecialchars($l['judul']) ?></td>
                                            <td><?= htmlspecialchars($l['departemen'] ?: '-') ?></td>
                                            <td><?= htmlspecialchars($l['jenjang']) ?></td>
                                            <td>
                                                <span class="badge badge-<?= $l['jenjang'] === 'Kuliah' ? 'primary' : 'info' ?>">
                                                    <?= htmlspecialchars($l['tingkat']) ?>
                                                </span>
                                            </td>
                                            <td><?= formatTanggalSingkat($l['tgl_mulai']) ?></td>
                                            <td><?= formatTanggalSingkat($l['tgl_selesai']) ?></td>
                                            <td><?= formatTanggalSingkat(date('Y-m-d', strtotime($l['created_at']))) ?></td>
                                            <td>
                                                <?php if (!empty($l['file_laporan'])): ?>
                                                    <a href="/magang/uploads/laporan/<?= htmlspecialchars($l['file_laporan']) ?>" 
                                                       target="_blank" class="btn btn-sm btn-secondary" title="Download File">
                                                        <img src="/magang/assets/images/file.png" alt="File" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> <?= strtoupper(pathinfo($l['file_laporan'], PATHINFO_EXTENSION)) ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted" style="font-size:0.8rem;">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= badgeLaporan($l['status']) ?></td>
                                            <td>
                                                <div class="action-btns">
                                                    <?php if ($l['status'] === 'menunggu'): ?>
                                                    <button type="button" class="btn btn-sm btn-primary" 
                                                            onclick="validasiLaporan(<?= htmlspecialchars(json_encode($l)) ?>)">
                                                        <img src="/magang/assets/images/pengaturan.png" alt="Proses" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Proses Validasi
                                                    </button>
                                                    <?php endif; ?>
                                                        <button type="button" class="btn btn-sm btn-info" 
                                                                onclick="editLaporan(<?= htmlspecialchars(json_encode($l)) ?>)"><img src="/magang/assets/images/edit.png" alt="Edit" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Edit</button>
                                                        <form method="POST" onsubmit="return confirmDelete()">
                                                            <input type="hidden" name="action" value="hapus">
                                                            <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger"><img src="/magang/assets/images/sampah.png" alt="Hapus" style="width: 16px; height: 16px; vertical-align: middle;"></button>
                                                        </form>
                                                </div>
                                            </td>

                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Tabel Laporan Selesai / ACC -->
                <div class="card">
                    <div class="card-header" style="background: #f0fdf4;">
                        <h3 style="text-align: left; margin: 0;">Daftar Laporan Selesai (Sudah Di-ACC)</h3>
                    </div>
                    <div class="card-body no-padding">
                        <div class="table-responsive">
                            <table class="table" id="tableLaporanSelesai">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Peserta</th>
                                        <th>NIM / NIS</th>
                                        <th>Jurusan</th>
                                        <th>Judul Laporan</th>
                                        <th>Departemen</th>
                                        <th>Periode Pengajuan</th>
                                        <th>Periode Aktual</th>
                                        <th>Tgl Upload</th>
                                        <th>File Word</th>
                                        <th>File PDF (Final)</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($laporanSelesai)): ?>
                                    <tr>
                                        <td colspan="8">
                                            <div class="empty-state">
                                                <div class="empty-icon"><img src="/magang/assets/images/file.png" alt="File" style="width: 48px; height: 48px;"></div>
                                                <h4>Belum ada laporan yang di-ACC</h4>
                                                <p>Laporan yang sudah disetujui akan muncul di sini.</p>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($laporanSelesai as $i => $l): ?>
                                        <tr>
                                            <td><?= $i + 1 ?></td>
                                            <td>
                                                <div class="user-info">
                                                    <div class="user-avatar"><?= strtoupper(substr($l['nama'], 0, 1)) ?></div>
                                                    <div class="user-name"><?= htmlspecialchars($l['nama']) ?></div>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars($l['nim'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($l['jurusan']) ?></td>
                                            <td><?= htmlspecialchars($l['judul']) ?></td>
                                            <td><?= htmlspecialchars($l['departemen'] ?: '-') ?></td>
                                            <td><?= formatTanggalSingkat($l['tgl_mulai']) ?></td>
                                            <td><?= formatTanggalSingkat($l['tgl_selesai']) ?></td>
                                            <td><?= formatTanggalSingkat(date('Y-m-d', strtotime($l['created_at']))) ?></td>
                                            <td>
                                                <a href="/magang/uploads/laporan/<?= htmlspecialchars($l['file_laporan']) ?>" target="_blank" class="btn btn-sm btn-secondary"><img src="/magang/assets/images/file.png" alt="File" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> DOCX</a>
                                            </td>
                                            <td>
                                                <?php if (!empty($l['file_pdf'])): ?>
                                                    <a href="/magang/user/view_pdf.php?file=<?= urlencode($l['file_pdf']) ?>" 
                                                       target="_blank" class="btn btn-sm btn-primary">
                                                        <img src="/magang/assets/images/lihat.png" alt="Lihat" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Lihat PDF Final
                                                    </a>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Menunggu PDF</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= badgeLaporan($l['status']) ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-info" onclick="editLaporan(<?= htmlspecialchars(json_encode($l)) ?>)"><img src="/magang/assets/images/edit.png" alt="Edit" style="width: 16px; height: 16px; vertical-align: middle;"></button>
                                            </td>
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



    <!-- Modal Edit Laporan -->
    <div class="modal-overlay" id="modalEditLaporan">
        <div class="modal">
            <div class="modal-header">
                <h3><img src="/magang/assets/images/edit.png" alt="Edit" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Edit Laporan</h3>
                <button class="modal-close" onclick="closeModal('modalEditLaporan')">✕</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editLaporanId">
                <input type="hidden" name="id_peserta" id="editLaporanIdPeserta">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Nama Peserta</label>
                            <input type="text" name="nama" id="editLaporanNama" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>NIM / NIS</label>
                            <input type="text" name="nim" id="editLaporanNim" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Jurusan</label>
                        <input type="text" name="jurusan" id="editLaporanJurusan" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Judul Laporan</label>
                        <input type="text" name="judul" id="editLaporanJudul" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Departemen</label>
                        <select name="departemen" id="editLaporanDepartemen" class="form-control" required>
                            <option value="">-- Pilih Departemen --</option>
                            <?php foreach ($jabatanList as $j): ?>
                                <option value="<?= htmlspecialchars($j) ?>"><?= htmlspecialchars($j) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Jenjang</label>
                        <select name="jenjang" id="editLaporanJenjang" class="form-control" required onchange="handleJenjangChangeLaporan(this.value)">
                            <option value="SMK">SMK</option>
                            <option value="Kuliah">Kuliah</option>
                        </select>
                    </div>
                    <div id="wrapper_edit_tingkat" class="form-group" style="display:none;">
                        <label>Tingkat (Kuliah)</label>
                        <select name="tingkat" id="editLaporanTingkat" class="form-control">
                            <option value="D1">D1</option>
                            <option value="D2">D2</option>
                            <option value="D3">D3</option>
                            <option value="D4">D4</option>
                            <option value="S1">S1</option>
                            <option value="S2">S2</option>
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Periode Pengajuan</label>
                            <input type="date" name="tgl_mulai" id="editLaporanTglMulai" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Periode Aktual</label>
                            <input type="date" name="tgl_selesai" id="editLaporanTglSelesai" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Tanggal Upload</label>
                            <input type="date" name="created_at" id="editLaporanCreatedAt" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Ganti File Laporan (Opsional)</label>
                            <input type="file" name="file_laporan" class="form-control" accept=".doc,.docx,.pdf">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Status Laporan</label>
                        <select name="status" id="editLaporanStatus" class="form-control" required>
                            <option value="menunggu">Menunggu</option>
                            <option value="invalid">Revisi (Invalid)</option>
                            <option value="valid">Selesai / ACC (Valid)</option>
                        </select>
                        <small class="text-muted">Gunakan ini jika Anda perlu memperbaiki status laporan yang salah secara manual.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalEditLaporan')">Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Validasi Laporan -->
    <div class="modal-overlay" id="modalValidasiLaporan">
        <div class="modal">
            <div class="modal-header">
                <h3><img src="/magang/assets/images/pengaturan.png" alt="Proses" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Proses Laporan Peserta</h3>
                <button class="modal-close" onclick="closeModal('modalValidasiLaporan')">✕</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="validasi">
                <input type="hidden" name="id" id="valLaporanId">
                <div class="modal-body">
                    <div style="margin-bottom: 15px; padding: 10px; background: #f8fafc; border-radius: 6px; border: 1px solid #e2e8f0;">
                        <p style="margin-bottom: 5px;"><strong>Judul Laporan:</strong> <span id="valLaporanJudul"></span></p>
                        <p style="margin-bottom: 5px;"><strong>Departemen:</strong> <span id="valLaporanDepartemen"></span></p>
                        <p style="margin-bottom: 5px;"><strong>Periode Pengajuan:</strong> <span id="valLaporanMulai"></span></p>
                        <p style="margin-bottom: 0;"><strong>Periode Aktual:</strong> <span id="valLaporanSelesai"></span></p>
                    </div>
                    <div class="form-group">
                        <label>Status Keputusan</label>
                        <select name="status" id="valLaporanStatus" class="form-control" required onchange="toggleRevisiField(this.value)">
                            <option value="">-- Pilih Status --</option>
                            <option value="valid">ACC (Valid)</option>
                            <option value="invalid">Revisi (Invalid)</option>
                        </select>
                    </div>
                    <div class="form-group" id="revisiField" style="display: none; padding: 10px; background: #fff3cd; border-radius: 6px; border: 1px solid #ffeeba;">
                        <label style="color: #856404; font-weight: bold;">Upload File Revisi (Word)</label>
                        <p style="font-size: 0.85rem; color: #856404; margin-bottom: 8px;">Upload file dokumen (.doc, .docx) yang sudah diberi coretan/tanda revisi agar peserta bisa memperbaikinya.</p>
                        <input type="file" name="file_revisi" class="form-control" accept=".doc,.docx">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalValidasiLaporan')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Keputusan</button>
                </div>
            </form>
        </div>
    </div>

    <script src="/magang/assets/js/script.js"></script>
    <script>
    function searchLaporan(val) {
        const url = new URL(window.location);
        url.searchParams.set('search', val);
        if (!val) url.searchParams.delete('search');
        clearTimeout(window._searchTimeout);
        window._searchTimeout = setTimeout(() => { window.location = url; }, 500);
    }

    function filterLaporan(key, val) {
        const url = new URL(window.location);
        url.searchParams.set(key, val);
        if (!val) url.searchParams.delete(key);
        window.location = url;
    }

    function editLaporan(data) {
        document.getElementById('editLaporanId').value = data.id;
        document.getElementById('editLaporanIdPeserta').value = data.id_peserta;
        document.getElementById('editLaporanNama').value = data.nama;
        document.getElementById('editLaporanNim').value = data.nim || '';
        document.getElementById('editLaporanJurusan').value = data.jurusan;
        document.getElementById('editLaporanJudul').value = data.judul;
        
        const departemenSelect = document.getElementById('editLaporanDepartemen');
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

        document.getElementById('editLaporanJenjang').value = data.jenjang;
        
        handleJenjangChangeLaporan(data.jenjang);
        if (data.jenjang === 'Kuliah') {
            document.getElementById('editLaporanTingkat').value = data.tingkat;
        }

        document.getElementById('editLaporanTglMulai').value = data.tgl_mulai;
        document.getElementById('editLaporanTglSelesai').value = data.tgl_selesai;
        
        let dateObj = new Date(data.created_at);
        document.getElementById('editLaporanCreatedAt').value = dateObj.toISOString().split('T')[0];
        
        document.getElementById('editLaporanStatus').value = data.status;
        openModal('modalEditLaporan');
    }

    function handleJenjangChangeLaporan(val) {
        const wrapper = document.getElementById('wrapper_edit_tingkat');
        const detail = document.getElementById('editLaporanTingkat');
        if (val === 'Kuliah') {
            wrapper.style.display = 'block';
            detail.required = true;
        } else {
            wrapper.style.display = 'none';
            detail.required = false;
            detail.value = '';
        }
    }

    function validasiLaporan(data) {
        function formatTanggal(dateStr) {
            if (!dateStr) return '-';
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
            const d = new Date(dateStr);
            return d.getDate() + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
        }

        document.getElementById('valLaporanId').value = data.id;
        document.getElementById('valLaporanJudul').innerText = data.judul;
        document.getElementById('valLaporanDepartemen').innerText = data.departemen || '-';
        document.getElementById('valLaporanMulai').innerText = formatTanggal(data.tgl_mulai);
        document.getElementById('valLaporanSelesai').innerText = formatTanggal(data.tgl_selesai);

        document.getElementById('valLaporanStatus').value = '';
        toggleRevisiField('');
        openModal('modalValidasiLaporan');
    }

    function toggleRevisiField(status) {
        const field = document.getElementById('revisiField');
        if (status === 'invalid') {
            field.style.display = 'block';
            field.querySelector('input').setAttribute('required', 'required');
        } else {
            field.style.display = 'none';
            field.querySelector('input').removeAttribute('required');
        }
    }
    </script>
</body>
</html>
