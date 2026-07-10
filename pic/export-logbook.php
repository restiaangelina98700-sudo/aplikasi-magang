<?php
require_once '../config/database.php';
require_once '../config/session.php';
requirePIC();

$id_peserta = $_GET['id'] ?? null;
if (!$id_peserta) { die('ID Peserta tidak valid.'); }

$picJabatan = getPICJabatan($pdo);

// Ambil profil peserta + nama PIC (hanya jika departemennya sesuai dengan PIC yang login)
$stmtP = $pdo->prepare("
    SELECT p.*, 
           (SELECT pic.nama FROM pic WHERE LOWER(pic.jabatan) = LOWER(p.departemen) LIMIT 1) as nama_pic
    FROM peserta p 
    WHERE p.id = ? AND LOWER(p.departemen) = LOWER(?)
");
$stmtP->execute([$id_peserta, $picJabatan]);
$peserta = $stmtP->fetch();

if (!$peserta) { die('Data peserta tidak ditemukan atau Anda tidak memiliki akses ke departemen ini.'); }

// Ambil absensi dan kegiatan
$stmtAbsensi = $pdo->prepare("SELECT tanggal, tipe, jam, status, deskripsi_kegiatan FROM absensi WHERE id_peserta = ? ORDER BY tanggal ASC, jam ASC");
$stmtAbsensi->execute([$id_peserta]);
$logbook = [];
foreach ($stmtAbsensi->fetchAll() as $row) {
    $tgl = $row['tanggal'];
    if (!isset($logbook[$tgl])) $logbook[$tgl] = ['masuk' => '-', 'pulang' => '-', 'kegiatan' => ''];
    if ($row['tipe'] == 'masuk') $logbook[$tgl]['masuk'] = $row['jam'];
    if ($row['tipe'] == 'pulang') {
        $logbook[$tgl]['pulang'] = $row['jam'];
        if (!empty($row['deskripsi_kegiatan'])) {
            $logbook[$tgl]['kegiatan'] = $row['deskripsi_kegiatan'];
        }
    }
}

// Helper: format tanggal Indonesia
function formatTglIndo($tgl) {
    $hari = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
    $bulan = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
    $ts = strtotime($tgl);
    return $hari[date('l', $ts)] . ', ' . date('d', $ts) . ' ' . $bulan[date('m', $ts)] . ' ' . date('Y', $ts);
}
function periodeIndo($tgl) {
    $bulan = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
    if (!$tgl) return '-';
    $ts = strtotime($tgl);
    return date('d', $ts) . ' ' . $bulan[date('m', $ts)] . ' ' . date('Y', $ts);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Logbook - <?= htmlspecialchars($peserta['nama']) ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 11px; background: #e0e0e0; }
        .page { background: white; width: 210mm; min-height: 297mm; margin: 20px auto; padding: 15mm 15mm 10mm 15mm; box-shadow: 0 0 15px rgba(0,0,0,0.2); }
        .main-title { text-align: center; font-size: 14px; font-weight: bold; text-transform: uppercase; margin-bottom: 18px; letter-spacing: 0.5px; }
        .info-table { width: 100%; margin-bottom: 18px; font-size: 11px; border-collapse: collapse; }
        .info-table td { padding: 3px 4px; vertical-align: top; }
        .info-table td:first-child { width: 30%; font-weight: bold; white-space: nowrap; }
        .info-table td:nth-child(2) { width: 3%; }
        .logbook-table { width: 100%; border-collapse: collapse; font-size: 10.5px; }
        .logbook-table thead th { background: #1a5276; color: white; padding: 6px 5px; text-align: center; border: 1px solid #145a87; }
        .logbook-table tbody td { padding: 5px; border: 1px solid #bbb; vertical-align: top; }
        .center { text-align: center; }
        .print-bar { text-align: center; margin: 20px; }
        .btn-print { background: #1a5276; color: white; border: none; padding: 12px 32px; font-size: 14px; border-radius: 6px; cursor: pointer; font-weight: bold; }
        .btn-back  { background: #666; color: white; border: none; padding: 12px 24px; font-size: 14px; border-radius: 6px; cursor: pointer; margin-left: 10px; }
        @media print {
            body { background: white; }
            .print-bar { display: none; }
            .page { margin: 0; box-shadow: none; padding: 10mm; }
        }
    </style>
</head>
<body>
<div class="print-bar">
    <button class="btn-print" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
    <button class="btn-back" onclick="history.back()">⬅ Kembali</button>
</div>
<div class="page">
    <div class="main-title">Daftar Hadir dan Kegiatan Harian Peserta Praktek Kerja Lapangan</div>

    <table class="info-table">
        <tr><td>Nama</td><td>:</td><td><?= htmlspecialchars($peserta['nama']) ?></td></tr>
        <tr><td>Instansi / Sekolah</td><td>:</td><td><?= htmlspecialchars($peserta['instansi']) ?></td></tr>
        <tr><td>Departemen / Penempatan</td><td>:</td><td><?= htmlspecialchars($peserta['departemen']) ?></td></tr>
        <tr><td>Periode Magang</td><td>:</td><td>
            <?= periodeIndo($peserta['tgl_mulai_magang'] ?: ($peserta['tgl_daftar'] ?? '')) ?>
            s.d
            <?= periodeIndo($peserta['tgl_selesai_magang'] ?: ($peserta['tgl_selesai'] ?? '')) ?>
        </td></tr>
        <tr><td>Nama Pembimbing / PIC</td><td>:</td><td><?= htmlspecialchars($peserta['nama_pic'] ?: '-') ?></td></tr>
    </table>

    <table class="logbook-table">
        <thead>
            <tr>
                <th style="width:4%;">No</th>
                <th style="width:18%;">Hari / Tanggal</th>
                <th style="width:10%;">Jam Masuk</th>
                <th style="width:10%;">Jam Pulang</th>
                <th style="width:43%;">Kegiatan Harian</th>
                <th style="width:15%;">Tanda Tangan Pembimbing</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($logbook)): ?>
            <tr><td colspan="6" class="center" style="padding: 20px;">Belum ada data logbook.</td></tr>
            <?php else: $no = 1; foreach ($logbook as $tgl => $log): ?>
            <tr>
                <td class="center"><?= $no++ ?></td>
                <td class="center"><?= formatTglIndo($tgl) ?></td>
                <td class="center"><?= htmlspecialchars($log['masuk']) ?></td>
                <td class="center"><?= htmlspecialchars($log['pulang']) ?></td>
                <td style="white-space: pre-wrap;"><?= htmlspecialchars($log['kegiatan']) ?></td>
                <td></td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>
