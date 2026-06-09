<?php
// api/login.php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method Not Allowed', [], 405);
}

$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    $data = $_POST;
}

$data = sanitize($data);

$email = $data['email'] ?? '';
$password = $data['password'] ?? '';
$remember = isset($data['remember']) && ($data['remember'] === 'true' || $data['remember'] === true || $data['remember'] == 1);

// 1. Verify Turnstile CAPTCHA (I am not a robot) if enabled
if (TURNSTILE_ENABLED) {
    $turnstileResponse = $data['cf-turnstile-response'] ?? '';
    if (empty($turnstileResponse)) {
        jsonResponse(false, 'กรุณายืนยันตัวตนว่าไม่ใช่หุ่นยนต์');
    }

    $secretKey = TURNSTILE_SECRET_KEY;
    $verifyUrl = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    $postData = http_build_query([
        'secret' => $secretKey,
        'response' => $turnstileResponse,
        'remoteip' => $_SERVER['REMOTE_ADDR'] ?? ''
    ]);

    $opts = [
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => $postData,
            'timeout' => 5
        ]
    ];

    $context = stream_context_create($opts);
    $verifyResult = @file_get_contents($verifyUrl, false, $context);
    $verifyData = json_decode($verifyResult, true);

    if (!$verifyData || !$verifyData['success']) {
        jsonResponse(false, 'การยืนยันตัวตนว่าไม่ใช่หุ่นยนต์ล้มเหลว กรุณาลองใหม่อีกครั้ง');
    }
}

// 2. Validate email and password inputs
if (empty($email) || empty($password)) {
    jsonResponse(false, 'กรุณากรอกอีเมลและรหัสผ่าน');
}

try {
    $stmt = $pdo->prepare("SELECT id, firstname, lastname, email, role, password FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        jsonResponse(false, 'อีเมลหรือรหัสผ่านไม่ถูกต้อง');
    }

    // Set Session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['firstname'] = $user['firstname'];
    $_SESSION['lastname'] = $user['lastname'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    
    // Generate CSRF Token for the session
    $csrf = generateCsrfToken();

    // Remember Me implementation
    if ($remember) {
        // Create token: email:hash_of_password_hash
        $tokenHash = hash('sha256', $user['password']);
        $cookieValue = urlencode($user['email']) . ':' . $tokenHash;
        $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
        setcookie('remember_token', $cookieValue, [
            'expires' => time() + (86400 * 30), // 30 days
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }

    jsonResponse(true, 'เข้าสู่ระบบสำเร็จ!', [
        'user' => [
            'id' => $user['id'],
            'firstname' => $user['firstname'],
            'lastname' => $user['lastname'],
            'email' => $user['email'],
            'role' => $user['role']
        ],
        'csrf_token' => $csrf
    ]);
} catch (PDOException $e) {
    jsonResponse(false, 'เกิดข้อผิดพลาดในการเชื่อมต่อ: ' . $e->getMessage(), [], 500);
}
