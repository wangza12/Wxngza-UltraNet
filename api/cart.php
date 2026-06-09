<?php
// api/cart.php
require_once 'db.php';

// Cart operations require the user to be logged in
requireLogin();

$action = $_GET['action'] ?? 'get';
$user_id = $_SESSION['user_id'];

if ($action === 'get') {
    try {
        $stmt = $pdo->prepare("SELECT c.id as cart_id, c.product_id, c.quantity, p.product_name, p.price, p.stock, p.image 
                               FROM cart c
                               JOIN products p ON c.product_id = p.id
                               WHERE c.user_id = ?");
        $stmt->execute([$user_id]);
        $items = $stmt->fetchAll();
        jsonResponse(true, 'ดึงตะกร้าสินค้าสำเร็จ', $items);
    } catch (PDOException $e) {
        jsonResponse(false, 'เกิดข้อผิดพลาดในการดึงข้อมูลตะกร้าสินค้า: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'add') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;
    $data = sanitize($data);

    $product_id = isset($data['product_id']) ? (int)$data['product_id'] : 0;
    $quantity = isset($data['quantity']) ? (int)$data['quantity'] : 1;

    if ($product_id <= 0 || $quantity <= 0) {
        jsonResponse(false, 'ข้อมูลสินค้าไม่ถูกต้อง');
    }

    try {
        // Check product and its stock
        $stmtProduct = $pdo->prepare("SELECT id, stock, product_name FROM products WHERE id = ?");
        $stmtProduct->execute([$product_id]);
        $product = $stmtProduct->fetch();

        if (!$product) {
            jsonResponse(false, 'ไม่พบสินค้าชิ้นนี้ในระบบ');
        }

        // Check current quantity in cart
        $stmtCart = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $stmtCart->execute([$user_id, $product_id]);
        $cartItem = $stmtCart->fetch();

        $newQuantity = $quantity;
        if ($cartItem) {
            $newQuantity += $cartItem['quantity'];
        }

        if ($newQuantity > $product['stock']) {
            jsonResponse(false, 'ไม่สามารถเพิ่มสินค้าได้เนื่องจากสต็อกมีไม่เพียงพอ (มีจำกัดที่ ' . $product['stock'] . ' ชิ้น)');
        }

        if ($cartItem) {
            // Update quantity
            $stmtUpdate = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
            $stmtUpdate->execute([$newQuantity, $cartItem['id']]);
        } else {
            // Insert new item
            $stmtInsert = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $stmtInsert->execute([$user_id, $product_id, $quantity]);
        }

        jsonResponse(true, 'เพิ่มสินค้าลงในตะกร้าเรียบร้อย');
    } catch (PDOException $e) {
        jsonResponse(false, 'เกิดข้อผิดพลาดในการเพิ่มสินค้า: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'update') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;
    $data = sanitize($data);

    $product_id = isset($data['product_id']) ? (int)$data['product_id'] : 0;
    $quantity = isset($data['quantity']) ? (int)$data['quantity'] : 0;

    if ($product_id <= 0 || $quantity <= 0) {
        jsonResponse(false, 'ข้อมูลไม่ถูกต้อง');
    }

    try {
        // Verify stock
        $stmtProduct = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
        $stmtProduct->execute([$product_id]);
        $stock = $stmtProduct->fetchColumn();

        if ($quantity > $stock) {
            jsonResponse(false, 'ระบุสินค้าเกินสต็อกที่มีจำหน่าย (คงเหลือ ' . $stock . ' ชิ้น)');
        }

        $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$quantity, $user_id, $product_id]);
        jsonResponse(true, 'ปรับปรุงจำนวนสินค้าเรียบร้อย');
    } catch (PDOException $e) {
        jsonResponse(false, 'ไม่สามารถแก้ไขจำนวนได้: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'remove') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;
    $data = sanitize($data);

    $product_id = isset($data['product_id']) ? (int)$data['product_id'] : 0;

    if ($product_id <= 0) {
        jsonResponse(false, 'รหัสสินค้าไม่ถูกต้อง');
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$user_id, $product_id]);
        jsonResponse(true, 'ลบสินค้าออกจากตะกร้าเรียบร้อย');
    } catch (PDOException $e) {
        jsonResponse(false, 'ไม่สามารถลบสินค้าได้: ' . $e->getMessage(), [], 500);
    }
} else {
    jsonResponse(false, 'Action Not Found', [], 404);
}
