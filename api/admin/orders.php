<?php
// api/admin/orders.php
require_once '../db.php';

requireAdmin();

$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    try {
        // Fetch all orders with user details and payment details
        $stmt = $pdo->query("SELECT o.*, u.firstname, u.lastname, u.email, u.phone,
                             p.id as payment_id, p.slip_image, p.amount as payment_amount, p.status as payment_status,
                             p.transaction_ref, p.payer_name, p.verified_at, p.auto_verify_status
                             FROM orders o
                             JOIN users u ON o.user_id = u.id
                             LEFT JOIN payments p ON o.id = p.order_id
                             ORDER BY o.created_at DESC");
        $orders = $stmt->fetchAll();

        // Bind order items to each order
        $stmtItems = $pdo->prepare("SELECT oi.*, p.product_name, p.image 
                                    FROM order_items oi
                                    LEFT JOIN products p ON oi.product_id = p.id
                                    WHERE oi.order_id = ?");

        foreach ($orders as $key => $order) {
            $stmtItems->execute([$order['id']]);
            $orders[$key]['items'] = $stmtItems->fetchAll();
        }

        jsonResponse(true, 'ดึงข้อมูลรายการสั่งซื้อสำเร็จ', $orders);
    } catch (PDOException $e) {
        jsonResponse(false, 'เกิดข้อผิดพลาดในการดึงข้อมูล: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'verify_payment') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method Not Allowed', [], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;
    $data = sanitize($data);

    if (!verifyCsrfToken($data['csrf_token'] ?? '')) {
        jsonResponse(false, 'CSRF token Invalid', [], 403);
    }

    $order_id = isset($data['order_id']) ? (int)$data['order_id'] : 0;
    $decision = $data['decision'] ?? ''; // approve, reject

    if ($order_id <= 0 || !in_array($decision, ['approve', 'reject'])) {
        jsonResponse(false, 'ข้อมูลยืนยันการชำระเงินไม่ถูกต้อง');
    }

    try {
        $pdo->beginTransaction();

        // Check payment record
        $stmtPay = $pdo->prepare("SELECT id FROM payments WHERE order_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmtPay->execute([$order_id]);
        $paymentId = $stmtPay->fetchColumn();

        if (!$paymentId) {
            $pdo->rollBack();
            jsonResponse(false, 'ไม่พบประวัติการแจ้งโอนเงินของคำสั่งซื้อนี้');
        }

        if ($decision === 'approve') {
            // Update payment to approved
            $stmtUpdatePay = $pdo->prepare("UPDATE payments SET status = 'approved' WHERE id = ?");
            $stmtUpdatePay->execute([$paymentId]);

            // Update order status to paid
            $stmtUpdateOrder = $pdo->prepare("UPDATE orders SET status = 'paid' WHERE id = ?");
            $stmtUpdateOrder->execute([$order_id]);

            // Allocate keys and change status to completed
            allocateKeysForOrder($pdo, $order_id);

            $message = 'อนุมัติการชำระเงินสำเร็จแล้ว';
        } else {
            // Update payment to rejected
            $stmtUpdatePay = $pdo->prepare("UPDATE payments SET status = 'rejected' WHERE id = ?");
            $stmtUpdatePay->execute([$paymentId]);

            // Keep order status as pending so user can re-upload
            $stmtUpdateOrder = $pdo->prepare("UPDATE orders SET status = 'pending' WHERE id = ?");
            $stmtUpdateOrder->execute([$order_id]);

            $message = 'ปฏิเสธหลักฐานการชำระเงินแล้ว';
        }

        $pdo->commit();
        jsonResponse(true, $message);

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(false, 'เกิดข้อผิดพลาดในการตรวจสอบ: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'update_status') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method Not Allowed', [], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;
    $data = sanitize($data);

    if (!verifyCsrfToken($data['csrf_token'] ?? '')) {
        jsonResponse(false, 'CSRF token Invalid', [], 403);
    }

    $order_id = isset($data['order_id']) ? (int)$data['order_id'] : 0;
    $status = $data['status'] ?? ''; // pending, paid, shipping, completed, cancelled

    $allowedStatuses = ['pending', 'paid', 'shipping', 'completed', 'cancelled'];
    if ($order_id <= 0 || !in_array($status, $allowedStatuses)) {
        jsonResponse(false, 'สถานะหรือรหัสออเดอร์ไม่ถูกต้อง');
    }

    try {
        $pdo->beginTransaction();

        // Get current status
        $stmtCurr = $pdo->prepare("SELECT status FROM orders WHERE id = ?");
        $stmtCurr->execute([$order_id]);
        $currentStatus = $stmtCurr->fetchColumn();

        if (!$currentStatus) {
            $pdo->rollBack();
            jsonResponse(false, 'ไม่พบคำสั่งซื้อนี้');
        }

        // If status changes to 'cancelled' and current status is NOT 'cancelled'
        if ($status === 'cancelled' && $currentStatus !== 'cancelled') {
            // Check if keys are already allocated
            $stmtKeysCheck = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE order_id = ? AND product_data IS NOT NULL");
            $stmtKeysCheck->execute([$order_id]);
            $hasKeysDelivered = $stmtKeysCheck->fetchColumn() > 0;

            if ($hasKeysDelivered) {
                $pdo->rollBack();
                jsonResponse(false, 'ไม่สามารถยกเลิกคำสั่งซื้อนี้ได้เนื่องจากระบบได้จัดส่งคีย์เรียบร้อยแล้ว');
            }

            // Fetch items
            $stmtItems = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
            $stmtItems->execute([$order_id]);
            $items = $stmtItems->fetchAll();

            $stmtRestore = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
            foreach ($items as $item) {
                if ($item['product_id']) {
                    $stmtRestore->execute([$item['quantity'], $item['product_id']]);
                }
            }
        }
        
        // If status changes FROM 'cancelled' to something else (e.g. admin mistake)
        // Re-deduct stock
        if ($currentStatus === 'cancelled' && $status !== 'cancelled') {
            $stmtItems = $pdo->prepare("SELECT product_id, quantity, price FROM order_items WHERE order_id = ?");
            $stmtItems->execute([$order_id]);
            $items = $stmtItems->fetchAll();

            $stmtDeduct = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            foreach ($items as $item) {
                if ($item['product_id']) {
                    // check stock availability
                    $stmtCheck = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
                    $stmtCheck->execute([$item['product_id']]);
                    $stock = $stmtCheck->fetchColumn();
                    if ($item['quantity'] > $stock) {
                        $pdo->rollBack();
                        jsonResponse(false, 'ไม่สามารถเปลี่ยนสถานะได้เนื่องจากสต็อกสินค้าไม่เพียงพอหากทำการจองใหม่');
                    }
                    $stmtDeduct->execute([$item['quantity'], $item['product_id']]);
                }
            }
        }

        // Update status
        $stmtUpdate = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmtUpdate->execute([$status, $order_id]);

        // Allocate keys and change status to completed
        if (in_array($status, ['paid', 'shipping', 'completed'])) {
            allocateKeysForOrder($pdo, $order_id);
        }

        $pdo->commit();
        jsonResponse(true, 'เปลี่ยนสถานะออเดอร์เรียบร้อยแล้ว');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(false, 'เกิดข้อผิดพลาดในการเปลี่ยนสถานะ: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'save_product_data') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method Not Allowed', [], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;
    
    $item_id = isset($data['item_id']) ? (int)$data['item_id'] : 0;
    $product_data = isset($data['product_data']) ? trim($data['product_data']) : '';

    if (!verifyCsrfToken($data['csrf_token'] ?? '')) {
        jsonResponse(false, 'CSRF token Invalid', [], 403);
    }

    if ($item_id <= 0) {
        jsonResponse(false, 'รหัสรายการสินค้าไม่ถูกต้อง');
    }

    try {
        $stmt = $pdo->prepare("UPDATE order_items SET product_data = ? WHERE id = ?");
        $stmt->execute([$product_data, $item_id]);
        jsonResponse(true, 'บันทึกข้อมูลสินค้าส่งมอบเรียบร้อยแล้ว');
    } catch (PDOException $e) {
        jsonResponse(false, 'ไม่สามารถบันทึกข้อมูลได้: ' . $e->getMessage(), [], 500);
    }
} else {
    jsonResponse(false, 'Action Not Found', [], 404);
}
