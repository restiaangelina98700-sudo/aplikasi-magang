<?php
$files = ['admin/laporan.php', 'pic/laporan.php', 'user/laporan.php'];
foreach($files as $f) {
    $c = file_get_contents($f);
    if (ord($c[0])===255 && ord($c[1])===254) {
        $c = mb_convert_encoding(substr($c, 2), 'UTF-8', 'UTF-16LE');
        file_put_contents($f, $c);
        echo $f . " encoded to UTF-8\n";
    } else {
        echo $f . " is not UTF-16LE\n";
    }
}
