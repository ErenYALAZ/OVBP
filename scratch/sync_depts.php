<?php
$pdo = new PDO("mysql:host=localhost;charset=utf8mb4", "root", "eren4161", [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);

$mapping = [
    'Finans Departmanı' => 15,
    'IT - Bilişim Teknolojileri' => 1,
    'Bilgi İşlem' => 1,
    'Kalite Departmanı' => 3,
    'Mühendislik Departmanı' => 12,
    'Satınalma Departman' => 14,
    'Satış Departmanı' => 13,
    'Üretim Departmanı' => 4,
    'Üretim' => 4,
    'Lojistik Departmanı' => 5,
    'Bakım Departmanı' => 6,
    'HSE Departmanı' => 7,
    'İSG' => 7,
    'İSG / Çevre Departmanı' => 7,
    'ISG / Çevre Departmanı' => 7,
    'İnsan Kaynakları' => 9,
    'İK' => 9,
    'OT-Operasyonel Teknoloji' => 2,
    'Müdürlük' => 8,
    'Program Departmanı' => 10,
];

echo "Advanced Syncing departments with collation fix...\n";

// Get all users from oneri.uye
$stmt = $pdo->query("SELECT kulmail, kuladsoyad, departman FROM oneri.uye");
$allUye = $stmt->fetchAll(PDO::FETCH_ASSOC);

$updatedCount = 0;

foreach ($allUye as $u) {
    $email = trim($u['kulmail']);
    $fullName = trim($u['kuladsoyad']);
    $deptName = trim($u['departman']);
    
    if (isset($mapping[$deptName])) {
        $deptId = $mapping[$deptName];
        
        // Match by Email
        $update = $pdo->prepare("UPDATE sonay.users SET department_id = ? WHERE email = ?");
        try {
            $update->execute([$deptId, $email]);
            if ($update->rowCount() > 0) {
                $updatedCount++;
                continue;
            }
        } catch(Exception $e) {}

        // Match by Full Name
        $update = $pdo->prepare("UPDATE sonay.users SET department_id = ? WHERE full_name = ?");
        try {
            $update->execute([$deptId, $fullName]);
            if ($update->rowCount() > 0) {
                $updatedCount++;
            }
        } catch(Exception $e) {}
    }
}

echo "Finished! Updated $updatedCount users in total.\n";
