<?php
require_once '../db/db.php';
session_start();

header('Content-Type: application/json');

// Check if user is cashier
if (!isset($_SESSION['admin_id']) || ($_SESSION['admin_role'] ?? 'admin') !== 'cashier') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$date = $_GET['date'] ?? date('Y-m-d');
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;

try {
    // Get transactions that went through payment status (processed by cashier)
    $sql = "SELECT q.*, s.name as service_type 
            FROM queues q 
            LEFT JOIN services s ON q.service_id = s.id 
            WHERE DATE(q.created_at) = ? 
            AND q.status IN ('payment', 'printing', 'auth', 'releasing', 'completed')
            ORDER BY q.updated_at DESC 
            LIMIT ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$date, $limit]);
    $transactions = $stmt->fetchAll();
    
    // Get summary stats
    $statsSql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN receipt_number IS NOT NULL THEN 1 ELSE 0 END) as with_receipt,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                 FROM queues 
                 WHERE DATE(created_at) = ? 
                 AND status IN ('payment', 'printing', 'auth', 'releasing', 'completed')";
    $statsStmt = $pdo->prepare($statsSql);
    $statsStmt->execute([$date]);
    $stats = $statsStmt->fetch();
    
    echo json_encode([
        'success' => true, 
        'transactions' => $transactions,
        'stats' => $stats
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
