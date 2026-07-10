<?php
$files = ['admin/laporan.php', 'pic/laporan.php', 'user/laporan.php'];
foreach($files as $f) {
    $c = file_get_contents($f);
    
    // Replace labels
    $c = str_replace('<label>Tanggal Mulai</label>', '<label>Periode Pengajuan</label>', $c);
    $c = str_replace('<label>Tanggal Selesai</label>', '<label>Periode Aktual</label>', $c);
    
    // In case there are table headers still using Tgl Mulai
    $c = str_replace('<th>Tgl Mulai</th>', '<th>Periode Pengajuan</th>', $c);
    $c = str_replace('<th>Tgl Selesai</th>', '<th>Periode Aktual</th>', $c);
    
    // And remove 'Tujuan'
    $c = str_replace('<th>Departemen Tujuan</th>', '<th>Departemen</th>', $c);
    $c = str_replace('<label>Departemen Tujuan</label>', '<label>Departemen</label>', $c);
    $c = str_replace('<label>Departemen Tujuan (PIC)</label>', '<label>Departemen (PIC)</label>', $c);
    
    // Make sure we write cleanly
    $c = str_replace("\x00", "", $c);
    file_put_contents($f, $c);
    echo $f . " updated again\n";
}
