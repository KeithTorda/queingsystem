<?php
require_once '../db/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

try {
    $id = $_POST['id'] ?? 0;

    // Fetch name for logging
    $nameStmt = $pdo->prepare("SELECT name FROM services WHERE id = ?");
    $nameStmt->execute([$id]);
    $name = $nameStmt->fetchColumn();

    $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
    $stmt->execute([$id]);

    // Log action
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_name, action, details, log_date) VALUES ('Admin', 'Service Deleted', ?, CURDATE())");
    $logStmt->execute(["Service '$name' deleted."]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
