<?php
require_once '../db/db.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

try {
    $id = $_POST['id'] ?? null;
    $status = $_POST['status'] ?? null;
    $copies_requested = $_POST['copies_requested'] ?? null;
    $num_requests = $_POST['num_requests'] ?? null;

    if (!$id || !$status) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing ID or Status']);
        exit;
    }

    $validStatuses = ['waiting', 'verification', 'payment', 'printing', 'auth', 'releasing', 'completed', 'cancelled'];
    if (!in_array($status, $validStatuses)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid Status']);
        exit;
    }

    // If moving to payment, save both certification and request counts
    if ($status === 'payment' && ($copies_requested !== null || $num_requests !== null)) {
        $stmt = $pdo->prepare("UPDATE queues SET status = ?, copies_requested = ?, num_requests = ? WHERE id = ?");
        $stmt->execute([$status, $copies_requested ?? 0, $num_requests ?? 0, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE queues SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
    }

    // Fetch queue details for logging and notification
    $qStmt = $pdo->prepare("SELECT q.queue_number, s.name as service_type FROM queues q LEFT JOIN services s ON q.service_id = s.id WHERE q.id = ?");
    $qStmt->execute([$id]);
    $queue = $qStmt->fetch();
    $queueNumber = $queue['queue_number'];
    $serviceType = $queue['service_type'] ?? '';

    // Log action
    $logDetails = "Queue $queueNumber moved to status $status";
    if ($status === 'payment' && ($copies_requested !== null || $num_requests !== null)) {
        $logDetails .= " (Certifications: " . ($copies_requested ?? 0) . ", Requests: " . ($num_requests ?? 0) . ")";
    }
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_name, action, details, log_date) VALUES (?, 'Status Update', ?, CURDATE())");
    $adminName = $_SESSION['admin_username'] ?? 'Admin';
    $logStmt->execute([$adminName, $logDetails]);

    // Trigger Pusher
    require_once '../db/pusher_config.php';
    triggerPusherEvent('queue-channel', 'refresh', ['id' => $id, 'status' => $status]);
    
    // If status is completed, also trigger a "call" event to show completion notification on monitor
    if ($status === 'completed') {
        triggerPusherEvent('queue-channel', 'call', [
            'id' => $id,
            'queue_number' => $queueNumber,
            'service_type' => $serviceType,
            'status' => 'completed'
        ]);
    }

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
