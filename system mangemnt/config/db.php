<?php
// config/db.php

$host = 'localhost';
$user = 'root';
$pass = ''; // Default for local MySQL (XAMPP, Wamp, etc.)
$dbname = 'saajid_water_billing';

try {
    // Attempt to connect to the specific database
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbname`");

    // Check if tables exist, if not import schema.sql
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'settings'");
    if ($tableCheck->rowCount() == 0) {
        // Read and execute schema.sql
        $schemaPath = dirname(__DIR__) . '/database/schema.sql';
        if (file_exists($schemaPath)) {
            $sql = file_get_contents($schemaPath);
            // Remove comments
            $sql = preg_replace('/--.*\n/', '', $sql);
            // Split by semicolon, filter out empty elements, and execute
            $queries = array_filter(array_map('trim', explode(';', $sql)));
            foreach ($queries as $query) {
                if (!empty($query)) {
                    $pdo->exec($query);
                }
            }
        }
    }

    // Check if reports table exists, if not create it dynamically
    $reportsCheck = $pdo->query("SHOW TABLES LIKE 'reports'");
    if ($reportsCheck->rowCount() == 0) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `reports` (
              `id` INT AUTO_INCREMENT PRIMARY KEY,
              `report_type` VARCHAR(100) NOT NULL,
              `generated_by` INT NOT NULL,
              `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    // Double check if admin user exists, if not create one
    $adminCheck = $pdo->query("SELECT id FROM users WHERE username = 'admin'");
    if ($adminCheck->rowCount() == 0) {
        $hashedPassword = password_hash('adminpassword', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, email, phone, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            'admin',
            $hashedPassword,
            'System Administrator',
            'admin@ceelkasaajid.com',
            '+252 61 5550000',
            'Admin',
            'Active'
        ]);
    }

} catch (PDOException $e) {
    die("Database Connection Error: " . $e->getMessage());
}
?>
