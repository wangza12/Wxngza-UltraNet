<?php
// admin/users.php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.html');
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการสมาชิก - Wxngza Admin</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

    <div class="admin-wrapper">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="sidebar-heading text-center py-4">
                <i class="fas fa-shopping-bag text-warning me-2 fs-4"></i>
                <div class="d-inline-block fw-bold fs-5 text-white">Wxngza Admin</div>
            </div>
            
            <div class="text-center py-3 border-bottom border-secondary-subtle px-3">
                <i class="fas fa-user-shield fs-1 text-primary mb-2"></i>
                <h6 class="mb-0 text-white fw-bold" id="admin-profile-name">ผู้ดูแลระบบ</h6>
                <span class="badge bg-danger text-white small mt-1">Administrator</span>
            </div>

            <nav class="nav flex-column mt-3">
                <a class="nav-link" href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a>
                <a class="nav-link" href="products.php"><i class="fas fa-box"></i> จัดการสินค้า</a>
                <a class="nav-link" href="orders.php"><i class="fas fa-receipt"></i> จัดการคำสั่งซื้อ</a>
                <a class="nav-link active" href="users.php"><i class="fas fa-users"></i> จัดการสมาชิก</a>
                <a class="nav-link text-danger mt-5" href="#" id="btn-admin-logout"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a>
            </nav>
        </aside>

        <!-- Main Content Area -->
        <main class="admin-content">
            <header class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold text-dark"><i class="fas fa-users text-primary me-2"></i>ระบบจัดการสมาชิกในร้านค้า</h2>
            </header>

            <div class="card border-0 shadow-sm p-4 rounded-4 bg-white">
                <h5 class="fw-bold text-dark mb-4">รายชื่อสมาชิกทั้งหมด</h5>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">รหัสผู้ใช้</th>
                                <th scope="col">ชื่อ - นามสกุล</th>
                                <th scope="col">อีเมล</th>
                                <th scope="col">เบอร์โทรศัพท์</th>
                                <th scope="col" class="text-center">สิทธิ์ผู้ใช้งาน</th>
                                <th scope="col" class="text-center">วันที่สมัคร</th>
                                <th scope="col" class="text-center">เปลี่ยนระดับสิทธิ์</th>
                            </tr>
                        </thead>
                        <tbody id="users-table-body">
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">กำลังโหลดรายชื่อสมาชิก...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Admin shared JS -->
    <script src="../assets/js/admin.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(loadUsers, 800);

            // Sidebar logout action
            document.getElementById('btn-admin-logout').addEventListener('click', async (e) => {
                e.preventDefault();
                const res = await AdminAPI.request('../api/logout.php', 'POST', {});
                if (res.status === 'success') {
                    window.location.href = '../index.html';
                }
            });
        });

        async function loadUsers() {
            const res = await AdminAPI.request('../api/admin/users.php?action=list');
            const tbody = document.getElementById('users-table-body');

            if (res.status === 'success') {
                tbody.innerHTML = '';
                if (res.data.length > 0) {
                    res.data.forEach(user => {
                        const date = new Date(user.created_at).toLocaleDateString('th-TH', {
                            year: 'numeric', month: '2-digit', day: '2-digit'
                        });

                        const roleBadge = user.role === 'admin'
                            ? '<span class="badge bg-danger rounded-pill px-3 py-2">แอดมิน</span>'
                            : '<span class="badge bg-secondary rounded-pill px-3 py-2">ลูกค้าธรรมดา</span>';

                        const actionBtn = user.role === 'admin'
                            ? `<button class="btn btn-sm btn-outline-warning fw-medium w-100" onclick="changeUserRole(${user.id}, 'customer')"><i class="fas fa-user-minus me-1"></i>ปรับเป็นลูกค้า</button>`
                            : `<button class="btn btn-sm btn-outline-primary fw-medium w-100" onclick="changeUserRole(${user.id}, 'admin')"><i class="fas fa-user-plus me-1"></i>โปรโมทเป็นแอดมิน</button>`;

                        tbody.innerHTML += `
                            <tr>
                                <td class="fw-bold">#${user.id}</td>
                                <td class="fw-semibold text-dark">${user.firstname} ${user.lastname}</td>
                                <td>${user.email}</td>
                                <td>${user.phone}</td>
                                <td class="text-center">${roleBadge}</td>
                                <td class="text-center text-muted small">${date}</td>
                                <td class="text-center" style="width:180px;">${actionBtn}</td>
                            </tr>
                        `;
                    });
                } else {
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">ไม่พบข้อมูลผู้ใช้รายอื่นในระบบ</td></tr>';
                }
            }
        }

        async function changeUserRole(userId, targetRole) {
            const confirmText = targetRole === 'admin'
                ? 'คุณต้องการแต่งตั้งสมาชิกท่านนี้เป็นผู้ดูแลระบบ (Admin) ใช่หรือไม่?'
                : 'คุณต้องการลดระดับสิทธิ์ของผู้ดูแลระบบท่านนี้เป็นสมาชิกธรรมดาใช่หรือไม่?';

            const result = await Swal.fire({
                title: 'ยืนยันการเปลี่ยนระดับสิทธิ์?',
                text: confirmText,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#4f46e5',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'ยืนยัน',
                cancelButtonText: 'ยกเลิก'
            });

            if (result.isConfirmed) {
                const res = await AdminAPI.request('../api/admin/users.php?action=change_role', 'POST', {
                    user_id: userId,
                    role: targetRole
                });

                if (res.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'ปรับปรุงระดับสิทธิ์สำเร็จ',
                        showConfirmButton: false,
                        timer: 1000
                    });
                    await loadUsers();
                } else {
                    Swal.fire('ข้อผิดพลาด', res.message, 'error');
                }
            }
        }
    </script>
</body>
</html>
