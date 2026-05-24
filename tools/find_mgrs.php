<?php
require_once __DIR__ . '/db.php';

$names = ['yusuf usuloğlu', 'özgün özer', 'sedat', 'hayrullah', 'burak toker', 'erman'];
foreach ($names as $n) {
    $stmt = $pdo->prepare("SELECT id, full_name, email, department_id FROM users WHERE full_name LIKE ?");
    $stmt->execute(['%'.$n.'%']);
    echo "Arama: $n\n";
    foreach ($stmt->fetchAll() as $u) {
        echo "  -> ID: {$u['id']} | Ad: {$u['full_name']} | Dept: {$u['department_id']} | Email: {$u['email']}\n";
    }
}
