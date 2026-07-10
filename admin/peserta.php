<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';
requireAdmin();

$pageTitle = 'Manajemen Peserta';

// Proses aksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Tambah peserta baru
    if ($action === 'tambah') {
        $nama = sanitize($_POST['nama']);
        $no_hp = sanitize($_POST['no_hp']);
        $email = sanitize($_POST['email']);
        $alamat = sanitize($_POST['alamat']);
        $password = password_hash('password', PASSWORD_DEFAULT);

        $nim = sanitize($_POST['nim'] ?? '');
        $semester = sanitize($_POST['semester'] ?? '');
        $durasi = sanitize($_POST['durasi'] ?? '');
        $departemen = sanitize($_POST['departemen'] ?? '');

        $instansi = sanitize($_POST['instansi']);
        $jurusan = sanitize($_POST['jurusan']);
        $jenjang = sanitize($_POST['jenjang_kategori']);
        $tingkat = ($jenjang === 'Kuliah') ? sanitize($_POST['jenjang_detail'] ?? '-') : '-';
        $tgl_daftar = sanitize($_POST['tgl_daftar']);
        $tgl_selesai = sanitize($_POST['tgl_selesai']);

        $tgl_mulai_magang = sanitize($_POST['tgl_mulai_magang'] ?? '');
        $tgl_selesai_magang = sanitize($_POST['tgl_selesai_magang'] ?? '');



        // Handle File Uploads
        $proposalPath = NULL;
        $fileLainnyaPath = NULL;

        if (!is_dir('../uploads/proposals')) {
            mkdir('../uploads/proposals', 0777, true);
        }

        if (isset($_FILES['proposal_magang']) && $_FILES['proposal_magang']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['proposal_magang']['name'], PATHINFO_EXTENSION);
            $filename = 'proposal_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $target = '../uploads/proposals/' . $filename;
            if (move_uploaded_file($_FILES['proposal_magang']['tmp_name'], $target)) {
                $proposalPath = 'uploads/proposals/' . $filename;
            }
        }

        if (isset($_FILES['file_lainnya']) && $_FILES['file_lainnya']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['file_lainnya']['name'], PATHINFO_EXTENSION);
            $filename = 'lainnya_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $target = '../uploads/proposals/' . $filename;
            if (move_uploaded_file($_FILES['file_lainnya']['tmp_name'], $target)) {
                $fileLainnyaPath = 'uploads/proposals/' . $filename;
            }
        }

        $stmt = $pdo->prepare("INSERT INTO peserta (nama, nim, no_hp, email, alamat, password, instansi, departemen, jurusan, jenjang, tingkat, semester, durasi, tgl_daftar, tgl_selesai, tgl_mulai_magang, tgl_selesai_magang, proposal_magang, file_lainnya, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')");
        $stmt->execute([$nama, $nim, $no_hp, $email, $alamat, $password, $instansi, $departemen, $jurusan, $jenjang, $tingkat, $semester, $durasi, $tgl_daftar, $tgl_selesai, $tgl_mulai_magang, $tgl_selesai_magang, $proposalPath, $fileLainnyaPath]);

        logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Menambahkan peserta baru: $nama");
        setFlash('success', "Peserta $nama berhasil ditambahkan!");
        redirect('/magang/admin/peserta.php');
    }

    // Edit peserta
    if ($action === 'edit') {
        $id = (int)$_POST['id'];
        $nama = sanitize($_POST['nama']);
        $no_hp = sanitize($_POST['no_hp']);
        $email = sanitize($_POST['email']);
        $alamat = sanitize($_POST['alamat'] ?? '');
        $nim = sanitize($_POST['nim'] ?? '');
        $semester = sanitize($_POST['semester'] ?? '');
        $durasi = sanitize($_POST['durasi'] ?? '');
        $departemen = sanitize($_POST['departemen'] ?? '');
        $instansi = sanitize($_POST['instansi']);

        $jurusan = sanitize($_POST['jurusan']);
        $jenjang = sanitize($_POST['jenjang_kategori']);
        $tingkat = ($jenjang === 'Kuliah') ? sanitize($_POST['jenjang_detail'] ?? '-') : '-';
        $tgl_daftar = sanitize($_POST['tgl_daftar']);
        $tgl_selesai = sanitize($_POST['tgl_selesai']);

        $tgl_mulai_magang = sanitize($_POST['tgl_mulai_magang'] ?? '');
        $tgl_selesai_magang = sanitize($_POST['tgl_selesai_magang'] ?? '');



        // Fetch old data for files
        $old = $pdo->query("SELECT proposal_magang, file_lainnya, sk_penilaian, surat_pengantar, surat_balasan FROM peserta WHERE id=$id")->fetch();
        $proposalPath = !empty($_POST['hapus_proposal']) ? null : $old['proposal_magang'];
        $fileLainnyaPath = !empty($_POST['hapus_lainnya']) ? null : $old['file_lainnya'];
        $skPenilaianPath = !empty($_POST['hapus_sk']) ? null : $old['sk_penilaian'];
        $pengantarPath = !empty($_POST['hapus_pengantar']) ? null : $old['surat_pengantar'];
        $balasanPath = !empty($_POST['hapus_balasan']) ? null : $old['surat_balasan'];

        if (isset($_FILES['proposal_magang']) && $_FILES['proposal_magang']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['proposal_magang']['name'], PATHINFO_EXTENSION);
            $filename = 'proposal_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $target = '../uploads/proposals/' . $filename;
            if (move_uploaded_file($_FILES['proposal_magang']['tmp_name'], $target)) {
                $proposalPath = 'uploads/proposals/' . $filename;
            }
        }

        if (isset($_FILES['file_lainnya']) && $_FILES['file_lainnya']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['file_lainnya']['name'], PATHINFO_EXTENSION);
            $filename = 'lainnya_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $target = '../uploads/proposals/' . $filename;
            if (move_uploaded_file($_FILES['file_lainnya']['tmp_name'], $target)) {
                $fileLainnyaPath = 'uploads/proposals/' . $filename;
            }
        }

        if (isset($_FILES['surat_pengantar']) && $_FILES['surat_pengantar']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['surat_pengantar']['name'], PATHINFO_EXTENSION);
            $filename = 'pengantar_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $uploadDir = __DIR__ . '/../uploads/surat_pengantar/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            if (move_uploaded_file($_FILES['surat_pengantar']['tmp_name'], $uploadDir . $filename)) {
                $pengantarPath = 'uploads/surat_pengantar/' . $filename;
            }
        }

        if (isset($_FILES['surat_balasan']) && $_FILES['surat_balasan']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['surat_balasan']['name'], PATHINFO_EXTENSION);
            $filename = 'balasan_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $uploadDir = __DIR__ . '/../uploads/surat_balasan/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            if (move_uploaded_file($_FILES['surat_balasan']['tmp_name'], $uploadDir . $filename)) {
                $balasanPath = $filename; // stored as just filename in db
            }
        }

        if (isset($_FILES['sk_penilaian']) && $_FILES['sk_penilaian']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['sk_penilaian']['name'], PATHINFO_EXTENSION));
            $filename = 'sk_penilaian_' . $id . '_' . time() . '.' . $ext;
            $uploadDir = __DIR__ . '/../uploads/sk_penilaian/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            if (move_uploaded_file($_FILES['sk_penilaian']['tmp_name'], $uploadDir . $filename)) {
                $skPenilaianPath = $filename; // stored as just filename in db
            }
        }

        $stmt = $pdo->prepare("UPDATE peserta SET nama=?, nim=?, no_hp=?, email=?, alamat=?, instansi=?, departemen=?, jurusan=?, jenjang=?, tingkat=?, semester=?, durasi=?, tgl_daftar=?, tgl_selesai=?, tgl_mulai_magang=?, tgl_selesai_magang=?, proposal_magang=?, file_lainnya=?, sk_penilaian=?, surat_pengantar=?, surat_balasan=? WHERE id=?");
        $stmt->execute([$nama, $nim, $no_hp, $email, $alamat, $instansi, $departemen, $jurusan, $jenjang, $tingkat, $semester, $durasi, $tgl_daftar, $tgl_selesai, $tgl_mulai_magang, $tgl_selesai_magang, $proposalPath, $fileLainnyaPath, $skPenilaianPath, $pengantarPath, $balasanPath, $id]);



        logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Mengedit data peserta: $nama");
        setFlash('success', "Data peserta $nama berhasil diperbarui!");
        redirect('/magang/admin/peserta.php');
    }

    // Set Penempatan
    if ($action === 'pindah_departemen') {
        $id = (int)$_POST['id'];
        $departemen_select = sanitize($_POST['departemen_select'] ?? '');
        $departemen = ($departemen_select === '__NEW__') ? sanitize($_POST['departemen_baru'] ?? '') : $departemen_select;

        $stmt = $pdo->prepare("UPDATE peserta SET departemen=? WHERE id=?");
        $stmt->execute([$departemen, $id]);
        
        logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Memperbarui departemen peserta ID: $id");
        setFlash('success', "Departemen berhasil diperbarui!");
        redirect('/magang/admin/peserta.php');
    }

    // Setujui
    if ($action === 'setujui') {
        $id = (int)$_POST['id'];
        $suratBalasan = null;

        if (isset($_FILES['surat_balasan']) && $_FILES['surat_balasan']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['surat_balasan']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'pdf') {
                setFlash('danger', "Gagal menyetujui! Surat balasan harus berformat PDF.");
                redirect('/magang/admin/peserta.php');
            }
            $uploadDir = __DIR__ . '/../uploads/surat_balasan/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $suratBalasan = 'surat_persetujuan_' . $id . '_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['surat_balasan']['tmp_name'], $uploadDir . $suratBalasan);
            
            $pdo->prepare("UPDATE peserta SET status='disetujui', surat_balasan=? WHERE id=?")->execute([$suratBalasan, $id]);
            $nama = $pdo->query("SELECT nama FROM peserta WHERE id=$id")->fetchColumn();
            logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Menyetujui pendaftaran peserta: $nama");
            setFlash('success', "Peserta $nama telah disetujui dengan surat balasan.");
        } else {
            setFlash('danger', "Gagal menyetujui! Surat balasan wajib diupload.");
        }
        redirect('/magang/admin/peserta.php');
    }



    // Tolak
    if ($action === 'tolak') {
        $id = (int)$_POST['id'];
        $suratBalasan = null;

        if (isset($_FILES['surat_balasan']) && $_FILES['surat_balasan']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['surat_balasan']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'pdf') {
                setFlash('danger', "Gagal menolak! Surat balasan harus berformat PDF.");
                redirect('/magang/admin/peserta.php');
            }
            $uploadDir = __DIR__ . '/../uploads/surat_balasan/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $suratBalasan = 'surat_penolakan_' . $id . '_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['surat_balasan']['tmp_name'], $uploadDir . $suratBalasan);
            
            $pdo->prepare("UPDATE peserta SET status='ditolak', surat_balasan=? WHERE id=?")->execute([$suratBalasan, $id]);
            $nama = $pdo->query("SELECT nama FROM peserta WHERE id=$id")->fetchColumn();
            logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Menolak pendaftaran peserta: $nama");
            setFlash('warning', "Peserta $nama telah ditolak dengan surat balasan.");
        } else {
            setFlash('danger', "Gagal menolak! Surat balasan penolakan wajib diupload.");
        }
        redirect('/magang/admin/peserta.php');
    }



    // Hapus
    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $nama = $pdo->query("SELECT nama FROM peserta WHERE id=$id")->fetchColumn();
        $pdo->prepare("DELETE FROM peserta WHERE id=?")->execute([$id]);
        logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Menghapus peserta: $nama");
        setFlash('danger', "Peserta $nama telah dihapus.");
        redirect('/magang/admin/peserta.php');
    }

    // Tandai Selesai Magang
    if ($action === 'selesai') {
        $id = (int)$_POST['id'];
        $skPenilaian = null;

        if (isset($_FILES['sk_penilaian']) && $_FILES['sk_penilaian']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['sk_penilaian']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'pdf') {
                setFlash('danger', "Gagal menyelesaikan! SK / Form Penilaian harus berformat PDF.");
                redirect('/magang/admin/peserta.php');
            }
            $uploadDir = __DIR__ . '/../uploads/sk_penilaian/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $skPenilaian = 'sk_penilaian_' . $id . '_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['sk_penilaian']['tmp_name'], $uploadDir . $skPenilaian);
        } else {
            setFlash('danger', "Gagal: SK / Form Penilaian wajib diunggah.");
            redirect('/magang/admin/peserta.php');
        }

        $stmt = $pdo->prepare("SELECT nama, status FROM peserta WHERE id=?");
        $stmt->execute([$id]);
        $p = $stmt->fetch();
        if ($p && $p['status'] === 'disetujui') {
            $pdo->prepare("UPDATE peserta SET status='selesai', sk_penilaian=? WHERE id=?")->execute([$skPenilaian, $id]);
            logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Menandai peserta selesai magang: " . $p['nama']);
            setFlash('success', "Peserta " . $p['nama'] . " telah ditandai selesai magang dengan SK / Penilaian.");
        } else {
            setFlash('danger', "Gagal: hanya peserta berstatus Disetujui yang dapat ditandai selesai.");
        }
        redirect('/magang/admin/peserta.php');
    }
}

// Ambil data peserta
$search = $_GET['search'] ?? '';
$filter = $_GET['jenjang'] ?? '';

$sql = "SELECT p.* 
        FROM peserta p 
        WHERE p.status != 'selesai'";
$params = [];

if ($search) {
    $sql .= " AND p.nama LIKE ?";
    $params[] = "%$search%";
}
if ($filter) {
    $sql .= " AND p.jenjang = ?";
    $params[] = $filter;
}

$sql .= " ORDER BY p.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pesertaList = $stmt->fetchAll();

// Ambil daftar departemen unik dari tabel pic dan peserta untuk dropdown departemen
$stmtDept = $pdo->query("
    SELECT DISTINCT departemen FROM (
        SELECT jabatan AS departemen FROM pic WHERE jabatan IS NOT NULL AND jabatan != '' AND jabatan != '-' AND LENGTH(jabatan) > 1
        UNION
        SELECT departemen FROM peserta WHERE departemen IS NOT NULL AND departemen != '' AND departemen != '-' AND LENGTH(departemen) > 1
    ) AS combined_dept ORDER BY departemen ASC
");
$departemenList = $stmtDept->fetchAll(PDO::FETCH_COLUMN);

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Peserta - MagangKu</title>
    <link rel="stylesheet" href="/magang/assets/css/style.css">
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
                    <div class="toolbar-left" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">

                        <div class="search-box">
                            <span class="search-icon"><img src="/magang/assets/images/cari.png" alt="Cari" style="width:16px;height:16px;vertical-align:middle;"></span>
                            <input type="text" id="searchPeserta" placeholder="Cari nama peserta..."
                                   value="<?= htmlspecialchars($search) ?>"
                                   onkeyup="searchForm(this.value)">
                        </div>
                        <select class="filter-select" id="filterJenjang" onchange="filterForm(this.value)">
                            <option value="">Semua Jenjang</option>
                            <option value="SMK" <?= $filter === 'SMK' ? 'selected' : '' ?>>SMK</option>
                            <option value="D1" <?= $filter === 'D1' ? 'selected' : '' ?>>D1</option>
                            <option value="D2" <?= $filter === 'D2' ? 'selected' : '' ?>>D2</option>
                            <option value="D3" <?= $filter === 'D3' ? 'selected' : '' ?>>D3</option>
                            <option value="D4" <?= $filter === 'D4' ? 'selected' : '' ?>>D4</option>
                            <option value="S1" <?= $filter === 'S1' ? 'selected' : '' ?>>S1</option>
                            <option value="S2" <?= $filter === 'S2' ? 'selected' : '' ?>>S2</option>
                        </select>

                    </div>
                    <div class="toolbar-right">
                        <a href="export-peserta.php" class="btn btn-success">
                            <img src="/magang/assets/images/export.png" alt="Export" class="btn-icon"> Export Excel Peserta
                        </a>
                    </div>
                </div>


                <!-- Table -->
                <div class="card">
                    <div class="card-body no-padding">
                        <div class="table-responsive">
                            <table class="table" id="tablePeserta">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Lengkap</th>
                                        <th>NIM</th>
                                        <th>No. Telpon</th>
                                        <th>Email</th>
                                        <th style="min-width: 250px;">Alamat</th>
                                        <th>Universitas/Sekolah</th>
                                        <th>Jurusan</th>
                                        <th>Jenjang Pendidikan</th>
                                        <th>Tingkat</th>
                                        <th>Semester</th>
                                        <th>Durasi (Bulan)</th>
                                        <th>Departemen (Penempatan)</th>
                                        <th>Periode Pengajuan Magang</th>
                                        <th>Periode Magang (Aktual)</th>
                                        <th>Proposal Magang</th>
                                        <th>Surat Pengantar</th>
                                        <th>File Lainnya</th>
                                        <th>Surat Balasan</th>
                                        <th>SK Penilaian</th>
                                        <th>Status</th>
                                        <th style="width: 150px; text-align: center;">Aksi</th>



                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($pesertaList)): ?>
                                    <tr>
                                        <td colspan="21">


                                            <div class="empty-state">
                                                <div class="empty-icon"><img src="/magang/assets/images/pesertamagang.png" alt="Peserta" style="width:48px;height:48px;"></div>
                                                <h4>Tidak ada data peserta</h4>
                                                <p>Belum ada peserta yang terdaftar atau sesuai filter.</p>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($pesertaList as $i => $p): ?>
                                        <tr>
                                            <td><?= $i + 1 ?></td>
                                            <td>
                                                <div class="user-info">
                                                    <div class="user-avatar"><?= strtoupper(substr($p['nama'], 0, 1)) ?></div>
                                                    <div class="user-name"><?= htmlspecialchars($p['nama']) ?></div>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars($p['nim'] ?: '-') ?></td>
                                            <td><?= htmlspecialchars($p['no_hp']) ?></td>
                                            <td><?= htmlspecialchars($p['email']) ?></td>
                                            <td><?= nl2br(htmlspecialchars($p['alamat'] ?: '-')) ?></td>
                                            <td><?= htmlspecialchars($p['instansi']) ?></td>
                                            <td><?= htmlspecialchars($p['jurusan']) ?></td>
                                            <td><?= htmlspecialchars($p['jenjang']) ?></td>
                                            <td>
                                                <span class="badge badge-<?= $p['jenjang'] === 'Kuliah' ? 'primary' : 'info' ?>">
                                                    <?= htmlspecialchars($p['tingkat']) ?>
                                                </span>
                                            </td>
                                            <td><div style="text-align: center; width: 100%;"><?= htmlspecialchars($p['semester'] ?: '-') ?></div></td>
                                            <td><?= htmlspecialchars($p['durasi'] ? $p['durasi'] . ' Bulan' : '-') ?></td>
                                            <td><?= htmlspecialchars($p['departemen'] ?: '-') ?></td>
                                            <td>
                                                <div><?= formatTanggalSingkat($p['tgl_daftar']) ?></div>
                                                <div>-</div>
                                                <div><?= formatTanggalSingkat($p['tgl_selesai']) ?></div>
                                            </td>
                                            <td>
                                                <?php if($p['tgl_mulai_magang'] && $p['tgl_selesai_magang'] && $p['tgl_mulai_magang'] !== '0000-00-00' && $p['tgl_selesai_magang'] !== '0000-00-00'): ?>
                                                    <div><?= formatTanggalSingkat($p['tgl_mulai_magang']) ?></div>
                                                    <div>-</div>
                                                    <div><?= formatTanggalSingkat($p['tgl_selesai_magang']) ?></div>
                                                <?php else: ?>
                                                    <span class="text-muted">Belum diset</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($p['proposal_magang']): ?>
                                                    <a href="/magang/<?= $p['proposal_magang'] ?>" target="_blank" class="btn btn-sm btn-info"><img src="/magang/assets/images/lihat.png" alt="Lihat" class="btn-icon"> Lihat</a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($p['surat_pengantar']): ?>
                                                    <a href="/magang/<?= $p['surat_pengantar'] ?>" target="_blank" class="btn btn-sm btn-warning"><img src="/magang/assets/images/file.png" alt="File" class="btn-icon"> Surat</a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($p['file_lainnya']): ?>
                                                    <a href="/magang/<?= $p['file_lainnya'] ?>" target="_blank" class="btn btn-sm btn-secondary"><img src="/magang/assets/images/file.png" alt="File" class="btn-icon"> File</a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($p['surat_balasan']): ?>
                                                    <a href="/magang/uploads/surat_balasan/<?= htmlspecialchars($p['surat_balasan']) ?>" target="_blank" class="btn btn-sm btn-success"><img src="/magang/assets/images/donwload.png" alt="Download" class="btn-icon"> Download</a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($p['sk_penilaian']): ?>
                                                    <a href="/magang/uploads/sk_penilaian/<?= htmlspecialchars($p['sk_penilaian']) ?>" target="_blank" class="btn btn-sm btn-success"><img src="/magang/assets/images/donwload.png" alt="Download" class="btn-icon"> SK Penilaian</a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= badgeStatus($p['status']) ?></td>
                                            <td>
                                                <div class="action-btns" style="display: flex; flex-direction: column; gap: 6px; align-items: stretch; margin: 0 auto; min-width: 160px;">
                                                    <div style="display: flex; gap: 4px; flex-wrap: wrap; justify-content: center;">
                                                        <?php if ($p['status'] === 'menunggu'): ?>
                                                        <button type="button" class="btn btn-sm btn-success"  
                                                                onclick="toggleInlineForm('setujui-<?= $p['id'] ?>', 'tolak-<?= $p['id'] ?>')">
                                                            <img src="/magang/assets/images/centang.png" alt="Setuju" class="btn-icon"> Setuju
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger" 
                                                                onclick="toggleInlineForm('tolak-<?= $p['id'] ?>', 'setujui-<?= $p['id'] ?>')">
                                                            <img src="/magang/assets/images/tolak.png" alt="Tolak" class="btn-icon"> Tolak
                                                        </button>
                                                        <?php endif; ?>

                                                        <?php if ($p['status'] === 'disetujui'): ?>
                                                        <button type="button" class="btn btn-sm btn-secondary" title="Tandai Selesai" onclick="toggleInlineForm('selesai-<?= $p['id'] ?>', 'setujui-<?= $p['id'] ?>')">
                                                            <img src="/magang/assets/images/centang.png" alt="" class="btn-icon"> Selesai
                                                        </button>
                                                        <?php endif; ?>
                                                        <button type="button" class="btn btn-sm btn-info" 
                                                                onclick='editPeserta(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' title="Edit"><img src="/magang/assets/images/edit.png" alt="Edit" class="btn-icon"> Edit</button>
                                                        <form method="POST" style="display:inline; margin:0;" onsubmit="return confirmDelete('Hapus peserta <?= htmlspecialchars($p['nama']) ?>?')">
                                                            <input type="hidden" name="action" value="hapus">
                                                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><img src="/magang/assets/images/sampah.png" alt="Hapus" class="btn-icon"></button>
                                                        </form>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-warning" style="width: 100%;"
                                                            onclick="editDepartemen(<?= htmlspecialchars(json_encode([
                                                                'id' => $p['id'],
                                                                'nama' => $p['nama'],
                                                                'departemen' => $p['departemen'] ?? '',
                                                                'tgl_mulai_magang' => $p['tgl_mulai_magang'] ?? '',
                                                                'tgl_selesai_magang' => $p['tgl_selesai_magang'] ?? ''
                                                            ])) ?>)" title="Set Departemen">Set Departemen</button>
                                                </div>
                                            </td>
                                        </tr>
                                        <!-- Inline Form: Setujui -->
                                        <tr id="setujui-<?= $p['id'] ?>" class="inline-form-row" style="display:none;">
                                            <td colspan="16" style="padding: 0;">
                                                <div class="inline-form-box inline-form-success">
                                                    <div class="inline-form-title"><img src="/magang/assets/images/centang.png" alt="Setuju" class="btn-icon"> Setujui Peserta: <strong><?= htmlspecialchars($p['nama']) ?></strong></div>
                                                    <form method="POST" enctype="multipart/form-data" class="inline-form-fields">
                                                        <input type="hidden" name="action" value="setujui">
                                                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                                        <div class="inline-form-field">
                                                            <label><img src="/magang/assets/images/file.png" alt="File" class="btn-icon"> Upload Surat Balasan Penerimaan (PDF)</label>
                                                            <input type="file" name="surat_balasan" class="form-control" accept=".pdf" required>
                                                            <small>Format: PDF. Maks 10MB.</small>
                                                        </div>
                                                        <div class="inline-form-actions">
                                                            <button type="submit" class="btn btn-success"><img src="/magang/assets/images/centang.png" alt="Setuju" class="btn-icon"> Konfirmasi Setujui</button>
                                                            <button type="button" class="btn btn-secondary" onclick="closeInlineForm('setujui-<?= $p['id'] ?>')">Batal</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                        <!-- Inline Form: Tolak -->
                                        <tr id="tolak-<?= $p['id'] ?>" class="inline-form-row" style="display:none;">
                                            <td colspan="16" style="padding: 0;">
                                                <div class="inline-form-box inline-form-danger">
                                                    <div class="inline-form-title"><img src="/magang/assets/images/tolak.png" alt="Tolak" class="btn-icon"> Tolak Pendaftaran: <strong><?= htmlspecialchars($p['nama']) ?></strong></div>
                                                    <form method="POST" enctype="multipart/form-data" class="inline-form-fields">
                                                        <input type="hidden" name="action" value="tolak">
                                                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                                        <div class="inline-form-field">
                                                            <label><img src="/magang/assets/images/file.png" alt="File" class="btn-icon"> Upload Surat Balasan Penolakan (PDF)</label>
                                                            <input type="file" name="surat_balasan" class="form-control" accept=".pdf" required>
                                                            <small>Format: PDF. Sertakan dokumen resmi sebagai bukti penolakan.</small>
                                                        </div>
                                                        <div class="inline-form-actions">
                                                            <button type="submit" class="btn btn-danger"><img src="/magang/assets/images/tolak.png" alt="Tolak" class="btn-icon"> Konfirmasi Tolak</button>
                                                            <button type="button" class="btn btn-secondary" onclick="closeInlineForm('tolak-<?= $p['id'] ?>')">Batal</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>

                                        <!-- Inline Form: Selesai -->
                                        <tr id="selesai-<?= $p['id'] ?>" class="inline-form-row" style="display:none;">
                                            <td colspan="21" style="padding: 0;">
                                                <div class="inline-form-box" style="background:#f8f9fa; border-left:4px solid #6c757d;">
                                                    <div class="inline-form-title"><img src="/magang/assets/images/centang.png" alt="Selesai" class="btn-icon"> Tandai Selesai: <strong><?= htmlspecialchars($p['nama']) ?></strong></div>
                                                    <form method="POST" enctype="multipart/form-data" class="inline-form-fields">
                                                        <input type="hidden" name="action" value="selesai">
                                                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                                        <div class="inline-form-field">
                                                            <label><img src="/magang/assets/images/file.png" alt="File" class="btn-icon"> Upload SK / Form Penilaian (PDF)</label>
                                                            <input type="file" name="sk_penilaian" class="form-control" accept=".pdf" required>
                                                            <small>Format: PDF. Diwajibkan untuk mengakhiri magang.</small>
                                                        </div>
                                                        <div class="inline-form-actions">
                                                            <button type="submit" class="btn btn-secondary"><img src="/magang/assets/images/centang.png" alt="Selesai" class="btn-icon"> Konfirmasi Selesai</button>
                                                            <button type="button" class="btn btn-secondary" style="background:#e2e8f0;color:#1e293b;" onclick="closeInlineForm('selesai-<?= $p['id'] ?>')">Batal</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>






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

    <!-- Modal Tambah Peserta -->
    <div class="modal-overlay" id="modalTambah">
        <div class="modal">
            <div class="modal-header">
                <h3><img src="/magang/assets/images/tambah.png" alt="Tambah" class="btn-icon"> Tambah Peserta Baru</h3>
                <button class="modal-close" onclick="closeModal('modalTambah')">✕</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="tambah">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" placeholder="Masukkan nama" required>
                    </div>
                    <div class="form-group">
                        <label>Alamat</label>
                        <textarea name="alamat" class="form-control" placeholder="Masukkan alamat lengkap" rows="2" required></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>No. HP</label>
                            <input type="text" name="no_hp" class="form-control" placeholder="08xxx" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" placeholder="email@contoh.com" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Instansi</label>
                            <input type="text" name="instansi" class="form-control" placeholder="Nama instansi" required>
                        </div>
                        <div class="form-group">
                            <label>Departemen Tujuan</label>
                            <select name="departemen" class="form-control">
                                <option value="">-- Pilih Departemen (Opsional) --</option>
                                <?php foreach ($departemenList as $dept): ?>
                                    <option value="<?= htmlspecialchars($dept) ?>"><?= htmlspecialchars($dept) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>NIM/NISN</label>
                            <input type="text" name="nim" class="form-control" placeholder="Nomor Induk">
                        </div>
                        <div class="form-group">
                            <label>Jurusan</label>
                            <input type="text" name="jurusan" class="form-control" placeholder="Nama jurusan" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Jenjang Pendidikan</label>
                        <select name="jenjang_kategori" id="tambah_jenjang_kategori" class="form-control" required onchange="handleJenjangChangeAdmin(this.value, 'tambah')">
                            <option value="">-- Pilih Jenjang --</option>
                            <option value="SMK">SMK</option>
                            <option value="Kuliah">Kuliah</option>
                        </select>
                    </div>

                    <div id="tambah_wrapper_jenjang_detail" class="form-group" style="display:none;">
                        <label>Tingkat Pendidikan (Kuliah)</label>
                        <select name="jenjang_detail" id="tambah_jenjang_detail" class="form-control">
                            <option value="">-- Pilih Tingkat --</option>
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
                            <label>Semester</label>
                            <input type="text" name="semester" class="form-control" placeholder="Contoh: 5">
                        </div>
                        <div class="form-group">
                            <label>Durasi (Bulan)</label>
                            <input type="text" name="durasi" class="form-control" placeholder="Contoh: 3,5">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Tgl Mulai Pengajuan</label>
                            <input type="date" name="tgl_daftar" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Tgl Selesai Pengajuan</label>
                            <input type="date" name="tgl_selesai" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Tgl Mulai Magang (Aktual)</label>
                            <input type="date" name="tgl_mulai_magang" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Tgl Selesai Magang (Aktual)</label>
                            <input type="date" name="tgl_selesai_magang" class="form-control">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label id="labelProposal">Proposal Magang (Wajib)</label>
                            <input type="file" name="proposal_magang" id="inputProposal" class="form-control" accept=".pdf,.doc,.docx" required>
                        </div>
                        <div class="form-group">
                            <label>File Lainnya</label>
                            <input type="file" name="file_lainnya" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalTambah')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Peserta -->
    <div class="modal-overlay" id="modalEdit">
        <div class="modal">
            <div class="modal-header">
                <h3><img src="/magang/assets/images/edit.png" alt="Edit" class="btn-icon"> Edit Peserta</h3>
                <button class="modal-close" onclick="closeModal('modalEdit')">✕</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama" id="editNama" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Alamat</label>
                        <textarea name="alamat" id="editAlamat" class="form-control" rows="2" required></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>No. HP</label>
                            <input type="text" name="no_hp" id="editNoHp" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" id="editEmail" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Instansi</label>
                            <input type="text" name="instansi" id="editInstansi" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Departemen Tujuan</label>
                            <select name="departemen" id="editDepartemen" class="form-control">
                                <option value="">-- Pilih Departemen (Opsional) --</option>
                                <?php foreach ($departemenList as $dept): ?>
                                    <option value="<?= htmlspecialchars($dept) ?>"><?= htmlspecialchars($dept) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>NIM/NISN</label>
                            <input type="text" name="nim" id="editNim" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Jurusan</label>
                            <input type="text" name="jurusan" id="editJurusan" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Jenjang Pendidikan</label>
                        <select name="jenjang_kategori" id="edit_jenjang_kategori" class="form-control" required onchange="handleJenjangChangeAdmin(this.value, 'edit')">
                            <option value="SMK">SMK</option>
                            <option value="Kuliah">Kuliah</option>
                        </select>
                    </div>

                    <div id="edit_wrapper_jenjang_detail" class="form-group" style="display:none;">
                        <label>Tingkat Pendidikan (Kuliah)</label>
                        <select name="jenjang_detail" id="edit_jenjang_detail" class="form-control">
                            <option value="">-- Pilih Tingkat --</option>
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
                            <label>Semester</label>
                            <input type="text" name="semester" id="editSemester" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Durasi (Bulan)</label>
                            <input type="text" name="durasi" id="editDurasi" class="form-control" placeholder="Contoh: 3,5">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Tgl Mulai Pengajuan</label>
                            <input type="date" name="tgl_daftar" id="editTglDaftar" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Tgl Selesai Pengajuan</label>
                            <input type="date" name="tgl_selesai" id="editTglSelesai" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Tgl Mulai Magang (Aktual)</label>
                            <input type="date" name="tgl_mulai_magang" id="editTglMulaiMagang" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Tgl Selesai Magang (Aktual)</label>
                            <input type="date" name="tgl_selesai_magang" id="editTglSelesaiMagang" class="form-control">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Proposal / CV</label>
                            <input type="file" name="proposal_magang" class="form-control" accept=".pdf">
                            <div id="editProposalInfo" style="margin-top: 5px; font-size: 0.8rem; display: none;">
                                <a href="#" id="editProposalLink" target="_blank" class="text-info">Lihat File</a>
                                | <label style="display:inline;"><input type="checkbox" name="hapus_proposal" value="1"> Hapus</label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Surat Pengantar</label>
                            <input type="file" name="surat_pengantar" class="form-control" accept=".pdf">
                            <div id="editPengantarInfo" style="margin-top: 5px; font-size: 0.8rem; display: none;">
                                <a href="#" id="editPengantarLink" target="_blank" class="text-info">Lihat File</a>
                                | <label style="display:inline;"><input type="checkbox" name="hapus_pengantar" value="1"> Hapus</label>
                            </div>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>File Lainnya</label>
                            <input type="file" name="file_lainnya" class="form-control" accept=".pdf,.doc,.docx,.zip">
                            <div id="editLainnyaInfo" style="margin-top: 5px; font-size: 0.8rem; display: none;">
                                <a href="#" id="editLainnyaLink" target="_blank" class="text-info">Lihat File</a>
                                | <label style="display:inline;"><input type="checkbox" name="hapus_lainnya" value="1"> Hapus</label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Surat Balasan</label>
                            <input type="file" name="surat_balasan" class="form-control" accept=".pdf">
                            <div id="editBalasanInfo" style="margin-top: 5px; font-size: 0.8rem; display: none;">
                                <a href="#" id="editBalasanLink" target="_blank" class="text-info">Lihat File</a>
                                | <label style="display:inline;"><input type="checkbox" name="hapus_balasan" value="1"> Hapus</label>
                            </div>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group" style="flex: 1;">
                            <label>SK Penilaian</label>
                            <input type="file" name="sk_penilaian" class="form-control" accept=".pdf">
                            <div id="editSkInfo" style="margin-top: 5px; font-size: 0.8rem; display: none;">
                                <a href="#" id="editSkLink" target="_blank" class="text-info">Lihat File</a>
                                | <label style="display:inline;"><input type="checkbox" name="hapus_sk" value="1"> Hapus</label>
                            </div>
                        </div>
                        <div class="form-group" style="flex: 1;"></div>
                    </div>
                </div><!-- end modal-body -->

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalEdit')">Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Setujui Peserta (dengan upload surat balasan) -->
    <div class="modal-overlay" id="modalSetujui">
        <div class="modal">
            <div class="modal-header">
                <h3><img src="/magang/assets/images/centang.png" alt="Setuju" class="btn-icon"> Setujui Peserta</h3>
                <button class="modal-close" onclick="closeModal('modalSetujui')">✕</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="setujui">
                <input type="hidden" name="id" id="setujuiId">
                <div class="modal-body">
                    <div class="alert alert-info" style="margin-bottom: 15px; font-size: 0.9rem;">
                        ✨ <strong>Konfirmasi Penerimaan:</strong> Dengan menyetujui, peserta <strong id="setujuiNama"></strong> akan dinyatakan diterima untuk mengikuti program magang. Mohon unggah Surat Balasan resmi dari perusahaan sebagai bukti administratif.
                    </div>
                    <div class="form-group">
                        <label><img src="/magang/assets/images/file.png" alt="File" class="btn-icon"> Unggah Surat Balasan (Format PDF)</label>
                        <input type="file" name="surat_balasan" class="form-control" accept=".pdf" required>
                        <small style="color: var(--text-muted); font-size: 0.78rem;">Format: PDF. Maks 10MB.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalSetujui')">Batal</button>
                    <button type="submit" class="btn btn-success">Setujui</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Pindah Departemen -->
    <div class="modal-overlay" id="modalEditDepartemen">
        <div class="modal">
            <div class="modal-header">
                <h3>Set Departemen</h3>
                <button class="modal-close" onclick="closeModal('modalEditDepartemen')">✕</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="pindah_departemen">
                <input type="hidden" name="id" id="editDataId">
                <div class="modal-body">
                    <p>Memperbarui departemen peserta: <strong id="editDataNama"></strong></p>
                    <div class="form-group">
                        <label>Departemen Tujuan</label>
                        <select name="departemen_select" id="editDataDepartemenSelect" class="form-control" required onchange="toggleDepartemenInput(this, 'editData')">
                            <option value="">-- Pilih Departemen --</option>
                            <?php foreach ($departemenList as $d): ?>
                                <option value="<?= htmlspecialchars($d) ?>"><?= htmlspecialchars($d) ?></option>
                            <?php endforeach; ?>
                            <option value="__NEW__">+ Tambah Departemen Baru</option>
                        </select>
                    </div>
                    <div class="form-group" id="editData_departemen_baru_group" style="display:none; margin-top:10px;">
                        <label>Nama Departemen Baru</label>
                        <input type="text" name="departemen_baru" id="editDataDepartemenBaru" class="form-control" placeholder="Contoh: IT, Marketing, dll">
                    </div>
                </div>
                <div class="modal-footer" style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalEditDepartemen')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <style>
        .btn-icon { width: 16px; height: 16px; vertical-align: middle; margin-right: 2px; }
        .table-responsive { padding-bottom: 20px; }
        .action-btns { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
        .inline-form-row td { border-top: none !important; }
        .inline-form-box {
            padding: 16px 20px;
            border-left: 4px solid;
            border-radius: 0 0 8px 8px;
            animation: slideDown 0.2s ease;
        }
        .inline-form-success { background: #f0fff4; border-color: #22c55e; }
        .inline-form-danger  { background: #fff5f5; border-color: #ef4444; }
        .inline-form-title { font-weight: 600; font-size: 0.95rem; margin-bottom: 12px; color: #1a202c; }
        .inline-form-fields { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 16px; }
        .inline-form-field { flex: 1; min-width: 280px; }
        .inline-form-field label { display: block; font-size: 0.85rem; font-weight: 500; margin-bottom: 6px; color: #374151; }
        .inline-form-field small { display: block; font-size: 0.78rem; color: #6b7280; margin-top: 4px; }
        .inline-form-actions { display: flex; gap: 8px; align-items: center; padding-top: 4px; }
        @keyframes slideDown { from { opacity:0; transform:translateY(-6px); } to { opacity:1; transform:translateY(0); } }
    </style>

    <script src="/magang/assets/js/script.js"></script>
    <script>
    function toggleInlineForm(showId, hideId) {
        const showEl = document.getElementById(showId);
        const hideEl = document.getElementById(hideId);
        if (!showEl) return;
        const isVisible = showEl.style.display !== 'none';
        if (hideEl) hideEl.style.display = 'none';
        showEl.style.display = isVisible ? 'none' : 'table-row';
    }
    function closeInlineForm(id) {
        const el = document.getElementById(id);
        if (el) el.style.display = 'none';
    }
    function searchForm(val) {
        const url = new URL(window.location);
        url.searchParams.set('search', val);
        if (!val) url.searchParams.delete('search');
        clearTimeout(window._searchTimeout);
        window._searchTimeout = setTimeout(() => { window.location = url; }, 500);
    }
    function filterForm(val) {
        const url = new URL(window.location);
        url.searchParams.set('jenjang', val);
        if (!val) url.searchParams.delete('jenjang');
        window.location = url;
    }
    function editPeserta(data) {
        document.getElementById('editId').value = data.id;
        document.getElementById('editNama').value = data.nama;
        document.getElementById('editNim').value = data.nim || '';
        document.getElementById('editNoHp').value = data.no_hp;
        document.getElementById('editEmail').value = data.email;
        document.getElementById('editAlamat').value = data.alamat || '';
        document.getElementById('editInstansi').value = data.instansi;
        document.getElementById('editDepartemen').value = data.departemen || '';
        document.getElementById('editJurusan').value = data.jurusan;
        document.getElementById('editSemester').value = data.semester || '';
        document.getElementById('editDurasi').value = data.durasi || '';
        document.getElementById('edit_jenjang_kategori').value = data.jenjang;
        if (data.jenjang === 'Kuliah') {
            document.getElementById('edit_wrapper_jenjang_detail').style.display = 'block';
            document.getElementById('edit_jenjang_detail').value = data.tingkat;
            document.getElementById('edit_jenjang_detail').required = true;
        } else {
            document.getElementById('edit_wrapper_jenjang_detail').style.display = 'none';
            document.getElementById('edit_jenjang_detail').value = '';
            document.getElementById('edit_jenjang_detail').required = false;
        }
        document.getElementById('editTglDaftar').value = data.tgl_daftar;
        document.getElementById('editTglSelesai').value = data.tgl_selesai;
        document.getElementById('editTglMulaiMagang').value = data.tgl_mulai_magang || '';
        document.getElementById('editTglSelesaiMagang').value = data.tgl_selesai_magang || '';

        // Handle File Info Links and Checkboxes
        const files = [
            { key: 'proposal_magang', infoId: 'editProposalInfo', linkId: 'editProposalLink', prefix: '/magang/' },
            { key: 'surat_pengantar', infoId: 'editPengantarInfo', linkId: 'editPengantarLink', prefix: '/magang/' },
            { key: 'file_lainnya', infoId: 'editLainnyaInfo', linkId: 'editLainnyaLink', prefix: '/magang/' },
            { key: 'surat_balasan', infoId: 'editBalasanInfo', linkId: 'editBalasanLink', prefix: '/magang/uploads/surat_balasan/' },
            { key: 'sk_penilaian', infoId: 'editSkInfo', linkId: 'editSkLink', prefix: '/magang/uploads/sk_penilaian/' }
        ];

        files.forEach(f => {
            const infoDiv = document.getElementById(f.infoId);
            const linkEl = document.getElementById(f.linkId);
            const checkbox = document.querySelector(`input[name="hapus_${f.key.replace('_magang', '').replace('file_', '').replace('sk_penilaian', 'sk').replace('surat_', '')}"]`);
            if (checkbox) checkbox.checked = false;

            if (data[f.key]) {
                infoDiv.style.display = 'block';
                // If the path already contains /magang/, don't prepend prefix.
                // Or just use the exact path logic used in the PHP loop.
                let path = data[f.key];
                if (f.key === 'proposal_magang' || f.key === 'surat_pengantar' || f.key === 'file_lainnya') {
                     path = '/magang/' + path;
                } else if (f.key === 'surat_balasan' || f.key === 'sk_penilaian') {
                     path = f.prefix + path;
                }
                linkEl.href = path;
            } else {
                infoDiv.style.display = 'none';
                linkEl.href = '#';
            }
        });

        openModal('modalEdit');
    }
    function handleJenjangChangeAdmin(val, type) {
        const wrapper = document.getElementById(type + '_wrapper_jenjang_detail');
        const detail = document.getElementById(type + '_jenjang_detail');
        if (val === 'Kuliah') {
            wrapper.style.display = 'block';
            detail.required = true;
        } else {
            wrapper.style.display = 'none';
            detail.required = false;
            detail.value = '';
        }
    }
    
    function toggleDepartemenInput(selectEl, prefix) {
        const customGroup = document.getElementById(prefix + '_departemen_baru_group');
        const customInput = document.getElementById(prefix + 'DepartemenBaru');
        if (selectEl.value === '__NEW__') {
            customGroup.style.display = 'block';
            customInput.required = true;
            customInput.focus();
        } else {
            customGroup.style.display = 'none';
            customInput.required = false;
            customInput.value = '';
        }
    }

    function editDepartemen(data) {
        document.getElementById('editDataId').value = data.id;
        document.getElementById('editDataNama').innerText = data.nama;
        
        const select = document.getElementById('editDataDepartemenSelect');
        const customGroup = document.getElementById('editData_departemen_baru_group');
        const customInput = document.getElementById('editDataDepartemenBaru');
        
        select.value = data.departemen || '';
        
        if (select.value === '' && data.departemen) {
            select.value = '__NEW__';
            customInput.value = data.departemen;
            customGroup.style.display = 'block';
            customInput.required = true;
        } else {
            customInput.value = '';
            customGroup.style.display = 'none';
            customInput.required = false;
        }
        
        openModal('modalEditDepartemen');
    }
    </script>
</body>
</html>
