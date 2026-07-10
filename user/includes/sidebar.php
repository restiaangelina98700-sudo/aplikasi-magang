<?php
// Sidebar User (Peserta)
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<div class="sidebar-overlay" onclick="toggleSidebar()"></div>
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon"><img src="/magang/assets/images/logotel.PNG" alt="Logo PT TeL" style="width: 100%; height: 100%; object-fit: contain;"></div>
        <div class="logo-text">
            MagangKu
            <span>Panel Peserta</span>
        </div>
    </div>

    <?php
    // Cek status peserta untuk menu
    $stmtStatus = $pdo->prepare("SELECT status FROM peserta WHERE id = ?");
    $stmtStatus->execute([$_SESSION['user_id']]);
    $userStatus = $stmtStatus->fetchColumn();
    ?>

    <ul class="sidebar-menu">
        <li class="sidebar-menu-title">Menu Utama</li>
        <li>
            <a href="/magang/user/dashboard.php" class="<?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <span class="menu-icon"><img src="/magang/assets/images/dashboard.png" alt="Dashboard" style="width: 20px; height: 20px;"></span>
                Dashboard
            </a>
        </li>
        <li>
            <a href="/magang/user/status.php" class="<?= $currentPage === 'status' ? 'active' : '' ?>">
                <span class="menu-icon"><img src="/magang/assets/images/cekstatus.png" alt="Status" style="width: 20px; height: 20px;"></span>
                Cek Status
            </a>
        </li>

        <?php if ($userStatus === 'disetujui'): ?>
        <li class="sidebar-menu-title">Aktivitas</li>
        <li>
            <a href="/magang/user/absensi.php" class="<?= $currentPage === 'absensi' ? 'active' : '' ?>">
                <span class="menu-icon"><img src="/magang/assets/images/absensi.png" alt="Absensi" style="width: 20px; height: 20px;"></span>
                Absensi
            </a>
        </li>
        <li>
            <a href="/magang/user/laporan.php" class="<?= $currentPage === 'laporan' ? 'active' : '' ?>">
                <span class="menu-icon"><img src="/magang/assets/images/laporan.png" alt="Laporan" style="width: 20px; height: 20px;"></span>
                Laporan
            </a>
        </li>
        <li>
            <a href="/magang/user/dokumen.php" class="<?= $currentPage === 'dokumen' ? 'active' : '' ?>">
                <span class="menu-icon"><img src="/magang/assets/images/file.png" alt="Dokumen" style="width: 20px; height: 20px;"></span>
                Kelengkapan Dokumen
            </a>
        </li>
        <?php endif; ?>

        <li class="sidebar-menu-title">Pengaturan</li>
        <li>
            <a href="/magang/user/profil.php" class="<?= $currentPage === 'profil' ? 'active' : '' ?>">
                <span class="menu-icon"><img src="/magang/assets/images/pengaturan.png" alt="Profil" style="width: 20px; height: 20px;"></span>
                Profil Saya
            </a>
        </li>
        <li>
            <a href="/magang/logout.php" onclick="return confirm('Yakin ingin keluar?')">
                <span class="menu-icon"><img src="/magang/assets/images/keluar.png" alt="Keluar" style="width: 20px; height: 20px;"></span>
                Keluar
            </a>
        </li>
    </ul>
</aside>
