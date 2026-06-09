<?php
// admin/dashboard.php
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
    <title>ระบบหลังบ้าน - Dashboard</title>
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
                <a class="nav-link active" href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a>
                <a class="nav-link" href="products.php"><i class="fas fa-box"></i> จัดการสินค้า</a>
                <a class="nav-link" href="orders.php"><i class="fas fa-receipt"></i> จัดการคำสั่งซื้อ</a>
                <a class="nav-link" href="users.php"><i class="fas fa-users"></i> จัดการสมาชิก</a>
                <a class="nav-link text-danger mt-5" href="#" id="btn-admin-logout"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a>
            </nav>
        </aside>

        <!-- Main Content Area -->
        <main class="admin-content">
            <header class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold text-dark"><i class="fas fa-tachometer-alt text-primary me-2"></i>Dashboard สรุปภาพรวม</h2>
                <a href="../index.html" class="btn btn-outline-premium btn-sm"><i class="fas fa-store me-1"></i>ไปหน้าร้านค้า</a>
            </header>

            <!-- Metric Stats row -->
            <div class="row g-4 mb-5">
                <div class="col-md-3">
                    <div class="card-metric">
                        <div>
                            <span class="text-muted small">ยอดขายรวมสำเร็จ</span>
                            <div class="metric-value" id="metric-sales">0 ฿</div>
                        </div>
                        <div class="metric-icon metric-green">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card-metric">
                        <div>
                            <span class="text-muted small">คำสั่งซื้อทั้งหมด</span>
                            <div class="metric-value" id="metric-orders">0</div>
                        </div>
                        <div class="metric-icon metric-purple">
                            <i class="fas fa-shopping-basket"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card-metric">
                        <div>
                            <span class="text-muted small">จำนวนสมาชิกทั้งหมด</span>
                            <div class="metric-value" id="metric-customers">0</div>
                        </div>
                        <div class="metric-icon metric-blue">
                            <i class="fas fa-user-friends"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card-metric">
                        <div>
                            <span class="text-muted small">สินค้าขายดีอันดับ 1</span>
                            <div class="metric-value fs-5 text-truncate" id="metric-bestseller" style="max-width:180px;">-</div>
                        </div>
                        <div class="metric-icon metric-orange">
                            <i class="fas fa-trophy"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Monthly Sales Line Chart (Col 7) -->
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm p-4 rounded-4 bg-white h-100">
                        <h5 class="fw-bold text-dark mb-4"><i class="fas fa-chart-bar text-primary me-2"></i>ยอดจำหน่ายสะสมรายเดือน</h5>
                        <canvas id="salesChart" style="max-height: 300px;"></canvas>
                    </div>
                </div>

                <!-- Best Sellers Table (Col 5) -->
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm p-4 rounded-4 bg-white h-100">
                        <h5 class="fw-bold text-dark mb-3"><i class="fas fa-star text-warning me-2"></i>สินค้าขายดี 5 อันดับแรก</h5>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr class="table-light">
                                        <th scope="col">ชื่อสินค้า</th>
                                        <th scope="col" class="text-center">จำนวนขาย</th>
                                        <th scope="col" class="text-end">รายได้รวม</th>
                                    </tr>
                                </thead>
                                <tbody id="bestsellers-table-body">
                                    <!-- Dynamic rows -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Admin shared JS -->
    <script src="../assets/js/admin.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Load stats after admin verification
            setTimeout(loadDashboardData, 800);

            // Admin Logout click handler
            document.getElementById('btn-admin-logout').addEventListener('click', async (e) => {
                e.preventDefault();
                const res = await AdminAPI.request('../api/logout.php', 'POST', {});
                if (res.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'ออกจากระบบสำเร็จ',
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        window.location.href = '../index.html';
                    });
                }
            });
        });

        async function loadDashboardData() {
            const res = await AdminAPI.request('../api/admin/dashboard.php');
            if (res.status === 'success') {
                const data = res.data;

                // Render metrics
                document.getElementById('metric-sales').innerText = `${parseFloat(data.total_sales).toLocaleString()} ฿`;
                document.getElementById('metric-orders').innerText = data.total_orders;
                document.getElementById('metric-customers').innerText = data.total_customers;

                if (data.bestsellers.length > 0) {
                    document.getElementById('metric-bestseller').innerText = data.bestsellers[0].product_name;
                    document.getElementById('metric-bestseller').title = data.bestsellers[0].product_name;
                } else {
                    document.getElementById('metric-bestseller').innerText = 'ไม่มีข้อมูล';
                }

                // Render Bestsellers Table
                const tbody = document.getElementById('bestsellers-table-body');
                if (data.bestsellers.length > 0) {
                    tbody.innerHTML = '';
                    data.bestsellers.forEach(item => {
                        tbody.innerHTML += `
                            <tr>
                                <td class="fw-semibold text-dark text-truncate" style="max-width:180px;">${item.product_name}</td>
                                <td class="text-center"><span class="badge bg-primary rounded-pill">${item.units_sold} ชิ้น</span></td>
                                <td class="text-end fw-bold text-success">${parseFloat(item.revenue).toLocaleString()} ฿</td>
                            </tr>
                        `;
                    });
                } else {
                    tbody.innerHTML = '<tr><td colspan="3" class="text-center text-muted py-4">ไม่มีข้อมูลการจำหน่ายสินค้า</td></tr>';
                }

                // Render Chart
                renderSalesChart(data.chart_data);
            }
        }

        function renderSalesChart(chartData) {
            const ctx = document.getElementById('salesChart').getContext('2d');
            
            const labels = chartData.map(item => item.month);
            const sales = chartData.map(item => parseFloat(item.sales));

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'ยอดขายสำเร็จ (บาท)',
                        data: sales,
                        borderColor: '#4f46e5',
                        backgroundColor: 'rgba(79, 70, 229, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0, 0, 0, 0.05)'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>
