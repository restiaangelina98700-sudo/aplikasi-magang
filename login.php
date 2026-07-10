<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/helpers/functions.php';

// Jika sudah login, redirect
if (isAdmin()) redirect('/magang/admin/dashboard.php');
if (isPIC()) redirect('/magang/pic/dashboard.php');
if (isPeserta()) redirect('/magang/user/dashboard.php');

$error = '';
$success = '';
$showRegister = isset($_GET['register']);

// Proses Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $login_success = false;

    try {
        // 1. Coba sebagai Admin
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = 'admin';
            $_SESSION['user_nama'] = $user['nama'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_foto'] = $user['foto'];
            $_SESSION['is_super'] = $user['is_super'] ?? 0;
            logAktivitas($pdo, $user['id'], 'admin', 'Login ke sistem');
            redirect('/magang/admin/dashboard.php');
            exit;
        }

        // 2. Coba sebagai PIC
        if (!$login_success) {
            $stmt = $pdo->prepare("SELECT * FROM pic WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_role'] = 'pic';
                $_SESSION['user_nama'] = $user['nama'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_foto'] = $user['foto'];
                logAktivitas($pdo, $user['id'], 'pic', 'Login ke sistem');
                redirect('/magang/pic/dashboard.php');
                exit;
            }
        }

        // 3. Coba sebagai Peserta
        if (!$login_success) {
            $stmt = $pdo->prepare("SELECT * FROM peserta WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_role'] = 'peserta';
                $_SESSION['user_nama'] = $user['nama'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_foto'] = $user['foto'];
                $_SESSION['user_status'] = $user['status'];
                logAktivitas($pdo, $user['id'], 'peserta', 'Login ke sistem');
                redirect('/magang/user/dashboard.php');
                exit;
            }
        }

        if (empty($error)) {
            $error = 'Email atau password salah!';
        }

    } catch (PDOException $e) {
        $error = 'Terjadi kesalahan sistem saat login.';
        // $error = $e->getMessage(); // Uncomment if you want to show actual error for debugging
    }
}

// Proses Register Peserta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $nama = sanitize($_POST['nama']);
    $nim = sanitize($_POST['nim']);
    $no_hp = sanitize($_POST['no_hp']);
    $email = sanitize($_POST['email']);
    $alamat = sanitize($_POST['alamat']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $instansi = sanitize($_POST['instansi']);

    $jurusan = sanitize($_POST['jurusan']);
    $jenjang = sanitize($_POST['jenjang']);
    $tingkat = ($jenjang === 'Kuliah') ? sanitize($_POST['tingkat'] ?? '-') : '-';
    $semester = sanitize($_POST['semester']);
    $durasi = sanitize($_POST['durasi']);

    $tgl_daftar = sanitize($_POST['tgl_daftar']);
    $tgl_selesai = sanitize($_POST['tgl_selesai']);


    // Cek email sudah terdaftar
    $stmt = $pdo->prepare("SELECT id FROM peserta WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $error = 'Email sudah terdaftar!';
        $showRegister = true;
    } else {
    // Handle File Uploads
    $proposalPath = NULL;
    $suratPengantarPath = NULL;
    $fileLainnyaPath = NULL;

    if (!is_dir('uploads/proposals')) {
        mkdir('uploads/proposals', 0777, true);
    }

    if (isset($_FILES['proposal_magang']) && $_FILES['proposal_magang']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['proposal_magang']['name'], PATHINFO_EXTENSION);
        $filename = 'proposal_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        $target = 'uploads/proposals/' . $filename;
        if (move_uploaded_file($_FILES['proposal_magang']['tmp_name'], $target)) {
            $proposalPath = $target;
        }
    }

    if (isset($_FILES['surat_pengantar']) && $_FILES['surat_pengantar']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['surat_pengantar']['name'], PATHINFO_EXTENSION);
        $filename = 'surat_pengantar_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        $target = 'uploads/proposals/' . $filename;
        if (move_uploaded_file($_FILES['surat_pengantar']['tmp_name'], $target)) {
            $suratPengantarPath = $target;
        }
    }

    if (isset($_FILES['file_lainnya']) && $_FILES['file_lainnya']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['file_lainnya']['name'], PATHINFO_EXTENSION);
        $filename = 'lainnya_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        $target = 'uploads/proposals/' . $filename;
        if (move_uploaded_file($_FILES['file_lainnya']['tmp_name'], $target)) {
            $fileLainnyaPath = $target;
        }
    }

    if (!$proposalPath) {
        $error = 'File proposal magang wajib diunggah!';
        $showRegister = true;
    } elseif (!$suratPengantarPath) {
        $error = 'File surat pengantar wajib diunggah!';
        $showRegister = true;
    } else {
        $stmt = $pdo->prepare("INSERT INTO peserta (nama, nim, no_hp, email, password, alamat, instansi, jurusan, jenjang, tingkat, semester, durasi, tgl_daftar, tgl_selesai, proposal_magang, surat_pengantar, file_lainnya) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nama, $nim, $no_hp, $email, $password, $alamat, $instansi, $jurusan, $jenjang, $tingkat, $semester, $durasi, $tgl_daftar, $tgl_selesai, $proposalPath, $suratPengantarPath, $fileLainnyaPath]);


        
        $pesertaId = $pdo->lastInsertId();
        logAktivitas($pdo, $pesertaId, 'peserta', "Mendaftar sebagai peserta magang ($jenjang) dengan upload proposal");
        
        $success = 'Pendaftaran berhasil! Silakan cek status pendaftaran Anda secara berkala, lalu login setelah disetujui.';
        $showRegister = false;
    }
}
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $showRegister ? 'Daftar Peserta Magang' : 'Masuk' ?> - MagangKu</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <div class="login-page">
        <div class="login-container">
            <div class="login-card">
                <div class="login-header">
                    <div class="login-logo"><img src="/magang/assets/images/logotel.PNG" alt="Logo PT TeL" style="width: 100%; height: 100%; object-fit: contain;"></div>
                    <h2><?= $showRegister ? 'Daftar Magang' : 'Selamat Datang' ?></h2>
                    <p><?= $showRegister ? 'Daftarkan diri Anda sebagai peserta magang' : 'Masuk ke akun Anda untuk melanjutkan' ?></p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger">⚠️ <?= $error ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success"><img src="/magang/assets/images/centang.png" alt="Centang" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> <?= $success ?></div>
                <?php endif; ?>

                <?php if (!$showRegister): ?>
                <!-- ========== FORM LOGIN ========== -->
                <form method="POST">
                    <input type="hidden" name="action" value="login">

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" placeholder="Masukkan email" required>
                    </div>

                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">
                        Masuk
                    </button>
                </form>

                <div style="text-align:center; margin-top: 20px;">
                    <p style="color: var(--text-muted); font-size: 0.9rem;">
                        Belum punya akun? 
                        <a href="login.php?register=1" style="color: var(--primary-light); font-weight: 600;">Daftar Sekarang</a>
                    </p>
                </div>

                <?php else: ?>
                <!-- ========== FORM REGISTER PESERTA ========== -->
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="register">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" placeholder="Masukkan nama lengkap" required>
                        </div>
                        <div class="form-group">
                            <label>NIM / NIS</label>
                            <input type="text" name="nim" class="form-control" placeholder="Nomor Induk" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>No. HP</label>
                            <input type="text" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" placeholder="email@contoh.com" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Alamat Lengkap</label>
                        <textarea name="alamat" class="form-control" placeholder="Masukkan alamat lengkap" rows="2" required></textarea>
                    </div>

                    <div class="form-group">
                        <label>Password</label>

                        <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required minlength="6">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Instansi / Sekolah</label>
                            <input type="text" name="instansi" class="form-control" placeholder="Nama instansi" required>
                        </div>
                        <div class="form-group">
                            <label>Jurusan</label>
                            <input type="text" name="jurusan" class="form-control" placeholder="Nama jurusan" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Jenjang</label>
                        <select name="jenjang" id="jenjang_pilihan" class="form-control" required onchange="handleJenjangChange(this.value)">
                            <option value="">-- Pilih Jenjang --</option>
                            <option value="SMK">SMK</option>
                            <option value="Kuliah">Kuliah</option>
                        </select>
                    </div>

                    <div id="wrapper_jenjang_detail" class="form-group" style="display:none;">
                        <label>Tingkat Pendidikan (Kuliah)</label>
                        <select name="tingkat" id="jenjang_detail" class="form-control">
                            <option value="">-- Pilih Tingkat --</option>
                            <option value="D1">D1</option>
                            <option value="D2">D2</option>
                            <option value="D3">D3</option>
                            <option value="D4">D4</option>
                            <option value="S1">S1</option>
                            <option value="S2">S2</option>
                        </select>
                    </div>

                    <script>
                    function handleJenjangChange(val) {
                        const wrapper = document.getElementById('wrapper_jenjang_detail');
                        const detail = document.getElementById('jenjang_detail');
                        if (val === 'Kuliah') {
                            wrapper.style.display = 'block';
                            detail.required = true;
                        } else {
                            wrapper.style.display = 'none';
                            detail.required = false;
                            detail.value = '';
                        }
                    }
                    </script>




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
                            <label>Tanggal Mulai</label>
                            <input type="date" name="tgl_daftar" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Tanggal Selesai</label>
                            <input type="date" name="tgl_selesai" class="form-control" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Proposal Magang <span class="badge badge-danger">Wajib</span></label>
                            <input type="file" name="proposal_magang" class="form-control" accept=".pdf,.doc,.docx" required>
                            <small style="color: var(--text-muted); font-size: 0.75rem;">Format: PDF, DOC, atau DOCX</small>
                        </div>
                        <div class="form-group">
                            <label>Surat Pengantar <span class="badge badge-danger">Wajib</span></label>
                            <input type="file" name="surat_pengantar" class="form-control" accept=".pdf,.doc,.docx" required>
                            <small style="color: var(--text-muted); font-size: 0.75rem;">Format: PDF, DOC, atau DOCX</small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>File Lainnya <span class="badge badge-secondary">Opsional</span></label>
                        <input type="file" name="file_lainnya" class="form-control">
                        <small style="color: var(--text-muted); font-size: 0.75rem;">Sertifikat, Portofolio, dll.</small>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">
                        Daftar Sekarang
                    </button>
                </form>

                <div style="text-align:center; margin-top: 20px;">
                    <p style="color: var(--text-muted); font-size: 0.9rem;">
                        Sudah punya akun? 
                        <a href="login.php" style="color: var(--primary-light); font-weight: 600;">Masuk</a>
                    </p>
                </div>
                <?php endif; ?>
            </div>

            <div style="text-align:center; margin-top: 20px; display: flex; flex-direction: column; gap: 10px;">
                <a href="cek-status.php" style="color: var(--primary-light); font-size: 0.9rem; font-weight: 600;"><img src="/magang/assets/images/cari.png" alt="Cari" style="width: 16px; height: 16px; vertical-align: middle;"> Cek Status Pendaftaran</a>
                <a href="index.php" style="color: var(--text-muted); font-size: 0.85rem;">← Kembali ke Beranda</a>
            </div>
        </div>
    </div>

</body>
</html>
