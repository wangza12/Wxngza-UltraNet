<?php
// database/seed_keys.php
require_once __DIR__ . '/../api/db.php';

try {
    echo "=== เริ่มเติมคีย์จำลองสำหรับการทดสอบ ===\n";

    // Clear existing keys first
    $pdo->exec("TRUNCATE TABLE product_keys");
    echo "✓ ล้างตาราง product_keys เรียบร้อย\n";

    $keys = [
        1 => [ // 7 วัน
            "ULTRANET-7D-E9X4-K8J2-P5Q9",
            "ULTRANET-7D-L1M7-R3Y6-T2D8",
            "ULTRANET-7D-F5G9-H4K8-J3N7",
            "ULTRANET-7D-X5W9-V4D1-J3K6",
            "ULTRANET-7D-A8M3-L4B9-C2T7"
        ],
        2 => [ // 1 เดือน
            "ULTRANET-1M-P9Q4-B2N5-C7M8",
            "ULTRANET-1M-L1R8-S3D7-T9P4",
            "ULTRANET-1M-W2V5-K8M4-P9X1",
            "ULTRANET-1M-K4D2-M8Y6-N3B1",
            "ULTRANET-1M-P9W4-F3R7-J2L9"
        ],
        3 => [ // 4 เดือน
            "ULTRANET-4M-H8J4-K2L9-P3Q7",
            "ULTRANET-4M-G5N9-B4M8-C7L1",
            "ULTRANET-4M-A2D8-S4P9-T3W5",
            "ULTRANET-4M-D8F2-J3K6-P1L9",
            "ULTRANET-4M-V9N4-M2K8-B4C5"
        ],
        4 => [ // 1 ปี
            "ULTRANET-1Y-Z9X4-V8B2-N1M7",
            "ULTRANET-1Y-P5Q8-K9J4-L3T7",
            "ULTRANET-1Y-G2M5-H7K8-J3D9",
            "ULTRANET-1Y-K9D4-L3M2-T5W7",
            "ULTRANET-1Y-X2R8-S4P9-V3N5"
        ]
    ];

    $stmtInsert = $pdo->prepare("INSERT INTO product_keys (product_id, key_data) VALUES (?, ?)");

    foreach ($keys as $productId => $productKeys) {
        echo "- กำลังใส่คีย์สำหรับสินค้า ID: $productId...\n";
        foreach ($productKeys as $k) {
            $stmtInsert->execute([$productId, $k]);
        }
        
        // Sync stock count
        $stmtSync = $pdo->prepare("UPDATE products SET stock = (SELECT COUNT(*) FROM product_keys WHERE product_id = ? AND order_item_id IS NULL) WHERE id = ?");
        $stmtSync->execute([$productId, $productId]);
    }

    echo "✓ เติมคีย์และปรับปรุงสต็อกเสร็จเรียบร้อยแล้ว!\n";
} catch (Exception $e) {
    echo "✗ เกิดข้อผิดพลาด: " . $e->getMessage() . "\n";
}
