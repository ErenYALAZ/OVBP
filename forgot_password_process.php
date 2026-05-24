<?php
session_start();
require_once 'db.php';
$secrets = require __DIR__ . '/secrets.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'mail/src/Exception.php';
require 'mail/src/PHPMailer.php';
require 'mail/src/SMTP.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['forgot_error'] = "Lütfen geçerli bir e-posta adresi girin.";
        header("Location: forgot_password.php");
        exit;
    }

    try {
        // Kullanıcı var mı kontrol et
        $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Token oluştur (Güvenli, tahmin edilemez)
            $token = bin2hex(random_bytes(32));
            // Eski tokenları temizle
            $pdo->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);

            // Yeni token'ı kaydet (MySQL tarafında 1 saat sonrasını ayarla)
            $insertStmt = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))");
            $insertStmt->execute([$email, $token]);

            // Mail Gönderimi Hazırlığı
            // Mevcut URL'i dinamik olarak al
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
            $host = $_SERVER['HTTP_HOST'];
            $scriptPath = dirname($_SERVER['PHP_SELF']);

            // Eğer script root dizindeyse dirname "\" dönebilir, onu temizle
            if ($scriptPath == "\\" || $scriptPath == "/") {
                $scriptPath = "";
            }

            $resetLink = $protocol . "://" . $host . $scriptPath . "/reset_password.php?token=" . $token;

            // Alıcı belirleme (Test modu kontrolü)
            $toEmail = $email;
            $toName = $user['full_name'];
            $testNotice = "";

            if (isset($secrets['test_mode']) && $secrets['test_mode'] === true && isset($secrets['test_email'])) {
                $testNotice = "<div style='background:#fef3c7; color:#92400e; padding:10px; border-radius:8px; margin-bottom:20px; font-size:13px;'><b>⚠️ TEST MODU AKTİF</b><br>Bu mail normalde <b>$toName ($toEmail)</b> adresine gidecekti.</div>";
                $toEmail = $secrets['test_email'];
                $toName = "Test Alıcısı";
            }

            // Mail İçeriği (SONAY tasarımına uygun)
            $subject = "SONAY - Şifre Sıfırlama Talebi";
            $htmlMessage = "
            <html>
            <body style='font-family: Arial, sans-serif; background-color: #f4f4f5; padding: 20px; margin: 0;'>
                <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border: 1px solid #e2e8f0;'>
                    <div style='background: #3b82f6; padding: 20px; text-align: center; color: white;'>
                        <h2 style='margin: 0; font-size: 24px; font-weight: 600;'>SONAY Vize Sistemi</h2>
                    </div>
                    <div style='padding: 30px;'>
                        {$testNotice}
                        <h3 style='color: #1e293b; margin-top: 0; font-size: 18px;'>Şifre Sıfırlama Talebi</h3>
                        <p style='color: #475569; font-size: 15px; line-height: 1.6;'>Sayın <strong>{$user['full_name']}</strong>,</p>
                        <p style='color: #475569; font-size: 15px; line-height: 1.6;'>SONAY Vize Sistemi hesabınız için şifre sıfırlama talebinde bulundunuz. Yeni şifrenizi belirlemek için aşağıdaki butona tıklayın.</p>
                        
                        <div style='text-align: center; margin: 30px 0;'>
                            <a href='{$resetLink}' style='display: inline-block; background-color: #3b82f6; color: #ffffff; padding: 12px 24px; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 15px;'>Şifremi Sıfırla</a>
                        </div>
                        
                        <p style='color: #ef4444; font-size: 13px; line-height: 1.6;'><strong>Not:</strong> Bu bağlantı güvenlik amacıyla 1 saat boyunca geçerlidir. Eğer bu talebi siz yapmadıysanız, lütfen bu e-postayı dikkate almayın.</p>
                        
                        <hr style='border: none; border-top: 1px solid #e2e8f0; margin: 20px 0;'>
                        <p style='color: #94a3b8; font-size: 12px; margin: 0;'>Bu e-posta otomatik olarak gönderilmiştir, lütfen cevaplamayınız.</p>
                    </div>
                </div>
            </body>
            </html>
            ";

            // PHPMailer ile gönder
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->SMTPAuth = true;
                $mail->IsHTML(true);
                $mail->Port = $secrets['smtp']['port'];
                $mail->Host = $secrets['smtp']['host'];
                $mail->Username = $secrets['smtp']['username'];
                $mail->Password = $secrets['smtp']['password'];
                $mail->CharSet = "utf-8";

                $mail->SMTPOptions = array(
                    'ssl' => array(
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'allow_self_signed' => true
                    )
                );

                $mail->setFrom($secrets['smtp']['username'], "Sonay Vize Sistemi");
                $mail->addAddress($toEmail, $toName);

                $mail->Subject = $subject;
                $mail->MsgHTML($htmlMessage);

                $mail->send();

                $_SESSION['forgot_success'] = "Şifre sıfırlama bağlantısı e-posta adresinize gönderildi.";
            } catch (Exception $e) {
                error_log("Şifre sıfırlama maili gönderilemedi: " . $mail->ErrorInfo);
                $_SESSION['forgot_error'] = "E-posta gönderilirken ağ/sunucu hatası oluştu. (Lütfen şirket ağına/ethernete bağlı olduğunuzdan emin olun)";
            }

        } else {
            // Kullanıcı bulunamasa bile güvenlik amacıyla (user enumeration attack'i engellemek için) başarılı mesajı ver
            // Gerçek sistemlerde "Eğer kayıtlıysa mail gönderildi" denir.
            $_SESSION['forgot_success'] = "Eğer e-posta adresiniz sistemde kayıtlıysa, şifre sıfırlama bağlantısı gönderilmiştir.";
        }

    } catch (PDOException $e) {
        $_SESSION['forgot_error'] = "Veritabanı hatası oluştu.";
        error_log("Forgot Password Error: " . $e->getMessage());
    }

    header("Location: forgot_password.php");
    exit;
} else {
    header("Location: login.php");
    exit;
}
