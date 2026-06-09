<?php
// api/register.php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method Not Allowed', [], 405);
}

// Receive JSON or Form-Data inputs
$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    $data = $_POST;
}

$data = sanitize($data);

$firstname = $data['firstname'] ?? '';
$lastname = $data['lastname'] ?? '';
$email = $data['email'] ?? '';
$phone = $data['phone'] ?? '';
$password = $data['password'] ?? '';

// Validation
if (empty($firstname) || empty($lastname) || empty($email) || empty($phone) || empty($password)) {
    jsonResponse(false, 'กรุณากรอกข้อมูลให้ครบทุกช่อง');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(false, 'รูปแบบอีเมลไม่ถูกต้อง');
}

if (strlen($password) < 8) {
    jsonResponse(false, 'รหัสผ่านต้องมีความยาวอย่างน้อย 8 ตัวอักษร');
}

try {
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        jsonResponse(false, 'อีเมลนี้ถูกใช้งานแล้วในระบบ');
    }

    // Hash Password
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    // Insert User
    $stmt = $pdo->prepare("INSERT INTO users (firstname, lastname, email, phone, password, role) VALUES (?, ?, ?, ?, ?, 'customer')");
    $stmt->execute([$firstname, $lastname, $email, $phone, $hashedPassword]);

    jsonResponse(true, 'สมัครสมาชิกสำเร็จเรียบร้อยแล้ว!');
} catch (PDOException $e) {
    jsonResponse(false, 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage(), [], 500);
}
