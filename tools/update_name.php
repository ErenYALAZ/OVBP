<?php
require 'db.php';
$pdo->exec("UPDATE users SET full_name = 'IT Çalışanı' WHERE email = 'test_user@sonay.com'");
echo "Ad güncellendi.\n";
