<?php
foreach(['admin/laporan.php', 'pic/laporan.php', 'user/laporan.php'] as $f) {
    $c = file_get_contents($f);
    
    // Check if it's UTF-16LE
    if (substr($c, 0, 2) === "\xFF\xFE") {
        $c = mb_convert_encoding(substr($c, 2), 'UTF-8', 'UTF-16LE');
    }
    // Remove UTF-8 BOM if exists
    else if (substr($c, 0, 3) === "\xEF\xBB\xBF") {
        $c = substr($c, 3);
    }

    file_put_contents($f, $c);
    echo $f . " fixed\n";
}
