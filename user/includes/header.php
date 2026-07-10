<?php
// Header User (Peserta)
$pageTitle = $pageTitle ?? 'Dashboard';
$nama = $_SESSION['user_nama'] ?? 'Peserta';
$initial = strtoupper(substr($nama, 0, 1));
?>
<header class="top-header">
    <div style="display:flex;align-items:center;gap:16px;">
        <button class="menu-toggle" onclick="toggleSidebar()">☰</button>
        <h1 class="page-title"><?= $pageTitle ?></h1>
    </div>
    <div class="header-right">
        <a href="/magang/user/profil.php" class="header-profile">
            <?php if (isset($_SESSION['user_foto']) && $_SESSION['user_foto'] && file_exists(__DIR__ . '/../../assets/uploads/profiles/' . $_SESSION['user_foto'])): ?>
                <img src="/magang/assets/uploads/profiles/<?= $_SESSION['user_foto'] ?>" alt="Profile">
            <?php else: ?>
                <div class="avatar" style="background: transparent; padding: 0;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="var(--primary)">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 20c0-4 3.6-7 8-7s8 3 8 7H4z"/>
                    </svg>
                </div>
            <?php endif; ?>
            <div class="profile-info">
                <div class="profile-name"><?= htmlspecialchars($nama) ?></div>
                <div class="profile-role">Peserta Magang</div>
            </div>
        </a>
    </div>
</header>
