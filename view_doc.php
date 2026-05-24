<?php
require_once 'db.php';
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit("Erişim Reddedildi. Lütfen giriş yapın.");
}

$file = $_GET['file'] ?? '';

if (empty($file)) {
    http_response_code(400);
    exit("Geçersiz istek.");
}

// Dizin atlamayı önlemek için basit güvenlik kontrolü
if (strpos($file, '..') !== false || strpos($file, '\\') !== false) {
    http_response_code(400);
    exit("Geçersiz dosya yolu.");
}

$stmtUser = $pdo->prepare("SELECT department_id, is_manager, is_ik, is_gm, is_reception FROM users WHERE id = ?");
$stmtUser->execute([$_SESSION['user_id']]);
$roles = $stmtUser->fetch();

$is_admin = ($roles['department_id'] == 10);
$can_view = false;

// Yönetici yetkisine sahipse görüntüleyebilir
if ($roles['is_manager'] || $roles['is_ik'] || $roles['is_gm'] || $roles['is_reception'] || $is_admin) {
    $can_view = true;
} else {
    // Belgenin sahibi mi kontrol et
    $stmtDoc = $pdo->prepare("SELECT r.user_id FROM request_documents rd JOIN travel_requests r ON rd.request_id = r.id WHERE rd.file_path = ?");
    $stmtDoc->execute([$file]);
    $docOwner = $stmtDoc->fetchColumn();
    if ($docOwner && $docOwner == $_SESSION['user_id']) {
        $can_view = true;
    }
}

if (!$can_view) {
    http_response_code(403);
    exit("Bu dosyayı görüntüleme yetkiniz yok.");
}

// EK GÜVENLİK: Maaş bordrosu ve Hesap hareketi sadece Admin ve Sahibi tarafından görülebilir.
if (strpos($file, 'maas_bordrosu') !== false || strpos($file, 'hesap_hareketi') !== false) {
    if (!$is_admin) {
        // Belgenin sahibi mi tekrar kontrol et (zaten $can_view içinde yapıldı ama netleştirelim)
        $stmtDocCheck = $pdo->prepare("SELECT r.user_id FROM request_documents rd JOIN travel_requests r ON rd.request_id = r.id WHERE rd.file_path = ?");
        $stmtDocCheck->execute([$file]);
        $docOwnerId = $stmtDocCheck->fetchColumn();
        if ($docOwnerId != $_SESSION['user_id']) {
            http_response_code(403);
            exit("Hassas belge: Sadece yönetici veya belge sahibi görüntüleyebilir.");
        }
    }
}

$real_path = __DIR__ . '/' . $file;
if (!file_exists($real_path)) {
    http_response_code(404);
    exit("Dosya bulunamadı.");
}

$ext = strtolower(pathinfo($real_path, PATHINFO_EXTENSION));
$content_types = [
    'pdf' => 'application/pdf',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png'
];
$mime = $content_types[$ext] ?? 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . basename($real_path) . '"');
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');
readfile($real_path);
exit;
