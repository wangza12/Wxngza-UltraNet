<?php
// api/order.php
require_once 'db.php';

requireLogin();

$action = $_GET['action'] ?? 'history';
$user_id = $_SESSION['user_id'];

if ($action === 'checkout') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method Not Allowed', [], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;
    $data = sanitize($data);

    // CSRF Check
    if (!verifyCsrfToken($data['csrf_token'] ?? '')) {
        jsonResponse(false, 'CSRF token Invalid', [], 403);
    }

    try {
        // Fetch cart items
        $stmtCart = $pdo->prepare("SELECT c.product_id, c.quantity, p.price, p.stock, p.product_name 
                                   FROM cart c 
                                   JOIN products p ON c.product_id = p.id 
                                   WHERE c.user_id = ?");
        $stmtCart->execute([$user_id]);
        $cartItems = $stmtCart->fetchAll();

        if (count($cartItems) === 0) {
            jsonResponse(false, 'ไม่มีสินค้าในตะกร้าเพื่อชำระเงิน');
        }

        // Start PDO Transaction
        $pdo->beginTransaction();

        $totalPrice = 0;
        
        // 1. Verify stock and calculate total
        foreach ($cartItems as $item) {
            if ($item['quantity'] > $item['stock']) {
                $pdo->rollBack();
                jsonResponse(false, 'สินค้า "' . $item['product_name'] . '" มีสต็อกไม่เพียงพอ (คงเหลือ ' . $item['stock'] . ' ชิ้น) กรุณาแก้ไขตะกร้าสินค้าของคุณ');
            }
            $totalPrice += $item['price'] * $item['quantity'];
        }

        // 2. Create Order
        $stmtOrder = $pdo->prepare("INSERT INTO orders (user_id, total_price, status) VALUES (?, ?, 'pending')");
        $stmtOrder->execute([$user_id, $totalPrice]);
        $orderId = $pdo->lastInsertId();

        // 3. Move items to order_items and decrement stock
        $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $stmtStock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

        foreach ($cartItems as $item) {
            // Add order item
            $stmtItem->execute([$orderId, $item['product_id'], $item['quantity'], $item['price']]);
            // Subtract stock
            $stmtStock->execute([$item['quantity'], $item['product_id']]);
        }

        // 4. Clear Cart
        $stmtClear = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmtClear->execute([$user_id]);

        // Commit Transaction
        $pdo->commit();

        jsonResponse(true, 'สร้างใบสั่งซื้อสินค้าเรียบร้อยแล้ว', [
            'order_id' => $orderId,
            'total_price' => $totalPrice
        ]);

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(false, 'เกิดข้อผิดพลาดในการสั่งซื้อ: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'history') {
    try {
        // Fetch all orders for the current user
        $stmt = $pdo->prepare("SELECT o.*, 
                               (SELECT slip_image FROM payments p WHERE p.order_id = o.id ORDER BY p.created_at DESC LIMIT 1) as slip_image,
                               (SELECT status FROM payments p WHERE p.order_id = o.id ORDER BY p.created_at DESC LIMIT 1) as payment_status,
                               (SELECT auto_verify_status FROM payments p WHERE p.order_id = o.id ORDER BY p.created_at DESC LIMIT 1) as auto_verify_status
                               FROM orders o
                               WHERE o.user_id = ?
                               ORDER BY o.created_at DESC");
        $stmt->execute([$user_id]);
        $orders = $stmt->fetchAll();

        // Bind items to each order
        $stmtItems = $pdo->prepare("SELECT oi.*, p.product_name, p.image 
                                    FROM order_items oi
                                    LEFT JOIN products p ON oi.product_id = p.id
                                    WHERE oi.order_id = ?");

        foreach ($orders as $key => $order) {
            $stmtItems->execute([$order['id']]);
            $items = $stmtItems->fetchAll();
            
            // Security: Redact product_data if order is not paid
            $isPaid = in_array($order['status'], ['paid', 'shipping', 'completed']);
            foreach ($items as $k => $item) {
                if (!$isPaid) {
                    $items[$k]['product_data'] = null;
                }
            }
            $orders[$key]['items'] = $items;
        }

        jsonResponse(true, 'ดึงข้อมูลประวัติใบสั่งซื้อสำเร็จ', $orders);
    } catch (PDOException $e) {
        jsonResponse(false, 'เกิดข้อผิดพลาดในการดึงข้อมูล: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'upload_slip') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method Not Allowed', [], 405);
    }

    $order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
    
    // CSRF verification
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        jsonResponse(false, 'CSRF token Invalid', [], 403);
    }

    if ($order_id <= 0) {
        jsonResponse(false, 'รหัสคำสั่งซื้อไม่ถูกต้อง');
    }

    // Check if order exists and belongs to the user
    try {
        $stmtOrder = $pdo->prepare("SELECT id, total_price FROM orders WHERE id = ? AND user_id = ?");
        $stmtOrder->execute([$order_id, $user_id]);
        $order = $stmtOrder->fetch();

        if (!$order) {
            jsonResponse(false, 'ไม่พบรหัสคำสั่งซื้อที่อ้างอิง');
        }

        // File upload check
        if (!isset($_FILES['slip_image']) || $_FILES['slip_image']['error'] !== UPLOAD_ERR_OK) {
            jsonResponse(false, 'ไม่พบไฟล์หลักฐานสลิปการโอนเงิน หรือมีข้อผิดพลาดขณะส่งไฟล์');
        }

        $file = $_FILES['slip_image'];
        $fileSize = $file['size'];
        $tempPath = $file['tmp_name'];
        $fileName = basename($file['name']);
        
        // Size Limit 5MB
        if ($fileSize > 5 * 1024 * 1024) {
            jsonResponse(false, 'ขนาดสลิปโอนเงินต้องไม่เกิน 5MB');
        }

        // Extension & Mime Type Validation
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!in_array($fileExt, $allowedExts)) {
            jsonResponse(false, 'ประเภทไฟล์ไม่รองรับ รองรับเฉพาะ JPG, PNG, และ WEBP');
        }

        // Optional check for image mime-type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $tempPath);
        finfo_close($finfo);

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mimeType, $allowedMimes)) {
            jsonResponse(false, 'รูปแบบไฟล์มีเดียไม่ถูกต้อง');
        }

        // Generate clean unique filename
        $newFileName = 'slip_' . $order_id . '_' . time() . '.' . $fileExt;
        $uploadDir = '../assets/uploads/payments/';
        
        // Ensure folder exists
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $destPath = $uploadDir . $newFileName;

        if (move_uploaded_file($tempPath, $destPath)) {
            // Include Slip Validator
            require_once 'slip_validator.php';
            $validator = new SlipValidator($pdo);
            $validation = $validator->validate($destPath, (float)$order['total_price']);

            if ($validation['success']) {
                $vData = $validation['data'];
                // Write Payment Entry (auto-approved)
                $stmtPayment = $pdo->prepare("INSERT INTO payments (order_id, slip_image, transaction_ref, payer_name, amount, verified_at, status, auto_verify_status) VALUES (?, ?, ?, ?, ?, NOW(), 'approved', 'verified')");
                $stmtPayment->execute([
                    $order_id, 
                    $newFileName, 
                    $vData['trans_ref'], 
                    $vData['payer_name'], 
                    $vData['amount']
                ]);
                
                // Auto approve order
                $stmtOrderUpdate = $pdo->prepare("UPDATE orders SET status = 'paid' WHERE id = ?");
                $stmtOrderUpdate->execute([$order_id]);

                // Allocate keys and change status to completed
                allocateKeysForOrder($pdo, $order_id);

                jsonResponse(true, 'ชำระเงินสำเร็จและสลิปได้รับการอนุมัติอัตโนมัติเรียบร้อยแล้ว!');
            } else {
                // Verification Failed
                $vData = $validation['data'] ?? null;
                $transRef = $vData['trans_ref'] ?? null;
                $payerName = $vData['payer_name'] ?? null;
                $amount = $vData['amount'] ?? 0.00;

                // Write Payment Entry (failed, waiting manual verification)
                $stmtPayment = $pdo->prepare("INSERT INTO payments (order_id, slip_image, transaction_ref, payer_name, amount, status, auto_verify_status) VALUES (?, ?, ?, ?, ?, 'waiting', 'failed')");
                $stmtPayment->execute([
                    $order_id, 
                    $newFileName, 
                    $transRef, 
                    $payerName, 
                    $amount
                ]);

                // Order remains pending, waiting for manual check
                jsonResponse(true, 'อัปโหลดสลิปสำเร็จเรียบร้อย แต่การตรวจสอบแบบอัตโนมัติไม่ผ่าน (' . $validation['message'] . ') ทางทีมงานจะทำการตรวจสอบหลักฐานด้วยตนเองโดยเร็วที่สุด');
            }
        } else {
            jsonResponse(false, 'ไม่สามารถจัดเก็บรูปภาพสลิปในเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้ง');
        }

    } catch (PDOException $e) {
        jsonResponse(false, 'เกิดข้อผิดพลาดในการบันทึกข้อมูลหลักฐาน: ' . $e->getMessage(), [], 500);
    }
} else {
    jsonResponse(false, 'Action Not Found', [], 404);
}
