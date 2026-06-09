<?php
// admin/products.php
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
    <title>จัดการสินค้า - Wxngza Admin</title>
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
                <a class="nav-link active" href="products.php"><i class="fas fa-box"></i> จัดการสินค้า</a>
                <a class="nav-link" href="orders.php"><i class="fas fa-receipt"></i> จัดการคำสั่งซื้อ</a>
                <a class="nav-link" href="users.php"><i class="fas fa-users"></i> จัดการสมาชิก</a>
                <a class="nav-link text-danger mt-5" href="#" id="btn-admin-logout"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a>
            </nav>
        </aside>

        <!-- Main Content Area -->
        <main class="admin-content">
            <header class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold text-dark"><i class="fas fa-box text-primary me-2"></i>ระบบจัดการสินค้าและหมวดหมู่</h2>
                <div>
                    <button class="btn btn-premium btn-sm" onclick="openAddProductModal()"><i class="fas fa-plus me-1"></i>เพิ่มสินค้าใหม่</button>
                </div>
            </header>

            <div class="row g-4">
                <!-- Products Table (Col 8) -->
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm p-4 rounded-4 bg-white">
                        <h5 class="fw-bold text-dark mb-4">รายการสินค้าทั้งหมด</h5>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col">รูปภาพ</th>
                                        <th scope="col">ชื่อสินค้า</th>
                                        <th scope="col">หมวดหมู่</th>
                                        <th scope="col" class="text-center">ราคา</th>
                                        <th scope="col" class="text-center">คงเหลือ</th>
                                        <th scope="col" class="text-center">จัดการ</th>
                                    </tr>
                                </thead>
                                <tbody id="products-table-body">
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">กำลังโหลดรายการสินค้า...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Categories Editor (Col 4) -->
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm p-4 rounded-4 bg-white mb-4">
                        <h5 class="fw-bold text-dark mb-3">เพิ่มหมวดหมู่ใหม่</h5>
                        <form id="add-category-form">
                            <div class="mb-3">
                                <label for="category_name" class="form-label fw-semibold text-secondary">ชื่อหมวดหมู่</label>
                                <input type="text" class="form-control" id="category_name" required placeholder="เช่น อุปกรณ์ไอที">
                            </div>
                            <button type="submit" class="btn btn-premium w-100 py-2"><i class="fas fa-plus me-1"></i>บันทึกหมวดหมู่</button>
                        </form>
                    </div>

                    <div class="card border-0 shadow-sm p-4 rounded-4 bg-white">
                        <h5 class="fw-bold text-dark mb-3">หมวดหมู่ทั้งหมด</h5>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr class="table-light">
                                        <th scope="col">ชื่อหมวดหมู่</th>
                                        <th scope="col" class="text-center">ลบ</th>
                                    </tr>
                                </thead>
                                <tbody id="categories-table-body">
                                    <tr>
                                        <td colspan="2" class="text-center text-muted py-3">กำลังโหลด...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <!-- Product Modal (Used for Add and Edit) -->
    <div class="modal fade" id="productModal" tabindex="-1" aria-labelledby="productModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="productModalLabel">ฟอร์มสินค้า</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="product-form" enctype="multipart/form-data">
                        <input type="hidden" id="product-id" name="id" value="">
                        
                        <div class="row g-3 mb-3">
                            <div class="col-md-8">
                                <label for="product_name_input" class="form-label fw-bold text-secondary">ชื่อสินค้า</label>
                                <input type="text" class="form-control" id="product_name_input" name="product_name" required placeholder="ระบุชื่อสินค้า">
                            </div>
                            <div class="col-md-4">
                                <label for="product_category_input" class="form-label fw-bold text-secondary">หมวดหมู่</label>
                                <select class="form-select" id="product_category_input" name="category_id" required>
                                    <option value="" disabled selected>เลือกหมวดหมู่</option>
                                    <!-- Dynamic categories -->
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="product_price_input" class="form-label fw-bold text-secondary">ราคาจำหน่าย (บาท)</label>
                                <input type="number" class="form-control" id="product_price_input" name="price" required min="0" step="0.01" placeholder="0.00">
                            </div>
                            <div class="col-md-6">
                                <label for="product_stock_input" class="form-label fw-bold text-secondary">จำนวนสินค้าในสต็อก</label>
                                <input type="number" class="form-control" id="product_stock_input" name="stock" readonly placeholder="คำนวณจากคีย์ในระบบอัตโนมัติ">
                            </div>
                        </div>

                        <div class="mb-3" id="keys-input-group">
                            <label for="product_keys_input" class="form-label fw-bold text-secondary">นำเข้าคีย์/ข้อมูลสินค้าดิจิทัลเพิ่ม (1 บรรทัดต่อ 1 คีย์)</label>
                            <textarea class="form-control text-monospace fs-7" id="product_keys_input" name="keys" rows="4" placeholder="ข้อมูลคีย์/ลิงก์ 1&#10;ข้อมูลคีย์/ลิงก์ 2&#10;ข้อมูลคีย์/ลิงก์ 3"></textarea>
                            <div class="form-text text-muted mt-1" id="keys-status-label">คีย์คงเหลือพร้อมขายขณะนี้: 0 คีย์</div>
                        </div>

                        <div class="mb-4" id="manage-keys-section" style="display:none;">
                            <label class="form-label fw-bold text-secondary">จัดการคีย์ในสต็อก</label>
                            <div class="border rounded p-3 bg-light" style="max-height: 180px; overflow-y: auto;">
                                <div id="product-keys-list-container" class="small">
                                    <!-- Dynamic product keys will be loaded here -->
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="product_desc_input" class="form-label fw-bold text-secondary">รายละเอียดสินค้า</label>
                            <textarea class="form-control" id="product_desc_input" name="description" rows="4" placeholder="รายละเอียดคุณสมบัติสินค้า..."></textarea>
                        </div>

                        <div class="mb-4">
                            <label for="product_image_input" class="form-label fw-bold text-secondary">รูปภาพสินค้า (รองรับ JPG, PNG, WEBP)</label>
                            <input type="file" class="form-control" id="product_image_input" name="image" accept="image/*">
                            <div class="form-text">ปล่อยว่างได้หากไม่ต้องการแก้ไขรูปภาพเดิม</div>
                        </div>

                        <button type="submit" class="btn btn-premium w-100 py-3" id="btn-product-submit">
                            <i class="fas fa-save me-1"></i>บันทึกข้อมูลสินค้า
                        </button>
                    </form>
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
        let categoriesList = [];

        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(async () => {
                await loadCategories();
                await loadProducts();
            }, 800);

            // Add Category Form Submit
            document.getElementById('add-category-form').addEventListener('submit', handleAddCategory);

            // Product Form Submit (Handles both Add and Edit)
            document.getElementById('product-form').addEventListener('submit', handleProductFormSubmit);

            // Sidebar logout action
            document.getElementById('btn-admin-logout').addEventListener('click', async (e) => {
                e.preventDefault();
                const res = await AdminAPI.request('../api/logout.php', 'POST', {});
                if (res.status === 'success') {
                    window.location.href = '../index.html';
                }
            });
        });

        async function loadCategories() {
            const res = await AdminAPI.request('../api/products.php?action=categories');
            if (res.status === 'success') {
                categoriesList = res.data;
                
                // Render categories table list
                const tbody = document.getElementById('categories-table-body');
                tbody.innerHTML = '';
                
                // Render category dropdown options inside product modal form
                const select = document.getElementById('product_category_input');
                select.innerHTML = '<option value="" disabled selected>เลือกหมวดหมู่</option>';

                if (categoriesList.length > 0) {
                    categoriesList.forEach(cat => {
                        tbody.innerHTML += `
                            <tr>
                                <td class="fw-semibold text-dark">${cat.category_name}</td>
                                <td class="text-center" style="width:80px;">
                                    <button class="btn btn-link text-danger p-0 border-0" onclick="deleteCategory(${cat.id})">
                                        <i class="far fa-trash-alt fs-5"></i>
                                    </button>
                                </td>
                            </tr>
                        `;
                        
                        select.innerHTML += `<option value="${cat.id}">${cat.category_name}</option>`;
                    });
                } else {
                    tbody.innerHTML = '<tr><td colspan="2" class="text-center text-muted">ไม่พบหมวดหมู่สินค้า</td></tr>';
                }
            }
        }

        async function loadProducts() {
            const res = await AdminAPI.request('../api/admin/products.php?action=list');
            const tbody = document.getElementById('products-table-body');
            
            if (res.status === 'success') {
                tbody.innerHTML = '';
                if (res.data.length > 0) {
                    res.data.forEach(p => {
                        const price = parseFloat(p.price).toLocaleString();
                        const imgUrl = p.image ? `../assets/uploads/products/${p.image}` : '';
                        const imgTag = p.image 
                            ? `<img src="${imgUrl}" alt="${p.product_name}" class="rounded-2" style="width: 50px; height: 50px; object-fit: cover;" onerror="this.src='https://placehold.co/100x100/4f46e5/ffffff?text=${encodeURIComponent(p.product_name)}'">`
                            : `<div class="rounded-2 d-flex align-items-center justify-content-center text-white fw-bold small" style="background: linear-gradient(135deg, #4f46e5 0%, #06b6d4 100%); width:50px; height:50px;">${p.product_name.substring(0, 3)}</div>`;

                        tbody.innerHTML += `
                            <tr>
                                <td style="width:70px;">${imgTag}</td>
                                <td>
                                    <h6 class="fw-bold text-dark mb-0">${p.product_name}</h6>
                                    <span class="text-muted small text-truncate d-inline-block" style="max-width:250px;">${p.description || '-'}</span>
                                </td>
                                <td class="text-muted small">${p.category_name || '-'}</td>
                                <td class="text-center fw-bold text-secondary">${price} ฿</td>
                                <td class="text-center">
                                    <span class="badge ${p.stock > 5 ? 'bg-success' : 'bg-warning'} rounded-pill">${p.stock} ชิ้น</span>
                                </td>
                                <td class="text-center" style="width:120px;">
                                    <button class="btn btn-sm btn-outline-primary me-1" onclick="openEditProductModal(${JSON.stringify(p).replace(/"/g, '&quot;')})">
                                        <i class="far fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteProduct(${p.id})">
                                        <i class="far fa-trash-alt"></i>
                                    </button>
                                </td>
                            </tr>
                        `;
                    });
                } else {
                    tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">ไม่พบข้อมูลสินค้าในเซิร์ฟเวอร์</td></tr>';
                }
            }
        }

        async function handleAddCategory(e) {
            e.preventDefault();
            const category_name = document.getElementById('category_name').value.trim();
            
            const res = await AdminAPI.request('../api/admin/products.php?action=add_category', 'POST', {
                category_name: category_name
            });

            if (res.status === 'success') {
                document.getElementById('category_name').value = '';
                Swal.fire('เพิ่มหมวดหมู่สำเร็จ', '', 'success');
                await loadCategories();
            } else {
                Swal.fire('ข้อผิดพลาด', res.message, 'error');
            }
        }

        async function deleteCategory(id) {
            Swal.fire({
                title: 'ยืนยันการลบหมวดหมู่สินค้า?',
                text: "สินค้าในหมวดหมู่นี้จะไม่ถูกลบ แต่หมวดหมู่ของสินค้าเหล่านั้นจะว่างเปล่า",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'ยืนยันการลบ',
                cancelButtonText: 'ยกเลิก'
            }).then(async (result) => {
                if (result.isConfirmed) {
                    const res = await AdminAPI.request('../api/admin/products.php?action=delete_category', 'POST', {
                        id: id
                    });
                    if (res.status === 'success') {
                        Swal.fire('ลบหมวดหมู่สำเร็จ', '', 'success');
                        await loadCategories();
                        await loadProducts();
                    } else {
                        Swal.fire('ข้อผิดพลาด', res.message, 'error');
                    }
                }
            });
        }

        function openAddProductModal() {
            // Reset form
            document.getElementById('product-form').reset();
            document.getElementById('product-id').value = '';
            document.getElementById('productModalLabel').innerText = 'เพิ่มข้อมูลสินค้าชิ้นใหม่';
            
            // Image required for new products
            document.getElementById('product_image_input').setAttribute('required', 'required');

            document.getElementById('keys-status-label').innerText = 'คีย์คงเหลือพร้อมขายขณะนี้: 0 คีย์';
            document.getElementById('manage-keys-section').style.display = 'none';

            const modal = new bootstrap.Modal(document.getElementById('productModal'));
            modal.show();
        }

        async function openEditProductModal(p) {
            // Fill inputs
            document.getElementById('product-id').value = p.id;
            document.getElementById('product_name_input').value = p.product_name;
            document.getElementById('product_category_input').value = p.category_id;
            document.getElementById('product_price_input').value = p.price;
            document.getElementById('product_stock_input').value = p.stock;
            document.getElementById('product_desc_input').value = p.description;
            
            // Reset keys textarea
            document.getElementById('product_keys_input').value = '';

            // Image not required for editing existing products
            document.getElementById('product_image_input').removeAttribute('required');

            document.getElementById('productModalLabel').innerText = `แก้ไขข้อมูลสินค้า #${p.id}`;

            // Load and display keys list
            document.getElementById('manage-keys-section').style.display = 'block';
            await loadProductKeysForEdit(p.id);

            const modal = new bootstrap.Modal(document.getElementById('productModal'));
            modal.show();
        }

        async function loadProductKeysForEdit(productId) {
            const container = document.getElementById('product-keys-list-container');
            container.innerHTML = '<div class="text-center text-muted py-2"><span class="spinner-border spinner-border-sm me-2"></span>กำลังโหลดรายการคีย์...</div>';
            
            const res = await AdminAPI.request('../api/admin/products.php?action=get_product_keys&product_id=' + productId);
            if (res.status === 'success') {
                container.innerHTML = '';
                if (res.data.length > 0) {
                    res.data.forEach(k => {
                        container.innerHTML += `
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <span class="text-monospace fs-7 text-primary text-truncate me-2" style="max-width: 80%; word-break: break-all;">${k.key_data}</span>
                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="deleteProductKey(${k.id}, ${productId})">
                                    <i class="fas fa-trash-alt fs-7"></i>
                                </button>
                            </div>
                        `;
                    });
                    document.getElementById('keys-status-label').innerText = `คีย์คงเหลือพร้อมขายขณะนี้: ${res.data.length} คีย์`;
                    document.getElementById('product_stock_input').value = res.data.length;
                } else {
                    container.innerHTML = '<div class="text-center text-muted py-2">ไม่มีคีย์สินค้าคงเหลือในระบบ</div>';
                    document.getElementById('keys-status-label').innerText = `คีย์คงเหลือพร้อมขายขณะนี้: 0 คีย์`;
                    document.getElementById('product_stock_input').value = 0;
                }
            }
        }

        async function deleteProductKey(keyId, productId) {
            const result = await Swal.fire({
                title: 'ยืนยันการลบคีย์นี้ออกจากสต็อก?',
                text: 'คีย์ข้อมูลชิ้นนี้จะถูกลบออกถาวร และสต็อกสินค้าจะลดลง 1 ชิ้น',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'ลบ',
                cancelButtonText: 'ยกเลิก'
            });
            
            if (result.isConfirmed) {
                const res = await AdminAPI.request('../api/admin/products.php?action=delete_product_key', 'POST', {
                    key_id: keyId
                });
                if (res.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'ลบคีย์สำเร็จ',
                        showConfirmButton: false,
                        timer: 1000
                    });
                    await loadProductKeysForEdit(productId);
                    await loadProducts(); // Reload products to sync main list stock display
                } else {
                    Swal.fire('เกิดข้อผิดพลาด', res.message, 'error');
                }
            }
        }

        window.deleteProductKey = deleteProductKey;

        async function handleProductFormSubmit(e) {
            e.preventDefault();

            const form = document.getElementById('product-form');
            const formData = new FormData(form);
            formData.append('csrf_token', window.csrfToken);

            const isEdit = document.getElementById('product-id').value !== '';
            const actionUrl = isEdit 
                ? '../api/admin/products.php?action=edit' 
                : '../api/admin/products.php?action=add';

            const btn = document.getElementById('btn-product-submit');
            btn.disabled = true;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>กำลังบันทึกข้อมูล...`;

            const res = await AdminAPI.request(actionUrl, 'POST', formData);

            btn.disabled = false;
            btn.innerHTML = `<i class="fas fa-save me-1"></i>บันทึกข้อมูลสินค้า`;

            if (res.status === 'success') {
                bootstrap.Modal.getInstance(document.getElementById('productModal')).hide();
                Swal.fire('บันทึกสินค้าสำเร็จ', '', 'success');
                await loadProducts();
            } else {
                Swal.fire('บันทึกสินค้าล้มเหลว', res.message, 'error');
            }
        }

        async function deleteProduct(id) {
            Swal.fire({
                title: 'ยืนยันที่จะลบสินค้านี้?',
                text: "การกระทำนี้จะลบสินค้าและภาพออกจากระบบถาวร ไม่สามารถย้อนกลับได้",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'ยืนยันลบถาวร',
                cancelButtonText: 'ยกเลิก'
            }).then(async (result) => {
                if (result.isConfirmed) {
                    const res = await AdminAPI.request('../api/admin/products.php?action=delete', 'POST', {
                        id: id
                    });
                    if (res.status === 'success') {
                        Swal.fire('ลบสินค้าสำเร็จ', '', 'success');
                        await loadProducts();
                    } else {
                        Swal.fire('ลบสินค้าล้มเหลว', res.message, 'error');
                    }
                }
            });
        }
    </script>
</body>
</html>
