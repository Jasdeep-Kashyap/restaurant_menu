<?php
// delete served order

require_once '../includes/auth.php';
auth_require(['admin']);
require_once '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: orders.php');
    exit;
}

// verify csrf
csrf_verify();

$id = intval($_POST['order_id'] ?? 0);

if ($id <= 0) {
    header('Location: orders.php?del=error&msg=' . urlencode('Invalid order ID.'));
    exit;
}

try {
    $check = $pdo->prepare("SELECT id, customer_name FROM orders WHERE id = :id");
    $check->execute([':id' =>$id]);
    $row = $check->fetch();

    if (!$row) {
        header('Location: orders.php?del=error&msg=' . urlencode('Order not found.'));
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM orders WHERE id = :id");
    $stmt->execute([':id' =>$id]);

    $name = htmlspecialchars($row['customer_name']);
    header('Location: orders.php?del=success&msg=' . urlencode("Order #{$id} for {$name} marked as served and removed."));
} catch (PDOException $e) {
    error_log('[delete_order] DB error: ' . $e->getMessage());
    header('Location: orders.php?del=error&msg=' . urlencode('A database error occurred. Please try again.'));
}
exit;
?>