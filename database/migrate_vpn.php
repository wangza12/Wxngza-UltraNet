<?php
// database/migrate_vpn.php
require_once __DIR__ . '/../api/db.php';

try {
    echo "=== เริ่มทำการย้ายฐานข้อมูล (Migration) สู่ร้านค้า VPN ===\n";

    // Disable foreign key checks to truncate tables safely
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    $pdo->exec("TRUNCATE TABLE reviews");
    $pdo->exec("TRUNCATE TABLE product_keys");
    $pdo->exec("TRUNCATE TABLE cart");
    $pdo->exec("TRUNCATE TABLE order_items");
    $pdo->exec("TRUNCATE TABLE payments");
    $pdo->exec("TRUNCATE TABLE orders");
    $pdo->exec("TRUNCATE TABLE products");
    $pdo->exec("TRUNCATE TABLE categories");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "✓ ทำความสะอาดตารางข้อมูลเก่าสำเร็จ\n";

    // 1. Seed Categories
    $stmtCategory = $pdo->prepare("INSERT INTO categories (id, category_name) VALUES (?, ?)");
    $stmtCategory->execute([1, 'แพ็กเกจ VPN']);
    echo "✓ เพิ่มหมวดหมู่ 'แพ็กเกจ VPN' สำเร็จ\n";

    // 2. Seed Products
    $products = [
        [
            'id' => 1,
            'category_id' => 1,
            'product_name' => 'VPN แพ็กเกจ 7 วัน',
            'description' => 'แพ็กเกจเริ่มต้นใช้งาน 7 วันเต็มความเร็วสูง ไม่จำกัดปริมาณข้อมูล เข้าถึงทุกเว็บไซต์และแอปพลิเคชันอย่างปลอดภัย รองรับทุกเครือข่ายมือถือและ WiFi',
            'price' => 20.00,
            'image' => ''
        ],
        [
            'id' => 2,
            'category_id' => 1,
            'product_name' => 'VPN แพ็กเกจ 1 เดือน (30 วัน)',
            'description' => 'แพ็กเกจยอดนิยม คุ้มค่าสปีดเต็มสปีด ใช้งานได้ 30 วัน ความเร็วสูงพิเศษ ปลดล็อกการบล็อกเว็บ ปกป้องความเป็นส่วนตัวสูงสุด ดูแลช่วยเหลือตลอดการใช้งาน',
            'price' => 50.00,
            'image' => ''
        ],
        [
            'id' => 3,
            'category_id' => 1,
            'product_name' => 'VPN แพ็กเกจ 4 เดือน (120 วัน)',
            'description' => 'แพ็กเกจสุดคุ้มค่าที่สุดเฉลี่ยราคาถูกมาก ใช้งานยาวนาน 120 วัน เชื่อมต่อเสถียร Uptime 99.99% ต่ออายุง่ายดาย ใช้งานต่อเนื่องไม่มีสะดุด',
            'price' => 190.00,
            'image' => ''
        ],
        [
            'id' => 4,
            'category_id' => 1,
            'product_name' => 'VPN แพ็กเกจ 1 ปี (365 วัน)',
            'description' => 'แพ็กเกจระยะยาวคุ้มค่าระดับสูงสุด ใช้งานเต็มอิ่ม 365 วัน ความเร็วอินเทอร์เน็ตสูงสุด แบนด์วิดท์ไม่จำกัด เหมาะสำหรับการใช้งานระยะยาวและสตรีมมิ่ง 4K/8K',
            'price' => 500.00,
            'image' => ''
        ]
    ];

    $stmtProduct = $pdo->prepare("INSERT INTO products (id, category_id, product_name, description, price, stock, image) VALUES (?, ?, ?, ?, ?, 0, ?)");
    foreach ($products as $p) {
        $stmtProduct->execute([$p['id'], $p['category_id'], $p['product_name'], $p['description'], $p['price'], $p['image']]);
        echo "✓ เพิ่มสินค้า: " . $p['product_name'] . " สำเร็จ\n";
    }

    // 3. Seed VPN license keys
    $keys = [
        1 => [
            "ULTRANET-7D-E9X4-K8J2-P5Q9",
            "ULTRANET-7D-L1M7-R3Y6-T2D8",
            "ULTRANET-7D-F5G9-H4K8-J3N7",
            "ULTRANET-7D-X5W9-V4D1-J3K6",
            "ULTRANET-7D-A8M3-L4B9-C2T7"
        ],
        2 => [
            "ULTRANET-1M-P9Q4-B2N5-C7M8",
            "ULTRANET-1M-L1R8-S3D7-T9P4",
            "ULTRANET-1M-W2V5-K8M4-P9X1",
            "ULTRANET-1M-K4D2-M8Y6-N3B1",
            "ULTRANET-1M-P9W4-F3R7-J2L9"
        ],
        3 => [
            "ULTRANET-4M-H8J4-K2L9-P3Q7",
            "ULTRANET-4M-G5N9-B4M8-C7L1",
            "ULTRANET-4M-A2D8-S4P9-T3W5",
            "ULTRANET-4M-D8F2-J3K6-P1L9",
            "ULTRANET-4M-V9N4-M2K8-B4C5"
        ],
        4 => [
            "ULTRANET-1Y-Z9X4-V8B2-N1M7",
            "ULTRANET-1Y-P5Q8-K9J4-L3T7",
            "ULTRANET-1Y-G2M5-H7K8-J3D9",
            "ULTRANET-1Y-K9D4-L3M2-T5W7",
            "ULTRANET-1Y-X2R8-S4P9-V3N5"
        ]
    ];

    $stmtKey = $pdo->prepare("INSERT INTO product_keys (product_id, key_data) VALUES (?, ?)");
    foreach ($keys as $productId => $pk) {
        foreach ($pk as $k) {
            $stmtKey->execute([$productId, $k]);
        }
        
        // Sync stock count for each product
        $stmtSync = $pdo->prepare("UPDATE products SET stock = (SELECT COUNT(*) FROM product_keys WHERE product_id = ? AND order_item_id IS NULL) WHERE id = ?");
        $stmtSync->execute([$productId, $productId]);
        echo "✓ เติมสต็อกคีย์เรียบร้อยสำหรับสินค้า ID: $productId\n";
    }

    // 4. Seed Reviews for VPN products
    $reviews = [
        [
            'user_id' => 2,
            'product_id' => 1,
            'rating' => 5,
            'comment' => 'ใช้งานดีมากครับ เร็วแรง ไม่หลุด เล่นเกมลื่น ดูหนัง 4K ได้สบาย'
        ],
        [
            'user_id' => 2,
            'product_id' => 2,
            'rating' => 5,
            'comment' => 'เสถียรที่สุดเท่าที่เคยใช้มา ต่อเนื่องไม่มีสะดุด แนะนำเลยครับสำหรับคนอยากทะลุบล็อกเว็บ'
        ],
        [
            'user_id' => 2,
            'product_id' => 3,
            'rating' => 5,
            'comment' => 'ทีมงานดูแลดีมาก ตอบคำถามไว คุ้มค่าที่สุด เฉลี่ยวันละไม่กี่บาทเองครับ'
        ]
    ];

    $stmtReview = $pdo->prepare("INSERT INTO reviews (user_id, product_id, rating, comment) VALUES (?, ?, ?, ?)");
    foreach ($reviews as $r) {
        $stmtReview->execute([$r['user_id'], $r['product_id'], $r['rating'], $r['comment']]);
    }
    echo "✓ เพิ่มรีวิวตัวอย่างสำเร็จ\n";

    echo "=== การย้ายฐานข้อมูลสู่ร้านค้า VPN เสร็จสมบูรณ์! ===\n";
} catch (Exception $e) {
    echo "✗ เกิดข้อผิดพลาดในการรัน Migration: " . $e->getMessage() . "\n";
}
