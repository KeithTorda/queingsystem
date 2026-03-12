<?php
require_once '../db/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

try {
    $clientName = $_POST['client_name'] ?? '';
    $serviceId = $_POST['service_id'] ?? 1; // Default to first service
    $priorityType = $_POST['priority_type'] ?? 'regular';

    // Fetch service prefix
    $stmt = $pdo->prepare("SELECT prefix FROM services WHERE id = ?");
    $stmt->execute([$serviceId]);
    $service = $stmt->fetch();
    $prefix = $service ? $service['prefix'] : 'A';

    // Generate new queue number (e.g., E-001)
    // Get the latest sequence number for this service today
    $stmt = $pdo->prepare("SELECT MAX(sequence_number) FROM queues WHERE service_id = ? AND DATE(created_at) = CURDATE()");
    $stmt->execute([$serviceId]);
    $maxSeq = $stmt->fetchColumn();
    
    $nextSeq = ($maxSeq >= 20) ? 1 : $maxSeq + 1;
    
    // Format queue number: E-001
    // If priority, we can add a flag in the DB or prefix it. User asked for a 'p' on the ticket.
    $queueNumber = $prefix . '-' . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);

    $stmt = $pdo->prepare("INSERT INTO queues (queue_number, sequence_number, client_name, service_id, priority_type, status) VALUES (?, ?, ?, ?, ?, 'waiting')");
    $stmt->execute([$queueNumber, $nextSeq, $clientName, $serviceId, $priorityType]);

    // Log the activity
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_name, action, details, log_date) VALUES ('System', 'Queue Created', ?, CURDATE())");
    $logStmt->execute(["Queue $queueNumber created for service ID $serviceId"]);

    // Trigger Pusher
    require_once '../db/pusher_config.php';
    triggerPusherEvent('queue-channel', 'refresh', ['message' => 'New queue created']);

    echo json_encode([
        'success' => true, 
        'queue_number' => $queueNumber, 
        'priority_type' => $priorityType,
        'id' => $pdo->lastInsertId()
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
