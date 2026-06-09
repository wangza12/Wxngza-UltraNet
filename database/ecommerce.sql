-- E-Commerce Database Schema and Seed Data
CREATE DATABASE IF NOT EXISTS `ecommerce` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ecommerce`;

-- 1. users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    firstname VARCHAR(100),
    lastname VARCHAR(100),
    email VARCHAR(255) UNIQUE,
    phone VARCHAR(20),
    password VARCHAR(255),
    role ENUM('customer','admin') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. categories Table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. products Table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    product_name VARCHAR(255),
    description TEXT,
    price DECIMAL(10,2),
    stock INT DEFAULT 0,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. cart Table
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    product_id INT,
    quantity INT,
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. orders Table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    total_price DECIMAL(10,2),
    status ENUM('pending', 'paid', 'shipping', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. order_items Table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    quantity INT,
    price DECIMAL(10,2),
    product_data TEXT DEFAULT NULL,
    FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. payments Table
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    slip_image VARCHAR(255),
    transaction_ref VARCHAR(100),
    payer_name VARCHAR(255),
    amount DECIMAL(10,2),
    verified_at DATETIME,
    status ENUM('waiting', 'approved', 'rejected') DEFAULT 'waiting',
    auto_verify_status ENUM('pending', 'verified', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. reviews Table
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    product_id INT,
    rating INT,
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. product_keys Table
CREATE TABLE IF NOT EXISTS product_keys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    key_data TEXT NOT NULL,
    order_item_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY(order_item_id) REFERENCES order_items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed Data
-- Default Users (Password: admin1234)
INSERT INTO users (firstname, lastname, email, phone, password, role) VALUES
('ผู้ดูแลระบบ', 'สูงสุด', 'admin@example.com', '0812345678', '$2y$10$suUoJ.TqvZoiQS2JMDLVOOoJM/UFtmk1ywktjFFVd2WB8STxemU6C', 'admin'),
('สมชาย', 'ใจดี', 'customer@example.com', '0898765432', '$2y$10$suUoJ.TqvZoiQS2JMDLVOOoJM/UFtmk1ywktjFFVd2WB8STxemU6C', 'customer');

-- Categories
INSERT INTO categories (id, category_name) VALUES
(1, 'แพ็กเกจ VPN');

-- Products
INSERT INTO products (id, category_id, product_name, description, price, stock, image) VALUES
(1, 1, 'VPN แพ็กเกจ 7 วัน', 'แพ็กเกจเริ่มต้นใช้งาน 7 วันเต็มความเร็วสูง, ไม่จำกัดปริมาณข้อมูล, เข้าถึงทุกเว็บไซต์และแอปพลิเคชันอย่างปลอดภัย, รองรับทุกเครือข่ายมือถือและ WiFi', 20.00, 5, ''),
(2, 1, 'VPN แพ็กเกจ 1 เดือน (30 วัน)', 'แพ็กเกจยอดนิยม คุ้มค่าสปีดเต็มสปีด ใช้งานได้ 30 วัน, ความเร็วสูงพิเศษ, ปลดล็อกการบล็อกเว็บ, ปกป้องความเป็นส่วนตัวสูงสุด, ดูแลช่วยเหลือตลอดการใช้งาน', 50.00, 5, ''),
(3, 1, 'VPN แพ็กเกจ 4 เดือน (120 วัน)', 'แพ็กเกจสุดคุ้มค่าที่สุดเฉลี่ยราคาถูกมาก ใช้งานยาวนาน 120 วัน, เชื่อมต่อเสถียร Uptime 99.99%, ต่ออายุง่ายดาย, ใช้งานต่อเนื่องไม่มีสะดุด', 190.00, 5, ''),
(4, 1, 'VPN แพ็กเกจ 1 ปี (365 วัน)', 'แพ็กเกจระยะยาวคุ้มค่าระดับสูงสุด ใช้งานเต็มอิ่ม 365 วัน, ความเร็วอินเทอร์เน็ตสูงสุด, แบนด์วิดท์ไม่จำกัด, เหมาะสำหรับการใช้งานระยะยาวและสตรีมมิ่ง 4K/8K', 500.00, 5, '');

-- Product Keys
INSERT INTO product_keys (product_id, key_data) VALUES
(1, 'ULTRANET-7D-E9X4-K8J2-P5Q9'),
(1, 'ULTRANET-7D-L1M7-R3Y6-T2D8'),
(1, 'ULTRANET-7D-F5G9-H4K8-J3N7'),
(1, 'ULTRANET-7D-X5W9-V4D1-J3K6'),
(1, 'ULTRANET-7D-A8M3-L4B9-C2T7'),
(2, 'ULTRANET-1M-P9Q4-B2N5-C7M8'),
(2, 'ULTRANET-1M-L1R8-S3D7-T9P4'),
(2, 'ULTRANET-1M-W2V5-K8M4-P9X1'),
(2, 'ULTRANET-1M-K4D2-M8Y6-N3B1'),
(2, 'ULTRANET-1M-P9W4-F3R7-J2L9'),
(3, 'ULTRANET-4M-H8J4-K2L9-P3Q7'),
(3, 'ULTRANET-4M-G5N9-B4M8-C7L1'),
(3, 'ULTRANET-4M-A2D8-S4P9-T3W5'),
(3, 'ULTRANET-4M-D8F2-J3K6-P1L9'),
(3, 'ULTRANET-4M-V9N4-M2K8-B4C5'),
(4, 'ULTRANET-1Y-Z9X4-V8B2-N1M7'),
(4, 'ULTRANET-1Y-P5Q8-K9J4-L3T7'),
(4, 'ULTRANET-1Y-G2M5-H7K8-J3D9'),
(4, 'ULTRANET-1Y-K9D4-L3M2-T5W7'),
(4, 'ULTRANET-1Y-X2R8-S4P9-V3N5');

-- Reviews
INSERT INTO reviews (user_id, product_id, rating, comment) VALUES
(2, 1, 5, 'ใช้งานดีมากครับ เร็วแรง ไม่หลุด เล่นเกมลื่น ดูหนัง 4K ได้สบาย'),
(2, 2, 5, 'เสถียรที่สุดเท่าที่เคยใช้มา ต่อเนื่องไม่มีสะดุด แนะนำเลยครับสำหรับคนอยากทะลุบล็อกเว็บ'),
(2, 3, 5, 'ทีมงานดูแลดีมาก ตอบคำถามไว คุ้มค่าที่สุด เฉลี่ยวันละไม่กี่บาทเองครับ');
