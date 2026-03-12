<?php
include '../db/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $queue_number = $_POST['queue_number'] ?? null;
    $service = $_POST['service'] ?? null;
    $status = $_POST['status'] ?? null;

    if ($id && $queue_number) {
        // We don't strictly *need* to update the DB if we just want to socket emit,
        // BUT for polling support, we MUST touch the updated_at timestamp.
        try {
            $stmt = $pdo->prepare("UPDATE queues SET updated_at = NOW() WHERE id = :id");
            $stmt->execute(['id' => $id]);
            
            // Log action
            $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_name, action, details, log_date) VALUES ('Admin', 'Queue Called', ?, CURDATE())");
            $logStmt->execute(["Queue $queue_number called for service $service"]);

            // Trigger Pusher
            require_once '../db/pusher_config.php';
            triggerPusherEvent('queue-channel', 'call', [
                'id' => $id,
                'queue_number' => $queue_number,
                'service_type' => $service,
                'status' => $status
            ]);

            echo json_encode([
                'success' => true, 
                'queue_number' => $queue_number,
                'service_type' => $service,
                'status' => $status
            ]);
        } catch (PDOException $e) {
             echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Missing ID']);
    }
}
?>
