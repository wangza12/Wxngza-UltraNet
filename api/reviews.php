<?php
// api/reviews.php
require_once 'db.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method Not Allowed', [], 405);
}

$data = json_decode(file_get_contents('php://input'), true);
if (!$data) $data = $_POST;
$data = sanitize($data);

// CSRF check
if (!verifyCsrfToken($data['csrf_token'] ?? '')) {
    jsonResponse(false, 'CSRF token Invalid', [], 403);
}

$product_id = isset($data['product_id']) ? (int)$data['product_id'] : 0;
$rating = isset($data['rating']) ? (int)$data['rating'] : 0;
$comment = isset($data['comment']) ? $data['comment'] : '';
$user_id = $_SESSION['user_id'];

if ($product_id <= 0 || $rating < 1 || $rating > 5 || empty($comment)) {
    jsonResponse(false, 'ข้อมูลรีวิวไม่ถูกต้องหรือกรอกข้อมูลไม่ครบถ้วน');
}

try {
    // Optional: check if product exists
    $stmtCheck = $pdo->prepare("SELECT id FROM products WHERE id = ?");
    $stmtCheck->execute([$product_id]);
    if (!$stmtCheck->fetch()) {
        jsonResponse(false, 'ไม่พบรหัสสินค้าอ้างอิง');
    }

    // Insert Review
    $stmt = $pdo->prepare("INSERT INTO reviews (user_id, product_id, rating, comment) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $product_id, $rating, $comment]);

    jsonResponse(true, 'ส่งรีวิวสินค้าสำเร็จแล้ว ขอขอบคุณสำหรับคำติชม!');
} catch (PDOException $e) {
    jsonResponse(false, 'ไม่สามารถบันทึกรีวิวได้: ' . $e->getMessage(), [], 500);
}
