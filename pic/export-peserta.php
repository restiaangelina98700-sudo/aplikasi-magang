<?php
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../helpers/functions.php';
requirePIC();

$search       = $_GET['search']  ?? '';
$filterStatus = $_GET['status']  ?? '';
$filterJenjang= $_GET['jenjang'] ?? '';

$picJabatan = getPICJabatan($pdo);

$sql    = "SELECT * FROM peserta WHERE LOWER(departemen) = LOWER(?)";
$params = [$picJabatan];

if ($filterStatus) {
    $sql .= " AND status = ?";
    $params[] = $filterStatus;
} else {
    $sql .= " AND status IN ('disetujui', 'selesai')";
}

if ($filterJenjang) {
    $sql .= " AND jenjang = ?";
    $params[] = $filterJenjang;
}

if ($search) {
    $sql .= " AND nama LIKE ?";
    $params[] = "%$search%";
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$peserta = $stmt->fetchAll();

// Set header for Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Daftar_Peserta_Magang_" . str_replace(' ', '_', $picJabatan) . "_" . date('Y-m-d') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

?>
<table border="1">
    <thead>
        <tr>
            <th colspan="16" style="font-size: 1.2rem; font-weight: bold; text-align: center; padding: 10px; background-color: #f2f2f2;">
                DAFTAR PESERTA PROGRAM MAGANG (DEPARTEMEN <?= strtoupper(htmlspecialchars($picJabatan)) ?>)
            </th>
        </tr>
        <tr>
            <th style="background-color: #4CAF50; color: white; font-weight: bold;">No</th>
            <th style="background-color: #4CAF50; color: white; font-weight: bold;">Nama Lengkap</th>
            <th style="background-color: #4CAF50; color: white; font-weight: bold;">NIM / NIS</th>
            <th style="background-color: #4CAF50; color: white; font-weight: bold;">No. HP</th>
            <th style="background-color: #4CAF50; color: white; font-weight: bold;">Email</th>
            <th style="background-color: #4CAF50; color: white; font-weight: bold;">Alamat</th>
            <th style="background-color: #4CAF50; color: white; font-weight: bold;">Instansi</th>
            <th style="background-color: #4CAF50; color: white; font-weight: bold;">Jurusan</th>
            <th style="background-color: #4CAF50; color: white; font-weight: bold;">Jenjang</th>
            <th style="background-color: #4CAF50; color: white; font-weight: bold;">Tingkat</th>
            <th style="background-color: #4CAF50; color: white; font-weight: bold;">Semester</th>
            <th style="background-color: #4CAF50; color: white; font-weight: bold;">Durasi (Bln)</th>
            <th style="background-color: #4CAF50; color: white; font-weight: bold;">Departemen</th>
            <th style="background-color: #4CAF50; color: white; font-weight: bold;">Periode Pengajuan Magang</th>
            <th style="background-color: #4CAF50; color: white; font-weight: bold;">Periode Magang (Aktual)</th>
            <th style="background-color: #4CAF50; color: white; font-weight: bold;">Status</th>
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
            <td><?= htmlspecialchars($p['departemen'] ?? ($p['status'] === 'menunggu' ? '-' : 'Belum Ditentukan')) ?></td>
            <td style="text-align:center;"><?= formatTanggalSingkat($p['tgl_daftar']) ?> - <?= formatTanggalSingkat($p['tgl_selesai']) ?></td>
            <td style="text-align:center;"><?= ($p['tgl_mulai_magang'] && $p['tgl_selesai_magang'] && $p['tgl_mulai_magang'] !== '0000-00-00' && $p['tgl_selesai_magang'] !== '0000-00-00') ? formatTanggalSingkat($p['tgl_mulai_magang']) . ' - ' . formatTanggalSingkat($p['tgl_selesai_magang']) : 'Belum diset' ?></td>
            <td style="text-align:center;"><?= ucfirst($p['status']) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
