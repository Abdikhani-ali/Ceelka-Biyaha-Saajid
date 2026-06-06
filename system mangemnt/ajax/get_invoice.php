<?php
// ajax/get_invoice.php
header('Content-Type: application/json');
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

// Check login session
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

$invoice_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($invoice_id <= 0) {
    echo json_encode(['error' => 'Invalid Invoice ID']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT i.id, i.invoice_number, i.customer_id, i.previous_balance, i.current_amount, i.total_amount, i.status, c.full_name AS customer_name 
        FROM invoices i 
        JOIN customers c ON i.customer_id = c.id 
        WHERE i.id = ?
    ");
    $stmt->execute([$invoice_id]);
    $invoice = $stmt->fetch();

    if ($invoice) {
        if ($invoice['status'] === 'Paid') {
            echo json_encode(['error' => 'This invoice has already been fully PAID.']);
        } else {
            // Calculate sum of already paid amounts for this specific invoice
            $pay_stmt = $pdo->prepare("SELECT SUM(amount_paid) FROM payments WHERE invoice_id = ?");
            $pay_stmt->execute([$invoice_id]);
            $already_paid = (float)$pay_stmt->fetchColumn() ?: 0.00;

            // Compute actual remaining due
            $remaining_due = (float)$invoice['total_amount'] - $already_paid;

            $invoice['already_paid'] = $already_paid;
            $invoice['remaining_due'] = $remaining_due;

            echo json_encode($invoice);
        }
    } else {
        echo json_encode(['error' => 'Invoice not found']);
    }
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
