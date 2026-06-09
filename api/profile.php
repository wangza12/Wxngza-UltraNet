<?php
// api/profile.php
require_once 'db.php';

// Action: Check active session details without requiring login
if (isset($_GET['check']) && $_GET['check'] === 'session') {
    if (isLoggedIn()) {
        jsonResponse(true, 'Session active', [
            'user' => [
                'id' => $_SESSION['user_id'],
                'firstname' => $_SESSION['firstname'],
                'lastname' => $_SESSION['lastname'],
                'email' => $_SESSION['email'],
                'role' => $_SESSION['role']
            ],
            'csrf_token' => generateCsrfToken(),
            'turnstile_enabled' => TURNSTILE_ENABLED,
            'turnstile_site_key' => TURNSTILE_SITE_KEY
        ]);
    } else {
        jsonResponse(false, 'No active session', [
            'user' => null,
            'csrf_token' => generateCsrfToken(),
            'turnstile_enabled' => TURNSTILE_ENABLED,
            'turnstile_site_key' => TURNSTILE_SITE_KEY
        ]);
    }
}

// All other endpoints require user login
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->prepare("SELECT id, firstname, lastname, email, phone, role, created_at FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if ($user) {
            jsonResponse(true, 'ดึงข้อมูลโปรไฟล์สำเร็จ', $user);
        } else {
            jsonResponse(false, 'ไม่พบผู้ใช้ในระบบ');
        }
    } catch (PDOException $e) {
        jsonResponse(false, 'ข้อผิดพลาดเกี่ยวกับฐานข้อมูล: ' . $e->getMessage(), [], 500);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Edit details
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        $data = $_POST;
    }

    $data = sanitize($data);
    
    // CSRF verification
    $csrfToken = $data['csrf_token'] ?? '';
    if (!verifyCsrfToken($csrfToken)) {
        jsonResponse(false, 'CSRF token Invalid', [], 403);
    }

    $firstname = $data['firstname'] ?? '';
    $lastname = $data['lastname'] ?? '';
    $phone = $data['phone'] ?? '';
    $password = $data['password'] ?? '';

    if (empty($firstname) || empty($lastname) || empty($phone)) {
        jsonResponse(false, 'กรุณากรอกชื่อ นามสกุล และเบอร์โทรศัพท์');
    }

    try {
        if (!empty($password)) {
            if (strlen($password) < 8) {
                jsonResponse(false, 'รหัสผ่านใหม่ต้องมีอย่างน้อย 8 ตัวอักษร');
            }
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE users SET firstname = ?, lastname = ?, phone = ?, password = ? WHERE id = ?");
            $stmt->execute([$firstname, $lastname, $phone, $hashedPassword, $_SESSION['user_id']]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET firstname = ?, lastname = ?, phone = ? WHERE id = ?");
            $stmt->execute([$firstname, $lastname, $phone, $_SESSION['user_id']]);
        }

        // Update Session details
        $_SESSION['firstname'] = $firstname;
        $_SESSION['lastname'] = $lastname;

        jsonResponse(true, 'แก้ไขข้อมูลส่วนตัวสำเร็จเรียบร้อยแล้ว!');
    } catch (PDOException $e) {
        jsonResponse(false, 'ไม่สามารถปรับปรุงข้อมูลได้: ' . $e->getMessage(), [], 500);
    }
} else {
    jsonResponse(false, 'Method Not Allowed', [], 405);
}
