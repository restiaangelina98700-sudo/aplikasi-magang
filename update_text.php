<?php
$files = ['admin/laporan.php', 'pic/laporan.php', 'user/laporan.php'];
foreach($files as $f) {
    $c = file_get_contents($f);
    
    // First, convert from UTF-16LE if needed
    if (substr($c, 0, 2) === "\xFF\xFE") {
        $c = mb_convert_encoding(substr($c, 2), 'UTF-8', 'UTF-16LE');
    }
    
    // Exact replacements for UI text (not affecting variables like tgl_mulai)
    $c = str_replace('<th>Tgl Mulai</th>', '<th>Periode Pengajuan</th>', $c);
    $c = str_replace('<th>Tgl Selesai</th>', '<th>Periode Aktual</th>', $c);
    $c = str_replace('<th>Departemen Tujuan</th>', '<th>Departemen</th>', $c);
    $c = str_replace('<label>Departemen Tujuan</label>', '<label>Departemen</label>', $c);
    $c = str_replace('<label>Departemen Tujuan (PIC)</label>', '<label>Departemen</label>', $c);

    file_put_contents($f, $c);
    echo $f . " updated\n";
}
