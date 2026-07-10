<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';
requirePIC();

$pageTitle = 'Profil Saya';

// Proses update profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profil') {
        $nama = sanitize($_POST['nama']);
        $email = sanitize($_POST['email']);
        $no_hp = sanitize($_POST['no_hp'] ?? '');
        $alamat = sanitize($_POST['alamat'] ?? '');
        $jabatan = sanitize($_POST['jabatan'] ?? '');

        $stmt = $pdo->prepare("UPDATE pic SET nama=?, email=?, no_hp=?, alamat=?, jabatan=? WHERE id=?");
        $stmt->execute([$nama, $email, $no_hp, $alamat, $jabatan, $_SESSION['user_id']]);

        $_SESSION['user_nama'] = $nama;
        $_SESSION['user_email'] = $email;
        logAktivitas($pdo, $_SESSION['user_id'], 'pic', "Memperbarui profil PIC");
        setFlash('success', "Profil berhasil diperbarui!");
        redirect('/magang/pic/profil.php');
    }

    if ($action === 'update_password') {
        $passwordLama = $_POST['password_lama'];
        $passwordBaru = $_POST['password_baru'];
        $konfirmasi = $_POST['konfirmasi_password'];

        // Verifikasi password lama
        $stmt = $pdo->prepare("SELECT password FROM pic WHERE id=?");
        $stmt->execute([$_SESSION['user_id']]);
        $pic_user = $stmt->fetch();

        if (!password_verify($passwordLama, $pic_user['password'])) {
            setFlash('danger', "Password lama tidak sesuai!");
        } elseif ($passwordBaru !== $konfirmasi) {
            setFlash('danger', "Konfirmasi password tidak sesuai!");
        } elseif (strlen($passwordBaru) < 6) {
            setFlash('danger', "Password baru minimal 6 karakter!");
        } else {
            $hash = password_hash($passwordBaru, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE pic SET password=? WHERE id=?")->execute([$hash, $_SESSION['user_id']]);
            logAktivitas($pdo, $_SESSION['user_id'], 'pic', "Mengubah password PIC");
            setFlash('success', "Password berhasil diubah!");
        }
        redirect('/magang/pic/profil.php');
    }

    if ($action === 'update_foto') {
        $foto_data = $_POST['foto_data'] ?? ''; // Base64 dari kamera
        $upload_dir = __DIR__ . '/../assets/uploads/admins/';
        
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $filename = 'pic_' . $_SESSION['user_id'] . '_' . time() . '.jpg';
        $filepath = $upload_dir . $filename;
        $success = false;

        if (!empty($foto_data) && strpos($foto_data, 'data:image/jpeg;base64,') === 0) {
            $data = str_replace('data:image/jpeg;base64,', '', $foto_data);
            $data = base64_decode($data);
            file_put_contents($filepath, $data);
            $success = true;
        } elseif (isset($_FILES['foto_file']) && $_FILES['foto_file']['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $_FILES['foto_file']['tmp_name'];
            $ext = pathinfo($_FILES['foto_file']['name'], PATHINFO_EXTENSION);
            $filename = 'pic_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($tmp_name, $filepath)) {
                $success = true;
            }
        }

        if ($success) {
            // hapus foto lama
            $stmt = $pdo->prepare("SELECT foto FROM pic WHERE id=?");
            $stmt->execute([$_SESSION['user_id']]);
            $pic_user = $stmt->fetch();

            if ($pic_user['foto'] && $pic_user['foto'] !== 'default.png' && file_exists($upload_dir . $pic_user['foto'])) {
                unlink($upload_dir . $pic_user['foto']);
            }

            $pdo->prepare("UPDATE pic SET foto=? WHERE id=?")->execute([$filename, $_SESSION['user_id']]);
            $_SESSION['user_foto'] = $filename;
            logAktivitas($pdo, $_SESSION['user_id'], 'pic', "Memperbarui foto profil PIC");
            setFlash('success', "Foto profil berhasil diperbarui!");
        } else {
            setFlash('danger', "Gagal memperbarui foto profil.");
        }
        redirect('/magang/pic/profil.php');
    }
}

// Data pic
$stmt = $pdo->prepare("SELECT * FROM pic WHERE id=?");
$stmt->execute([$_SESSION['user_id']]);
$pic_user = $stmt->fetch();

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
    <title>Profil PIC - MagangKu</title>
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

                <div class="profile-card card">
                    <div class="profile-avatar-section">
                        <div class="profile-avatar" onclick="openModal('modal-upload-opsi')">
                            <?php if ($pic_user['foto'] && file_exists(__DIR__ . '/../assets/uploads/admins/' . $pic_user['foto'])): ?>
                                <img src="/magang/assets/uploads/admins/<?= htmlspecialchars($pic_user['foto']) ?>" alt="">
                            <?php else: ?>
                                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="white">
                                    <circle cx="12" cy="8" r="4"/>
                                    <path d="M4 20c0-4 3.6-7 8-7s8 3 8 7H4z"/>
                                </svg>
                            <?php endif; ?>
                            <div class="profile-avatar-overlay">
                                <img src="/magang/assets/images/edit.png" alt="" style="filter: brightness(0) invert(1); width: 16px; height: 16px;">
                            </div>
                        </div>
                        <h2><?= htmlspecialchars($pic_user['nama']) ?></h2>
                        <p class="text-muted"><?= htmlspecialchars($pic_user['email']) ?></p>
                        <span class="badge badge-primary"><?= htmlspecialchars($pic_user['jabatan'] ?? 'PIC Magang') ?></span>
                    </div>

                    <div class="card-body">
                        <h3 style="text-align: left; margin: 0 0 16px 0; display: flex; align-items: center; gap: 8px; font-size: 1.25rem;"><img src="/magang/assets/images/edit.png" alt="" style="width: 20px; height: 20px;"> Edit Profil</h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="update_profil">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Nama Lengkap</label>
                                    <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($pic_user['nama']) ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>No. HP</label>
                                    <input type="text" name="no_hp" class="form-control" value="<?= htmlspecialchars($pic_user['no_hp'] ?? '') ?>" placeholder="08xxxxxxxxxx">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($pic_user['email']) ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Departemen</label>
                                    <select name="jabatan" class="form-control">
                                        <option value="">-- Pilih Departemen --</option>
                                        <?php foreach ($allDepartemen as $dept): ?>
                                            <option value="<?= htmlspecialchars($dept) ?>" <?= (($pic_user['jabatan'] ?? '') == $dept) ? 'selected' : '' ?>><?= htmlspecialchars($dept) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Alamat</label>
                                <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat lengkap"><?= htmlspecialchars($pic_user['alamat'] ?? '') ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                        </form>
                    </div>

                    <div class="card-body" style="border-top: 1px solid var(--border);">
                        <h3 style="text-align: left; margin: 0 0 16px 0; display: flex; align-items: center; gap: 8px; font-size: 1.25rem;"><img src="/magang/assets/images/pengaturan.png" alt="" style="width: 20px; height: 20px;"> Ubah Password</h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="update_password">
                            <div class="form-group">
                                <label>Password Lama</label>
                                <input type="password" name="password_lama" class="form-control" placeholder="Masukkan password lama" required>
                            </div>
                            <div class="form-row" style="display:-webkit-box;display:-ms-flexbox;display:flex;-ms-flex-wrap:wrap;flex-wrap:wrap;gap:15px">
                                <div class="form-group" style="-webkit-box-flex:1;-ms-flex:1;flex:1">
                                    <label>Password Baru</label>
                                    <input type="password" name="password_baru" class="form-control" placeholder="Minimal 6 karakter" required minlength="6">
                                </div>
                                <div class="form-group" style="-webkit-box-flex:1;-ms-flex:1;flex:1">
                                    <label>Konfirmasi Password</label>
                                    <input type="password" name="konfirmasi_password" class="form-control" placeholder="Ulangi password baru" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-warning">Ubah Password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Opsi Upload -->
    <div id="modal-upload-opsi" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3>Opsi Unggah Foto</h3>
                <button class="modal-close" onclick="closeModal('modal-upload-opsi')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="upload-options" style="display:flex;gap:15px;justify-content:center;margin-top:10px;">
                    <button class="btn btn-primary btn-lg" onclick="closeModal('modal-upload-opsi'); openModal('modal-camera'); startCamera('camera-preview')">
                        Ambil Foto
                    </button>
                    <button class="btn btn-secondary btn-lg" onclick="document.getElementById('input-galeri').click()">
                        Dari Galeri
                    </button>
                </div>
                <form id="form-galeri" method="POST" enctype="multipart/form-data" style="display:none;">
                    <input type="hidden" name="action" value="update_foto">
                    <input type="file" id="input-galeri" name="foto_file" accept="image/*" onchange="document.getElementById('form-galeri').submit()">
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Kamera -->
    <div id="modal-camera" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3>Ambil Foto Profil</h3>
                <button class="modal-close" onclick="closeModal('modal-camera')">&times;</button>
            </div>
            <div class="modal-body text-center" style="text-align: center;">
                <video id="camera-preview" autoplay playsinline style="width:100%;max-width:400px;border-radius:12px;margin-bottom:15px;"></video>
                <canvas id="camera-canvas" style="display:none; margin: 0 auto 16px; border-radius: 12px; width:100%;max-width:400px;"></canvas>
                
                <div id="camera-controls">
                    <button class="btn btn-primary" onclick="takeSnapshot('camera-preview', 'camera-canvas', 'foto_data_input'); document.getElementById('btn-save-photo').style.display='inline-flex'; this.style.display='none'">
                        Tangkap Layar
                    </button>
                    
                    <form method="POST" style="display:inline-block;">
                        <input type="hidden" name="action" value="update_foto">
                        <input type="hidden" name="foto_data" id="foto_data_input">
                        <button type="submit" id="btn-save-photo" class="btn btn-success" style="display:none;">
                            <img src="/magang/assets/images/centang.png" alt="Simpan" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Simpan & Gunakan
                        </button>
                    </form>
                    
                    <button class="btn btn-secondary" onclick="location.reload()">
                        Ulangi
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="/magang/assets/js/script.js"></script>
    <script>
    </script>
</body>
</html>
