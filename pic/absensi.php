<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';
requirePIC();

$pageTitle = 'Manajemen Absensi (PIC)';

// Proses aksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
        
    if ($action === 'tambah') {
        $id_peserta = (int)$_POST['id_peserta'];
        $tanggal = sanitize($_POST['tanggal']);
        $status = sanitize($_POST['status']);
        $keterangan = sanitize($_POST['keterangan'] ?? '');

        $stmt = $pdo->prepare("INSERT INTO absensi (id_peserta, tanggal, status, keterangan) VALUES (?, ?, ?, ?)");
        $stmt->execute([$id_peserta, $tanggal, $status, $keterangan]);
        
        $nama = $pdo->query("SELECT nama FROM peserta WHERE id=$id_peserta")->fetchColumn();
        logAktivitas($pdo, $_SESSION['user_id'], 'pic', "Menambahkan absensi $status untuk: $nama");
        setFlash('success', "Absensi berhasil ditambahkan!");
        redirect('/magang/pic/absensi.php');
    }

    if ($action === 'edit') {
        $id_peserta = (int)$_POST['id_peserta'];
        $tanggal = sanitize($_POST['tanggal']);
        $status = sanitize($_POST['status']);
        $keterangan = sanitize($_POST['keterangan'] ?? '');

        $stmt = $pdo->prepare("UPDATE absensi SET status=?, keterangan=? WHERE id_peserta=? AND tanggal=? AND id_peserta IN ($pesertaIds)");
        $stmt->execute([$status, $keterangan, $id_peserta, $tanggal]);
        logAktivitas($pdo, $_SESSION['user_id'], 'pic', "Mengedit data absensi peserta ID: $id_peserta tanggal: $tanggal");
        setFlash('success', "Absensi berhasil diperbarui!");
        redirect('/magang/pic/absensi.php');
    }

    if ($action === 'hapus') {
        $id_peserta = (int)$_POST['id_peserta'];
        $tanggal = sanitize($_POST['tanggal']);
        $pdo->prepare("DELETE FROM absensi WHERE id_peserta=? AND tanggal=? AND id_peserta IN ($pesertaIds)")->execute([$id_peserta, $tanggal]);
        logAktivitas($pdo, $_SESSION['user_id'], 'pic', "Menghapus data absensi peserta ID: $id_peserta tanggal: $tanggal");
        setFlash('danger', "Data absensi telah dihapus.");
        redirect('/magang/pic/absensi.php');
    }
}

// Statistik absensi hari ini
$today = date('Y-m-d');
$picJabatan = getPICJabatan($pdo);

$hadirStmt = $pdo->prepare("SELECT COUNT(*) FROM absensi a JOIN peserta p ON a.id_peserta = p.id WHERE a.tanggal = ? AND a.status = 'hadir' AND LOWER(p.departemen) = LOWER(?)");
$hadirStmt->execute([$today, $picJabatan]);
$hadir = $hadirStmt->fetchColumn();

$sakitStmt = $pdo->prepare("SELECT COUNT(*) FROM absensi a JOIN peserta p ON a.id_peserta = p.id WHERE a.tanggal = ? AND a.status = 'sakit' AND LOWER(p.departemen) = LOWER(?)");
$sakitStmt->execute([$today, $picJabatan]);
$sakit = $sakitStmt->fetchColumn();

$izinStmt = $pdo->prepare("SELECT COUNT(*) FROM absensi a JOIN peserta p ON a.id_peserta = p.id WHERE a.tanggal = ? AND a.status = 'izin' AND LOWER(p.departemen) = LOWER(?)");
$izinStmt->execute([$today, $picJabatan]);
$izin = $izinStmt->fetchColumn();

$tanpaKetStmt = $pdo->prepare("SELECT COUNT(*) FROM absensi a JOIN peserta p ON a.id_peserta = p.id WHERE a.tanggal = ? AND a.status = 'tanpa_keterangan' AND LOWER(p.departemen) = LOWER(?)");
$tanpaKetStmt->execute([$today, $picJabatan]);
$tanpaKet = $tanpaKetStmt->fetchColumn();

// Filter
$filterStatus = $_GET['status'] ?? '';
$filterTanggal = $_GET['tanggal'] ?? '';
$search = $_GET['search'] ?? '';

$sql = "SELECT a.*, p.nim, p.departemen, p.instansi, p.jurusan FROM absensi a LEFT JOIN peserta p ON a.id_peserta = p.id WHERE LOWER(p.departemen) = LOWER(?)";
$params = [$picJabatan];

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

$logbookPIC = [];
foreach ($absensiList as $a) {
    $key = $a['id_peserta'] . '_' . $a['tanggal'];
    if (!isset($logbookPIC[$key])) {
        $logbookPIC[$key] = [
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
        $logbookPIC[$key]['masuk'] = $a;
    }
    if ($a['tipe'] === 'pulang') {
        $logbookPIC[$key]['pulang'] = $a;
    }
}

// Peserta aktif untuk dropdown
$pesertaAktifStmt = $pdo->prepare("SELECT id, nama FROM peserta WHERE status = 'disetujui' AND LOWER(departemen) = LOWER(?) ORDER BY nama ASC");
$pesertaAktifStmt->execute([$picJabatan]);
$pesertaAktif = $pesertaAktifStmt->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Absensi - MagangKu</title>
    <link rel="stylesheet" href="/magang/assets/css/style.css?v=<?= time() ?>">
    <style>
        /* Toolbar */
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .toolbar-left {
            display: flex;
            gap: 15px;
            flex: 1;
            align-items: center;
            flex-wrap: wrap;
        }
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

                <!-- Toolbar -->
                <div class="toolbar">
                    <div class="toolbar-left">
                        <div class="search-box">
                            <span class="search-icon"><img src="/magang/assets/images/cari.png" alt="Cari" style="width: 16px; height: 16px; vertical-align: middle;"></span>
                            <input type="text" id="searchAbsensi" placeholder="Cari nama peserta..." 
                                   value="<?= htmlspecialchars($search) ?>"
                                   onkeyup="searchAbsen(this.value)">
                        </div>
                        <select class="filter-select form-control" style="width: auto;" onchange="filterAbsen('status', this.value)">
                            <option value="">Semua Status</option>
                            <option value="hadir" <?= $filterStatus === 'hadir' ? 'selected' : '' ?>>Hadir</option>
                            <option value="sakit" <?= $filterStatus === 'sakit' ? 'selected' : '' ?>>Sakit</option>
                            <option value="izin" <?= $filterStatus === 'izin' ? 'selected' : '' ?>>Izin</option>
                            <option value="tanpa_keterangan" <?= $filterStatus === 'tanpa_keterangan' ? 'selected' : '' ?>>Tanpa Keterangan</option>
                        </select>
                        <input type="date" class="form-control" style="width:auto" value="<?= $filterTanggal ?>" 
                               onchange="filterAbsen('tanggal', this.value)">
                    </div>
                    <div class="action-top mb-3">
                    <a href="export-absensi.php" class="btn btn-success" target="_blank">
                        <img src="/magang/assets/images/export.png" alt="Export" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Export PDF Absensi
                    </a>
                    <button class="btn btn-primary" onclick="openModal('modalTambahAbsen')">
                        <img src="/magang/assets/images/tambah.png" alt="Tambah" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Tambah Absensi
                    </button>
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
                                    foreach ($logbookPIC as $l): 
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <div class="user-info" style="display:flex;align-items:center;gap:10px;">
                                                <div class="user-avatar" style="width:32px;height:32px;border-radius:50%;background:var(--primary-color);color:white;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:12px;"><?= strtoupper(substr($l['nama'], 0, 1)) ?></div>
                                                <div>
                                                    <div class="user-name"><?= htmlspecialchars($l['nama']) ?></div>
                                                    <small class="text-muted" style="display:block; font-size:11px;">NIM: <?= htmlspecialchars($l['nim'] ?? '-') ?></small>
                                                    <small class="text-muted" style="display:block; font-size:11px;"><?= htmlspecialchars($l['departemen'] ?: '-') ?></small>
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
                                            <div title="<?= htmlspecialchars($kegiatan) ?>" style="max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 13px;">
                                                <?= $kegiatan ? htmlspecialchars($kegiatan) : '<span class="text-muted">-</span>' ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="action-btns" style="display: flex; gap: 5px;">
                                                <button type="button" class="btn btn-sm btn-info" onclick="editAbsensi('<?= $l['id_peserta'] ?>', '<?= $l['tanggal'] ?>', '<?= ($l['masuk'] ? $l['masuk']['status'] : ($l['pulang'] ? $l['pulang']['status'] : '')) ?>', '<?= htmlspecialchars($l['masuk'] ? $l['masuk']['keterangan'] : ($l['pulang'] ? $l['pulang']['keterangan'] : ''), ENT_QUOTES) ?>')" title="Edit"><img src="/magang/assets/images/edit.png" alt="Edit" style="width: 16px; height: 16px; vertical-align: middle;"></button>
                                                <form method="POST" style="display:inline" onsubmit="return confirm('Yakin menghapus?')">
                                                    <input type="hidden" name="action" value="hapus">
                                                    <input type="hidden" name="id_peserta" value="<?= $l['id_peserta'] ?>">
                                                    <input type="hidden" name="tanggal" value="<?= $l['tanggal'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger"><img src="/magang/assets/images/sampah.png" alt="Hapus" style="width: 16px; height: 16px; vertical-align: middle;"></button>
                                                </form>
                                                <a href="/magang/pic/export-logbook.php?id=<?= $l['id_peserta'] ?>" target="_blank" class="btn btn-sm btn-success" title="Logbook"><img src="/magang/assets/images/export.png" alt="Logbook" style="width: 16px; height: 16px; vertical-align: middle;"></a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php 
                                    endforeach; 
                                    if (empty($logbookPIC)):
                                    ?>
                                    <tr><td colspan="8" class="text-center">Tidak ada data absensi / kegiatan</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Absensi -->
    <div class="modal-overlay" id="modalTambahAbsen">
        <div class="modal">
            <div class="modal-header">
                <h3><img src="/magang/assets/images/tambah.png" alt="Tambah" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Tambah Absensi</h3>
                <button class="modal-close" onclick="closeModal('modalTambahAbsen')">✕</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="tambah">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Peserta</label>
                        <select name="id_peserta" class="form-control" required>
                            <option value="">-- Pilih Peserta --</option>
                            <?php foreach ($pesertaAktif as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="display:flex; gap:15px; margin-bottom: 15px;">
                        <div class="form-group" style="flex:1;">
                            <label>Tanggal</label>
                            <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group" style="flex:1;">
                            <label>Status Kehadiran</label>
                            <select name="status" class="form-control" required>
                                <option value="hadir">Hadir</option>
                                <option value="sakit">Sakit</option>
                                <option value="izin">Izin</option>
                                <option value="tanpa_keterangan">Tanpa Keterangan</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Keterangan (Opsional)</label>
                        <textarea name="keterangan" class="form-control" placeholder="Tambahkan keterangan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalTambahAbsen')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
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
                <div class="modal-footer" style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">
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
