<?php
// api/admin/products.php
require_once '../db.php';

requireAdmin();

$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    try {
        $stmt = $pdo->query("SELECT p.*, c.category_name,
                             (SELECT COUNT(*) FROM product_keys pk WHERE pk.product_id = p.id AND pk.order_item_id IS NULL) as active_keys_count
                             FROM products p 
                             LEFT JOIN categories c ON p.category_id = c.id 
                             ORDER BY p.id DESC");
        $products = $stmt->fetchAll();
        jsonResponse(true, 'ดึงข้อมูลสินค้าสำเร็จ', $products);
    } catch (PDOException $e) {
        jsonResponse(false, 'เกิดข้อผิดพลาดในการดึงข้อมูลสินค้า: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'add') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method Not Allowed', [], 405);
    }

    // CSRF verification
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        jsonResponse(false, 'CSRF token Invalid', [], 403);
    }

    $product_name = sanitize($_POST['product_name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    
    // Parse keys from POST
    $keysStr = $_POST['keys'] ?? '';
    $keysArr = [];
    if (!empty($keysStr)) {
        foreach (explode("\n", $keysStr) as $line) {
            $line = trim($line);
            if ($line !== '') {
                $keysArr[] = $line;
            }
        }
    }
    $stock = count($keysArr);
    
    if (empty($product_name) || $category_id <= 0 || $price < 0) {
        jsonResponse(false, 'กรุณากรอกข้อมูลสินค้าให้ถูกต้องและครบถ้วน');
    }

    // Process image file if present
    $imageName = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['image'];
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExts)) {
            jsonResponse(false, 'รูปแบบรูปภาพไม่ถูกต้อง รองรับ JPG, PNG และ WEBP เท่านั้น');
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            jsonResponse(false, 'ขนาดไฟล์รูปภาพสินค้าต้องไม่เกิน 5MB');
        }

        $imageName = 'product_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        $destDir = '../../assets/uploads/products/';

        if (!is_dir($destDir)) {
            mkdir($destDir, 0777, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $destDir . $imageName)) {
            jsonResponse(false, 'ไม่สามารถจัดเก็บรูปภาพในคลังได้');
        }
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO products (category_id, product_name, description, price, stock, image) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$category_id, $product_name, $description, $price, $stock, $imageName]);
        $productId = $pdo->lastInsertId();

        // Insert stocked keys
        if (count($keysArr) > 0) {
            $stmtKey = $pdo->prepare("INSERT INTO product_keys (product_id, key_data) VALUES (?, ?)");
            foreach ($keysArr as $kStr) {
                $stmtKey->execute([$productId, $kStr]);
            }
        }

        jsonResponse(true, 'เพิ่มสินค้าชิ้นใหม่เรียบร้อยแล้ว!');
    } catch (PDOException $e) {
        jsonResponse(false, 'ไม่สามารถบันทึกข้อมูลสินค้าได้: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'edit') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method Not Allowed', [], 405);
    }

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        jsonResponse(false, 'CSRF token Invalid', [], 403);
    }

    $id = (int)($_POST['id'] ?? 0);
    $product_name = sanitize($_POST['product_name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);

    // Parse keys from POST to add to stock
    $keysStr = $_POST['keys'] ?? '';
    $keysArr = [];
    if (!empty($keysStr)) {
        foreach (explode("\n", $keysStr) as $line) {
            $line = trim($line);
            if ($line !== '') {
                $keysArr[] = $line;
            }
        }
    }

    if ($id <= 0 || empty($product_name) || $category_id <= 0 || $price < 0) {
        jsonResponse(false, 'กรุณากรอกข้อมูลสินค้าให้ถูกต้องและครบถ้วน');
    }

    try {
        // Fetch current image to check if replacing
        $stmtGetImg = $pdo->prepare("SELECT image FROM products WHERE id = ?");
        $stmtGetImg->execute([$id]);
        $currentImage = $stmtGetImg->fetchColumn();

        $imageName = $currentImage;

        // If new file uploaded
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['image'];
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowedExts)) {
                jsonResponse(false, 'ประเภทไฟล์ไม่รองรับ');
            }

            if ($file['size'] > 5 * 1024 * 1024) {
                jsonResponse(false, 'ขนาดรูปภาพเกิน 5MB');
            }

            $imageName = 'product_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $destDir = '../../assets/uploads/products/';

            if (!is_dir($destDir)) {
                mkdir($destDir, 0777, true);
            }

            if (move_uploaded_file($file['tmp_name'], $destDir . $imageName)) {
                // Delete old image if exists
                if (!empty($currentImage) && file_exists($destDir . $currentImage)) {
                    unlink($destDir . $currentImage);
                }
            } else {
                jsonResponse(false, 'ไม่สามารถบันทึกรูปภาพสินค้าใหม่ได้');
            }
        }

        // Insert new stocked keys if any
        if (count($keysArr) > 0) {
            $stmtKey = $pdo->prepare("INSERT INTO product_keys (product_id, key_data) VALUES (?, ?)");
            foreach ($keysArr as $kStr) {
                $stmtKey->execute([$id, $kStr]);
            }
        }

        // Recalculate stock based on active keys
        $stmtRecalc = $pdo->prepare("SELECT COUNT(*) FROM product_keys WHERE product_id = ? AND order_item_id IS NULL");
        $stmtRecalc->execute([$id]);
        $stock = $stmtRecalc->fetchColumn();

        $stmt = $pdo->prepare("UPDATE products SET category_id = ?, product_name = ?, description = ?, price = ?, stock = ?, image = ? WHERE id = ?");
        $stmt->execute([$category_id, $product_name, $description, $price, $stock, $imageName, $id]);
        jsonResponse(true, 'ปรับปรุงข้อมูลสินค้าเรียบร้อยแล้ว');
    } catch (PDOException $e) {
        jsonResponse(false, 'เกิดข้อผิดพลาดในการอัปเดตข้อมูล: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'delete') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method Not Allowed', [], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;
    $data = sanitize($data);

    if (!verifyCsrfToken($data['csrf_token'] ?? '')) {
        jsonResponse(false, 'CSRF token Invalid', [], 403);
    }

    $id = isset($data['id']) ? (int)$data['id'] : 0;
    if ($id <= 0) {
        jsonResponse(false, 'รหัสสินค้าไม่ถูกต้อง');
    }

    try {
        // Delete image first
        $stmtImg = $pdo->prepare("SELECT image FROM products WHERE id = ?");
        $stmtImg->execute([$id]);
        $image = $stmtImg->fetchColumn();

        if (!empty($image)) {
            $imgPath = '../../assets/uploads/products/' . $image;
            if (file_exists($imgPath)) {
                unlink($imgPath);
            }
        }

        // Delete product record
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
        
        jsonResponse(true, 'ลบสินค้าออกจากระบบเรียบร้อย');
    } catch (PDOException $e) {
        jsonResponse(false, 'ไม่สามารถลบสินค้าได้: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'add_category') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method Not Allowed', [], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;
    $data = sanitize($data);

    if (!verifyCsrfToken($data['csrf_token'] ?? '')) {
        jsonResponse(false, 'CSRF token Invalid', [], 403);
    }

    $category_name = $data['category_name'] ?? '';
    if (empty($category_name)) {
        jsonResponse(false, 'กรุณาระบุชื่อหมวดหมู่');
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO categories (category_name) VALUES (?)");
        $stmt->execute([$category_name]);
        jsonResponse(true, 'เพิ่มหมวดหมู่สินค้าใหม่สำเร็จ');
    } catch (PDOException $e) {
        jsonResponse(false, 'ไม่สามารถเพิ่มหมวดหมู่สินค้าได้: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'delete_category') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method Not Allowed', [], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;
    $data = sanitize($data);

    if (!verifyCsrfToken($data['csrf_token'] ?? '')) {
        jsonResponse(false, 'CSRF token Invalid', [], 403);
    }

    $id = isset($data['id']) ? (int)$data['id'] : 0;
    if ($id <= 0) {
        jsonResponse(false, 'รหัสหมวดหมู่ไม่ถูกต้อง');
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        jsonResponse(true, 'ลบหมวดหมู่สินค้าเรียบร้อย');
    } catch (PDOException $e) {
        jsonResponse(false, 'เกิดข้อผิดพลาดในการลบหมวดหมู่: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'get_product_keys') {
    $product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
    if ($product_id <= 0) {
        jsonResponse(false, 'รหัสสินค้าไม่ถูกต้อง');
    }
    try {
        $stmt = $pdo->prepare("SELECT id, key_data, created_at FROM product_keys WHERE product_id = ? AND order_item_id IS NULL ORDER BY id DESC");
        $stmt->execute([$product_id]);
        $keys = $stmt->fetchAll();
        jsonResponse(true, 'ดึงข้อมูลคีย์สินค้าสำเร็จ', $keys);
    } catch (PDOException $e) {
        jsonResponse(false, 'ไม่สามารถดึงข้อมูลคีย์ได้: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'delete_product_key') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method Not Allowed', [], 405);
    }
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;
    $data = sanitize($data);

    if (!verifyCsrfToken($data['csrf_token'] ?? '')) {
        jsonResponse(false, 'CSRF token Invalid', [], 403);
    }

    $key_id = isset($data['key_id']) ? (int)$data['key_id'] : 0;
    if ($key_id <= 0) {
        jsonResponse(false, 'รหัสคีย์ไม่ถูกต้อง');
    }
    try {
        $stmtGetP = $pdo->prepare("SELECT product_id FROM product_keys WHERE id = ?");
        $stmtGetP->execute([$key_id]);
        $productId = $stmtGetP->fetchColumn();

        if ($productId) {
            $stmtDel = $pdo->prepare("DELETE FROM product_keys WHERE id = ?");
            $stmtDel->execute([$key_id]);

            // Sync stock count
            $stmtSync = $pdo->prepare("UPDATE products SET stock = (SELECT COUNT(*) FROM product_keys WHERE product_id = ? AND order_item_id IS NULL) WHERE id = ?");
            $stmtSync->execute([$productId, $productId]);
        }

        jsonResponse(true, 'ลบคีย์สินค้าเรียบร้อยแล้ว');
    } catch (PDOException $e) {
        jsonResponse(false, 'ไม่สามารถลบคีย์ได้: ' . $e->getMessage(), [], 500);
    }
} else {
    jsonResponse(false, 'Action Not Found', [], 404);
}
