<?php
// ajax/get_customer.php
header('Content-Type: application/json');
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

// Check login session
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

$customer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($customer_id <= 0) {
    echo json_encode(['error' => 'Invalid Customer ID']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, full_name, phone_number, address, customer_type, fixed_price, meter_number, balance, prev_reading, status FROM customers WHERE id = ?");
    $stmt->execute([$customer_id]);
    $customer = $stmt->fetch();

    if ($customer) {
        if ($customer['status'] !== 'Active') {
            echo json_encode(['error' => 'Selected customer is Inactive. Please activate their profile first.']);
        } else {
            echo json_encode($customer);
        }
    } else {
        echo json_encode(['error' => 'Customer not found']);
    }
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
