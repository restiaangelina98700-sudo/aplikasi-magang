<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';
requireSuperAdmin();

$pageTitle = 'Manajemen Akun PIC';

// Proses aksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'tambah') {
        $nama = sanitize($_POST['nama']);
        $no_hp = sanitize($_POST['no_hp']);
        $email = sanitize($_POST['email']);
        $password = password_hash($_POST['password'] ?? '', PASSWORD_DEFAULT);
        
        $jabatan_select = sanitize($_POST['jabatan_select'] ?? '');
        $jabatan = ($jabatan_select === '__NEW__') ? sanitize($_POST['jabatan_baru'] ?? '') : $jabatan_select;
        
        $stmt = $pdo->prepare("INSERT INTO pic (nama, no_hp, email, password, jabatan) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$nama, $no_hp, $email, $password, $jabatan]);
        
        logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Menambahkan akun PIC baru: $nama");
        setFlash('success', "Akun PIC berhasil ditambahkan!");
        redirect('/magang/admin/pic.php');
    }

    if ($action === 'edit') {
        $id = (int)$_POST['id'];
        $nama = sanitize($_POST['nama']);
        $no_hp = sanitize($_POST['no_hp'] ?? '');
        $email = sanitize($_POST['email']);
        $password = $_POST['password'] ?? '';
        
        $jabatan_select = sanitize($_POST['jabatan_select'] ?? '');
        $jabatan = ($jabatan_select === '__NEW__') ? sanitize($_POST['jabatan_baru'] ?? '') : $jabatan_select;
        
        if (!empty($password)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE pic SET nama=?, no_hp=?, email=?, password=?, jabatan=? WHERE id=?");
            $stmt->execute([$nama, $no_hp, $email, $hash, $jabatan, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE pic SET nama=?, no_hp=?, email=?, jabatan=? WHERE id=?");
            $stmt->execute([$nama, $no_hp, $email, $jabatan, $id]);
        }

        logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Mengedit profil PIC ID: $id");
        setFlash('success', "Akun PIC berhasil diperbarui!");
        redirect('/magang/admin/pic.php');
    }

    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $pdo->prepare("DELETE FROM pic WHERE id=?")->execute([$id]);
        logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Menghapus akun PIC ID: $id");
        setFlash('danger', "Akun PIC telah dihapus.");
        redirect('/magang/admin/pic.php');
    }
}

// Ambil data pic
$stmt = $pdo->query("SELECT * FROM pic ORDER BY created_at DESC");
$picList = $stmt->fetchAll();

// Ambil daftar jabatan unik dari tabel pic untuk dropdown
$stmtJabatan = $pdo->query("SELECT DISTINCT jabatan FROM pic WHERE jabatan IS NOT NULL AND jabatan != '' ORDER BY jabatan ASC");
$jabatanList = $stmtJabatan->fetchAll(PDO::FETCH_COLUMN);

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - MagangKu</title>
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

                <div class="toolbar" style="display:flex; justify-content:space-between; margin-bottom:20px;">
                    <h2>Daftar Penanggung Jawab Magang (PIC)</h2>
                    <button class="btn btn-primary" onclick="openModal('modalTambahPIC')">
                        <img src="/magang/assets/images/tambah.png" alt="Tambah" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Tambah PIC
                    </button>
                </div>

                <div class="card">
                    <div class="card-body no-padding">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama</th>
                                        <th>No. HP</th>
                                        <th>Email</th>
                                        <th>Departemen</th>
                                        <th>Terdaftar</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($picList)): ?>
                                    <tr>
                                         <td colspan="7">
                                            <div class="empty-state" style="text-align: center; padding: 30px;">
                                                <div class="empty-icon" style="margin-bottom: 10px;"><img src="/magang/assets/images/akunpic.png" alt="PIC" style="width: 48px; height: 48px;"></div>
                                                <h4>Tidak ada data PIC</h4>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($picList as $i => $pic): ?>
                                        <tr>
                                            <td><?= $i + 1 ?></td>
                                            <td>
                                                <div class="user-info" style="display:flex;align-items:center;gap:10px;">
                                                    <div class="user-avatar" style="width:32px;height:32px;border-radius:50%;background:var(--primary-color);color:white;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:12px;"><?= strtoupper(substr($pic['nama'], 0, 1)) ?></div>
                                                    <div class="user-name"><?= htmlspecialchars($pic['nama']) ?></div>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars($pic['no_hp'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($pic['email']) ?></td>
                                            <td><?= htmlspecialchars($pic['jabatan'] ?? '-') ?></td>
                                            <td><?= formatTanggalSingkat($pic['created_at']) ?></td>
                                            <td>
                                                <div class="action-btns" style="display: flex; gap: 5px;">
                                                    <button class="btn btn-sm btn-info" onclick="editPIC(<?= htmlspecialchars(json_encode([
                                                        'id' => $pic['id'],
                                                        'nama' => $pic['nama'],
                                                        'no_hp' => $pic['no_hp'] ?? '',
                                                        'email' => $pic['email'],
                                                        'alamat' => $pic['alamat'] ?? '',
                                                        'jabatan' => $pic['jabatan'] ?? ''
                                                    ])) ?>)" title="Edit"><img src="/magang/assets/images/edit.png" alt="Edit" style="width: 16px; height: 16px; vertical-align: middle;"></button>
                                                    <form method="POST" style="display:inline" onsubmit="return confirm('Yakin menghapus akun PIC ini?')">
                                                        <input type="hidden" name="action" value="hapus">
                                                        <input type="hidden" name="id" value="<?= $pic['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger" title="Hapus"><img src="/magang/assets/images/sampah.png" alt="Hapus" style="width: 16px; height: 16px; vertical-align: middle;"></button>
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
        </div>
    </div>

    <!-- Modal Tambah PIC -->
    <div class="modal-overlay" id="modalTambahPIC">
        <div class="modal">
            <div class="modal-header">
                <h3><img src="/magang/assets/images/tambah.png" alt="Tambah" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Tambah Akun PIC</h3>
                <button class="modal-close" onclick="closeModal('modalTambahPIC')">✕</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="tambah">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>No. HP</label>
                        <input type="text" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label>Departemen</label>
                        <select name="jabatan_select" class="form-control" required onchange="toggleJabatanInput(this, 'tambah')">
                            <option value="">-- Pilih Departemen --</option>
                            <?php foreach ($jabatanList as $j): ?>
                                <option value="<?= htmlspecialchars($j) ?>"><?= htmlspecialchars($j) ?></option>
                            <?php endforeach; ?>
                            <option value="__NEW__">+ Tambah Departemen Baru</option>
                        </select>
                    </div>
                    <div class="form-group" id="tambah_jabatan_baru_group" style="display:none; margin-top:10px;">
                        <label>Nama Departemen Baru</label>
                        <input type="text" name="jabatan_baru" class="form-control" placeholder="Contoh: IT, HRD, Marketing">
                    </div>
                </div>
                <div class="modal-footer" style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalTambahPIC')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit PIC -->
    <div class="modal-overlay" id="modalEditPIC">
        <div class="modal">
            <div class="modal-header">
                <h3><img src="/magang/assets/images/edit.png" alt="Edit" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Edit Akun PIC</h3>
                <button class="modal-close" onclick="closeModal('modalEditPIC')">✕</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editPICId">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama" id="editPICNama" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>No. HP</label>
                        <input type="text" name="no_hp" id="editPICNoHp" class="form-control" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="editPICEmail" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Ganti Password (Opsional)</label>
                        <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah password">
                    </div>
                    <div class="form-group">
                        <label>Departemen</label>
                        <select name="jabatan_select" id="editPICJabatanSelect" class="form-control" required onchange="toggleJabatanInput(this, 'edit')">
                            <option value="">-- Pilih Departemen --</option>
                            <?php foreach ($jabatanList as $j): ?>
                                <option value="<?= htmlspecialchars($j) ?>"><?= htmlspecialchars($j) ?></option>
                            <?php endforeach; ?>
                            <option value="__NEW__">+ Tambah Departemen Baru</option>
                        </select>
                    </div>
                    <div class="form-group" id="edit_jabatan_baru_group" style="display:none; margin-top:10px;">
                        <label>Nama Departemen Baru</label>
                        <input type="text" name="jabatan_baru" id="editPICJabatanBaru" class="form-control" placeholder="Contoh: IT, HRD, Marketing">
                    </div>
                </div>
                <div class="modal-footer" style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalEditPIC')">Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui</button>
                </div>
            </form>
        </div>
    </div>

    <script src="/magang/assets/js/script.js"></script>
    <script>
    function toggleJabatanInput(selectEl, prefix) {
        const customGroup = document.getElementById(prefix + '_jabatan_baru_group');
        const customInput = document.getElementById(prefix === 'tambah' ? 'tambah_jabatan_baru' : 'editPICJabatanBaru');
        // Let's get the actual input inside the group if ID doesn't exist
        const input = customInput || customGroup.querySelector('input');
        if (selectEl.value === '__NEW__') {
            customGroup.style.display = 'block';
            input.required = true;
            input.focus();
        } else {
            customGroup.style.display = 'none';
            input.required = false;
            input.value = '';
        }
    }
    
    function editPIC(data) {
        document.getElementById('editPICId').value = data.id;
        document.getElementById('editPICNama').value = data.nama;
        document.getElementById('editPICNoHp').value = data.no_hp;
        document.getElementById('editPICEmail').value = data.email;
        
        const select = document.getElementById('editPICJabatanSelect');
        const customGroup = document.getElementById('edit_jabatan_baru_group');
        const customInput = document.getElementById('editPICJabatanBaru');
        
        // Try to select existing option
        select.value = data.jabatan || '';
        
        // If the value was not found in the dropdown options but has value, set to __NEW__
        if (select.value === '' && data.jabatan) {
            select.value = '__NEW__';
            customInput.value = data.jabatan;
            customGroup.style.display = 'block';
            customInput.required = true;
        } else {
            customInput.value = '';
            customGroup.style.display = 'none';
            customInput.required = false;
        }
        
        openModal('modalEditPIC');
    }
    </script>
</body>
</html>
