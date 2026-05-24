<?php
// Eski SQL'deki tüm departman isimlerini say
$sql = file_get_contents(__DIR__ . '/eski_uyeler.sql');
preg_match_all('/\((.*?)\)(?:,|\s*;)/is', $sql, $rows);

// SONAY departman eşleştirme tablosu (import_users.php'deki ile aynı)
$dept_map = [
    'IT'                        => ['id' => 1, 'sonay' => 'IT'],
    'Bilgi İşlem'               => ['id' => 1, 'sonay' => 'IT'],
    'IT - Bilişim Teknolojileri'=> ['id' => 1, 'sonay' => 'IT'],
    'Program Departmanı'        => ['id' => 1, 'sonay' => 'IT'],
    'OT-Operasyonel Teknoloji'  => ['id' => 2, 'sonay' => 'OT'],
    'Kalite Departmanı'         => ['id' => 3, 'sonay' => 'KALİTE'],
    'Üretim Departmanı'         => ['id' => 4, 'sonay' => 'ÜRETİM'],
    'Üretim'                    => ['id' => 4, 'sonay' => 'ÜRETİM'],
    'Lojistik Departmanı'       => ['id' => 5, 'sonay' => 'LOJİSTİK'],
    'Bakım Departmanı'          => ['id' => 6, 'sonay' => 'BAKIM'],
    'İSG'                       => ['id' => 7, 'sonay' => 'İSG'],
    'HSE Departmanı'            => ['id' => 7, 'sonay' => 'İSG'],
    'ISG / Çevre Departmanı'    => ['id' => 7, 'sonay' => 'İSG'],
    'İDARİ İŞLER'               => ['id' => 8, 'sonay' => 'İDARİ İŞLER'],
    'Satınalma Departman'        => ['id' => 8, 'sonay' => 'İDARİ İŞLER'],
    'Satış Departmanı'          => ['id' => 8, 'sonay' => 'İDARİ İŞLER'],
    'Finans Departmanı'         => ['id' => 8, 'sonay' => 'İDARİ İŞLER'],
    'İnsan Kaynakları'          => ['id' => 9, 'sonay' => 'İK'],
    'Müdürlük'                  => ['id' => 10, 'sonay' => 'ADMİN'],
    'ADMİN'                     => ['id' => 10, 'sonay' => 'ADMİN'],
    'Mühendislik Departmanı'    => ['id' => 4, 'sonay' => 'ÜRETİM'],
];

$dept_counts = [];
$no_match = [];

foreach ($rows[1] as $row) {
    $cols = str_getcsv($row, ',', "'");
    $cols = array_map(function($c){ return trim($c, " '"); }, $cols);
    if (count($cols) < 19) continue;
    $email = trim($cols[8]);
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) continue;

    $dept = trim($cols[5]);

    // Eşleştir
    $matched = null;
    foreach ($dept_map as $key => $val) {
        if (stripos($dept, $key) !== false) {
            $matched = $val;
            break;
        }
    }

    if ($matched) {
        $label = $dept . ' → ' . $matched['sonay'] . ' (ID:'.$matched['id'].')';
        $dept_counts[$label] = ($dept_counts[$label] ?? 0) + 1;
    } else {
        // Eşleşmeyen → varsayılan İDARİ İŞLER'e düşüyor
        $no_match[$dept] = ($no_match[$dept] ?? 0) + 1;
    }
}

echo "====================================================\n";
echo "  ESKİ DEPARTMAN → SONAY DEPARTMAN EŞLEŞTİRME\n";
echo "====================================================\n\n";

ksort($dept_counts);
foreach ($dept_counts as $label => $count) {
    echo sprintf("  %-65s  [%d kişi]\n", $label, $count);
}

echo "\n====================================================\n";
echo "  EŞLEŞEMEYEN DEPARTMANLAR (varsayılan: İDARİ İŞLER)\n";
echo "====================================================\n\n";
if (empty($no_match)) {
    echo "  Yok! Tüm departmanlar eşleşti.\n";
} else {
    arsort($no_match);
    foreach ($no_match as $dept => $count) {
        $d = empty(trim($dept)) ? '(boş)' : $dept;
        echo sprintf("  %-55s  [%d kişi]\n", $d, $count);
    }
}
