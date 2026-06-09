/* assets/js/app.js */

// Global API Helper
const API = {
    csrfToken: '',

    // Fetch CSRF Token and current session info
    async init() {
        try {
            const res = await fetch('api/profile.php?check=session');
            const result = await res.json();
            if (result.status === 'success') {
                this.csrfToken = result.data.csrf_token;
                window.currentUser = result.data.user;
            }
        } catch (err) {
            console.error("Failed to initialize session:", err);
        }
        Navbar.update();
        Cart.init();
    },

    async request(url, method = 'GET', data = null) {
        const headers = {
            'Accept': 'application/json'
        };

        let body = null;
        if (data) {
            if (data instanceof FormData) {
                body = data;
                if (this.csrfToken) {
                    body.append('csrf_token', this.csrfToken);
                }
            } else {
                headers['Content-Type'] = 'application/json';
                if (this.csrfToken) {
                    data.csrf_token = this.csrfToken;
                }
                body = JSON.stringify(data);
            }
        }

        try {
            const response = await fetch(url, { method, headers, body });
            const result = await response.json();
            if (!response.ok && response.status === 401) {
                // If unauthorized, redirect to login if we aren't already there
                if (!window.location.pathname.includes('login.html')) {
                    window.location.href = 'login.html';
                }
            }
            return result;
        } catch (error) {
            console.error(`API Error (${url}):`, error);
            return { status: 'error', message: 'การเชื่อมต่อระบบล้มเหลว กรุณาลองใหม่อีกครั้ง' };
        }
    }
};

// Navbar controller
const Navbar = {
    update() {
        const navAuth = document.getElementById('navbar-auth-section');
        if (!navAuth) return;

        const cartCount = Cart.getCount();
        const cartBadge = `<span class="badge bg-danger rounded-pill cart-badge" id="cart-badge">${cartCount}</span>`;

        if (window.currentUser) {
            const user = window.currentUser;
            const adminLink = user.role === 'admin'
                ? `<li class="nav-item"><a class="nav-link text-warning" href="admin/dashboard.php"><i class="fas fa-user-shield me-1"></i>แผงผู้ดูแลระบบ</a></li>`
                : '';

            navAuth.innerHTML = `
                ${adminLink}
                <li class="nav-item">
                    <a class="nav-link position-relative me-3" href="cart.html">
                        <i class="fas fa-shopping-cart"></i> ตะกร้า
                        ${cartCount > 0 ? cartBadge : ''}
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user-circle me-1"></i> สวัสดี, ${user.firstname}
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end bg-dark border-secondary" aria-labelledby="userDropdown">
                        <li><a class="dropdown-item text-white hover-accent" href="checkout.html"><i class="fas fa-history me-2 text-info"></i>ประวัติการสั่งซื้อ</a></li>
                        <li><hr class="dropdown-divider border-secondary"></li>
                        <li><a class="dropdown-item text-danger" href="#" id="btn-logout"><i class="fas fa-sign-out-alt me-2"></i>ออกจากระบบ</a></li>
                    </ul>
                </li>
            `;

            // Attach logout listener
            const btnLogout = document.getElementById('btn-logout');
            if (btnLogout) {
                btnLogout.addEventListener('click', async (e) => {
                    e.preventDefault();
                    const res = await API.request('api/logout.php', 'POST', {});
                    if (res.status === 'success') {
                        window.currentUser = null;
                        Cart.clearLocal();
                        Swal.fire({
                            icon: 'success',
                            title: 'ออกจากระบบสำเร็จ',
                            showConfirmButton: false,
                            timer: 1500
                        }).then(() => {
                            window.location.href = 'index.html';
                        });
                    }
                });
            }
        } else {
            navAuth.innerHTML = `
                <li class="nav-item">
                    <a class="nav-link position-relative me-3" href="cart.html">
                        <i class="fas fa-shopping-cart"></i> ตะกร้า
                        ${cartCount > 0 ? cartBadge : ''}
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link me-2" href="login.html"><i class="fas fa-sign-in-alt me-1"></i> เข้าสู่ระบบ</a>
                </li>
                <li class="nav-item">
                    <a class="btn btn-premium btn-sm mt-1" href="register.html"><i class="fas fa-user-plus me-1"></i> สมัครสมาชิก</a>
                </li>
            `;
        }
    }
};

// Cart controller
const Cart = {
    items: [],

    init() {
        if (window.currentUser) {
            this.syncServer();
        } else {
            this.loadLocal();
        }
    },

    loadLocal() {
        try {
            this.items = JSON.parse(localStorage.getItem('cart')) || [];
        } catch (e) {
            this.items = [];
        }
        this.updateBadge();
    },

    saveLocal() {
        localStorage.setItem('cart', JSON.stringify(this.items));
        this.updateBadge();
    },

    clearLocal() {
        localStorage.removeItem('cart');
        this.items = [];
        this.updateBadge();
    },

    async syncServer() {
        // Fetch cart from DB
        const res = await API.request('api/cart.php?action=get');
        if (res.status === 'success') {
            this.items = res.data.map(item => ({
                product_id: parseInt(item.product_id),
                quantity: parseInt(item.quantity)
            }));
            this.updateBadge();
            // If local cart has items, sync them to DB
            const local = JSON.parse(localStorage.getItem('cart')) || [];
            if (local.length > 0) {
                for (const item of local) {
                    await API.request('api/cart.php?action=add', 'POST', {
                        product_id: item.product_id,
                        quantity: item.quantity
                    });
                }
                localStorage.removeItem('cart');
                this.syncServer();
            }
        }
    },

    async add(productId, quantity = 1) {
        productId = parseInt(productId);
        quantity = parseInt(quantity);

        if (window.currentUser) {
            const res = await API.request('api/cart.php?action=add', 'POST', {
                product_id: productId,
                quantity: quantity
            });
            if (res.status === 'success') {
                await this.syncServer();
                Swal.fire({
                    icon: 'success',
                    title: 'เพิ่มสินค้าลงตะกร้าสำเร็จ',
                    showConfirmButton: false,
                    timer: 1000
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'ข้อผิดพลาด',
                    text: res.message
                });
            }
        } else {
            const index = this.items.findIndex(item => item.product_id === productId);
            if (index > -1) {
                this.items[index].quantity += quantity;
            } else {
                this.items.push({ product_id: productId, quantity });
            }
            this.saveLocal();
            Navbar.update();
            Swal.fire({
                icon: 'success',
                title: 'เพิ่มสินค้าลงตะกร้าสำเร็จ (แบบเกสต์)',
                showConfirmButton: false,
                timer: 1000
            });
        }
    },

    async updateQuantity(productId, quantity) {
        productId = parseInt(productId);
        quantity = parseInt(quantity);
        if (quantity <= 0) return this.remove(productId);

        if (window.currentUser) {
            const res = await API.request('api/cart.php?action=update', 'POST', {
                product_id: productId,
                quantity: quantity
            });
            if (res.status === 'success') {
                await this.syncServer();
                if (typeof renderCart === 'function') renderCart();
            }
        } else {
            const index = this.items.findIndex(item => item.product_id === productId);
            if (index > -1) {
                this.items[index].quantity = quantity;
                this.saveLocal();
                if (typeof renderCart === 'function') renderCart();
            }
        }
    },

    async remove(productId) {
        productId = parseInt(productId);
        if (window.currentUser) {
            const res = await API.request('api/cart.php?action=remove', 'POST', {
                product_id: productId
            });
            if (res.status === 'success') {
                await this.syncServer();
                if (typeof renderCart === 'function') renderCart();
            }
        } else {
            this.items = this.items.filter(item => item.product_id !== productId);
            this.saveLocal();
            if (typeof renderCart === 'function') renderCart();
        }
    },

    getCount() {
        return this.items.reduce((sum, item) => sum + item.quantity, 0);
    },

    updateBadge() {
        const badge = document.getElementById('cart-badge');
        if (badge) {
            const count = this.getCount();
            if (count > 0) {
                badge.innerText = count;
                badge.style.display = 'inline';
            } else {
                badge.style.display = 'none';
            }
        } else {
            Navbar.update();
        }
    }
};

// Ratings Builder Utility
function getRatingStarsHtml(rating) {
    const percent = (rating / 5) * 100;
    return `
        <div class="stars-outer" title="${rating} / 5">
            <div class="stars-inner" style="width: ${percent}%"></div>
        </div>
    `;
}

// Global page initializer
document.addEventListener('DOMContentLoaded', () => {
    API.init();
});
