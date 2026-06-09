<?php
// database/backup.php
// Programmatic Database Backup Script for E-Commerce Website
// Can be run via CLI or Cron Job: php database/backup.php

// Define connection params (Mirror config in api/db.php)
define('DB_HOST', 'localhost');
define('DB_NAME', 'ecommerce');
define('DB_USER', 'root');
define('DB_PASS', '');

// Set timezone for file naming
date_default_timezone_set('Asia/Bangkok');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

    echo "=== เริ่มทำการสำรองข้อมูลฐานข้อมูล [" . DB_NAME . "] ===\n";

    // 1. Create backups directory if not exists
    $backupDir = __DIR__ . '/backups/';
    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0777, true);
    }

    $backupFileName = 'db_backup_' . date('Y-m-d_H-i-s') . '.sql';
    $backupFilePath = $backupDir . $backupFileName;

    // Open file pointer
    $handle = fopen($backupFilePath, 'w');
    if (!$handle) {
        throw new Exception("ไม่สามารถสร้างไฟล์สำรองข้อมูลในเส้นทาง: " . $backupFilePath);
    }

    // Write metadata header
    fwrite($handle, "-- Antigravity Shop Automatic Database Backup\n");
    fwrite($handle, "-- วันที่สำรองข้อมูล: " . date('Y-m-d H:i:s') . " (ICT)\n");
    fwrite($handle, "-- Host: " . DB_HOST . "\n");
    fwrite($handle, "-- Database: " . DB_NAME . "\n\n");
    fwrite($handle, "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n");
    fwrite($handle, "USE `" . DB_NAME . "`;\n\n");
    fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

    // 2. Fetch all tables
    $stmtTables = $pdo->query("SHOW TABLES");
    $tables = $stmtTables->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $table) {
        echo "- กำลังสำรองตาราง: $table...\n";
        
        fwrite($handle, "-- -----------------------------------------------------\n");
        fwrite($handle, "-- โครงสร้างตารางสำหรับ: `$table`\n");
        fwrite($handle, "-- -----------------------------------------------------\n");
        fwrite($handle, "DROP TABLE IF EXISTS `$table`;\n");

        // Get SHOW CREATE TABLE
        $stmtCreate = $pdo->query("SHOW CREATE TABLE `$table`");
        $createRow = $stmtCreate->fetch();
        $createSql = $createRow['Create Table'];
        fwrite($handle, $createSql . ";\n\n");

        // Get Rows
        $stmtRows = $pdo->query("SELECT * FROM `$table`");
        $rows = $stmtRows->fetchAll();

        if (count($rows) > 0) {
            fwrite($handle, "-- ดัมพ์ข้อมูลสำหรับตาราง: `$table`\n");
            foreach ($rows as $row) {
                $keys = array_map(function($key) { return "`$key`"; }, array_keys($row));
                $values = [];
                
                foreach ($row as $value) {
                    if ($value === null) {
                        $values[] = "NULL";
                    } else {
                        // Secure escaping for SQL string literals
                        $values[] = $pdo->quote($value);
                    }
                }

                $insertSql = "INSERT INTO `$table` (" . implode(', ', $keys) . ") VALUES (" . implode(', ', $values) . ");\n";
                fwrite($handle, $insertSql);
            }
            fwrite($handle, "\n");
        }
    }

    fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
    fclose($handle);

    echo "✓ สำรองข้อมูลลงไฟล์สำเร็จ: backups/$backupFileName\n";

    // 3. Automated rotation: Keep last 7 backups, delete older ones
    echo "- กำลังลบไฟล์สำรองข้อมูลที่เก่ากว่า 7 วันเพื่อป้องกันการใช้พื้นที่ดิสก์เกินกำหนด...\n";
    $files = glob($backupDir . 'db_backup_*.sql');
    $now = time();
    $retentionPeriod = 7 * 24 * 60 * 60; // 7 days in seconds

    foreach ($files as $file) {
        if (is_file($file)) {
            if ($now - filemtime($file) > $retentionPeriod) {
                unlink($file);
                echo "  ลบไฟล์เก่า: " . basename($file) . "\n";
            }
        }
    }

    echo "=== กระบวนการสำรองข้อมูลเสร็จสมบูรณ์ ===\n";

} catch (Exception $e) {
    echo "✗ เกิดข้อผิดพลาดขณะสำรองข้อมูล: " . $e->getMessage() . "\n";
}

/*
--------------------------------------------------------------------------------
คู่มือการตั้งค่าการสำรองข้อมูลอัตโนมัติ (Automated Cron Job / Task Scheduler)
--------------------------------------------------------------------------------
1. ระบบปฏิบัติการ Linux (cPanel / DirectAdmin / Ubuntu Server):
   ตั้งค่า Cron Job ผ่านแถบเมนูในระบบจัดการโฮสติ้ง หรือรันคำสั่ง crontab -e:
   
   # รันสำรองข้อมูลฐานข้อมูลในเวลา 02:00 น. ของทุกๆ วัน
   0 2 * * * php /var/www/html/database/backup.php > /dev/null 2>&1

2. ระบบปฏิบัติการ Windows Server:
   ตั้งค่าผ่าน Windows Task Scheduler:
   - Action: Start a Program
   - Program/script: C:\xampp\php\php.exe (หรือที่อยู่ของไฟล์ php.exe ในเครื่อง)
   - Add arguments (optional): C:\xampp\htdocs\test\database\backup.php
   - Trigger: Daily at 02:00 AM
*/
