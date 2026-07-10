<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';
requirePIC();

$pageTitle = 'Data Peserta Magang (PIC)';

// Proses aksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'pindah_departemen') {
        $id = (int)$_POST['id'];
        $departemen_select = sanitize($_POST['departemen_select'] ?? '');
        $departemen = ($departemen_select === '__NEW__') ? sanitize($_POST['departemen_baru'] ?? '') : $departemen_select;

        $stmt = $pdo->prepare("UPDATE peserta SET departemen=? WHERE id=?");
        $stmt->execute([$departemen, $id]);
        
        logAktivitas($pdo, $_SESSION['user_id'], 'pic', "Memperbarui departemen peserta ID: $id");
        setFlash('success', "Departemen berhasil diperbarui!");
        redirect('/magang/pic/peserta.php');
    }

    if ($action === 'selesai') {
        $id = (int)$_POST['id'];
        $skPenilaian = null;

        if (isset($_FILES['sk_penilaian']) && $_FILES['sk_penilaian']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['sk_penilaian']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'pdf') {
                setFlash('danger', "Gagal menyelesaikan! SK / Form Penilaian harus berformat PDF.");
                redirect('/magang/pic/peserta.php');
            }
            $uploadDir = __DIR__ . '/../uploads/sk_penilaian/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $skPenilaian = 'sk_penilaian_' . $id . '_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['sk_penilaian']['tmp_name'], $uploadDir . $skPenilaian);
        } else {
            setFlash('danger', "Gagal: SK / Form Penilaian wajib diunggah.");
            redirect('/magang/pic/peserta.php');
        }

        $stmt = $pdo->prepare("UPDATE peserta SET status='selesai', sk_penilaian=? WHERE id=?");
        $stmt->execute([$skPenilaian, $id]);
        
        logAktivitas($pdo, $_SESSION['user_id'], 'pic', "Menyelesaikan magang peserta ID: $id");
        setFlash('success', "Status peserta berhasil diubah menjadi Selesai dengan SK / Penilaian!");
        redirect('/magang/pic/peserta.php');
    }
}

$search = $_GET['search'] ?? '';
$filterStatus = $_GET['status'] ?? '';
$filterJenjang = $_GET['jenjang'] ?? '';

$picJabatan = getPICJabatan($pdo);

$sql = "SELECT * FROM peserta WHERE LOWER(departemen) = LOWER(?)";
$params = [$picJabatan];

if ($filterStatus) {
    $sql .= " AND status = ?";
    $params[] = $filterStatus;
} else {
    $sql .= " AND status IN ('disetujui', 'selesai')";
}

if ($filterJenjang) {
    $sql .= " AND jenjang = ?";
    $params[] = $filterJenjang;
}

if ($search) {
    $sql .= " AND nama LIKE ?";
    $params[] = "%$search%";
}

$sql .= " ORDER BY created_at DESC";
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
    <title><?= $pageTitle ?> - MagangKu</title>
    <link rel="stylesheet" href="/magang/assets/css/style.css?v=<?= time() ?>">
    <style>
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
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

                <div class="toolbar" style="flex-wrap: wrap; gap: 10px;">
                    <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; flex:1;">
                        <div class="search-box">
                            <span class="search-icon"><img src="/magang/assets/images/cari.png" alt="Cari" style="width: 16px; height: 16px; vertical-align: middle;"></span>
                            <input type="text" id="searchPeserta" placeholder="Cari nama peserta..." 
                                   value="<?= htmlspecialchars($search) ?>"
                                   onkeyup="searchData(this.value)">
                        </div>
                        <select class="filter-select" id="filterStatusPIC" onchange="filterStatusPIC(this.value)">
                            <option value="">Semua (Aktif & Selesai)</option>
                            <option value="disetujui" <?= $filterStatus === 'disetujui' ? 'selected' : '' ?>>Peserta Aktif</option>
                            <option value="selesai" <?= $filterStatus === 'selesai' ? 'selected' : '' ?>>Selesai Magang</option>
                        </select>
                        <select class="filter-select" id="filterJenjangPIC" onchange="filterJenjangPIC(this.value)">
                            <option value="">Semua Jenjang</option>
                            <option value="SMK" <?= $filterJenjang === 'SMK' ? 'selected' : '' ?>>SMK</option>
                            <option value="Kuliah" <?= $filterJenjang === 'Kuliah' ? 'selected' : '' ?>>Kuliah</option>
                        </select>
                    </div>
                    <a href="/magang/pic/export-peserta.php?status=<?= urlencode($filterStatus) ?>&jenjang=<?= urlencode($filterJenjang) ?>&search=<?= urlencode($search) ?>" 
                       target="_blank" class="btn btn-success" style="white-space:nowrap;">
                        <img src="/magang/assets/images/export.png" alt="Export" style="width:16px;height:16px;vertical-align:middle;margin-right:4px;"> Export Excel
                    </a>
                </div>

                <div class="card">
                    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
                        <h3><img src="/magang/assets/images/pesertamagang.png" alt="" style="width:20px;height:20px;vertical-align:middle;margin-right:6px;"> Data Peserta Magang
                        <small style="font-weight:400; font-size:0.8rem; color:var(--text-muted); margin-left:8px;">Total: <?= count($pesertaList) ?> peserta</small></h3>
                    </div>
                    <div class="card-body no-padding">
                        <div class="table-responsive">
                            <table class="table">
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
                                        <th>SK Penilaian</th>
                                        <th>Status</th>
                                        <th style="width: 140px; text-align: center;">Aksi</th>

                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($pesertaList)): ?>
                                    <tr>
                                        <td colspan="11">



                                            <div class="empty-state" style="text-align: center; padding: 30px;">
                                                <div class="empty-icon" style="font-size: 3rem; margin-bottom: 10px;"></div>
                                                <h4>Tidak ada peserta magang aktif</h4>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($pesertaList as $i => $p): ?>
                                        <tr>
                                            <td><?= $i + 1 ?></td>
                                            <td>
                                                <div class="user-info">
                                                    <div class="user-avatar" style="width:32px;height:32px;border-radius:50%;background:var(--primary-color);color:white;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:12px;"><?= strtoupper(substr($p['nama'], 0, 1)) ?></div>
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
                                                <span class="badge badge-<?= $p['jenjang'] === 'Kuliah' ? 'primary' : 'info' ?>" style="font-size: 10px;">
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
                                                <?php if ($p['tgl_mulai_magang'] && $p['tgl_selesai_magang'] && $p['tgl_mulai_magang'] !== '0000-00-00' && $p['tgl_selesai_magang'] !== '0000-00-00'): ?>
                                                    <div><?= formatTanggalSingkat($p['tgl_mulai_magang']) ?></div>
                                                    <div>-</div>
                                                    <div><?= formatTanggalSingkat($p['tgl_selesai_magang']) ?></div>
                                                <?php else: ?>
                                                    <span class="text-muted">Belum diset</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($p['sk_penilaian']): ?>
                                                    <a href="/magang/uploads/sk_penilaian/<?= htmlspecialchars($p['sk_penilaian']) ?>" target="_blank" class="btn btn-sm btn-success" title="SK Penilaian"><img src="/magang/assets/images/donwload.png" style="width:13px;height:13px;vertical-align:middle;"> SK</a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= badgeStatus($p['status']) ?></td>



                                            <td>
                                                <div style="display:flex; flex-direction:column; gap:6px; align-items:stretch; max-width:140px; margin:0 auto;">
                                                    <div style="display:flex; gap:4px; flex-wrap:wrap; justify-content:center;">
                                                        <a href="/magang/pic/dokumen-peserta.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-warning" title="Lihat Dokumen">
                                                            <img src="/magang/assets/images/file.png" alt="" style="width:13px;height:13px;vertical-align:middle;margin-right:3px;"> Dokumen
                                                        </a>
                                                        <?php if ($p['status'] === 'disetujui'): ?>
                                                        <button type="button" class="btn btn-sm btn-secondary" onclick="tandaiSelesai(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['nama'])) ?>')" title="Tandai Selesai"><img src="/magang/assets/images/centang.png" alt="Selesai" style="width:13px;height:13px;vertical-align:middle;margin-right:3px;"> Selesai</button>
                                                        <?php endif; ?>
                                                    </div>
                                                    <button class="btn btn-sm btn-info" style="width:100%;" onclick="editDepartemen(<?= htmlspecialchars(json_encode([
                                                        'id' => $p['id'],
                                                        'nama' => $p['nama'],
                                                        'departemen' => $p['departemen'] ?? '',
                                                        'tgl_mulai_magang' => $p['tgl_mulai_magang'] ?? '',
                                                        'tgl_selesai_magang' => $p['tgl_selesai_magang'] ?? ''
                                                    ])) ?>)" title="Set Departemen">Set Departemen</button>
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

    <!-- Modal Tandai Selesai -->
    <div class="modal-overlay" id="modalSelesai">
        <div class="modal">
            <div class="modal-header">
                <h3>Tandai Selesai Magang</h3>
                <button class="modal-close" onclick="closeModal('modalSelesai')">✕</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="selesai">
                <input type="hidden" name="id" id="selesaiId">
                <div class="modal-body">
                    <p>Tandai <strong id="selesaiNama"></strong> sebagai selesai magang.</p>
                    <div class="form-group" style="margin-top: 15px;">
                        <label>Upload SK / Form Penilaian (PDF)</label>
                        <input type="file" name="sk_penilaian" class="form-control" accept=".pdf" required>
                        <small style="color: var(--text-muted); font-size: 0.8rem;">Dokumen ini wajib diunggah sebagai tanda selesainya masa magang.</small>
                    </div>
                </div>
                <div class="modal-footer" style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalSelesai')">Batal</button>
                    <button type="submit" class="btn btn-primary">Konfirmasi Selesai</button>
                </div>
            </form>
        </div>
    </div>

    <script src="/magang/assets/js/script.js"></script>
    <script>

    function searchData(val) {
        const url = new URL(window.location);
        url.searchParams.set('search', val);
        if (!val) url.searchParams.delete('search');
        clearTimeout(window._searchTimeout);
        window._searchTimeout = setTimeout(() => { window.location = url; }, 500);
    }

    function filterStatusPIC(val) {
        const url = new URL(window.location);
        url.searchParams.set('status', val);
        if (!val) url.searchParams.delete('status');
        window.location = url;
    }

    function filterJenjangPIC(val) {
        const url = new URL(window.location);
        url.searchParams.set('jenjang', val);
        if (!val) url.searchParams.delete('jenjang');
        window.location = url;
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

    function tandaiSelesai(id, nama) {
        document.getElementById('selesaiId').value = id;
        document.getElementById('selesaiNama').innerText = nama;
        openModal('modalSelesai');
    }
    </script>
</body>
</html>
