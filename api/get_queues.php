<?php
require_once '../db/db.php';

header('Content-Type: application/json');

try {
    // Determine what to fetch
    // If 'active' param is present, fetch non-completed queues
    // If 'all' param, fetch everything today
    
    $sql = "SELECT q.*, s.name as service_type 
            FROM queues q 
            LEFT JOIN services s ON q.service_id = s.id 
            WHERE DATE(q.created_at) = CURDATE() AND q.status != 'completed' AND q.status != 'cancelled' 
            ORDER BY q.created_at ASC";
    
    // For monitor, we might want grouped by status.
    // But for simplicity, let's return a flat list and let JS group it.
    
    $stmt = $pdo->query($sql);
    $queues = $stmt->fetchAll();
    
    // Fetch Stats for today
    $statsSql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'waiting' THEN 1 ELSE 0 END) as waiting,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
                 FROM queues 
                 WHERE DATE(created_at) = CURDATE()";
    $stats = $pdo->query($statsSql)->fetch();

    // Fetch the single most recently updated queue (for polling bell support)
    $lastCalledSql = "SELECT q.id, q.queue_number, s.name as service_type, q.status, q.updated_at 
                      FROM queues q 
                      LEFT JOIN services s ON q.service_id = s.id 
                      WHERE DATE(q.created_at) = CURDATE() 
                      ORDER BY q.updated_at DESC LIMIT 1";
    $lastCalled = $pdo->query($lastCalledSql)->fetch();
    
    echo json_encode([
        'success' => true, 
        'queues' => $queues,
        'stats' => $stats,
        'last_called' => $lastCalled
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
