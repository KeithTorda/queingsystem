<?php
require_once '../db/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

try {
    $columns = isset($_POST['columns']) ? implode(',', $_POST['columns']) : 'queue_number,client_name,service_type,status';

    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('monitor_columns', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    $stmt->execute([$columns, $columns]);

    // Log the action
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_name, action, details, log_date) VALUES ('Admin', 'Settings Updated', ?, CURDATE())");
    $logStmt->execute(["Monitor columns updated to: $columns"]);

    // Trigger Pusher
    require_once '../db/pusher_config.php';
    triggerPusherEvent('queue-channel', 'refresh', ['settings' => true]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
