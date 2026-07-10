<?php
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../helpers/functions.php';
requireAdmin();

$query = "SELECT 
            a.tanggal,
            a.id_peserta,
            MAX(CASE WHEN a.tipe = 'masuk' THEN a.nama END) as nama,
            p.nim as nim,
            p.departemen as departemen,
            MAX(CASE WHEN a.tipe = 'masuk' THEN a.jurusan END) as jurusan,
            MAX(CASE WHEN a.tipe = 'masuk' THEN a.instansi END) as instansi,
            MAX(CASE WHEN a.tipe = 'masuk' THEN a.jam END) as jam_masuk,
            MAX(CASE WHEN a.tipe = 'pulang' THEN a.jam END) as jam_pulang
          FROM absensi a
          LEFT JOIN peserta p ON a.id_peserta = p.id
          GROUP BY a.tanggal, a.id_peserta, p.nim, p.departemen
          ORDER BY a.tanggal DESC, nama ASC";

$stmt = $pdo->prepare($query);
$stmt->execute();
$data = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Absensi Peserta Magang - PT TEL</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 11px; background: #f0f0f0; }
        .page { background: white; width: 210mm; min-height: 297mm; margin: 20px auto; padding: 15mm 15mm 10mm 15mm; box-shadow: 0 0 15px rgba(0,0,0,0.2); }
        /* Judul Laporan */
        .report-title { text-align: center; margin: 14px 0 10px; }
        .report-title h2 { font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; color: #1a1a1a; }
        .report-title p { font-size: 10px; color: #555; margin-top: 3px; }
        .title-line { height: 2px; background: #1a6b3a; margin: 8px 0; }

        /* Tabel */
        table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 10px; }
        thead th { background: #1a6b3a; color: white; padding: 7px 5px; text-align: center; border: 1px solid #155a30; }
        tbody td { padding: 5px; border: 1px solid #ccc; vertical-align: top; }
        tbody tr:nth-child(even) { background: #f5faf7; }
        tbody tr:hover { background: #e8f5ec; }
        td.center { text-align: center; }
        td.no { text-align: center; width: 30px; }
        .no-data td { text-align: center; color: #888; padding: 20px; font-style: italic; }

        /* Footer */
        .report-footer { margin-top: 20px; font-size: 9px; color: #777; border-top: 1px solid #ddd; padding-top: 8px; display: flex; justify-content: space-between; }
        
        /* Tombol Print */
        .print-bar { text-align: center; margin: 20px; }
        .btn-print { background: #1a6b3a; color: white; border: none; padding: 12px 32px; font-size: 14px; border-radius: 6px; cursor: pointer; font-weight: bold; }
        .btn-print:hover { background: #155a30; }
        .btn-back { background: #666; color: white; border: none; padding: 12px 24px; font-size: 14px; border-radius: 6px; cursor: pointer; margin-left: 10px; }

        @media print {
            body { background: white; }
            .print-bar { display: none; }
            .page { margin: 0; box-shadow: none; padding: 10mm; }
        }
        @page { size: A4 landscape; margin: 10mm; }
    </style>
</head>
<body>

<div class="print-bar">
    <button class="btn-print" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
    <button class="btn-back" onclick="history.back()">← Kembali</button>
</div>

<div class="page">
    <!-- Judul -->
    <div class="report-title">
        <h2>Laporan Rekap Absensi Peserta Magang</h2>
        <p>Dicetak pada: <?= date('d F Y, H:i') ?> WIB</p>
        <div class="title-line"></div>
    </div>

    <!-- Tabel -->
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Nama Peserta</th>
                <th>NIM / NIS</th>
                <th>Instansi</th>
                <th>Jurusan</th>
                <th>Departemen</th>
                <th>Jam Masuk</th>
                <th>Jam Pulang</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($data)): ?>
            <tr class="no-data"><td colspan="9">Belum ada data absensi.</td></tr>
            <?php else: ?>
                <?php foreach ($data as $i => $d): ?>
                <tr>
                    <td class="no"><?= $i + 1 ?></td>
                    <td class="center"><?= htmlspecialchars($d['tanggal'] ?: '-') ?></td>
                    <td><?= htmlspecialchars($d['nama'] ?: '-') ?></td>
                    <td class="center"><?= htmlspecialchars($d['nim'] ?: '-') ?></td>
                    <td><?= htmlspecialchars($d['instansi'] ?: '-') ?></td>
                    <td><?= htmlspecialchars($d['jurusan'] ?: '-') ?></td>
                    <td><?= htmlspecialchars($d['departemen'] ?: '-') ?></td>
                    <td class="center"><?= $d['jam_masuk'] ?: '-' ?></td>
                    <td class="center"><?= $d['jam_pulang'] ?: '-' ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Footer -->
    <div class="report-footer">
        <span>Total Data: <?= count($data) ?> baris</span>
        <span>PT Tanjungenim Lestari Pulp and Paper &copy; <?= date('Y') ?></span>
    </div>
</div>
</body>
</html>
