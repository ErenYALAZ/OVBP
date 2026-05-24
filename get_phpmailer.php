<?php
if (!is_dir('vendor/PHPMailer')) {
    mkdir('vendor/PHPMailer', 0777, true);
}
$baseUrl = 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/';
file_put_contents('vendor/PHPMailer/PHPMailer.php', file_get_contents($baseUrl . 'PHPMailer.php'));
file_put_contents('vendor/PHPMailer/SMTP.php', file_get_contents($baseUrl . 'SMTP.php'));
file_put_contents('vendor/PHPMailer/Exception.php', file_get_contents($baseUrl . 'Exception.php'));
echo "PHPMailer downloaded.\n";
