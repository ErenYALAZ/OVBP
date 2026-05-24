<?php
require_once 'db.php';

$pass = password_hash('123456', PASSWORD_DEFAULT);

// 1. Resepsiyon Departmanını Ekle
try {
    $pdo->exec("INSERT IGNORE INTO departments (id, department_name) VALUES (11, 'Resepsiyon')");
    // Ensure dept 1,2,3 exist for tests
    $pdo->exec("INSERT IGNORE INTO departments (id, department_name) VALUES (1, 'Yazılım')");
    $pdo->exec("INSERT IGNORE INTO departments (id, department_name) VALUES (2, 'İnsan Kaynakları')");
    $pdo->exec("INSERT IGNORE INTO departments (id, department_name) VALUES (3, 'Yönetim Kurulu')");
    echo "Departmanlar eklendi.\n";
} catch (Exception $e) {}

// Users to create
$users = [
    [
        'email' => 'test_user@sonay.com',
        'name' => 'Normal Çalışan',
        'dept' => 1,
        'manager' => 0, 'hr' => 0, 'gm' => 0, 'reception' => 0
    ],
    [
        'email' => 'test_manager@sonay.com',
        'name' => 'Departman Müdürü',
        'dept' => 1, // MUST BE SAME DEPT AS USER FOR MANAGER APPROVAL
        'manager' => 1, 'hr' => 0, 'gm' => 0, 'reception' => 0
    ],
    [
        'email' => 'test_hr@sonay.com',
        'name' => 'İK Yöneticisi',
        'dept' => 2,
        'manager' => 0, 'hr' => 1, 'gm' => 0, 'reception' => 0
    ],
    [
        'email' => 'test_gm@sonay.com',
        'name' => 'Genel Müdür',
        'dept' => 3,
        'manager' => 0, 'hr' => 0, 'gm' => 1, 'reception' => 0
    ],
    [
        'email' => 'test_reception@sonay.com',
        'name' => 'Resepsiyon Görevlisi',
        'dept' => 11,
        'manager' => 0, 'hr' => 0, 'gm' => 0, 'reception' => 1
    ]
];

foreach ($users as $u) {
    try {
        $stmt = $pdo->prepare("INSERT IGNORE INTO users (full_name, email, password, department_id, is_manager, is_hr, is_gm, is_reception) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $u['name'], $u['email'], $pass, $u['dept'],
            $u['manager'], $u['hr'], $u['gm'], $u['reception']
        ]);
        echo "Kullanıcı: " . $u['email'] . " eklendi/güncellendi.\n";
    } catch (Exception $e) {
        echo "Error on " . $u['email'] . ": " . $e->getMessage() . "\n";
    }
}
?>
