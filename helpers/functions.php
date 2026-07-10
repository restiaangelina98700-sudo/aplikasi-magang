<?php
// =============================================
// Helper Functions
// =============================================

// Redirect ke URL tertentu
function redirect($url) {
    header("Location: $url");
    exit;
}

// Set flash message
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

// Tampilkan flash message
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Format tanggal Indonesia
function formatTanggal($date) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $d = new DateTime($date);
    return $d->format('d') . ' ' . $bulan[(int)$d->format('m')] . ' ' . $d->format('Y');
}

// Format tanggal singkat
function formatTanggalSingkat($date) {
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'
    ];
    $d = new DateTime($date);
    return $d->format('d') . ' ' . $bulan[(int)$d->format('m')] . ' ' . $d->format('Y');
}

// Format waktu relatif
function waktuLalu($datetime) {
    $now = new DateTime();
    $diff = $now->diff(new DateTime($datetime));
    
    if ($diff->y > 0) return $diff->y . ' tahun lalu';
    if ($diff->m > 0) return $diff->m . ' bulan lalu';
    if ($diff->d > 0) return $diff->d . ' hari lalu';
    if ($diff->h > 0) return $diff->h . ' jam lalu';
    if ($diff->i > 0) return $diff->i . ' menit lalu';
    return 'Baru saja';
}

// Sanitize input
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Log aktivitas (dinonaktifkan)
function logAktivitas($pdo, $id_user, $tipe_user, $deskripsi) {
    // Fitur ini telah dihapus
}

// Badge status peserta
function badgeStatus($status) {
    $badges = [
        'menunggu' => '<span class="badge badge-warning">Menunggu</span>',
        'disetujui' => '<span class="badge badge-success">Disetujui</span>',
        'ditolak' => '<span class="badge badge-danger">Ditolak</span>',
        'selesai' => '<span class="badge badge-primary">Selesai</span>'
    ];
    return $badges[$status] ?? '<span class="badge">Unknown</span>';
}

// Badge status absensi
function badgeAbsensi($status) {
    $badges = [
        'hadir' => '<span class="badge badge-success">Hadir</span>',
        'sakit' => '<span class="badge badge-warning">Sakit</span>',
        'izin' => '<span class="badge badge-info">Izin</span>',
        'tanpa_keterangan' => '<span class="badge badge-danger">Tanpa Keterangan</span>'
    ];
    return $badges[$status] ?? '<span class="badge">Unknown</span>';
}

// Badge status laporan 
function badgeLaporan($status) {
    $badges = [
        'valid' => '<span class="badge badge-success">Valid</span>',
        'invalid' => '<span class="badge badge-danger">Invalid</span>',
        'menunggu' => '<span class="badge badge-warning">Menunggu</span>'
    ];
    return $badges[$status] ?? '<span class="badge">Unknown</span>';
}
