<?php
require_once '../db/db.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

// Check if user is cashier
if (!isset($_SESSION['admin_id']) || ($_SESSION['admin_role'] ?? 'admin') !== 'cashier') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $id = $_POST['id'] ?? null;

    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing ID']);
        exit;
    }

    // Verify order number exists
    $checkStmt = $pdo->prepare("SELECT order_number, queue_number FROM queues WHERE id = ? AND order_number IS NOT NULL");
    $checkStmt->execute([$id]);
    $queue = $checkStmt->fetch();

    if (!$queue) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Order number not found']);
        exit;
    }

    // Log action (order number is already visible to admin, this just confirms it)
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_name, action, details, log_date) VALUES (?, 'Order Shown to Admin', ?, CURDATE())");
    $logStmt->execute([$_SESSION['admin_username'], "Order number {$queue['order_number']} confirmed for queue {$queue['queue_number']}"]);

    // Trigger Pusher to refresh admin dashboard
    require_once '../db/pusher_config.php';
    triggerPusherEvent('queue-channel', 'refresh', ['id' => $id, 'order_shown' => true]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
