<?php
// api/products.php
require_once 'db.php';

$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    // Pagination parameters
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 12;
    $offset = ($page - 1) * $limit;

    // Filters
    $category_id = isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int)$_GET['category_id'] : null;
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $min_price = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (float)$_GET['min_price'] : null;
    $max_price = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float)$_GET['max_price'] : null;
    $sort = $_GET['sort'] ?? 'newest'; // newest, price_asc, price_desc

    $query = "SELECT p.*, c.category_name, COALESCE(AVG(r.rating), 0) as avg_rating, COUNT(r.id) as review_count
              FROM products p
              LEFT JOIN categories c ON p.category_id = c.id
              LEFT JOIN reviews r ON p.id = r.product_id
              WHERE 1=1";
    
    $params = [];

    if ($category_id) {
        $query .= " AND p.category_id = ?";
        $params[] = $category_id;
    }

    if (!empty($search)) {
        $query .= " AND (p.product_name LIKE ? OR p.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if ($min_price !== null) {
        $query .= " AND p.price >= ?";
        $params[] = $min_price;
    }

    if ($max_price !== null) {
        $query .= " AND p.price <= ?";
        $params[] = $max_price;
    }

    $query .= " GROUP BY p.id";

    // Sorting
    switch ($sort) {
        case 'price_asc':
            $query .= " ORDER BY p.price ASC";
            break;
        case 'price_desc':
            $query .= " ORDER BY p.price DESC";
            break;
        case 'newest':
        default:
            $query .= " ORDER BY p.created_at DESC";
            break;
    }

    // Limit and Offset for Pagination
    $query .= " LIMIT $limit OFFSET $offset";

    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $products = $stmt->fetchAll();

        // Get total count for pagination
        $countQuery = "SELECT COUNT(*) FROM products p WHERE 1=1";
        $countParams = [];

        if ($category_id) {
            $countQuery .= " AND p.category_id = ?";
            $countParams[] = $category_id;
        }

        if (!empty($search)) {
            $countQuery .= " AND (p.product_name LIKE ? OR p.description LIKE ?)";
            $countParams[] = "%$search%";
            $countParams[] = "%$search%";
        }

        if ($min_price !== null) {
            $countQuery .= " AND p.price >= ?";
            $countParams[] = $min_price;
        }

        if ($max_price !== null) {
            $countQuery .= " AND p.price <= ?";
            $countParams[] = $max_price;
        }

        $stmtCount = $pdo->prepare($countQuery);
        $stmtCount->execute($countParams);
        $totalItems = $stmtCount->fetchColumn();
        $totalPages = ceil($totalItems / $limit);

        jsonResponse(true, 'ดึงรายการสินค้าสำเร็จ', [
            'products' => $products,
            'pagination' => [
                'current_page' => $page,
                'limit' => $limit,
                'total_items' => $totalItems,
                'total_pages' => $totalPages
            ]
        ]);
    } catch (PDOException $e) {
        jsonResponse(false, 'ไม่สามารถค้นหาสินค้าได้: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'detail') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        jsonResponse(false, 'รหัสสินค้าไม่ถูกต้อง');
    }

    try {
        // Fetch Product Info
        $stmt = $pdo->prepare("SELECT p.*, c.category_name, COALESCE(AVG(r.rating), 0) as avg_rating, COUNT(r.id) as review_count
                               FROM products p
                               LEFT JOIN categories c ON p.category_id = c.id
                               LEFT JOIN reviews r ON p.id = r.product_id
                               WHERE p.id = ?
                               GROUP BY p.id");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if (!$product || $product['id'] === null) {
            jsonResponse(false, 'ไม่พบสินค้านี้ในระบบ');
        }

        // Fetch Reviews
        $stmtReviews = $pdo->prepare("SELECT r.*, u.firstname, u.lastname
                                     FROM reviews r
                                     JOIN users u ON r.user_id = u.id
                                     WHERE r.product_id = ?
                                     ORDER BY r.created_at DESC");
        $stmtReviews->execute([$id]);
        $reviews = $stmtReviews->fetchAll();

        jsonResponse(true, 'ดึงรายละเอียดสินค้าสำเร็จ', [
            'product' => $product,
            'reviews' => $reviews
        ]);
    } catch (PDOException $e) {
        jsonResponse(false, 'เกิดข้อผิดพลาดในการดึงข้อมูลสินค้า: ' . $e->getMessage(), [], 500);
    }
} elseif ($action === 'categories') {
    try {
        $stmt = $pdo->query("SELECT c.*, COUNT(p.id) as product_count 
                             FROM categories c 
                             LEFT JOIN products p ON c.id = p.category_id 
                             GROUP BY c.id 
                             ORDER BY c.category_name ASC");
        $categories = $stmt->fetchAll();
        jsonResponse(true, 'ดึงหมวดหมู่สำเร็จ', $categories);
    } catch (PDOException $e) {
        jsonResponse(false, 'เกิดข้อผิดพลาดในการดึงข้อมูลหมวดหมู่: ' . $e->getMessage(), [], 500);
    }
} else {
    jsonResponse(false, 'Action Not Found', [], 404);
}
