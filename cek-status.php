<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/functions.php';

$error = '';
$peserta = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = sanitize($_POST['email']);
    
    $stmt = $pdo->prepare("SELECT * FROM peserta WHERE email = ?");
    $stmt->execute([$email]);
    $peserta = $stmt->fetch();
    
    if (!$peserta) {
        $error = 'Email tidak ditemukan dalam sistem kami.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Status Pendaftaran - MagangKu</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .status-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8fafc;
            padding: 20px;
        }
        .status-container {
            width: 100%;
            max-width: 500px;
        }
        .status-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            border: 1px solid rgba(0,0,0,0.08);
        }
        .status-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .status-logo {
            margin-bottom: 16px;
        }
        .status-header h2 {
            margin: 0;
            color: var(--text-primary);
        }
        .status-header p {
            color: var(--text-muted);
            margin-top: 5px;
        }
        .result-card {
            margin-top: 30px;
            padding: 20px;
            border-radius: 12px;
            background: #f0f7f0;
            border-left: 4px solid var(--primary-light);
        }
        .result-item {
            margin-bottom: 15px;
        }
        .result-label {
            font-size: 0.8rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .result-value {
            font-size: 1.1rem;
            font-weight: 500;
            color: var(--text-primary);
        }
    </style>
</head>
<body>
    <div class="status-page">
        <div class="status-container">
            <div class="status-card">
                <div class="status-header">
                    <div class="status-logo"><img src="/magang/assets/images/cekstatus.png" alt="Cek Status" style="width: 64px; height: 64px;"></div>
                    <h2>Cek Status</h2>
                    <p>Masukkan email yang Anda gunakan saat mendaftar</p>
                </div>

                <form method="POST">
                    <div class="form-group">
                        <label>Email Pendaftaran</label>
                        <input type="email" name="email" class="form-control" placeholder="example@email.com" required 
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">
                        Cek Sekarang
                    </button>
                </form>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-permanent" style="margin-top: 20px;"><img src="/magang/assets/images/tolak.png" alt="Error" style="width:16px;height:16px;vertical-align:middle;margin-right:6px;"> <?= $error ?></div>
                <?php endif; ?>

                <?php if ($peserta): ?>
                    <div class="result-card">
                        <div class="result-item">
                            <div class="result-label">Nama</div>
                            <div class="result-value"><?= htmlspecialchars($peserta['nama']) ?></div>
                        </div>
                        <div class="result-item">
                            <div class="result-label">Instansi</div>
                            <div class="result-value"><?= htmlspecialchars($peserta['instansi']) ?></div>
                        </div>
                        <div class="result-item">
                            <div class="result-label">Status Pendaftaran</div>
                            <div class="result-value"><?= badgeStatus($peserta['status']) ?></div>
                        </div>
                        
                        <?php if ($peserta['status'] === 'disetujui'): ?>
                            <div class="alert alert-success alert-permanent" style="margin-top: 15px; font-size: 0.9rem;">
                                <img src="/magang/assets/images/centang.png" alt="Selamat" style="width:16px;height:16px;vertical-align:middle;margin-right:6px;"> Selamat! Pendaftaran Anda telah disetujui. Silakan login ke sistem.
                            </div>
                            <?php if ($peserta['surat_balasan']): ?>
                                <a href="uploads/surat_balasan/<?= htmlspecialchars($peserta['surat_balasan']) ?>" 
                                   target="_blank" class="btn btn-primary" style="width:100%; justify-content:center; margin-top: 10px;">
                                    <img src="/magang/assets/images/donwload.png" alt="Download" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Download Surat Balasan Magang
                                </a>
                            <?php endif; ?>
                            <a href="login.php" class="btn btn-success" style="width:100%; justify-content:center; margin-top: 10px;">
                                Masuk ke Sistem
                            </a>
                        <?php elseif ($peserta['status'] === 'ditolak'): ?>
                            <div class="alert alert-danger alert-permanent" style="margin-top: 15px; font-size: 0.9rem;">
                                <img src="/magang/assets/images/tolak.png" alt="Tolak" style="width: 16px; height: 16px; vertical-align: middle; margin-right: 4px;"> Maaf, pendaftaran Anda ditolak. Silakan hubungi admin untuk informasi lebih lanjut.
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning alert-permanent" style="margin-top: 15px; font-size: 0.9rem;">
                                <img src="/magang/assets/images/timer.png" alt="Menunggu" style="width: 16px; height: 16px; vertical-align: middle;"> Pendaftaran Anda masih dalam tahap peninjauan oleh admin. Silakan cek kembali nanti.
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div style="text-align:center; margin-top: 20px;">
                <a href="index.php" style="color: var(--text-muted); font-size: 0.85rem;">← Kembali ke Beranda</a>
            </div>
        </div>
    </div>
</body>
</html>
