<?php
// admin/orders.php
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
    <title>จัดการคำสั่งซื้อ - Wxngza Admin</title>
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
                <a class="nav-link active" href="orders.php"><i class="fas fa-receipt"></i> จัดการคำสั่งซื้อ</a>
                <a class="nav-link" href="users.php"><i class="fas fa-users"></i> จัดการสมาชิก</a>
                <a class="nav-link text-danger mt-5" href="#" id="btn-admin-logout"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a>
            </nav>
        </aside>

        <!-- Main Content Area -->
        <main class="admin-content">
            <header class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold text-dark"><i class="fas fa-receipt text-primary me-2"></i>ระบบจัดการรายการคำสั่งซื้อ</h2>
            </header>

            <div class="card border-0 shadow-sm p-4 rounded-4 bg-white">
                <h5 class="fw-bold text-dark mb-4">คำสั่งซื้อทั้งหมดในร้านค้า</h5>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">เลขสั่งซื้อ</th>
                                <th scope="col">ข้อมูลสมาชิก</th>
                                <th scope="col" class="text-center">ยอดเงิน</th>
                                <th scope="col" class="text-center">หลักฐานชำระเงิน</th>
                                <th scope="col" class="text-center">สถานะออเดอร์</th>
                                <th scope="col" class="text-center">วันที่สั่งซื้อ</th>
                                <th scope="col" class="text-center">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody id="orders-table-body">
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">กำลังโหลดประวัติออเดอร์...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <!-- Slip Review Modal -->
    <div class="modal fade" id="slipReviewModal" tabindex="-1" aria-labelledby="slipReviewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-md">
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="slipReviewModalLabel">ตรวจสอบสลิปโอนเงิน</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <div class="mb-3">
                        <img src="" id="modal-slip-img" class="slip-preview img-fluid rounded" alt="Slip Review" onerror="this.src='https://placehold.co/400x500/cbd5e1/555555?text=Error+Loading+Slip'">
                    </div>
                    <div class="mb-3 text-start p-3 bg-light rounded-3">
                        <div class="fw-bold text-dark mb-1">รายละเอียดคำสั่งซื้อ</div>
                        <div>หมายเลขออเดอร์: <span id="modal-order-number" class="fw-semibold">#0</span></div>
                        <div>ยอดชำระของคำสั่งซื้อ: <span id="modal-order-total" class="fw-bold text-primary">0.00 ฿</span></div>
                        <div id="modal-slip-ocr-details" style="display:none;"></div>
                    </div>
                    
                    <input type="hidden" id="modal-slip-order-id" value="">
                    
                    <div class="row g-2" id="modal-slip-action-buttons">
                        <div class="col-6">
                            <button class="btn btn-success w-100 py-2" onclick="verifySlipAction('approve')">
                                <i class="fas fa-check-circle me-1"></i>อนุมัติยอดโอน
                            </button>
                        </div>
                        <div class="col-6">
                            <button class="btn btn-danger w-100 py-2" onclick="verifySlipAction('reject')">
                                <i class="fas fa-times-circle me-1"></i>หลักฐานไม่ถูกต้อง
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Admin shared JS -->
    <script src="../assets/js/admin.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(loadOrders, 800);

            // Sidebar logout action
            document.getElementById('btn-admin-logout').addEventListener('click', async (e) => {
                e.preventDefault();
                const res = await AdminAPI.request('../api/logout.php', 'POST', {});
                if (res.status === 'success') {
                    window.location.href = '../index.html';
                }
            });
        });

        async function loadOrders() {
            const res = await AdminAPI.request('../api/admin/orders.php?action=list');
            const tbody = document.getElementById('orders-table-body');

            if (res.status === 'success') {
                tbody.innerHTML = '';
                if (res.data.length > 0) {
                    res.data.forEach(order => {
                        const date = new Date(order.created_at).toLocaleDateString('th-TH', {
                            year: 'numeric', month: '2-digit', day: '2-digit',
                            hour: '2-digit', minute: '2-digit'
                        });
                        const total = parseFloat(order.total_price).toLocaleString();
                        
                        // Map slip state
                        let slipTag = '';
                        let autoVerifyBadge = '';
                        if (order.slip_image) {
                            // Determine auto-verify badge
                            if (order.auto_verify_status === 'verified') {
                                autoVerifyBadge = '<div class="text-success small mt-1 fw-bold"><i class="fas fa-robot me-1"></i>ผ่านอัตโนมัติ</div>';
                            } else if (order.auto_verify_status === 'failed') {
                                autoVerifyBadge = '<div class="text-danger small mt-1 fw-bold"><i class="fas fa-robot me-1"></i>ตรวจออโต้ไม่ผ่าน</div>';
                            }

                            if (order.payment_status === 'waiting') {
                                slipTag = `<button class="btn btn-sm btn-warning fw-semibold px-3" onclick="reviewSlip(${order.id}, '${order.slip_image}', ${order.total_price}, '${order.transaction_ref || ''}', '${order.payer_name || ''}', '${order.verified_at || ''}')"><i class="fas fa-file-invoice-dollar me-1"></i>รอตรวจสลิป</button>${autoVerifyBadge}`;
                            } else if (order.payment_status === 'approved') {
                                slipTag = `<span class="badge bg-success py-2 px-3" style="cursor:pointer;" onclick="reviewSlip(${order.id}, '${order.slip_image}', ${order.total_price}, '${order.transaction_ref || ''}', '${order.payer_name || ''}', '${order.verified_at || ''}')"><i class="fas fa-check me-1"></i>ชำระเงินแล้ว</span>${autoVerifyBadge}`;
                            } else if (order.payment_status === 'rejected') {
                                slipTag = `<span class="badge bg-danger py-2 px-3" style="cursor:pointer;" onclick="reviewSlip(${order.id}, '${order.slip_image}', ${order.total_price}, '${order.transaction_ref || ''}', '${order.payer_name || ''}', '${order.verified_at || ''}')"><i class="fas fa-times me-1"></i>ปฏิเสธแล้ว</span>${autoVerifyBadge}`;
                            }
                        } else {
                            slipTag = '<span class="text-muted small"><i class="fas fa-hourglass-start me-1"></i>ยังไม่อัปโหลด</span>';
                        }

                        // Map order states to selected options
                        const statusSelect = `
                            <select class="form-select form-select-sm border bg-light text-dark fw-medium" onchange="updateOrderStatus(${order.id}, this.value)" style="min-width:130px;">
                                <option value="pending" ${order.status === 'pending' ? 'selected' : ''}>รอชำระเงิน</option>
                                <option value="paid" ${order.status === 'paid' ? 'selected' : ''}>ชำระเงินสำเร็จ</option>
                                <option value="shipping" ${order.status === 'shipping' ? 'selected' : ''}>กำลังจัดส่ง</option>
                                <option value="completed" ${order.status === 'completed' ? 'selected' : ''}>จัดส่งสำเร็จ</option>
                                <option value="cancelled" ${order.status === 'cancelled' ? 'selected' : ''}>ยกเลิกออเดอร์</option>
                            </select>
                        `;

                        // Order items list with keys display
                        let itemsSummary = '';
                        order.items.forEach(it => {
                            let keyDisplay = '';
                            if (it.product_data) {
                                keyDisplay = `<div class="small text-success fw-bold text-monospace" style="word-break: break-all; max-width: 300px; font-size: 0.75rem;"><i class="fas fa-key me-1"></i>คีย์: ${it.product_data.replace(/\n/g, ', ')}</div>`;
                            } else {
                                keyDisplay = `<div class="small text-muted py-1" style="font-size: 0.75rem;"><i class="fas fa-hourglass-start me-1"></i>รอคีย์จัดสรรอัตโนมัติ</div>`;
                            }
                            itemsSummary += `
                                <div class="pb-1 mb-1 border-bottom border-light-subtle">
                                    <div class="small text-dark fw-bold" style="font-size: 0.8rem;">- ${it.product_name} (x${it.quantity})</div>
                                    ${keyDisplay}
                                </div>
                            `;
                        });

                        tbody.innerHTML += `
                            <tr>
                                <td class="fw-bold">#${order.id}</td>
                                <td>
                                    <h6 class="fw-bold mb-0 text-dark">${order.firstname} ${order.lastname}</h6>
                                    <span class="small text-muted">${order.email} | ${order.phone}</span>
                                    <div class="mt-1 border-top pt-1">${itemsSummary}</div>
                                </td>
                                <td class="text-center fw-bold text-primary">${total} ฿</td>
                                <td class="text-center">${slipTag}</td>
                                <td class="text-center">${statusSelect}</td>
                                <td class="text-center text-muted small" style="width:140px;">${date}</td>
                                <td class="text-center" style="width:70px;">
                                    <button class="btn btn-sm btn-outline-info" onclick="viewOrderDetails(${JSON.stringify(order).replace(/"/g, '&quot;')})">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </td>
                            </tr>
                        `;
                    });
                } else {
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">ไม่พบประวัติออเดอร์สั่งซื้อ</td></tr>';
                }
            }
        }

        function reviewSlip(orderId, filename, price, transRef = '', payerName = '', verifiedAt = '') {
            document.getElementById('modal-slip-order-id').value = orderId;
            document.getElementById('modal-slip-img').src = `../assets/uploads/payments/${filename}`;
            document.getElementById('modal-order-number').innerText = `#${orderId}`;
            document.getElementById('modal-order-total').innerText = `${price.toLocaleString()} ฿`;
            
            // Render slip details inside modal if present
            const detailsDiv = document.getElementById('modal-slip-ocr-details');
            if (detailsDiv) {
                if (transRef || payerName) {
                    detailsDiv.innerHTML = `
                        <hr class="my-2">
                        <div class="small text-muted text-start">
                            <div><strong>เลขอ้างอิง (Ref No.):</strong> ${transRef || '-'}</div>
                            <div><strong>ชื่อผู้โอน (Payer):</strong> ${payerName || '-'}</div>
                            ${verifiedAt ? `<div><strong>วันเวลาตรวจสอบ:</strong> ${new Date(verifiedAt).toLocaleString('th-TH')}</div>` : ''}
                        </div>
                    `;
                    detailsDiv.style.display = 'block';
                } else {
                    detailsDiv.style.display = 'none';
                }
            }

            // Check if already approved/rejected, hide buttons if so
            const btnRow = document.getElementById('modal-slip-action-buttons');
            btnRow.style.display = 'flex';

            const modal = new bootstrap.Modal(document.getElementById('slipReviewModal'));
            modal.show();
        }

        async function verifySlipAction(decision) {
            const orderId = document.getElementById('modal-slip-order-id').value;
            
            const btn = document.querySelector(`button[onclick="verifySlipAction('${decision}')"]`);
            btn.disabled = true;

            const res = await AdminAPI.request('../api/admin/orders.php?action=verify_payment', 'POST', {
                order_id: orderId,
                decision: decision
            });

            btn.disabled = false;

            if (res.status === 'success') {
                bootstrap.Modal.getInstance(document.getElementById('slipReviewModal')).hide();
                Swal.fire('ประมวลผลสำเร็จ', res.message, 'success');
                await loadOrders();
            } else {
                Swal.fire('ล้มเหลว', res.message, 'error');
            }
        }

        async function updateOrderStatus(orderId, status) {
            // Confirm cancellation since it affects stock
            if (status === 'cancelled') {
                const result = await Swal.fire({
                    title: 'ยกเลิกคำสั่งซื้อนี้?',
                    text: 'หากยกเลิกออเดอร์ ระบบจะคืนจำนวนสินค้าทั้งหมดกลับเข้าสต็อกสินค้าโดยอัตโนมัติ',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'ยืนยันการยกเลิก',
                    cancelButtonText: 'ปิด'
                });
                
                if (!result.isConfirmed) {
                    await loadOrders(); // Refresh to revert selection
                    return;
                }
            }

            const res = await AdminAPI.request('../api/admin/orders.php?action=update_status', 'POST', {
                order_id: orderId,
                status: status
            });

            if (res.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'เปลี่ยนสถานะสำเร็จ',
                    showConfirmButton: false,
                    timer: 1000
                });
                await loadOrders();
            } else {
                Swal.fire('ข้อผิดพลาด', res.message, 'error');
                await loadOrders();
            }
        }

        function viewOrderDetails(order) {
            let details = `
                <div class="text-start">
                    <p><strong>ชื่อผู้รับ:</strong> คุณ ${order.firstname} ${order.lastname}</p>
                    <p><strong>อีเมล:</strong> ${order.email}</p>
                    <p><strong>เบอร์โทรศัพท์:</strong> ${order.phone}</p>
                    <p><strong>ราคารวมสินค้า:</strong> ${parseFloat(order.total_price).toLocaleString()} ฿</p>
                    <p><strong>สถานะคำสั่งซื้อ:</strong> ${order.status}</p>
            `;
            if (order.slip_image) {
                details += `
                    <hr>
                    <h6>ข้อมูลหลักฐานชำระเงิน:</h6>
                    <p><strong>เลขอ้างอิง (Ref No.):</strong> ${order.transaction_ref || 'ไม่มีข้อมูล'}</p>
                    <p><strong>ชื่อผู้โอนเงิน:</strong> ${order.payer_name || 'ไม่มีข้อมูล'}</p>
                    <p><strong>สถานะตรวจออโต้:</strong> ${order.auto_verify_status === 'verified' ? '<span class="text-success fw-bold">ผ่านอัตโนมัติ</span>' : order.auto_verify_status === 'failed' ? '<span class="text-danger fw-bold">ล้มเหลว</span>' : 'ไม่ได้ตรวจสอบ'}</p>
                    ${order.verified_at ? `<p><strong>เวลาตรวจสอบ:</strong> ${new Date(order.verified_at).toLocaleString('th-TH')}</p>` : ''}
                `;
            }
            details += `
                    <hr>
                    <h6>รายการสินค้าในออเดอร์:</h6>
            `;
            order.items.forEach(it => {
                details += `
                    <div class="mb-3 p-3 border rounded bg-light shadow-sm">
                        <div class="fw-bold mb-1"><i class="fas fa-cube text-primary me-1"></i>${it.product_name} x ${it.quantity}</div>
                        <div class="mb-2">
                            <label class="form-label small text-muted mb-1">คีย์ / ลิงก์ดิจิทัลสำหรับส่งมอบสินค้า:</label>
                            <textarea class="form-control form-control-sm" id="item-data-${it.id}" rows="2" placeholder="กรอกลิงก์ vmess://, รหัส หรือคีย์ใบสั่งซื้อที่นี่">${it.product_data || ''}</textarea>
                        </div>
                        <button class="btn btn-primary btn-sm px-3" onclick="saveItemProductData(${it.id})">
                            <i class="fas fa-save me-1"></i>บันทึกข้อมูลสินค้าส่งมอบ
                        </button>
                    </div>
                `;
            });
            details += `</div>`;

            Swal.fire({
                title: `รายละเอียดใบสั่งซื้อ #${order.id}`,
                html: details,
                confirmButtonText: 'ตกลง',
                confirmButtonColor: '#4f46e5'
            });
        }

        async function saveItemProductData(itemId) {
            const textarea = document.getElementById(`item-data-${itemId}`);
            const dataVal = textarea ? textarea.value.trim() : '';
            
            const btn = document.querySelector(`button[onclick="saveItemProductData(${itemId})"]`);
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>กำลังบันทึก...`;
            }

            const res = await AdminAPI.request('../api/admin/orders.php?action=save_product_data', 'POST', {
                item_id: itemId,
                product_data: dataVal
            });

            if (btn) {
                btn.disabled = false;
                btn.innerHTML = `<i class="fas fa-save me-1"></i>บันทึกข้อมูลสินค้าส่งมอบ`;
            }

            if (res.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'บันทึกข้อมูลสำเร็จ',
                    text: 'ข้อมูลได้รับการอัปเดตเรียบร้อยแล้ว',
                    showConfirmButton: false,
                    timer: 1500
                });
                await loadOrders();
            } else {
                Swal.fire('เกิดข้อผิดพลาด', res.message, 'error');
            }
        }
        window.saveItemProductData = saveItemProductData;
    </script>
</body>
</html>
