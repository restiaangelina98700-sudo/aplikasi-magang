<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';
requireAdmin();

// Ensure required columns exist
$pdo->exec("ALTER TABLE peserta ADD COLUMN IF NOT EXISTS semester VARCHAR(50) DEFAULT NULL");
$pdo->exec("ALTER TABLE peserta ADD COLUMN IF NOT EXISTS durasi INT DEFAULT NULL");


$pageTitle = 'Peserta Selesai';

// Proses aksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Tambah peserta baru
    if ($action === 'tambah') {
        $nama = sanitize($_POST['nama']);
        $nim = sanitize($_POST['nim']);
        $no_hp = sanitize($_POST['no_hp']);
        $email = sanitize($_POST['email']);
        $alamat = sanitize($_POST['alamat']);
        $password = password_hash('password', PASSWORD_DEFAULT);

        $instansi = sanitize($_POST['instansi']);
        $jurusan = sanitize($_POST['jurusan']);
        $jenjang = sanitize($_POST['jenjang']);
        $tingkat = ($jenjang === 'Kuliah') ? sanitize($_POST['tingkat'] ?? '-') : '-';
        $semester = sanitize($_POST['semester']);
        $durasi = sanitize($_POST['durasi']);
        $tgl_daftar = sanitize($_POST['tgl_daftar']);

        $tgl_selesai = sanitize($_POST['tgl_selesai']);


        // Handle File Uploads
        $proposalPath = NULL;
        $suratPengantarPath = NULL;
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

        if (isset($_FILES['surat_pengantar']) && $_FILES['surat_pengantar']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['surat_pengantar']['name'], PATHINFO_EXTENSION);
            $filename = 'surat_pengantar_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $target = '../uploads/proposals/' . $filename;
            if (move_uploaded_file($_FILES['surat_pengantar']['tmp_name'], $target)) {
                $suratPengantarPath = 'uploads/proposals/' . $filename;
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

                $stmt = $pdo->prepare("INSERT INTO peserta (nama, nim, no_hp, email, alamat, password, instansi, jurusan, jenjang, tingkat, semester, durasi, tgl_daftar, tgl_selesai, proposal_magang, surat_pengantar, file_lainnya, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')");
        $stmt->execute([$nama, $nim, $no_hp, $email, $alamat, $password, $instansi, $jurusan, $jenjang, $tingkat, $semester, $durasi, $tgl_daftar, $tgl_selesai, $proposalPath, $suratPengantarPath, $fileLainnyaPath]);

        logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Menambahkan peserta baru: $nama");
        setFlash('success', "Peserta $nama berhasil ditambahkan!");
        redirect('/magang/admin/peserta.php');
    }

    // Edit peserta
    if ($action === 'edit') {
        $id = (int)$_POST['id'];
        $nama = sanitize($_POST['nama']);
        $nim = sanitize($_POST['nim']);
        $no_hp = sanitize($_POST['no_hp']);
        $email = sanitize($_POST['email']);
        $alamat = sanitize($_POST['alamat']);
        $instansi = sanitize($_POST['instansi']);

        $jurusan = sanitize($_POST['jurusan']);
        $jenjang = sanitize($_POST['jenjang']);
        $tingkat = ($jenjang === 'Kuliah') ? sanitize($_POST['tingkat'] ?? '-') : '-';
        $semester = sanitize($_POST['semester']);
        $durasi = sanitize($_POST['durasi']);
        $tgl_daftar = sanitize($_POST['tgl_daftar']);
        $tgl_selesai = sanitize($_POST['tgl_selesai']);


        // Fetch old data for files
        $stmtOld = $pdo->prepare("SELECT proposal_magang, surat_pengantar, file_lainnya, sk_penilaian FROM peserta WHERE id=?");
        $stmtOld->execute([$id]);
        $old = $stmtOld->fetch();
        $proposalPath = $old['proposal_magang'] ?? NULL;
        $suratPengantarPath = $old['surat_pengantar'] ?? NULL;
        $fileLainnyaPath = $old['file_lainnya'] ?? NULL;
        $skPenilaianPath = $old['sk_penilaian'] ?? NULL;

        if (isset($_FILES['proposal_magang']) && $_FILES['proposal_magang']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['proposal_magang']['name'], PATHINFO_EXTENSION);
            $filename = 'proposal_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $target = '../uploads/proposals/' . $filename;
            if (move_uploaded_file($_FILES['proposal_magang']['tmp_name'], $target)) {
                $proposalPath = 'uploads/proposals/' . $filename;
            }
        }

        if (isset($_FILES['surat_pengantar']) && $_FILES['surat_pengantar']['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['surat_pengantar']['name'], PATHINFO_EXTENSION);
            $filename = 'surat_pengantar_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $target = '../uploads/proposals/' . $filename;
            if (move_uploaded_file($_FILES['surat_pengantar']['tmp_name'], $target)) {
                $suratPengantarPath = 'uploads/proposals/' . $filename;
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

        if (isset($_FILES['sk_penilaian']) && $_FILES['sk_penilaian']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['sk_penilaian']['name'], PATHINFO_EXTENSION));
            $filename = 'sk_penilaian_' . $id . '_' . time() . '.' . $ext;
            $uploadDir = __DIR__ . '/../uploads/sk_penilaian/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            if (move_uploaded_file($_FILES['sk_penilaian']['tmp_name'], $uploadDir . $filename)) {
                $skPenilaianPath = $filename;
            }
        }

        $stmt = $pdo->prepare("UPDATE peserta SET nama=?, nim=?, no_hp=?, email=?, alamat=?, instansi=?, jurusan=?, jenjang=?, tingkat=?, semester=?, durasi=?, tgl_daftar=?, tgl_selesai=?, proposal_magang=?, surat_pengantar=?, file_lainnya=?, sk_penilaian=? WHERE id=?");
        $stmt->execute([$nama, $nim, $no_hp, $email, $alamat, $instansi, $jurusan, $jenjang, $tingkat, $semester, $durasi, $tgl_daftar, $tgl_selesai, $proposalPath, $suratPengantarPath, $fileLainnyaPath, $skPenilaianPath, $id]);

        logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Mengedit data peserta: $nama");
        setFlash('success', "Data peserta $nama berhasil diperbarui!");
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
}

// Ambil data peserta
$search = $_GET['search'] ?? '';
$filter = $_GET['jenjang'] ?? '';
$filterStatus = $_GET['status'] ?? '';

$sql = "SELECT p.* FROM peserta p WHERE p.status = 'selesai'";
// Pagination parameters
$limit = 10; // items per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$params = [];

if ($filterStatus) {
    $sql .= " AND p.status = ?";
    $params[] = $filterStatus;
}

if ($search) {
    $sql .= " AND p.nama LIKE ?";
    $params[] = "%$search%";
}
if ($filter) {
    if (in_array($filter, ['D1','D2','D3','D4','S1','S2'])) {
        $sql .= " AND p.tingkat = ?";
    } else {
        $sql .= " AND p.jenjang = ?";
    }
    $params[] = $filter;
}

$sql .= " ORDER BY p.created_at DESC";
// Append pagination limits
$sql .= " LIMIT $offset, $limit";
// Prepare total count for pagination UI
$countSql = "SELECT COUNT(*) FROM peserta p WHERE p.status = 'selesai'";
$countParams = $params;
if ($filterStatus) {
    $countSql .= " AND p.status = ?";
    $countParams[] = $filterStatus;
}
if ($search) {
    $countSql .= " AND p.nama LIKE ?";
    $countParams[] = "%$search%";
}
if ($filter) {
    if (in_array($filter, ['D1','D2','D3','D4','S1','S2'])) {
        $countSql .= " AND p.tingkat = ?";
    } else {
        $countSql .= " AND p.jenjang = ?";
    }
    $countParams[] = $filter;
}
$totalStmt = $pdo->prepare($countSql);
$totalStmt->execute($countParams);
$totalRecords = $totalStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pesertaList = $stmt->fetchAll();



$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peserta Selesai - MagangKu</title>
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
                <div class="toolbar" style="position: relative; z-index: 60;">
                    <div class="toolbar-left" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">

                        <div class="search-box">
                            <span class="search-icon"><img src="/magang/assets/images/cari.png" alt="Cari" style="width: 16px; height: 16px; vertical-align: middle;"></span>
                            <input type="text" id="searchPeserta" placeholder="Cari nama peserta..."
                                   value="<?= htmlspecialchars($search) ?>"
                                   onkeyup="searchForm(this.value)">
                        </div>
                        <!-- Only Jenjang filter here -->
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
                        <a href="export-peserta-selesai.php" class="btn btn-success">
                            <img src="/magang/assets/images/export.png" alt="Export" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Export Excel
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
                                        <th style="min-width: 180px;">Aksi</th>



                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($pesertaList)): ?>
                                    <tr>
                                        <td colspan="20">


                                            <div class="empty-state">
                                                <div class="empty-icon">👥</div>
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
                                            <td><?= htmlspecialchars($p['nim'] ?? '-') ?></td>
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
                                            <td><?= htmlspecialchars($p['semester'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($p['durasi'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($p['departemen'] ?? 'Belum Ditentukan') ?></td>


                                            <td>
                                                <div><?= formatTanggalSingkat($p['tgl_daftar']) ?></div>
                                                <div>-</div>
                                                <div><?= formatTanggalSingkat($p['tgl_selesai']) ?></div>
                                            </td>
                                            <td>
                                                <?php if(isset($p['tgl_mulai_magang']) && $p['tgl_mulai_magang'] && $p['tgl_selesai_magang'] && $p['tgl_mulai_magang'] !== '0000-00-00' && $p['tgl_selesai_magang'] !== '0000-00-00'): ?>
                                                    <div><?= formatTanggalSingkat($p['tgl_mulai_magang']) ?></div>
                                                    <div>-</div>
                                                    <div><?= formatTanggalSingkat($p['tgl_selesai_magang']) ?></div>
                                                <?php else: ?>
                                                    <span class="text-muted">Belum diset</span>
                                                <?php endif; ?>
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
                                            <td>
                                                <?php if ($p['file_lainnya']): ?>
                                                    <a href="/magang/<?= $p['file_lainnya'] ?>" target="_blank" class="btn btn-sm btn-secondary"><img src="/magang/assets/images/file.png" alt="File" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> File</a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($p['surat_balasan']): ?>
                                                    <a href="/magang/uploads/surat_balasan/<?= htmlspecialchars($p['surat_balasan']) ?>" target="_blank" class="btn btn-sm btn-success"><img src="/magang/assets/images/donwload.png" alt="Download" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Download</a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($p['sk_penilaian']): ?>
                                                    <a href="/magang/uploads/sk_penilaian/<?= htmlspecialchars($p['sk_penilaian']) ?>" target="_blank" class="btn btn-sm btn-success"><img src="/magang/assets/images/donwload.png" alt="Download" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> SK / Penilaian</a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= badgeStatus($p['status']) ?></td>
                                            <td>
                                                <div class="action-btns">
                                                    <?php if ($p['status'] === 'menunggu'): ?>
                                                        <button type="button" class="btn btn-sm btn-success" 
                                                                onclick='setujuiPeserta(<?= $p['id'] ?>, <?= json_encode($p['nama'], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                            <img src="/magang/assets/images/centang.png" alt="Setuju" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Setuju
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger" 
                                                                onclick='tolakPeserta(<?= $p['id'] ?>, <?= json_encode($p['nama'], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                            <img src="/magang/assets/images/tolak.png" alt="Tolak" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Tolak
                                                        </button>

                                                    <?php endif; ?>
                                                    
                                                    <button type="button" class="btn btn-sm btn-info" 
                                                            onclick='editPeserta(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' title="Edit"><img src="/magang/assets/images/edit.png" alt="Edit" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Edit</button>
                                                    
                                                    <form method="POST" style="display:inline" onsubmit="return confirmDelete('Hapus peserta <?= htmlspecialchars($p['nama']) ?>?')">
                                                        <input type="hidden" name="action" value="hapus">
                                                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><img src="/magang/assets/images/sampah.png" alt="Hapus" style="width: 16px; height: 16px; vertical-align: middle;"></button>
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
            </div>
<?php if (isset($totalPages) && $totalPages > 1): ?>
<div class="pagination-wrapper" style="margin-top:20px;">
    <nav>
        <ul class="pagination">
            <?php
            $prev = $page - 1;
            $next = $page + 1;
            ?>
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $prev])) ?>">Previous</a>
            </li>
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $next])) ?>">Next</a>
            </li>
        </ul>
    </nav>
</div>
<?php endif; ?>
        </div>
    </div>

    <!-- Modal Tambah Peserta -->
    <div class="modal-overlay" id="modalTambah">
        <div class="modal">
            <div class="modal-header">
                <h3><img src="/magang/assets/images/tambah.png" alt="Tambah" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Tambah Peserta Baru</h3>
                <button class="modal-close" onclick="closeModal('modalTambah')">✕</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="tambah">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" placeholder="Masukkan nama" required>
                        </div>
                        <div class="form-group">
                            <label>NIM / NIS</label>
                            <input type="text" name="nim" class="form-control" placeholder="Nomor Induk" required>
                        </div>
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
                            <label>Jurusan</label>
                            <input type="text" name="jurusan" class="form-control" placeholder="Nama jurusan" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Jenjang</label>
                        <select name="jenjang" id="tambah_jenjang" class="form-control" required onchange="handleJenjangChangeAdmin(this.value, 'tambah')">
                            <option value="">-- Pilih Jenjang --</option>
                            <option value="SMK">SMK</option>
                            <option value="Kuliah">Kuliah</option>
                        </select>
                    </div>

                    <div id="tambah_wrapper_jenjang_detail" class="form-group" style="display:none;">
                        <label>Tingkat Pendidikan (Kuliah)</label>
                        <select name="tingkat" id="tambah_jenjang_detail" class="form-control">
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
                            <label>Tanggal Daftar</label>
                            <input type="date" name="tgl_daftar" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Tanggal Selesai</label>
                            <input type="date" name="tgl_selesai" class="form-control" required>
                        </div>
                                        </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Semester</label>
                            <input type="text" name="semester" class="form-control" placeholder="Masukkan semester" required>
                        </div>
                        <div class="form-group">
                            <label>Durasi (bulan)</label>
                            <input type="text" name="durasi" class="form-control" placeholder="Contoh: 3,5" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label id="labelProposal">Proposal Magang (Wajib)</label>
                            <input type="file" name="proposal_magang" id="inputProposal" class="form-control" accept=".pdf,.doc,.docx" required>
                        </div>
                        <div class="form-group">
                            <label id="labelSuratPengantar">Surat Pengantar (Wajib)</label>
                            <input type="file" name="surat_pengantar" id="inputSuratPengantar" class="form-control" accept=".pdf,.doc,.docx" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>File Lainnya</label>
                        <input type="file" name="file_lainnya" class="form-control">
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
                <h3><img src="/magang/assets/images/edit.png" alt="Edit" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Edit Peserta</h3>
                <button class="modal-close" onclick="closeModal('modalEdit')">✕</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Nama Lengkap</label>
                            <input type="text" name="nama" id="editNama" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>NIM / NIS</label>
                            <input type="text" name="nim" id="editNim" class="form-control" required>
                        </div>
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
                            <label>Jurusan</label>
                            <input type="text" name="jurusan" id="editJurusan" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Jenjang</label>
                        <select name="jenjang" id="editJenjang" class="form-control" required onchange="handleJenjangChangeAdmin(this.value, 'edit')">
                            <option value="SMK">SMK</option>
                            <option value="Kuliah">Kuliah</option>
                        </select>
                    </div>

                    <div id="edit_wrapper_jenjang_detail" class="form-group" style="display:none;">
                        <label>Tingkat Pendidikan (Kuliah)</label>
                        <select name="tingkat" id="edit_jenjang_detail" class="form-control">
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
                            <label>Tanggal Daftar</label>
                            <input type="date" name="tgl_daftar" id="editTglDaftar" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Tanggal Selesai</label>
                            <input type="date" name="tgl_selesai" id="editTglSelesai" class="form-control" required>
                        </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Semester</label>
                            <input type="text" name="semester" id="editSemester" class="form-control" placeholder="Masukkan semester">
                        </div>
                        <div class="form-group">
                            <label>Durasi (bulan)</label>
                            <input type="text" name="durasi" id="editDurasi" class="form-control" placeholder="Contoh: 3,5">
                        </div>
                    </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Ganti Proposal Magang</label>
                            <input type="file" name="proposal_magang" class="form-control" accept=".pdf,.doc,.docx">
                            <small class="text-muted">Biarkan kosong jika tidak ingin mengubah proposal.</small>
                        </div>
                        <div class="form-group">
                            <label>Ganti Surat Pengantar</label>
                            <input type="file" name="surat_pengantar" class="form-control" accept=".pdf,.doc,.docx">
                            <small class="text-muted">Biarkan kosong jika tidak ingin mengubah surat pengantar.</small>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Ganti File Lainnya</label>
                            <input type="file" name="file_lainnya" class="form-control">
                            <small class="text-muted">Biarkan kosong jika tidak ingin mengubah file lainnya.</small>
                        </div>
                        <div class="form-group">
                            <label>Ganti SK Penilaian</label>
                            <input type="file" name="sk_penilaian" class="form-control" accept=".pdf">
                            <small class="text-muted">Upload ulang jika ada kesalahan (Format PDF).</small>
                        </div>
                    </div>

                    </div> <!-- end modal-body -->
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
                <h3><img src="/magang/assets/images/centang.png" alt="Setuju" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Setujui Peserta</h3>
                <button class="modal-close" onclick="closeModal('modalSetujui')">✕</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="setujui">
                <input type="hidden" name="id" id="setujuiId">
                <div class="modal-body">
                    <div class="alert alert-info" style="margin-bottom: 15px; font-size: 0.9rem; line-height: 1.6;">
                        <p>Yth. Saudara/i <strong id="setujuiNama"></strong>,</p>
                        <p style="margin-top: 8px;">Berdasarkan hasil seleksi dan pertimbangan dari pihak perusahaan, dengan ini kami menyatakan bahwa Saudara/i diterima sebagai peserta magang di <strong>PT Tanjungenim Lestari</strong>.</p>
                        <p style="margin-top: 8px;">Kami berharap Saudara/i dapat mengikuti kegiatan magang dengan disiplin, bertanggung jawab, dan mematuhi seluruh peraturan yang berlaku di perusahaan.</p>
                    </div>
                    <div class="form-group">
                        <label>📎 Unggah Surat Balasan (Format PDF/Doc)</label>
                        <input type="file" name="surat_balasan" class="form-control" accept=".pdf,.doc,.docx" required>
                        <small style="color: var(--text-muted); font-size: 0.78rem;">Format: PDF, DOC, DOCX. Maks 10MB.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalSetujui')">Batal</button>
                    <button type="submit" class="btn btn-success">Setujui</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal Tolak Peserta -->
    <div class="modal-overlay" id="modalTolak">
        <div class="modal">
            <div class="modal-header">
                <h3><img src="/magang/assets/images/tolak.png" alt="Tolak" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Tolak Pendaftaran</h3>
                <button class="modal-close" onclick="closeModal('modalTolak')">✕</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="tolak">
                <input type="hidden" name="id" id="tolakId">
                <div class="modal-body">
                    <div class="alert alert-warning" style="margin-bottom: 15px; font-size: 0.88rem; line-height: 1.5;">
                        <p>Yth. Saudara/i <strong id="tolakNama"></strong>,</p>
                        <p style="margin-top: 8px;">Berdasarkan hasil seleksi dan pertimbangan dari pihak perusahaan, dengan ini kami menyampaikan bahwa permohonan magang Saudara/i di <strong>PT Tanjungenim Lestari</strong> belum dapat kami terima pada periode ini.</p>
                        <p style="margin-top: 8px;">Kami mengucapkan terima kasih atas minat dan partisipasi Saudara/i untuk mengikuti program magang di perusahaan kami. Semoga Saudara/i mendapatkan kesempatan terbaik pada kesempatan berikutnya.</p>
                        <p style="margin-top: 8px;">Demikian informasi ini kami sampaikan. Atas perhatian dan pengertiannya, kami ucapkan terima kasih.</p>
                    </div>
                    <div class="form-group">
                        <label>📎 Unggah Surat Balasan / Penolakan</label>
                        <input type="file" name="surat_balasan" class="form-control" accept=".pdf,.doc,.docx" required>
                        <small style="color: var(--text-muted); font-size: 0.78rem;">Sertakan dokumen resmi yang menjelaskan alasan keputusan ini agar dapat dipahami oleh peserta.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalTolak')">Batal</button>
                    <button type="submit" class="btn btn-danger">Tolak Sekarang</button>
                </div>
            </form>
        </div>
    </div>




    <style>
        .table-responsive {
            padding-bottom: 20px;
            overflow-x: auto;
        }
        .action-btns {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            position: relative;
            z-index: 100;
        }
        .modal-overlay {
            pointer-events: none;
            opacity: 0;
            display: none; /* Default hidden */
        }
        .modal-overlay.show {
            display: flex !important;
            opacity: 1;
            pointer-events: auto;
        }
        td:last-child {
            white-space: nowrap;
            min-width: 160px;
        }
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.4);
            z-index: 998;
            backdrop-filter: blur(4px);
        }
        .sidebar-overlay.show {
            display: block;
        }
        @media (max-width: 768px) {
            .action-btns {
                gap: 5px;
            }
            .btn-sm {
                padding: 6px 10px;
                font-size: 0.75rem;
            }
        }
    </style>



    <script src="/magang/assets/js/script.js"></script>
    <script>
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

    function filterStatusAdmin(val) {
        const url = new URL(window.location);
        url.searchParams.set('status', val);
        if (!val) url.searchParams.delete('status');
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

        document.getElementById('editJurusan').value = data.jurusan;
        
        document.getElementById('editJenjang').value = data.jenjang;
        handleJenjangChangeAdmin(data.jenjang, 'edit');
        if (data.jenjang === 'Kuliah') {
            document.getElementById('edit_jenjang_detail').value = data.tingkat;
        }


        document.getElementById('editTglDaftar').value = data.tgl_daftar;
        document.getElementById('editTglSelesai').value = data.tgl_selesai;
        document.getElementById('editSemester').value = data.semester || '';
        document.getElementById('editDurasi').value = data.durasi || '';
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


    function openModalRobust(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            // Tutup semua modal lain dulu jika ada yang terbuka (mencegah tumpukan macet)
            document.querySelectorAll('.modal-overlay.show').forEach(m => {
                m.classList.remove('show');
            });
            
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
    }

    function setujuiPeserta(id, nama) {
        const inputId = document.getElementById('setujuiId');
        const textNama = document.getElementById('setujuiNama');
        if (inputId) inputId.value = id;
        if (textNama) textNama.textContent = nama;
        openModalRobust('modalSetujui');
    }

    function tolakPeserta(id, nama) {
        const inputId = document.getElementById('tolakId');
        const textNama = document.getElementById('tolakNama');
        if (inputId) inputId.value = id;
        if (textNama) textNama.textContent = nama;
        openModalRobust('modalTolak');
    }


    </script>
</body>
</html>
