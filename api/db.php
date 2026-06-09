<?php
// api/db.php
// Set secure headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");
header("Content-Type: application/json; charset=UTF-8");

// Session Settings
if (session_status() === PHP_SESSION_NONE) {
    // Enable secure cookies if HTTPS is used
    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
    session_start([
        'cookie_lifetime' => 86400, // 1 day
        'cookie_secure' => $secure,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax'
    ]);
}

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'ecommerce');
define('DB_USER', 'root');
define('DB_PASS', ''); // XAMPP default is empty

// Cloudflare Turnstile CAPTCHA Config (Replace with your real keys for production)
define('TURNSTILE_ENABLED', false); // Set to true to enable CAPTCHA, false to disable
define('TURNSTILE_SITE_KEY', '1x00000000000000000000AA'); 
define('TURNSTILE_SECRET_KEY', '1x00000000000000000000000000000000AA');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false, // Prevents certain SQL injections and ensures strict typing
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'การเชื่อมต่อฐานข้อมูลล้มเหลว: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 1. Send Standardized JSON Response
function jsonResponse($success, $message, $data = [], $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode([
        'status' => $success ? 'success' : 'error',
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 2. Input Sanitization (XSS Protection)
function sanitize($data) {
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = sanitize($value);
        }
    } else {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    }
    return $data;
}

// 3. CSRF Token Generation
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// 4. CSRF Token Verification
function verifyCsrfToken($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// 5. Auth State Checkers
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        jsonResponse(false, 'กรุณาเข้าสู่ระบบก่อนดำเนินการ', [], 401);
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        jsonResponse(false, 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้', [], 403);
    }
}

// Remember Me Cookie Check
if (!isLoggedIn() && isset($_COOKIE['remember_token'])) {
    $token = $_COOKIE['remember_token'];
    // Format: email:hash
    $parts = explode(':', $token);
    if (count($parts) === 2) {
        $email = urldecode($parts[0]);
        $hash = $parts[1];
        
        $stmt = $pdo->prepare("SELECT id, firstname, lastname, email, role, password FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && hash_equals(hash('sha256', $user['password']), $hash)) {
            // Log user in
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['firstname'] = $user['firstname'];
            $_SESSION['lastname'] = $user['lastname'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            generateCsrfToken();
        }
    }
}

// 6. Allocate Pre-stocked Keys for Paid Order
function allocateKeysForOrder($pdo, $orderId) {
    try {
        // Fetch order items
        $stmtItems = $pdo->prepare("SELECT id, product_id, quantity FROM order_items WHERE order_id = ?");
        $stmtItems->execute([$orderId]);
        $items = $stmtItems->fetchAll();

        $allKeysAllocated = true;

        foreach ($items as $item) {
            // Check if product_data is already assigned (to avoid double allocation)
            $stmtCheck = $pdo->prepare("SELECT product_data FROM order_items WHERE id = ?");
            $stmtCheck->execute([$item['id']]);
            $existingData = $stmtCheck->fetchColumn();
            if ($existingData) {
                continue; // Already has keys allocated
            }

            // Fetch available keys for this product
            $stmtKeys = $pdo->prepare("SELECT id, key_data FROM product_keys WHERE product_id = ? AND order_item_id IS NULL LIMIT ?");
            $stmtKeys->execute([$item['product_id'], (int)$item['quantity']]);
            $keys = $stmtKeys->fetchAll();

            if (count($keys) > 0) {
                $keyTexts = [];
                $keyIds = [];
                foreach ($keys as $k) {
                    $keyTexts[] = $k['key_data'];
                    $keyIds[] = $k['id'];
                }
                
                // Join keys with a newline separator
                $assignedData = implode("\n", $keyTexts);

                // Update order item with keys data
                $stmtUpdate = $pdo->prepare("UPDATE order_items SET product_data = ? WHERE id = ?");
                $stmtUpdate->execute([$assignedData, $item['id']]);

                // Mark keys as sold by linking to this order_item
                $placeholders = implode(',', array_fill(0, count($keyIds), '?'));
                $stmtMark = $pdo->prepare("UPDATE product_keys SET order_item_id = ? WHERE id IN ($placeholders)");
                $stmtMark->execute(array_merge([$item['id']], $keyIds));
            } else {
                $allKeysAllocated = false;
            }

            // Recalculate and sync product stock count
            $stmtSyncStock = $pdo->prepare("UPDATE products SET stock = (SELECT COUNT(*) FROM product_keys WHERE product_id = ? AND order_item_id IS NULL) WHERE id = ?");
            $stmtSyncStock->execute([$item['product_id'], $item['product_id']]);
        }

        // If keys were successfully allocated, update order status to completed directly
        if ($allKeysAllocated) {
            $stmtOrderCompleted = $pdo->prepare("UPDATE orders SET status = 'completed' WHERE id = ?");
            $stmtOrderCompleted->execute([$orderId]);
        }
    } catch (PDOException $e) {
        // Log error silently
    }
}

