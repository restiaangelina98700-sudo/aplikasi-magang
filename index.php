<?php
require_once __DIR__ . '/config/session.php';

// Jika sudah login, redirect ke dashboard
if (isAdmin()) {
    header('Location: /magang/admin/dashboard.php');
    exit;
}
if (isPeserta()) {
    header('Location: /magang/user/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Manajemen Magang</title>
    <meta name="description" content="Sistem Manajemen Magang - Kelola peserta magang, absensi, dan laporan dengan mudah">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <div class="homepage">
        <!-- Navigation -->
        <nav class="homepage-nav">
            <div class="homepage-logo">
                <div class="logo-icon"><img src="/magang/assets/images/logotel.PNG" alt="Logo PT TeL" style="width: 100%; height: 100%; object-fit: contain;"></div>
                <span>MagangKu</span>
            </div>
            <div class="homepage-nav-links">
                <a href="cek-status.php" class="btn btn-secondary">Cek Status</a>
                <a href="login.php" class="btn btn-secondary">Masuk</a>
                <a href="login.php?register=1" class="btn btn-primary">Daftar Magang</a>
            </div>
        </nav>

        <!-- Hero Section -->
        <section class="homepage-hero">
            <div class="hero-content">
                <h1>
                    Kelola Program<br>
                    <span class="gradient-text">Magang dengan Mudah</span>
                </h1>
                <p>
                    Platform manajemen magang terpadu untuk mengelola peserta, 
                    absensi kehadiran, dan laporan kegiatan magang secara efisien dan modern.
                </p>
                <div class="hero-buttons">
                    <a href="login.php?register=1" class="btn btn-primary btn-lg">
                        📝 Daftar Magang Sekarang
                    </a>
                    <a href="cek-status.php" class="btn btn-secondary btn-lg">
                        <img src="/magang/assets/images/cari.png" alt="Cari" style="width: 16px; height: 16px; vertical-align: middle;"> Cek Status Pendaftaran
                    </a>
                </div>


                <!-- Feature Cards -->
                <div class="hero-features animate-children">
                    <div class="feature-card">
                        <div class="feature-icon">📑</div>
                        <h3>Proposal Magang</h3>
                        <p>Unggah proposal magang wajib dan dokumen pendukung lainnya</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon"><img src="/magang/assets/images/cari.png" alt="Cari" style="width: 16px; height: 16px; vertical-align: middle;"></div>
                        <h3>Cek Status</h3>
                        <p>Pantau status pengajuan magang Anda secara real-time</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">✅</div>
                        <h3>Persetujuan Cepat</h3>
                        <p>Proses validasi dan persetujuan oleh admin secara transparan</p>
                    </div>
                </div>

                <!-- Hero Image Gallery -->
                <div class="hero-image-gallery animate-children" style="margin-top: 60px;">
                    <img src="/magang/assets/images/perusahaan.jpg" alt="Perusahaan" class="gallery-img img-1">
                    <img src="/magang/assets/images/tel.jpg" alt="Kegiatan" class="gallery-img img-2">
                    <img src="/magang/assets/images/pemagang.jpeg" alt="Pemagang" class="gallery-img img-3">
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="homepage-footer">
            <p>&copy; 2026 MagangKu - Sistem Manajemen Magang. All rights reserved.</p>
        </footer>
    </div>
</body>
</html>
