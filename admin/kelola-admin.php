<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';
requireSuperAdmin();

$pageTitle = 'Manajemen Akun Admin';

// Proses aksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'tambah') {
        $nama = sanitize($_POST['nama']);
        $no_hp = sanitize($_POST['no_hp']);
        $email = sanitize($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $jabatan = sanitize($_POST['jabatan'] ?? '');
        // Semua admin baru sekarang memiliki hak akses penuh
        $stmt = $pdo->prepare("INSERT INTO admin (nama, no_hp, email, password, jabatan, is_super) VALUES (?, ?, ?, ?, ?, 1)");
        $stmt->execute([$nama, $no_hp, $email, $password, $jabatan]);
        
        logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Menambahkan akun admin baru: $nama");
        setFlash('success', "Akun admin berhasil ditambahkan!");
        redirect('/magang/admin/kelola-admin.php');
    }

    if ($action === 'edit') {
        $id = (int)$_POST['id'];
        $nama = sanitize($_POST['nama']);
        $no_hp = sanitize($_POST['no_hp'] ?? '');
        $email = sanitize($_POST['email']);
        $password = $_POST['password'] ?? '';
        $jabatan = sanitize($_POST['jabatan'] ?? '');
        if (!empty($password)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE admin SET nama=?, no_hp=?, email=?, password=?, jabatan=? WHERE id=?");
            $stmt->execute([$nama, $no_hp, $email, $hash, $jabatan, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE admin SET nama=?, no_hp=?, email=?, jabatan=? WHERE id=?");
            $stmt->execute([$nama, $no_hp, $email, $jabatan, $id]);
        }

        logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Mengedit profil admin ID: $id");
        setFlash('success', "Akun admin berhasil diperbarui!");
        redirect('/magang/admin/kelola-admin.php');
    }

    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        // Tidak boleh hapus diri sendiri atau super admin
        if ($id == $_SESSION['user_id']) {
            setFlash('danger', "Tidak bisa menghapus akun sendiri!");
        } else {
            $pdo->prepare("DELETE FROM admin WHERE id=?")->execute([$id]);
            logAktivitas($pdo, $_SESSION['user_id'], 'admin', "Menghapus akun admin ID: $id");
            setFlash('danger', "Akun admin telah dihapus.");
        }
        redirect('/magang/admin/kelola-admin.php');
    }
}

// Ambil data admin
$stmt = $pdo->query("SELECT * FROM admin ORDER BY is_super DESC, created_at DESC");
$adminList = $stmt->fetchAll();

// Ambil daftar departemen unik
$stmtDeps = $pdo->query("
    SELECT DISTINCT dept FROM (
        SELECT jabatan as dept FROM pic WHERE jabatan IS NOT NULL AND jabatan != ''
        UNION
        SELECT departemen as dept FROM peserta WHERE departemen IS NOT NULL AND departemen != ''
    ) as combined_dept
    ORDER BY dept ASC
");
$allDepartemen = $stmtDeps->fetchAll(PDO::FETCH_COLUMN);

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
                    <h2>Daftar Akun Admin</h2>
                    <button class="btn btn-primary" onclick="openModal('modalTambahAdmin')">
                        <img src="/magang/assets/images/tambah.png" alt="Tambah" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Tambah Admin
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
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($adminList)): ?>
                                    <tr>
                                        <td colspan="7">
                                            <div class="empty-state" style="text-align: center; padding: 30px;">
                                                <div class="empty-icon" style="font-size: 3rem; margin-bottom: 10px;">🔐</div>
                                                <h4>Tidak ada data admin</h4>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($adminList as $i => $adm): ?>
                                        <tr>
                                            <td><?= $i + 1 ?></td>
                                            <td>
                                                <div class="user-info" style="display:flex;align-items:center;gap:10px;">
                                                    <div class="user-avatar" style="width:32px;height:32px;border-radius:50%;background:var(--primary-color);color:white;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:12px;"><?= strtoupper(substr($adm['nama'], 0, 1)) ?></div>
                                                    <div class="user-name"><?= htmlspecialchars($adm['nama']) ?></div>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars($adm['no_hp'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars($adm['email']) ?></td>
                                            <td><?= htmlspecialchars($adm['jabatan'] ?? '-') ?></td>
                                            <td>
                                                <div class="action-btns" style="display: flex; gap: 5px;">
                                                    <button class="btn btn-sm btn-info" onclick="editAdmin(<?= htmlspecialchars(json_encode([
                                                        'id' => $adm['id'],
                                                        'nama' => $adm['nama'],
                                                        'no_hp' => $adm['no_hp'] ?? '',
                                                        'email' => $adm['email'],
                                                        'alamat' => $adm['alamat'] ?? '',
                                                        'jabatan' => $adm['jabatan'] ?? ''
                                                    ])) ?>)" title="Edit"><img src="/magang/assets/images/edit.png" alt="Edit" style="width: 16px; height: 16px; vertical-align: middle;"></button>
                                                    
                                                    <?php if ($adm['id'] != $_SESSION['user_id']): ?>
                                                    <form method="POST" style="display:inline" onsubmit="return confirm('Yakin menghapus akun admin ini?')">
                                                        <input type="hidden" name="action" value="hapus">
                                                        <input type="hidden" name="id" value="<?= $adm['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger" title="Hapus"><img src="/magang/assets/images/sampah.png" alt="Hapus" style="width: 16px; height: 16px; vertical-align: middle;"></button>
                                                    </form>
                                                    <?php endif; ?>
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

    <!-- Modal Tambah Admin -->
    <div class="modal-overlay" id="modalTambahAdmin">
        <div class="modal">
            <div class="modal-header">
                <h3><img src="/magang/assets/images/tambah.png" alt="Tambah" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Tambah Akun Admin</h3>
                <button class="modal-close" onclick="closeModal('modalTambahAdmin')">✕</button>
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
                        <select name="jabatan" class="form-control">
                            <option value="">-- Pilih Departemen --</option>
                            <?php foreach ($allDepartemen as $dept): ?>
                                <option value="<?= htmlspecialchars($dept) ?>"><?= htmlspecialchars($dept) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="alert alert-info" style="font-size:0.85rem;">
                        ℹ️ Semua Admin memiliki hak akses yang sama untuk mengelola sistem.
                    </div>
                </div>
                <div class="modal-footer" style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalTambahAdmin')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Admin -->
    <div class="modal-overlay" id="modalEditAdmin">
        <div class="modal">
            <div class="modal-header">
                <h3><img src="/magang/assets/images/edit.png" alt="Edit" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Edit Akun Admin</h3>
                <button class="modal-close" onclick="closeModal('modalEditAdmin')">✕</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editAdminId">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama" id="editAdminNama" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>No. HP</label>
                        <input type="text" name="no_hp" id="editAdminNoHp" class="form-control" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="editAdminEmail" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Ganti Password (Opsional)</label>
                        <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah password">
                    </div>
                    <div class="form-group">
                        <label>Departemen</label>
                        <select name="jabatan" id="editAdminJabatan" class="form-control">
                            <option value="">-- Pilih Departemen --</option>
                            <?php foreach ($allDepartemen as $dept): ?>
                                <option value="<?= htmlspecialchars($dept) ?>"><?= htmlspecialchars($dept) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer" style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modalEditAdmin')">Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui</button>
                </div>
            </form>
        </div>
    </div>

    <script src="/magang/assets/js/script.js"></script>
    <script>
    function editAdmin(data) {
        document.getElementById('editAdminId').value = data.id;
        document.getElementById('editAdminNama').value = data.nama;
        document.getElementById('editAdminNoHp').value = data.no_hp;
        document.getElementById('editAdminEmail').value = data.email;
        document.getElementById('editAdminJabatan').value = data.jabatan;
        openModal('modalEditAdmin');
    }
    </script>
</body>
</html>
