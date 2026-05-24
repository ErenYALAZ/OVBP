<?php
require_once __DIR__ . '/../db.php';

// 1. Departmanları ekle (SATIŞ ve SATIN ALMA)
$pdo->exec("INSERT INTO departments (department_name) VALUES ('SATIŞ'), ('SATIN ALMA')");
$satis_id = $pdo->query("SELECT id FROM departments WHERE department_name = 'SATIŞ'")->fetchColumn();
$satinalma_id = $pdo->query("SELECT id FROM departments WHERE department_name = 'SATIN ALMA'")->fetchColumn();

// 2. Kullanıcıları yeni departmanlara taşı (Eski veriye bakarak)
$sql = file_get_contents(__DIR__ . '/eski_uyeler.sql');
preg_match_all('/\((.*?)\)(?:,|\s*;)/is', $sql, $rows);

foreach ($rows[1] as $row) {
    $cols = str_getcsv($row, ',', "'");
    $cols = array_map(function($c){ return trim($c, " '"); }, $cols);
    if (count($cols) < 19) continue;
    $email = trim($cols[8]);
    $dept = trim($cols[5]);
    
    if (stripos($dept, 'Satış') !== false) {
        $pdo->prepare("UPDATE users SET department_id = ? WHERE email = ?")->execute([$satis_id, $email]);
    }
    if (stripos($dept, 'Satınalma') !== false) {
        $pdo->prepare("UPDATE users SET department_id = ? WHERE email = ?")->execute([$satinalma_id, $email]);
    }
}

// 3. BAKIM ve OT çalışanlarını ÜRETİM'e (4) taşı, çünkü onaylar oraya gidiyor
$pdo->exec("UPDATE users SET department_id = 4 WHERE department_id IN (2, 6)"); // 2:OT, 6:BAKIM

// 4. Müdürleri ata (is_manager = 1)
// Önce herkesin müdür yetkisini 0 yapıp sadece seçilenleri 1 yapalım
$pdo->exec("UPDATE users SET is_manager = 0 WHERE id > 0"); // Herkes 0 olsun (önceki yanlışlar gitsin)

$managers = [
    66, // Yusuf Usuloğlu (Üretim)
    151, // Özgün Özer (Lojistik)
    30, // Sedat Eraslan (İSG)
    49, // Hayrullah Meral (Satış)
    61, // Burak Toker (Satınalma)
    11, // Erman Kaner (IT)
    
    // Sistemdeki eski gerekli test müdürleri (İsteğe bağlı, ama admin'leri geri verelim)
    1, // Sistem Yöneticisi (Admin)
    2, // Eren Operatör (GM)
];

foreach ($managers as $mid) {
    $pdo->prepare("UPDATE users SET is_manager = 1 WHERE id = ?")->execute([$mid]);
}

echo "İşlemler tamamlandı.\n";
