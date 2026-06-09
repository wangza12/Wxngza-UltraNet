<?php
// database/migrate.php
require_once __DIR__ . '/../api/db.php';

try {
    echo "=== เริ่มต้นอัปเดตโครงสร้างฐานข้อมูล ===\n";

    // 1. Create product_keys table if not exists
    $sql = "CREATE TABLE IF NOT EXISTS product_keys (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id INT,
        key_data TEXT NOT NULL,
        order_item_id INT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE,
        FOREIGN KEY(order_item_id) REFERENCES order_items(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    $pdo->exec($sql);
    echo "✓ ตาราง product_keys ถูกสร้างหรือมีอยู่แล้ว\n";

    echo "=== อัปเดตโครงสร้างฐานข้อมูลเสร็จสิ้น ===\n";
} catch (Exception $e) {
    echo "✗ เกิดข้อผิดพลาด: " . $e->getMessage() . "\n";
}
