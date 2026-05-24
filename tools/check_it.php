<?php
$sql = file_get_contents(__DIR__ . '/eski_uyeler.sql');
preg_match_all('/\((.*?)\)(?:,|\s*;)/is', $sql, $rows);

echo "=== ESKİ VERİTABANINDAKİ IT / BİLGİ İŞLEM KULLANICILARI ===\n\n";

foreach ($rows[1] as $row) {
    $cols = str_getcsv($row, ',', "'");
    $cols = array_map(function($c){ return trim($c, " '"); }, $cols);
    if (count($cols) < 19) continue;

    $dept = $cols[5];
    if (stripos($dept, 'it') !== false
        || stripos($dept, 'bilgi') !== false
        || stripos($dept, 'program') !== false
        || stripos($dept, 'ot') !== false
        || stripos($dept, 'operasyonel') !== false) {
        $yetki = isset($cols[45]) ? $cols[45] : '?';
        echo "ID: {$cols[0]} | Ad Soyad: {$cols[18]} | Departman: {$dept} | Mail: {$cols[8]} | Yetki: {$yetki}\n";
    }
}

echo "\n=== 'DEĞİRMEN' veya 'ERMAN' İÇEREN TÜM KULLANICILAR ===\n\n";
foreach ($rows[1] as $row) {
    $cols = str_getcsv($row, ',', "'");
    $cols = array_map(function($c){ return trim($c, " '"); }, $cols);
    if (count($cols) < 19) continue;

    $name = $cols[18];
    if (stripos($name, 'değirmen') !== false || stripos($name, 'degirmen') !== false || stripos($name, 'erman') !== false) {
        $yetki = isset($cols[45]) ? $cols[45] : '?';
        echo "ID: {$cols[0]} | Ad Soyad: {$name} | Departman: {$cols[5]} | Mail: {$cols[8]} | Yetki: {$yetki}\n";
    }
}
