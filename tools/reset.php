<?php
require_once __DIR__ . '/../db.php';

// Güvenli şifreleme ile 123456 şifresini yeniden oluştur
$newPasswordHash = password_hash('123456', PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("UPDATE users SET password = :hash WHERE email = 'admin@firma.com'");
    $stmt->execute(['hash' => $newPasswordHash]);
    
    echo "<div style='font-family:sans-serif; text-align:center; margin-top:50px;'>";
    echo "<h2 style='color:green;'>Şifreniz başarıyla güncellendi!</h2>";
    echo "<p>Artık kesinlikle girebileceksiniz. Lütfen aşağıdaki butona tıklayın.</p>";
    echo "<a href='../login.php' style='display:inline-block; padding:10px 20px; background:#4f46e5; color:white; text-decoration:none; border-radius:8px;'>Giriş Yap Ekranı</a>";
    echo "</div>";
} catch (PDOException $e) {
    echo "Hata: " . $e->getMessage();
}
?>
