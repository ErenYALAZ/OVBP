<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../mail/src/Exception.php';
require __DIR__ . '/../mail/src/PHPMailer.php';
require __DIR__ . '/../mail/src/SMTP.php';

$secrets = require __DIR__ . '/../secrets.php';

// Terminalden (CLI) veya tarayıcıdan parametre almak için
if (php_sapi_name() === 'cli') {
    $to = $argv[1] ?? '';
    $subject = $argv[2] ?? 'Test Konusu';
    $body = $argv[3] ?? 'Bu bir test mesajıdır.';
} else {
    $to = $_GET['to'] ?? '';
    $subject = $_GET['subject'] ?? 'Test Konusu';
    $body = $_GET['body'] ?? 'Bu bir test mesajıdır.';
}

if (empty($to)) {
    echo "Kullanım (CLI): php test_mail.php <alici_mail> \"<konu>\" \"<mesaj_icerigi>\"\n";
    echo "Kullanım (Web): test_mail.php?to=alici@ornek.com&subject=Konu&body=Mesaj\n";
    exit;
}

try {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->SMTPAuth   = true;
    $mail->IsHTML(true);
    $mail->Port       = $secrets['smtp']['port'];
    $mail->Host       = $secrets['smtp']['host'];
    $mail->Username   = $secrets['smtp']['username'];
    $mail->Password   = $secrets['smtp']['password'];
    $mail->CharSet    = "utf-8";
    
    // Gönderici
    $mail->setFrom($secrets['smtp']['username'], "Sonay Vize Sistemi Test");
    
    // Alıcı
    $mail->addAddress($to);
    
    // İçerik
    $mail->Subject    = $subject;
    $mail->MsgHTML("
        <div style='font-family:sans-serif; font-size:14px; color:#1e293b; line-height:1.7; padding:20px; border:1px solid #e2e8f0; border-radius:8px;'>
            <h2 style='color:#4f46e5;'>Sistem Test Mesajı</h2>
            <p>" . nl2br(htmlspecialchars($body)) . "</p>
            <br>
            <small style='color:#64748b;'>Bu mail Antigravity tarafından test amacıyla gönderilmiştir.</small>
        </div>
    ");
    
    $mail->send();
    echo "Başarılı: Mail {$to} adresine sorunsuz iletildi.\n";
} catch (Exception $e) {
    echo "Hata: Mail gönderilemedi. PHPMailer hatası: {$mail->ErrorInfo}\n";
    echo "Exception: " . $e->getMessage() . "\n";
}
