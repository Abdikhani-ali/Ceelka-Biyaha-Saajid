<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=saajid_water_billing', 'root', '');
    $pdo->exec("ALTER TABLE customers ADD COLUMN customer_type ENUM('metered', 'non_metered') NOT NULL DEFAULT 'metered' AFTER address");
    $pdo->exec("ALTER TABLE customers ADD COLUMN fixed_price DECIMAL(10,2) NULL AFTER meter_number");
    $pdo->exec("ALTER TABLE customers MODIFY COLUMN meter_number VARCHAR(50) NULL UNIQUE");
    echo "Success\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
