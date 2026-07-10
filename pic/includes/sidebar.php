<?php
// Sidebar PIC
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

// Hitung laporan menunggu validasi
$picJabatanSidebar = getPICJabatan($pdo);
$stmtPending = $pdo->prepare("SELECT COUNT(*) FROM laporan WHERE status = 'menunggu' AND LOWER(departemen) = LOWER(?)");
$stmtPending->execute([$picJabatanSidebar]);
$pendingCount = $stmtPending->fetchColumn();
?>
<div class="sidebar-overlay" onclick="toggleSidebar()"></div>
<aside class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon"><img src="/magang/assets/images/logotel.PNG" alt="Logo PT TeL" style="width: 100%; height: 100%; object-fit: contain;"></div>
        <div class="logo-text">
            MagangKu
            <span>Panel PIC</span>
        </div>
    </div>

    <ul class="sidebar-menu">
        <li class="sidebar-menu-title">Menu Utama</li>
        <li>
            <a href="/magang/pic/dashboard.php" class="<?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <span class="menu-icon"><img src="/magang/assets/images/dashboard.png" alt="Dashboard" style="width: 20px; height: 20px;"></span>
                Dashboard
            </a>
        </li>

        <li class="sidebar-menu-title">Pemantauan</li>
        <li>
            <a href="/magang/pic/absensi.php" class="<?= $currentPage === 'absensi' ? 'active' : '' ?>">
                <span class="menu-icon"><img src="/magang/assets/images/absensi.png" alt="Absensi" style="width: 20px; height: 20px;"></span>
                Absensi Peserta
            </a>
        </li>
        <li>
            <a href="/magang/pic/laporan.php" class="<?= $currentPage === 'laporan' ? 'active' : '' ?>">
                <span class="menu-icon"><img src="/magang/assets/images/laporan.png" alt="Laporan" style="width: 20px; height: 20px;"></span>
                Validasi Laporan
                <?php if ($pendingCount > 0): ?>
                    <span class="menu-badge"><?= $pendingCount ?></span>
                <?php endif; ?>
            </a>
        </li>

        <li class="sidebar-menu-title">Manajemen</li>
        <li>
            <a href="/magang/pic/peserta.php" class="<?= $currentPage === 'peserta' ? 'active' : '' ?>">
                <span class="menu-icon"><img src="/magang/assets/images/pesertamagang.png" alt="Peserta" style="width: 20px; height: 20px;"></span>
                Data Peserta
            </a>
        </li>

        <li class="sidebar-menu-title">Pengaturan</li>
        <li>
            <a href="/magang/pic/profil.php" class="<?= $currentPage === 'profil' ? 'active' : '' ?>">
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
