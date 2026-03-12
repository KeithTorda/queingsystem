<?php
require_once '../db/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

try {
    $name = $_POST['name'] ?? '';
    $prefix = strtoupper($_POST['prefix'] ?? 'X');

    $stmt = $pdo->prepare("INSERT INTO services (name, prefix) VALUES (?, ?)");
    $stmt->execute([$name, $prefix]);

    // Log action
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_name, action, details, log_date) VALUES ('Admin', 'Service Added', ?, CURDATE())");
    $logStmt->execute(["Service $name with prefix $prefix added."]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
