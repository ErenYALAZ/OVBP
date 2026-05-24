<?php
require_once __DIR__ . '/db.php';

// KALİTE sorununu düzelt: IT'ye yanlış atanan Kalite departmanı çalışanlarını düzelt
// Sorun: 'IT' kelimesi 'KalITe' içinde de eşleşiyordu

$sql = file_get_contents(__DIR__ . '/eski_uyeler.sql');
preg_match_all('/\((.*?)\)(?:,|\s*;)/is', $sql, $rows);

// Düzeltilmiş departman eşleştirme tablosu
// ÖNEMLİ: 'IT' tek başına kelime olarak eşleştirilmeli
$dept_map = [
    // Tam eşleşme öncelikli - önce uzun/özel olanlar
    'IT - Bilişim Teknolojileri' => ['id' => 1, 'sonay' => 'IT'],
    'Bilgi İşlem'                => ['id' => 1, 'sonay' => 'IT'],
    'Program Departmanı'         => ['id' => 1, 'sonay' => 'IT'],
    'OT-Operasyonel Teknoloji'   => ['id' => 2, 'sonay' => 'OT'],
    'Kalite Departmanı'          => ['id' => 3, 'sonay' => 'KALİTE'],
    'Üretim Departmanı'          => ['id' => 4, 'sonay' => 'ÜRETİM'],
    'Mühendislik Departmanı'     => ['id' => 4, 'sonay' => 'ÜRETİM'],
    'Lojistik Departmanı'        => ['id' => 5, 'sonay' => 'LOJİSTİK'],
    'Bakım Departmanı'           => ['id' => 6, 'sonay' => 'BAKIM'],
    'ISG / Çevre Departmanı'     => ['id' => 7, 'sonay' => 'İSG'],
    'HSE Departmanı'             => ['id' => 7, 'sonay' => 'İSG'],
    'İSG'                        => ['id' => 7, 'sonay' => 'İSG'],
    'Satınalma Departman'        => ['id' => 8, 'sonay' => 'İDARİ İŞLER'],
    'Satış Departmanı'           => ['id' => 8, 'sonay' => 'İDARİ İŞLER'],
    'Finans Departmanı'          => ['id' => 8, 'sonay' => 'İDARİ İŞLER'],
    'İDARİ İŞLER'                => ['id' => 8, 'sonay' => 'İDARİ İŞLER'],
    'İnsan Kaynakları'           => ['id' => 9, 'sonay' => 'İK'],
    'Müdürlük'                   => ['id' => 10, 'sonay' => 'ADMİN'],
    'ADMİN'                      => ['id' => 10, 'sonay' => 'ADMİN'],
    // Son sırada: Üretim ve IT (kısa, yanlış eşleşmeye açık)
    'Üretim'                     => ['id' => 4, 'sonay' => 'ÜRETİM'],
    // IT departmanı: SADECE tam eşleşme (başında/sonunda boşluk veya satır sonu)
];

$fixed = 0;
$errors = 0;

foreach ($rows[1] as $row) {
    $cols = str_getcsv($row, ',', "'");
    $cols = array_map(function($c){ return trim($c, " '"); }, $cols);
    if (count($cols) < 19) continue;
    $email = trim($cols[8]);
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) continue;

    $dept_raw = trim($cols[5]);

    // Departman eşleştir - artık IT için dikkatli yaklaşım
    $matched_id = 8; // varsayılan İDARİ İŞLER
    
    // Önce tam eşleşme dene
    if (isset($dept_map[$dept_raw])) {
        $matched_id = $dept_map[$dept_raw]['id'];
    } else {
        // Kısmi eşleşme - ama IT için özel kontrol yap
        foreach ($dept_map as $key => $val) {
            if ($key === 'IT' || $key === 'Üretim') {
                // Kısa kelimeler için tam kelime eşleşmesi gerekli
                if (preg_match('/\b' . preg_quote($key, '/') . '\b/iu', $dept_raw)) {
                    $matched_id = $val['id'];
                    break;
                }
            } else {
                if (stripos($dept_raw, $key) !== false) {
                    $matched_id = $val['id'];
                    break;
                }
            }
        }
    }

    try {
        $stmt = $pdo->prepare("UPDATE users SET department_id = ? WHERE email = ?");
        $stmt->execute([$matched_id, $email]);
        if ($stmt->rowCount() > 0) $fixed++;
    } catch (Exception $e) {
        echo "HATA [{$email}]: " . $e->getMessage() . "\n";
        $errors++;
    }
}

echo "<h1>Departman Düzeltmesi Tamamlandı</h1>\n";
echo "Güncellenen kullanıcı: <strong>$fixed</strong><br>\n";
echo "Hata: <strong>$errors</strong>\n";
echo "<p>Kalite Departmanı artık IT yerine KALİTE (ID:3) olarak doğru kaydedildi.</p>";
