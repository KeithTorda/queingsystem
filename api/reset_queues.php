<?php
include '../db/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Option 1: Truncate (Complete reset)
        // $stmt = $pdo->prepare("TRUNCATE TABLE queues"); 
        
        // Option 2: Soft Reset (Mark all as completed/cancelled) - Safer
        // But for a "Reset Day", Truncate is cleaner if we don't care about history.
        // Let's stick to marking as 'completed' or 'cancelled' so we keep history?
        // Actually, user likely wants to clear the *view*.
        // Let's do a logical reset: Update all non-completed to 'cancelled' or just delete them?
        // "Reset Numbers" implies starting from A001. So Truncate is best.
        
        $stmt = $pdo->prepare("TRUNCATE TABLE queues");
        $stmt->execute();
        
        // Trigger Pusher
        require_once '../db/pusher_config.php';
        triggerPusherEvent('queue-channel', 'refresh', ['reset' => true]);

        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}
?>
