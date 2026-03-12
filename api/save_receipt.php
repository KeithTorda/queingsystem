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
    $receiptNumber = $_POST['receipt_number'] ?? null;

    if (!$id || !$receiptNumber) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing ID or Receipt Number']);
        exit;
    }

    // Check if receipt already exists (before update) for logging
    $checkStmt = $pdo->prepare("SELECT queue_number, receipt_number FROM queues WHERE id = ? AND status = 'payment'");
    $checkStmt->execute([$id]);
    $queueData = $checkStmt->fetch();
    
    if (!$queueData) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Queue not found or not in payment status']);
        exit;
    }
    
    $queueNumber = $queueData['queue_number'];
    $existingReceipt = $queueData['receipt_number'];
    
    // Update receipt number and set order_number to same as receipt_number
    $stmt = $pdo->prepare("UPDATE queues SET receipt_number = ?, order_number = ? WHERE id = ? AND status = 'payment'");
    $stmt->execute([$receiptNumber, $receiptNumber, $id]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Queue not found or not in payment status']);
        exit;
    }

    // Log action
    $actionText = $existingReceipt ? 'Receipt Updated' : 'Receipt Saved';
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_name, action, details, log_date) VALUES (?, ?, ?, CURDATE())");
    $logStmt->execute([$_SESSION['admin_username'], $actionText, "Receipt/Order $receiptNumber saved for queue $queueNumber"]);

    // Trigger Pusher
    require_once '../db/pusher_config.php';
    triggerPusherEvent('queue-channel', 'refresh', ['id' => $id]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
