<?php
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $token = isset($_POST['token']) ? $_POST['token'] : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $password_confirm = isset($_POST['password_confirm']) ? $_POST['password_confirm'] : '';

    if (empty($token) || empty($password) || empty($password_confirm)) {
        $_SESSION['reset_error'] = "Tüm alanları doldurmanız gerekmektedir.";
        header("Location: reset_password.php?token=" . urlencode($token));
        exit;
    }

    if ($password !== $password_confirm) {
        $_SESSION['reset_error'] = "Şifreler eşleşmiyor!";
        header("Location: reset_password.php?token=" . urlencode($token));
        exit;
    }

    if (strlen($password) < 6) {
        $_SESSION['reset_error'] = "Şifreniz en az 6 karakter olmalıdır.";
        header("Location: reset_password.php?token=" . urlencode($token));
        exit;
    }

    try {
        // Token'ı kontrol et
        $stmt = $pdo->prepare("SELECT email FROM password_resets WHERE token = ? AND expires_at > NOW() LIMIT 1");
        $stmt->execute([$token]);
        $resetRequest = $stmt->fetch();

        if ($resetRequest) {
            $email = $resetRequest['email'];

            // Şifreyi hash'le
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // Kullanıcının şifresini güncelle
            $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
            $updateStmt->execute([$hashedPassword, $email]);

            // Kullanılmış token'ı (ve varsa aynı kişiye ait diğer token'ları) sil
            $deleteStmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
            $deleteStmt->execute([$email]);

            // Başarı mesajı ile şifremi unuttum / giriş ekranına yönlendir
            $_SESSION['forgot_success'] = "Şifreniz başarıyla güncellendi. Yeni şifrenizle sisteme giriş yapabilirsiniz.";
            header("Location: forgot_password.php"); 
            exit;
        } else {
            $_SESSION['reset_error'] = "Güvenlik anahtarı geçersiz veya süresi dolmuş.";
            header("Location: reset_password.php?token=" . urlencode($token));
            exit;
        }
    } catch (PDOException $e) {
        $_SESSION['reset_error'] = "Veritabanı hatası oluştu.";
        header("Location: reset_password.php?token=" . urlencode($token));
        exit;
    }
} else {
    header("Location: login.php");
    exit;
}
