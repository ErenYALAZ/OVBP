<?php
$host = '127.0.0.1';
$user = 'root';
$pass = 'eren4161';
$db   = 'sonay_db';

try {
    // Önce veritabanını oluşturmayı deneriz (bağlantı db olmadan)
    $pdo_setup = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
    $pdo_setup->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo_setup->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
} catch(PDOException $e) {
    die("<h2 style='color:red;font-family:sans-serif;'>MySQL Bağlantı Hatası: " . $e->getMessage() . "</h2>");
}

// Şimdi asıl db'ye bağlanarak tabloları kuralım
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Mevcut tabloları sıfırla
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec("DROP TABLE IF EXISTS `approvals`, `travel_requests`, `users`, `departments`;");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    // 1. Departmanlar
    $pdo->exec("
        CREATE TABLE `departments` (
          `id` INT NOT NULL AUTO_INCREMENT,
          `department_name` VARCHAR(100) NOT NULL,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        INSERT INTO `departments` (`id`, `department_name`) VALUES
        (1, 'IT'),(2, 'OT'),(3, 'KALİTE'),(4, 'ÜRETİM'),(5, 'LOJİSTİK'),
        (6, 'BAKIM'),(7, 'İSG'),(8, 'İDARİ İŞLER'),(9, 'İK'),(10, 'ADMİN');
    ");

    // 2. Kullanıcılar
    $pdo->exec("
        CREATE TABLE `users` (
          `id` INT NOT NULL AUTO_INCREMENT,
          `full_name` VARCHAR(150) NOT NULL,
          `email` VARCHAR(150) NOT NULL,
          `password` VARCHAR(255) NOT NULL,
          `department_id` INT NOT NULL,
          `is_manager` TINYINT(1) DEFAULT 0,
          `is_hr` TINYINT(1) DEFAULT 0,
          `is_gm` TINYINT(1) DEFAULT 0,
          `is_reception` TINYINT(1) DEFAULT 0,
          PRIMARY KEY (`id`),
          UNIQUE KEY `email` (`email`),
          FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Admin şifresi 123456
    $pdo->exec("
        INSERT INTO `users` (`full_name`, `email`, `password`, `department_id`, `is_manager`, `is_hr`, `is_gm`, `is_reception`) VALUES
        ('Sistem Yöneticisi', 'admin@firma.com', '$2y$10\$uA2R1Tq3j1W.H8rVZQeYxO24f.H5vJ2bB5gO.9X5gO9rUvS0I6/Iq', 10, 1, 1, 1, 1);
    ");

    // 3. Talepler
    $pdo->exec("
        CREATE TABLE `travel_requests` (
          `id` INT NOT NULL AUTO_INCREMENT,
          `user_id` INT NOT NULL,
          `destination` VARCHAR(255) NOT NULL,
          `start_date` DATE NOT NULL,
          `end_date` DATE NOT NULL,
          `purpose` TEXT NOT NULL,
          `status` ENUM('manager_bekliyor', 'hr_bekliyor', 'gm_bekliyor', 'reception_bekliyor', 'onaylandi', 'reddedildi') DEFAULT 'manager_bekliyor',
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 4. Onay Cizelgesi
    $pdo->exec("
        CREATE TABLE `approvals` (
          `id` INT NOT NULL AUTO_INCREMENT,
          `request_id` INT NOT NULL,
          `approver_id` INT NOT NULL,
          `stage` ENUM('manager', 'hr', 'gm', 'reception') NOT NULL,
          `status` ENUM('onaylandi', 'reddedildi') NOT NULL,
          `comment` TEXT DEFAULT NULL,
          `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          FOREIGN KEY (`request_id`) REFERENCES `travel_requests`(`id`) ON DELETE CASCADE,
          FOREIGN KEY (`approver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    echo "<div style='font-family:sans-serif; text-align:center; margin-top:50px;'>";
    echo "<h2 style='color:green;'>Tebrikler! Veritabanı (Tablolar ve Örnek Admin) Başarıyla Kuruldu!</h2>";
    echo "<p>Artık her şey hazır. Lütfen giriş sayfasına yönelin.</p>";
    echo "<a href='login.php' style='display:inline-block; padding:10px 20px; background:#4f46e5; color:white; text-decoration:none; border-radius:8px;'>Giriş Ekranına Git</a>";
    echo "</div>";

} catch (PDOException $e) {
    echo "<div style='font-family:sans-serif; text-align:center; margin-top:20px;'>";
    echo "<h2 style='color:red;'>Tablo Oluşturma Hatası:</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>
