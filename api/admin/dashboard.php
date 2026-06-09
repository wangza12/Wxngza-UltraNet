<?php
// api/admin/dashboard.php
require_once '../db.php';

// Enforce admin privileges
requireAdmin();

try {
    // 1. Total Sales (excluding pending/cancelled)
    $stmtSales = $pdo->query("SELECT SUM(total_price) FROM orders WHERE status IN ('paid', 'shipping', 'completed')");
    $totalSales = (float)$stmtSales->fetchColumn();

    // 2. Total Orders
    $stmtOrders = $pdo->query("SELECT COUNT(*) FROM orders");
    $totalOrders = (int)$stmtOrders->fetchColumn();

    // 3. Total Customers
    $stmtUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'");
    $totalCustomers = (int)$stmtUsers->fetchColumn();

    // 4. Best Selling Products
    $stmtBestsellers = $pdo->query("
        SELECT p.product_name, SUM(oi.quantity) as units_sold, SUM(oi.quantity * oi.price) as revenue
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        JOIN orders o ON oi.order_id = o.id
        WHERE o.status IN ('paid', 'shipping', 'completed')
        GROUP BY oi.product_id
        ORDER BY units_sold DESC
        LIMIT 5
    ");
    $bestsellers = $stmtBestsellers->fetchAll();

    // 5. Monthly Sales Chart Data (Recent 6 months)
    $stmtChart = $pdo->query("
        SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(total_price) as sales
        FROM orders
        WHERE status IN ('paid', 'shipping', 'completed')
        AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY month
        ORDER BY month ASC
    ");
    $chartData = $stmtChart->fetchAll();

    jsonResponse(true, 'ดึงสถิติ Dashboard สำเร็จ', [
        'total_sales' => $totalSales,
        'total_orders' => $totalOrders,
        'total_customers' => $totalCustomers,
        'bestsellers' => $bestsellers,
        'chart_data' => $chartData
    ]);

} catch (PDOException $e) {
    jsonResponse(false, 'เกิดข้อผิดพลาดในการดึงสถิติ: ' . $e->getMessage(), [], 500);
}
