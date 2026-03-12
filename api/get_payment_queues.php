<?php
require_once '../db/db.php';

header('Content-Type: application/json');

try {
    // Get queues in payment status
    $sql = "SELECT q.*, s.name as service_type 
            FROM queues q 
            LEFT JOIN services s ON q.service_id = s.id 
            WHERE q.status = 'payment' AND DATE(q.created_at) = CURDATE()
            ORDER BY q.created_at ASC";
    
    $stmt = $pdo->query($sql);
    $queues = $stmt->fetchAll();
    
    // Stats
    $statsSql = "SELECT 
                    COUNT(*) as payment,
                    SUM(CASE WHEN receipt_number IS NOT NULL THEN 1 ELSE 0 END) as with_receipt,
                    SUM(CASE WHEN receipt_number IS NOT NULL THEN 1 ELSE 0 END) as ready_for_order
                 FROM queues 
                 WHERE status = 'payment' AND DATE(created_at) = CURDATE()";
    $stats = $pdo->query($statsSql)->fetch();
    
    echo json_encode([
        'success' => true, 
        'queues' => $queues,
        'stats' => $stats
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
