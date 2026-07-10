<?php
require_once '../config/database.php';
require_once '../config/session.php';

// Cek login peserta
requirePeserta();

$userId = $_SESSION['user_id'];

$filename = "Riwayat_Absensi_Saya_" . date('Y-m-d_H-i-s') . ".xls";

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// Query data absensi milik peserta yang sedang login
$query = "SELECT 
            tanggal,
            MAX(CASE WHEN tipe = 'masuk' THEN nama END) as nama,
            MAX(CASE WHEN tipe = 'masuk' THEN jurusan END) as jurusan,
            MAX(CASE WHEN tipe = 'masuk' THEN instansi END) as instansi,
            MAX(CASE WHEN tipe = 'masuk' THEN departemen END) as departemen,
            MAX(CASE WHEN tipe = 'masuk' THEN alamat END) as alamat,
            MAX(CASE WHEN tipe = 'masuk' THEN jam END) as jam_masuk,

            MAX(CASE WHEN tipe = 'masuk' THEN deskripsi_kegiatan END) as kegiatan_masuk,
            MAX(CASE WHEN tipe = 'pulang' THEN jam END) as jam_pulang,
            MAX(CASE WHEN tipe = 'pulang' THEN deskripsi_kegiatan END) as kegiatan_pulang
          FROM absensi
          WHERE id_peserta = ?
          GROUP BY tanggal
          ORDER BY tanggal DESC";

$stmt = $pdo->prepare($query);
$stmt->execute([$userId]);
$data = $stmt->fetchAll();

?>
<table border="1">
    <thead>
        <tr style="background-color: #f2f2f2; font-weight: bold;">
            <th>No</th>
            <th>Tanggal</th>
            <th>Nama (Input)</th>
            <th>Instansi</th>
            <th>Jurusan</th>
            <th>Departemen</th>
            <th>Jam Masuk</th>
            <th>Jam Pulang</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($data as $i => $d): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= $d['tanggal'] ?></td>
            <td><?= htmlspecialchars($d['nama'] ?: '-') ?></td>
            <td><?= htmlspecialchars($d['instansi'] ?: '-') ?></td>
            <td><?= htmlspecialchars($d['jurusan'] ?: '-') ?></td>
            <td><?= htmlspecialchars($d['departemen'] ?: '-') ?></td>
            <td><?= $d['jam_masuk'] ?: '-' ?></td>
            <td><?= $d['jam_pulang'] ?: '-' ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
