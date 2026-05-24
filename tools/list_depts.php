<?php
require_once __DIR__ . '/db.php';

echo "=== SONAY VERİTABANINDAKİ MEVCUT DEPARTMANLAR ===\n\n";
$depts = $pdo->query('SELECT * FROM departments ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
foreach ($depts as $d) {
    echo "ID: {$d['id']} | {$d['department_name']}\n";
}

echo "\n=== ESKİ VERİTABANINDAKİ TÜM BENZERSİZ DEPARTMANLAR ===\n\n";
$sql = file_get_contents(__DIR__ . '/eski_uyeler.sql');
preg_match_all('/\((.*?)\)(?:,|\s*;)/is', $sql, $rows);

$all_depts = [];
foreach ($rows[1] as $row) {
    $cols = str_getcsv($row, ',', "'");
    $cols = array_map(function($c){ return trim($c, " '"); }, $cols);
    if (count($cols) < 19) continue;
    $email = trim($cols[8]);
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
    $dept = trim($cols[5]);
    if (!empty($dept)) {
        $all_depts[$dept] = ($all_depts[$dept] ?? 0) + 1;
    }
}
arsort($all_depts);
foreach ($all_depts as $dept => $count) {
    echo str_pad($dept, 40) . "[$count kişi]\n";
}
