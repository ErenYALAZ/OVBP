<?php
require __DIR__ . '/../db.php';
$stmt = $pdo->query("SELECT full_name, email, is_ik, is_gm, is_reception FROM users WHERE is_ik = 1 OR is_gm = 1 OR is_reception = 1");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    echo "{$row['full_name']} ({$row['email']}) | İK: {$row['is_ik']} | GM: {$row['is_gm']} | REC: {$row['is_reception']}\n";
}
