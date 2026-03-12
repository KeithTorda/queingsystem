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

    // Check if queue has receipt number
    $checkStmt = $pdo->prepare("SELECT receipt_number, queue_number FROM queues WHERE id = ? AND status = 'payment'");
    $checkStmt->execute([$id]);
    $queue = $checkStmt->fetch();

    if (!$queue) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Queue not found or not in payment status']);
        exit;
    }

    if (!$queue['receipt_number']) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Receipt number is required']);
        exit;
    }

    // Generate order number (format: ORD-YYYYMMDD-XXX)
    $datePrefix = date('Ymd');
    $stmt = $pdo->prepare("SELECT MAX(CAST(SUBSTRING_INDEX(order_number, '-', -1) AS UNSIGNED)) as max_num 
                           FROM queues 
                           WHERE order_number LIKE ? AND DATE(created_at) = CURDATE()");
    $stmt->execute(["ORD-$datePrefix-%"]);
    $maxNum = $stmt->fetchColumn() ?: 0;
    $nextNum = $maxNum + 1;
    $orderNumber = "ORD-$datePrefix-" . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

    // Update order number
    $updateStmt = $pdo->prepare("UPDATE queues SET order_number = ? WHERE id = ?");
    $updateStmt->execute([$orderNumber, $id]);

    // Log action
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_name, action, details, log_date) VALUES (?, 'Order Generated', ?, CURDATE())");
    $logStmt->execute([$_SESSION['admin_username'], "Order number $orderNumber generated for queue {$queue['queue_number']}"]);

    // Trigger Pusher
    require_once '../db/pusher_config.php';
    triggerPusherEvent('queue-channel', 'refresh', ['id' => $id]);

    echo json_encode([
        'success' => true,
        'order_number' => $orderNumber
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
