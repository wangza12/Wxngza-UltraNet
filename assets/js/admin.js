/* assets/js/admin.js */

// Check if user is admin before running script (Redirect to home if not admin)
async function verifyAdminAccess() {
    try {
        const res = await fetch('../api/profile.php?check=session');
        const result = await res.json();
        if (result.status !== 'success' || result.data.user.role !== 'admin') {
            window.location.href = '../login.html';
        } else {
            window.adminUser = result.data.user;
            window.csrfToken = result.data.csrf_token;
            
            // Render basic admin details if elements exist
            const adminName = document.getElementById('admin-profile-name');
            if (adminName) adminName.innerText = window.adminUser.firstname;
        }
    } catch (e) {
        window.location.href = '../login.html';
    }
}

// Global helper for admin API requests
const AdminAPI = {
    async request(url, method = 'GET', data = null) {
        const headers = {
            'Accept': 'application/json'
        };

        let body = null;
        if (data) {
            if (data instanceof FormData) {
                body = data;
                if (window.csrfToken) {
                    body.append('csrf_token', window.csrfToken);
                }
            } else {
                headers['Content-Type'] = 'application/json';
                if (window.csrfToken) {
                    data.csrf_token = window.csrfToken;
                }
                body = JSON.stringify(data);
            }
        }

        try {
            const response = await fetch(url, { method, headers, body });
            if (response.status === 401 || response.status === 403) {
                Swal.fire('สิทธิ์ถูกปฏิเสธ', 'กรุณาเข้าสู่ระบบด้วยสิทธิ์ผู้ดูแลระบบ', 'error').then(() => {
                    window.location.href = '../login.html';
                });
                return { status: 'error', message: 'Unauthorized' };
            }
            return await response.json();
        } catch (error) {
            console.error(`Admin API Error (${url}):`, error);
            return { status: 'error', message: 'การเชื่อมต่อระบบล้มเหลว' };
        }
    }
};

// Start script verification
document.addEventListener('DOMContentLoaded', () => {
    verifyAdminAccess();
});
