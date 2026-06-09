<?php
// api/admin/users.php
require_once '../db.php';

requireAdmin();

$action = $_GET['action'] ?? 'list';
$current_admin_id = $_SESSION['user_id'];

if ($action === 'list') {
    try {
        // Retrieve all users
        $stmt = $pdo->prepare("SELECT id, firstname, lastname, email, phone, role, created_at FROM users WHERE id != ? ORDER BY role DESC, firstname ASC");
        $stmt->execute([$current_admin_id]);
        $users = $stmt->fetchAll();
        jsonResponse(true, 'ดึงรายชื่อผู้ใช้งานสำเร็จ', $users);
    } catch (PDOException $e) {
        jsonResponse(false, 'ไม่สามารถดึงรายชื่อผู้ใช้ได้: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'change_role') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(false, 'Method Not Allowed', [], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) $data = $_POST;
    $data = sanitize($data);

    if (!verifyCsrfToken($data['csrf_token'] ?? '')) {
        jsonResponse(false, 'CSRF token Invalid', [], 403);
    }

    $user_id = isset($data['user_id']) ? (int)$data['user_id'] : 0;
    $role = $data['role'] ?? '';

    if ($user_id <= 0 || !in_array($role, ['customer', 'admin'])) {
        jsonResponse(false, 'ข้อมูลคำขอเปลี่ยนสิทธิ์ไม่ถูกต้อง');
    }

    if ($user_id === $current_admin_id) {
        jsonResponse(false, 'คุณไม่สามารถเปลี่ยนสิทธิ์ของตนเองได้');
    }

    try {
        $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->execute([$role, $user_id]);
        jsonResponse(true, 'เปลี่ยนสิทธิ์การเข้าใช้งานสำเร็จแล้ว');
    } catch (PDOException $e) {
        jsonResponse(false, 'เกิดข้อผิดพลาดในการเปลี่ยนสิทธิ์: ' . $e->getMessage(), [], 500);
    }
} else {
    jsonResponse(false, 'Action Not Found', [], 404);
}
