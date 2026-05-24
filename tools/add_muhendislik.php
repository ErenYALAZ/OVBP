<?php
require_once __DIR__ . '/db.php';

// 1. MÜHENDİSLİK departmanını ekle
$pdo->exec("INSERT INTO departments (department_name) VALUES ('MÜHENDİSLİK')");
$new_dept_id = $pdo->lastInsertId();
echo "MÜHENDİSLİK departmanı eklendi. ID: $new_dept_id\n";

// 2. Eski SQL'den Mühendislik Departmanı çalışanlarını bul ve güncelle
$sql = file_get_contents(__DIR__ . '/eski_uyeler.sql');
preg_match_all('/\((.*?)\)(?:,|\s*;)/is', $sql, $rows);

$updated = 0;
foreach ($rows[1] as $row) {
    $cols = str_getcsv($row, ',', "'");
    $cols = array_map(function($c){ return trim($c, " '"); }, $cols);
    if (count($cols) < 19) continue;
    $email = trim($cols[8]);
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
    $dept = trim($cols[5]);

    if (stripos($dept, 'Mühendislik') !== false) {
        $stmt = $pdo->prepare("UPDATE users SET department_id = ? WHERE email = ?");
        $stmt->execute([$new_dept_id, $email]);
        if ($stmt->rowCount() > 0) {
            echo "  ✓ Taşındı: {$cols[18]} ({$email})\n";
            $updated++;
        }
    }
}

echo "\nToplam $updated kişi MÜHENDİSLİK departmanına taşındı.\n";
