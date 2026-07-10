<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';
requireAdmin();

$pageTitle = 'Manajemen Absensi';

// Proses aksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
        

    if ($action === 'edit') {
        $id_peserta = (int)$_POST['id_peserta'];
        $tanggal = sanitize($_POST['tanggal']);
        $status = sanitize($_POST['status']);
        $keterangan = sanitize($_POST['keterangan'] ?? '');

        $stmt = $pdo->prepare("UPDATE absensi SET status=?, keterangan=? WHERE id_peserta=? AND tanggal=?");
        $stmt->execute([$status, $keterangan, $id_peserta, $tanggal]);
        logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Mengedit data absensi peserta ID: $id_peserta tanggal: $tanggal");
        setFlash('success', "Absensi berhasil diperbarui!");
        redirect('/magang/admin/absensi.php');
    }

    if ($action === 'hapus') {
        $id_peserta = (int)$_POST['id_peserta'];
        $tanggal = sanitize($_POST['tanggal']);
        $pdo->prepare("DELETE FROM absensi WHERE id_peserta=? AND tanggal=?")->execute([$id_peserta, $tanggal]);
        logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Menghapus data absensi peserta ID: $id_peserta tanggal: $tanggal");
        setFlash('danger', "Data absensi telah dihapus.");
        redirect('/magang/admin/absensi.php');
    }
}

// Statistik absensi hari ini
$today = date('Y-m-d');
$hadir = $pdo->query("SELECT COUNT(*) FROM absensi WHERE tanggal = '$today' AND status = 'hadir'")->fetchColumn();
$sakit = $pdo->query("SELECT COUNT(*) FROM absensi WHERE tanggal = '$today' AND status = 'sakit'")->fetchColumn();
$izin = $pdo->query("SELECT COUNT(*) FROM absensi WHERE tanggal = '$today' AND status = 'izin'")->fetchColumn();
$tanpaKet = $pdo->query("SELECT COUNT(*) FROM absensi WHERE tanggal = '$today' AND status = 'tanpa_keterangan'")->fetchColumn();

// Filter
$filterStatus = $_GET['status'] ?? '';
$filterTanggal = $_GET['tanggal'] ?? '';
$search = $_GET['search'] ?? '';

$sql = "SELECT a.*, p.nim FROM absensi a LEFT JOIN peserta p ON a.id_peserta = p.id WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND a.nama LIKE ?";
    $params[] = "%$search%";
}
if ($filterStatus) {
    $sql .= " AND a.status = ?";
    $params[] = $filterStatus;
}
if ($filterTanggal) {
    $sql .= " AND a.tanggal = ?";
    $params[] = $filterTanggal;
}

$sql .= " ORDER BY a.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$absensiList = $stmt->fetchAll();

$logbookAdmin = [];
foreach ($absensiList as $a) {
    $key = $a['id_peserta'] . '_' . $a['tanggal'];
    if (!isset($logbookAdmin[$key])) {
        $logbookAdmin[$key] = [
            'id_peserta' => $a['id_peserta'],
            'nama' => $a['nama'],
            'nim' => $a['nim'],
            'departemen' => $a['departemen'],
            'instansi' => $a['instansi'],
            'jurusan' => $a['jurusan'],
            'tanggal' => $a['tanggal'],
            'masuk' => null,
            'pulang' => null,
        ];
    }
    if ($a['tipe'] === 'masuk') {
        $logbookAdmin[$key]['masuk'] = $a;
    }
    if ($a['tipe'] === 'pulang') {
        $logbookAdmin[$key]['pulang'] = $a;
    }
}

// Peserta aktif untuk dropdown
$pesertaAktif = $pdo->query("SELECT id, nama FROM peserta WHERE status = 'disetujui' ORDER BY nama ASC")->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Absensi - MagangKu</title>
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

                <!-- Stat Cards Absensi Hari Ini -->
                <div class="stats-grid animate-children">
                    <div class="stat-card card-success">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Hadir</div>
                                <div class="stat-value"><?= $hadir ?></div>
                                <div class="stat-change">Hari ini</div>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card card-warning">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Sakit</div>
                                <div class="stat-value"><?= $sakit ?></div>
                                <div class="stat-change">Hari ini</div>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card card-info">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Izin</div>
                                <div class="stat-value"><?= $izin ?></div>
                                <div class="stat-change">Hari ini</div>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card card-danger">
                        <div class="stat-header">
                            <div>
                                <div class="stat-label">Tanpa Keterangan</div>
                                <div class="stat-value"><?= $tanpaKet ?></div>
                                <div class="stat-change">Hari ini</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Toolbar -->
                <div class="toolbar">
                    <div class="toolbar-left">
                        <div class="search-box">
                            <span class="search-icon"><img src="/magang/assets/images/cari.png" alt="Cari" style="width: 16px; height: 16px; vertical-align: middle;"></span>
                            <input type="text" id="searchAbsensi" placeholder="Cari nama peserta..." 
                                   value="<?= htmlspecialchars($search) ?>"
                                   onkeyup="searchAbsen(this.value)">
                        </div>
                        <select class="filter-select" onchange="filterAbsen('status', this.value)">
                            <option value="">Semua Status</option>
                            <option value="hadir" <?= $filterStatus === 'hadir' ? 'selected' : '' ?>>Hadir</option>
                            <option value="sakit" <?= $filterStatus === 'sakit' ? 'selected' : '' ?>>Sakit</option>
                            <option value="izin" <?= $filterStatus === 'izin' ? 'selected' : '' ?>>Izin</option>
                            <option value="tanpa_keterangan" <?= $filterStatus === 'tanpa_keterangan' ? 'selected' : '' ?>>Tanpa Keterangan</option>
                        </select>
                        <input type="date" class="form-control" style="width:auto" value="<?= $filterTanggal ?>" 
                               onchange="filterAbsen('tanggal', this.value)">
                    </div>
                    <div class="toolbar-right">
                        <a href="export-absensi.php" class="btn btn-success" target="_blank">
                            <img src="/magang/assets/images/export.png" alt="Export" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Export PDF Absensi
                        </a>
                    </div>
                </div>


                <!-- Tabel Logbook Harian Gabungan -->
                <div class="card mb-3">
                    <div class="card-header">
                        <h3>Daftar Hadir dan Kegiatan Harian Peserta Praktek Kerja Lapangan</h3>
                    </div>
                    <div class="card-body no-padding">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Peserta</th>
                                        <th>Instansi</th>
                                        <th>Jurusan</th>
                                        <th>Tanggal</th>
                                        <th>Jam Masuk</th>
                                        <th>Jam Pulang</th>
                                        <th>Kegiatan Harian</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $no = 1;
                                    foreach ($logbookAdmin as $l): 
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <div class="user-info">
                                                <div class="user-avatar"><?= strtoupper(substr($l['nama'], 0, 1)) ?></div>
                                                <div>
                                                    <div class="user-name"><?= htmlspecialchars($l['nama']) ?></div>
                                                    <small class="text-muted" style="display:block;">NIM: <?= htmlspecialchars($l['nim'] ?? '-') ?></small>
                                                    <small class="text-muted"><?= htmlspecialchars($l['departemen'] ?: '-') ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($l['instansi'] ?: '-') ?></td>
                                        <td><?= htmlspecialchars($l['jurusan'] ?: '-') ?></td>
                                        <td><?= formatTanggalSingkat($l['tanggal']) ?></td>
                                        <td><?= $l['masuk'] ? $l['masuk']['jam'] : '<span class="text-muted">-</span>' ?></td>
                                        <td><?= $l['pulang'] ? $l['pulang']['jam'] : '<span class="text-muted">-</span>' ?></td>
                                        <td>
                                            <?php 
                                            $kegiatan = $l['pulang']['deskripsi_kegiatan'] ?? $l['masuk']['deskripsi_kegiatan'] ?? ''; 
                                            ?>
                                            <div title="<?= htmlspecialchars($kegiatan) ?>" style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                <?= $kegiatan ? htmlspecialchars($kegiatan) : '<span class="text-muted">-</span>' ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="action-btns">
                                                <button type="button" class="btn btn-sm btn-info" onclick="editAbsensi('<?= $l['id_peserta'] ?>', '<?= $l['tanggal'] ?>', '<?= ($l['masuk'] ? $l['masuk']['status'] : ($l['pulang'] ? $l['pulang']['status'] : '')) ?>', '<?= htmlspecialchars($l['masuk'] ? $l['masuk']['keterangan'] : ($l['pulang'] ? $l['pulang']['keterangan'] : ''), ENT_QUOTES) ?>')" title="Edit"><img src="/magang/assets/images/edit.png" alt="Edit" style="width: 16px; height: 16px; vertical-align: middle;"></button>
                                                <form method="POST" style="display:inline" onsubmit="return confirmDelete()">
                                                    <input type="hidden" name="action" value="hapus">
                                                    <input type="hidden" name="id_peserta" value="<?= $l['id_peserta'] ?>">
                                                    <input type="hidden" name="tanggal" value="<?= $l['tanggal'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger"><img src="/magang/assets/images/sampah.png" alt="Hapus" style="width: 16px; height: 16px; vertical-align: middle;"></button>
                                                </form>
                                                <a href="/magang/admin/export-logbook.php?id=<?= $l['id_peserta'] ?>" target="_blank" class="btn btn-sm btn-success" title="Logbook"><img src="/magang/assets/images/export.png" alt="Logbook" style="width: 16px; height: 16px; vertical-align: middle;"></a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php 
                                    endforeach; 
                                    if (empty($logbookAdmin)):
                                    ?>
                                    <tr><td colspan="8" class="text-center">Tidak ada data absensi / kegiatan</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>



    <!-- Modal Edit Absensi -->
    <div class="modal-overlay" id="modalEditAbsen">
        <div class="modal">
            <div class="modal-header">
                <h3><img src="/magang/assets/images/edit.png" alt="Edit" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Edit Absensi</h3>
                <button class="modal-close" onclick="closeModal('modalEditAbsen')">✕</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id_peserta" id="editAbsenIdPeserta">
                <input type="hidden" name="tanggal" id="editAbsenTanggal">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Status Kehadiran</label>
                        <select name="status" id="editAbsenStatus" class="form-control" required>
                            <option value="hadir">Hadir</option>
                            <option value="sakit">Sakit</option>
                            <option value="izin">Izin</option>
                            <option value="tanpa_keterangan">Tanpa Keterangan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Keterangan</label>
                        <textarea name="keterangan" id="editAbsenKeterangan" class="form-control"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalEditAbsen')">Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui</button>
                </div>
            </form>
        </div>
    </div>

    <script src="/magang/assets/js/script.js"></script>
    <script>
    function searchAbsen(val) {
        const url = new URL(window.location);
        url.searchParams.set('search', val);
        if (!val) url.searchParams.delete('search');
        clearTimeout(window._searchTimeout);
        window._searchTimeout = setTimeout(() => { window.location = url; }, 500);
    }

    function filterAbsen(key, val) {
        const url = new URL(window.location);
        url.searchParams.set(key, val);
        if (!val) url.searchParams.delete(key);
        window.location = url;
    }

    function editAbsensi(id_peserta, tanggal, status, keterangan) {
        document.getElementById('editAbsenIdPeserta').value = id_peserta;
        document.getElementById('editAbsenTanggal').value = tanggal;
        document.getElementById('editAbsenStatus').value = status;
        document.getElementById('editAbsenKeterangan').value = keterangan;
        openModal('modalEditAbsen');
    }
    </script>
</body>
</html>
