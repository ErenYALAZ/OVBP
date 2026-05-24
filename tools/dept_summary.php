<?php
require_once __DIR__ . '/db.php';

$rows = $pdo->query('SELECT d.department_name, COUNT(u.id) as sayi FROM users u JOIN departments d ON u.department_id = d.id GROUP BY d.department_name ORDER BY sayi DESC')->fetchAll(PDO::FETCH_ASSOC);

echo str_pad('DEPARTMAN', 20) . str_pad('KİŞİ SAYISI', 15) . "\n";
echo str_repeat('-', 35) . "\n";
foreach ($rows as $r) {
    echo str_pad($r['department_name'], 20) . $r['sayi'] . "\n";
}
$total = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
echo str_repeat('-', 35) . "\n";
echo str_pad('TOPLAM', 20) . $total . "\n";
