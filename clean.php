<?php
$files = ['admin/laporan.php', 'pic/laporan.php', 'user/laporan.php'];
foreach($files as $f) {
    $c = file_get_contents($f);
    // Remove all null bytes just in case it got corrupted by powershell mixing UTF8 and UTF16
    $c = str_replace("\x00", "", $c);
    
    // Explicit replacements
    $c = str_replace('<th>Tgl Mulai</th>', '<th>Periode Pengajuan</th>', $c);
    $c = str_replace('<th>Tgl Selesai</th>', '<th>Periode Aktual</th>', $c);
    $c = str_replace('<th>Departemen Tujuan</th>', '<th>Departemen</th>', $c);
    $c = str_replace('<label>Departemen Tujuan</label>', '<label>Departemen</label>', $c);
    $c = str_replace('<label>Departemen Tujuan (PIC)</label>', '<label>Departemen</label>', $c);
    
    file_put_contents($f, $c);
    echo $f . " cleaned and updated\n";
}
