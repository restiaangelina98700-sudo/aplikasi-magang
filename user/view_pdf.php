<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
requireLogin(); // Semua user yang login boleh melihat riwayat PDF

$file = $_GET['file'] ?? '';

if (empty($file)) {
    die("File tidak ditemukan.");
}

// Keamanan: pastikan formatnya PDF dan cari filenya di folder uploads
$filePath = realpath(__DIR__ . '/../uploads/laporan/' . $file);
$baseDir = realpath(__DIR__ . '/../uploads/laporan');

if (!$filePath || strpos($filePath, $baseDir) !== 0 || !file_exists($filePath)) {
    die("File tidak valid atau tidak ditemukan.");
}

// Cek apakah ekstensi beneran pdf
if (strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) !== 'pdf') {
    die("File bukan PDF.");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lihat Dokumen - MagangKu</title>
    <style>
        body, html {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            background-color: #333;
        }
        /* Overlay untuk mencegah klik kanan pada iframe */
        .pdf-container {
            position: relative;
            width: 100%;
            height: 100%;
        }
        iframe {
            width: 100%;
            height: 100%;
            border: none;
        }
    </style>
</head>
<body oncontextmenu="return false;" onkeydown="return disableKeys(event);">
    
    <div class="pdf-container">
        <!-- Tambahkan #toolbar=0&navpanes=0&scrollbar=0 untuk menyembunyikan opsi download di kebanyakan browser PDF viewer -->
        <iframe src="/magang/uploads/laporan/<?= htmlspecialchars($file) ?>#toolbar=0&navpanes=0&scrollbar=0" 
                type="application/pdf"></iframe>
    </div>

    <script>
        // Disable klik kanan
        document.addEventListener('contextmenu', event => event.preventDefault());

        // Disable tombol pintasan (Ctrl+P, Ctrl+S, Ctrl+C)
        function disableKeys(e) {
            if (e.ctrlKey && (e.key === 'p' || e.key === 's' || e.key === 'c' || e.key === 'P' || e.key === 'S' || e.key === 'C')) {
                e.preventDefault();
                return false;
            }
            // F12 (DevTools)
            if (e.key === 'F12') {
                e.preventDefault();
                return false;
            }
            return true;
        }
    </script>
</body>
</html>
