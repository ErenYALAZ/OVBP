<?php
require_once __DIR__ . '/../db.php';

echo "=== SONAY - DEPARTMAN MÜDÜR DURUMU ===\n\n";

$depts = $pdo->query('SELECT * FROM departments ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);

$no_manager = [];

foreach ($depts as $dept) {
    $managers = $pdo->prepare(
        'SELECT full_name, email FROM users WHERE department_id = ? AND is_manager = 1'
    );
    $managers->execute([$dept['id']]);
    $mgr_list = $managers->fetchAll(PDO::FETCH_ASSOC);

    $total = $pdo->prepare('SELECT COUNT(*) FROM users WHERE department_id = ?');
    $total->execute([$dept['id']]);
    $count = $total->fetchColumn();

    if (empty($mgr_list)) {
        echo "❌ [{$dept['department_name']}] — $count kişi — MÜDÜRü YOK\n";
        $no_manager[] = $dept;
    } else {
        echo "✅ [{$dept['department_name']}] — $count kişi\n";
        foreach ($mgr_list as $m) {
            echo "     → Müdür: {$m['full_name']} ({$m['email']})\n";
        }
    }
}

echo "\n=== MÜDÜRü OLMAYAN DEPARTMANLAR ===\n";
foreach ($no_manager as $d) {
    echo "  - {$d['department_name']} (ID:{$d['id']})\n";
}
