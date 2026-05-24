<?php
require_once 'db.php';
try {
    // Modify ENUM for status
    $pdo->exec("ALTER TABLE travel_requests MODIFY COLUMN status ENUM('manager_bekliyor', 'hr_bekliyor', 'gm_bekliyor', 'evrak_bekliyor', 'reception_bekliyor', 'onaylandi', 'reddedildi') DEFAULT 'manager_bekliyor'");
    echo "ENUM updated.\n";
    
    // Create documents table
    $pdo->exec("CREATE TABLE IF NOT EXISTS request_documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        request_id INT NOT NULL,
        doc_type VARCHAR(100) NOT NULL,
        file_path VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (request_id) REFERENCES travel_requests(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    echo "Table created.\n";
} catch(Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
