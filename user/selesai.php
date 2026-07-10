<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';

// Pastikan yang akses adalah peserta yang login
if (!isPeserta()) {
    redirect('/magang/login.php');
}

$userId = $_SESSION['user_id'];

// Ambil data peserta
$stmt = $pdo->prepare("SELECT * FROM peserta WHERE id=?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Jika statusnya bukan selesai, redirect ke dashboard biasa
if (!$user || $user['status'] !== 'selesai') {
    redirect('/magang/user/dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Magang Selesai - MagangKu</title>
    <link rel="stylesheet" href="/magang/assets/css/style.css?v=<?= time() ?>">
    <style>
        body {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 50%, #f0fdf4 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
        }
        .selesai-container {
            text-align: center;
            max-width: 560px;
            width: 90%;
            background: #ffffff;
            border-radius: 20px;
            padding: 52px 48px;
            box-shadow: 0 20px 60px rgba(10, 77, 46, 0.12);
            border: 1px solid rgba(34, 197, 94, 0.2);
            animation: slideUp 0.5s ease-out;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .selesai-icon {
            width: 90px;
            height: 90px;
            background: linear-gradient(135deg, #16a34a, #22c55e);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 28px;
            box-shadow: 0 8px 24px rgba(34, 197, 94, 0.35);
        }
        .selesai-icon img {
            width: 48px;
            height: 48px;
            filter: brightness(0) invert(1);
        }
        .selesai-title {
            font-size: 1.75rem;
            font-weight: 800;
            color: #15803d;
            margin-bottom: 10px;
        }
        .selesai-subtitle {
            font-size: 1rem;
            color: #166534;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .selesai-desc {
            font-size: 0.9rem;
            color: #4b5563;
            line-height: 1.7;
            margin-bottom: 28px;
        }
        .info-card {
            background: #f0fdf4;
            border: 1px solid #86efac;
            border-radius: 12px;
            padding: 18px 20px;
            margin-bottom: 28px;
            text-align: left;
        }
        .info-card .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 6px 0;
            border-bottom: 1px solid #d1fae5;
            font-size: 0.85rem;
        }
        .info-card .info-row:last-child {
            border-bottom: none;
        }
        .info-card .info-label {
            color: #6b7280;
            font-weight: 500;
        }
        .info-card .info-value {
            color: #111827;
            font-weight: 600;
        }
        .btn-logout {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #16a34a, #22c55e);
            color: white;
            padding: 12px 28px;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 4px 14px rgba(34, 197, 94, 0.35);
        }
        .btn-logout:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(34, 197, 94, 0.45);
        }
        .divider {
            border: none;
            border-top: 1px solid #e5e7eb;
            margin: 24px 0;
        }
        .footer-note {
            font-size: 0.78rem;
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <div class="selesai-container">
        <div class="selesai-icon">
            <img src="/magang/assets/images/centang.png" alt="Selesai">
        </div>

        <h1 class="selesai-title">Magang Telah Selesai! 🎉</h1>
        <p class="selesai-subtitle">Selamat, <?= htmlspecialchars($user['nama']) ?>!</p>
        <p class="selesai-desc">
            Program magang Anda di <strong>PT Tanjungenim Lestari</strong> telah resmi selesai.
            Terima kasih atas dedikasi dan kerja keras Anda selama periode magang berlangsung.
        </p>

        <div class="info-card">
            <div class="info-row">
                <span class="info-label">Nama</span>
                <span class="info-value"><?= htmlspecialchars($user['nama']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Instansi</span>
                <span class="info-value"><?= htmlspecialchars($user['instansi']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Departemen</span>
                <span class="info-value"><?= htmlspecialchars($user['departemen'] ?? '-') ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Periode Pengajuan</span>
                <span class="info-value">
                    <?= formatTanggalSingkat($user['tgl_daftar']) ?> — <?= formatTanggalSingkat($user['tgl_selesai']) ?>
                </span>
            </div>
            <?php if ($user['tgl_mulai_magang'] && $user['tgl_mulai_magang'] !== '0000-00-00'): ?>
            <div class="info-row">
                <span class="info-label">Periode Aktual</span>
                <span class="info-value">
                    <?= formatTanggalSingkat($user['tgl_mulai_magang']) ?> — <?= formatTanggalSingkat($user['tgl_selesai_magang']) ?>
                </span>
            </div>
            <?php endif; ?>
            <div class="info-row">
                <span class="info-label">Status</span>
                <span class="info-value" style="color:#16a34a;">✅ Selesai</span>
            </div>
        </div>

        <hr class="divider">

        <p class="selesai-desc" style="margin-bottom: 20px;">
            Akun Anda telah dikunci dan tidak dapat lagi mengakses sistem magang.
            Untuk keperluan sertifikat atau data lainnya, silakan hubungi pihak admin.
        </p>

        <a href="/magang/logout.php" class="btn-logout">
            <img src="/magang/assets/images/tolak.png" alt="" style="width:16px;height:16px;filter:brightness(0) invert(1);">
            Keluar dari Akun
        </a>

        <p class="footer-note" style="margin-top: 18px;">
            Semoga ilmu yang didapat bermanfaat dan sukses di masa depan! 🌟
        </p>
    </div>
</body>
</html>
