<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../helpers/functions.php';
requireAdmin();

// Set header for Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Daftar_Peserta_Selesai_Magang_" . date('Y-m-d') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

$stmt = $pdo->query("SELECT * FROM peserta WHERE status = 'selesai' ORDER BY created_at DESC");
$peserta = $stmt->fetchAll();
?>
<table border="1">
    <thead>
        <tr>
            <th colspan="17" style="font-size: 1.2rem; font-weight: bold; text-align: center; padding: 10px; background-color: #f2f2f2;">
                DAFTAR PESERTA MAGANG SELESAI
            </th>
        </tr>
        <tr>
            <th style="background-color: #2196F3; color: white; font-weight: bold;">No</th>
            <th style="background-color: #2196F3; color: white; font-weight: bold;">Nama Lengkap</th>
            <th style="background-color: #2196F3; color: white; font-weight: bold;">NIM / NIS</th>
            <th style="background-color: #2196F3; color: white; font-weight: bold;">No. HP</th>
            <th style="background-color: #2196F3; color: white; font-weight: bold;">Email</th>
            <th style="background-color: #2196F3; color: white; font-weight: bold;">Alamat</th>
            <th style="background-color: #2196F3; color: white; font-weight: bold;">Instansi</th>
            <th style="background-color: #2196F3; color: white; font-weight: bold;">Jurusan</th>
            <th style="background-color: #2196F3; color: white; font-weight: bold;">Jenjang</th>
            <th style="background-color: #2196F3; color: white; font-weight: bold;">Tingkat</th>
            <th style="background-color: #2196F3; color: white; font-weight: bold;">Semester</th>
            <th style="background-color: #2196F3; color: white; font-weight: bold;">Durasi (Bln)</th>
            <th style="background-color: #2196F3; color: white; font-weight: bold;">Departemen</th>
            <th style="background-color: #2196F3; color: white; font-weight: bold;">Periode Pengajuan Magang</th>
            <th style="background-color: #2196F3; color: white; font-weight: bold;">Periode Magang (Aktual)</th>
            <th style="background-color: #2196F3; color: white; font-weight: bold;">Ada SK/Penilaian</th>
            <th style="background-color: #2196F3; color: white; font-weight: bold;">Status</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($peserta as $i => $p): ?>
        <tr>
            <td style="text-align:center;"><?= $i + 1 ?></td>
            <td><?= htmlspecialchars($p['nama']) ?></td>
            <td style="text-align:center;">'<?= htmlspecialchars($p['nim'] ?? '-') ?></td>
            <td style="text-align:center;">'<?= htmlspecialchars($p['no_hp']) ?></td>
            <td><?= htmlspecialchars($p['email']) ?></td>
            <td><?= htmlspecialchars($p['alamat'] ?: '-') ?></td>
            <td><?= htmlspecialchars($p['instansi']) ?></td>
            <td><?= htmlspecialchars($p['jurusan']) ?></td>
            <td style="text-align:center;"><?= htmlspecialchars($p['jenjang']) ?></td>
            <td style="text-align:center;"><?= htmlspecialchars($p['tingkat']) ?></td>
            <td style="text-align:center;"><?= htmlspecialchars($p['semester'] ?? '-') ?></td>
            <td style="text-align:center;"><?= htmlspecialchars($p['durasi'] ?? '-') ?></td>
            <td><?= htmlspecialchars($p['departemen'] ?? 'Belum Ditentukan') ?></td>
            <td style="text-align:center;"><?= formatTanggalSingkat($p['tgl_daftar']) ?> - <?= formatTanggalSingkat($p['tgl_selesai']) ?></td>
            <td style="text-align:center;"><?= ($p['tgl_mulai_magang'] && $p['tgl_selesai_magang'] && $p['tgl_mulai_magang'] !== '0000-00-00' && $p['tgl_selesai_magang'] !== '0000-00-00') ? formatTanggalSingkat($p['tgl_mulai_magang']) . ' - ' . formatTanggalSingkat($p['tgl_selesai_magang']) : 'Belum diset' ?></td>
            <td style="text-align:center;"><?= $p['sk_penilaian'] ? 'Ada' : 'Tidak Ada' ?></td>
            <td style="text-align:center;">Selesai</td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
