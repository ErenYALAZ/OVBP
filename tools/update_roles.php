<?php
require 'db.php';
// HR Departmanı (ID: 9) içindeki herkesi is_hr = 1 yap
$pdo->exec("UPDATE users SET is_hr = 1 WHERE department_id = 9");

// GM Departmanı (ID: 8) içindeki herkesi is_gm = 1 yap
$pdo->exec("UPDATE users SET is_gm = 1 WHERE department_id = 8");

// Resepsiyon Departmanı (ID: 11) içindeki herkesi is_reception = 1 yap
$pdo->exec("UPDATE users SET is_reception = 1 WHERE department_id = 11");

echo "Roller başarıyla güncellendi!\n";
