<?php
// Sidebar Admin
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

// Hitung peserta menunggu persetujuan
$stmtPending = $pdo->prepare("SELECT COUNT(*) FROM peserta WHERE status = 'menunggu'");
$stmtPending->execute();
$pendingCount = $stmtPending->fetchColumn();
?>
<div class="sidebar-overlay" onclick="toggleSidebar()"></div>
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon"><img src="/magang/assets/images/logotel.PNG" alt="Logo PT TeL" style="width: 100%; height: 100%; object-fit: contain;"></div>
        <div class="logo-text">
            MagangKu
            <span>Panel Admin</span>
        </div>
    </div>

    <ul class="sidebar-menu">
        <li class="sidebar-menu-title">Menu Utama</li>
        <li>
            <a href="/magang/admin/dashboard.php" class="<?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <span class="menu-icon"><img src="/magang/assets/images/dashboard.png" alt="Dashboard" style="width: 20px; height: 20px;"></span>
                Dashboard
            </a>
        </li>

        <li class="sidebar-menu-title">Manajemen</li>
        <li>
            <a href="/magang/admin/peserta.php" class="<?= $currentPage === 'peserta' ? 'active' : '' ?>">
                <span class="menu-icon"><img src="/magang/assets/images/pesertamagang.png" alt="Peserta" style="width: 20px; height: 20px;"></span>
                Peserta Magang
                <?php if ($pendingCount > 0): ?>
                    <span class="menu-badge"><?= $pendingCount ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li>
            <a href="/magang/admin/peserta_selesai.php" class="<?= $currentPage === 'peserta_selesai' ? 'active' : '' ?>">
                <span class="menu-icon"><img src="/magang/assets/images/pesertaselesai.png" alt="Peserta Selesai" style="width: 20px; height: 20px;"></span>
                Peserta Selesai
            </a>
        </li>
        <?php if (isSuperAdmin()): ?>
        <li>
            <a href="/magang/admin/pic.php" class="<?= $currentPage === 'pic' ? 'active' : '' ?>">
                <span class="menu-icon"><img src="/magang/assets/images/akunpic.png" alt="Akun PIC" style="width: 20px; height: 20px;"></span>
                Akun PIC
            </a>
        </li>
        <li>
            <a href="/magang/admin/kelola-admin.php" class="<?= $currentPage === 'kelola-admin' ? 'active' : '' ?>">
                <span class="menu-icon"><img src="/magang/assets/images/akunadmin.png" alt="Akun Admin" style="width: 20px; height: 20px;"></span>
                Akun Admin
            </a>
        </li>
        <?php endif; ?>
        <li>
            <a href="/magang/admin/absensi.php" class="<?= $currentPage === 'absensi' ? 'active' : '' ?>">
                <span class="menu-icon"><img src="/magang/assets/images/absensi.png" alt="Absensi" style="width: 20px; height: 20px;"></span>
                Absensi
            </a>
        </li>
        <li>
            <a href="/magang/admin/laporan.php" class="<?= $currentPage === 'laporan' ? 'active' : '' ?>">
                <span class="menu-icon"><img src="/magang/assets/images/laporan.png" alt="Laporan" style="width: 20px; height: 20px;"></span>
                Laporan
            </a>
        </li>

        <li class="sidebar-menu-title">Pengaturan</li>
        <li>
            <a href="/magang/admin/profil.php" class="<?= $currentPage === 'profil' ? 'active' : '' ?>">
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
