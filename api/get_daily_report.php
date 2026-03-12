<?php
require_once '../db/db.php';

header('Content-Type: application/json');

$date = $_GET['date'] ?? date('Y-m-d');

try {
    // Summary data
    $summaryStmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM queues WHERE DATE(created_at) = ? GROUP BY status");
    $summaryStmt->execute([$date]);
    $summaryData = $summaryStmt->fetchAll();
    
    $summary = ['total' => 0, 'completed' => 0, 'cancelled' => 0];
    foreach ($summaryData as $row) {
        $summary['total'] += $row['count'];
        if ($row['status'] == 'completed') $summary['completed'] = $row['count'];
        if ($row['status'] == 'cancelled') $summary['cancelled'] = $row['count'];
    }

    // Transaction list
    $stmt = $pdo->prepare("SELECT q.*, s.name as service_name FROM queues q LEFT JOIN services s ON q.service_id = s.id WHERE DATE(q.created_at) = ? ORDER BY q.created_at DESC");
    $stmt->execute([$date]);
    $transactions = $stmt->fetchAll();

    echo json_encode(['success' => true, 'summary' => $summary, 'transactions' => $transactions]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
