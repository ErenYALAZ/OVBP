<?php
require_once __DIR__ . '/db.php';

// Kullanıcıdan sql dosyasının yolunu alalım veya varsayılan olarak eski_uyeler.sql kullanalım
$sql_file = __DIR__ . '/eski_uyeler.sql';

if (!file_exists($sql_file)) {
    die("Hata: $sql_file dosyası bulunamadı. Lütfen SQL dosyanızı bu isimle SONAY klasörüne ekleyin.\n");
}

$sql = file_get_contents($sql_file);

// Regex to match the VALUES part of INSERT INTO `uye`
// Çok büyük dosyalar için preg_match_all memory limit'e takılabilir, ancak 1-2 MB için sorun olmaz.
preg_match_all("/INSERT INTO `uye`[^\)]+\) VALUES\s*(.*?);/is", $sql, $matches);

if (empty($matches[1])) {
    die("Kayıtlar bulunamadı veya tablo adı 'uye' değil.\n");
}

$raw_values = implode(',', $matches[1]);
// Parse rows
preg_match_all("/\((.*?)\)(?:,|$)/is", $raw_values, $rows);

$default_password = password_hash('123456', PASSWORD_DEFAULT);

$added = 0;
$skipped = 0;

$dept_map = [
    'IT' => 1,
    'Bilgi İşlem' => 1,
    'IT - Bilişim Teknolojileri' => 1,
    'Program Departmanı' => 1,
    'OT-Operasyonel Teknoloji' => 2,
    'Kalite Departmanı' => 3,
    'Üretim Departmanı' => 4,
    'Üretim' => 4,
    'Lojistik Departmanı' => 5,
    'Bakım Departmanı' => 6,
    'İSG' => 7,
    'HSE Departmanı' => 7,
    'ISG / Çevre Departmanı' => 7,
    'İDARİ İŞLER' => 8,
    'Satınalma Departman' => 8,
    'Satış Departmanı' => 8,
    'Finans Departmanı' => 8,
    'İnsan Kaynakları' => 9,
    'Müdürlük' => 10,
    'ADMİN' => 10,
    'Mühendislik Departmanı' => 4 // Üretime veya idari işlere atanabilir, varsayılan 4
];

foreach ($rows[1] as $row) {
    // Virgüllere göre ayır, ancak tırnak içindeki virgülleri yoksay
    $cols = str_getcsv($row, ",", "'");
    
    // Tırnakları temizle
    $cols = array_map(function($c) { return trim($c, " '"); }, $cols);
    
    if (count($cols) < 19) continue; // Sütun sayısı yetersizse atla
    
    $departman = trim($cols[5]);
    $email = trim($cols[8]);
    $fullname = trim($cols[18]);
    $yetki = (int)($cols[45] ?? 0); // yetki sütunu (varsayılan 0)
    $manager = ($yetki > 0) ? 1 : 0; // Yetkisi olanları yönetici yapabiliriz
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        continue;
    }
    
    $dept_id = 8; // Eşleşmeyenler İdari İşler (8) olsun
    foreach ($dept_map as $key => $val) {
        if (stripos($departman, $key) !== false) {
            $dept_id = $val;
            break;
        }
    }
    
    try {
        // Zaten var mı kontrol et
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $chk->execute([$email]);
        if (!$chk->fetch()) {
            $ins = $pdo->prepare("INSERT INTO users (full_name, email, password, department_id, is_manager) VALUES (?, ?, ?, ?, ?)");
            $ins->execute([$fullname, $email, $default_password, $dept_id, $manager]);
            $added++;
        } else {
            $skipped++;
        }
    } catch (Exception $e) {
        echo "Hata: {$email} - " . $e->getMessage() . "\n";
    }
}

echo "<h1>İşlem Tamamlandı</h1>\n";
echo "Yeni Eklenen Kullanıcı Sayısı: <strong>$added</strong><br>\n";
echo "Atlanan (Zaten Var Olan): <strong>$skipped</strong><br>\n";
echo "Tüm kullanıcıların şifresi <strong>123456</strong> olarak ayarlandı.";
