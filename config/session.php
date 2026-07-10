<?php
// =============================================
// Session Management
// =============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek apakah user sudah login
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

// Cek role admin
function isAdmin() {
    return isLoggedIn() && $_SESSION['user_role'] === 'admin';
}

// Cek role peserta
function isPeserta() {
    return isLoggedIn() && $_SESSION['user_role'] === 'peserta';
}

// Cek role PIC
function isPIC() {
    return isLoggedIn() && $_SESSION['user_role'] === 'pic';
}


// Cek role super admin (Disatukan: Semua admin sekarang memiliki hak yang sama)
function isSuperAdmin() {
    return isAdmin();
}

// Guard: hanya admin yang bisa akses
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: /magang/login.php');
        exit;
    }
}

// Guard: hanya super admin yang bisa akses
function requireSuperAdmin() {
    requireAdmin();
    if (!isSuperAdmin()) {
        header('Location: /magang/admin/dashboard.php');
        exit;
    }
}

// Guard: hanya peserta yang bisa akses
function requirePeserta() {
    global $pdo;
    if (!isPeserta()) {
        header('Location: /magang/login.php');
        exit;
    }
    // Blokir peserta yang sudah selesai magang
    if (isset($pdo)) {
        $stmt = $pdo->prepare("SELECT status FROM peserta WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $status = $stmt->fetchColumn();
        if ($status === 'selesai') {
            header('Location: /magang/user/selesai.php');
            exit;
        }
    }
}

// Guard: hanya PIC yang bisa akses
function requirePIC() {
    if (!isPIC()) {
        header('Location: /magang/login.php');
        exit;
    }
}

// Ambil jabatan PIC saat ini (sebagai filter departemen)
function getPICJabatan($pdo) {
    if (!isPIC()) return '';
    $stmt = $pdo->prepare("SELECT jabatan FROM pic WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetchColumn() ?: '';
}


// Guard: hanya peserta disetujui yang bisa akses fitur utama
function requireApprovedPeserta($pdo) {
    requirePeserta();
    $stmt = $pdo->prepare("SELECT status FROM peserta WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $status = $stmt->fetchColumn();

    if ($status === 'selesai') {
        header('Location: /magang/user/selesai.php');
        exit;
    }
    if ($status !== 'disetujui') {
        header('Location: /magang/user/dashboard.php');
        exit;
    }
}

// Guard: harus login (admin atau peserta)
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /magang/login.php');
        exit;
    }
}
