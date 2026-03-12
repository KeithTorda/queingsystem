<?php
require_once '../db/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

try {
    $id = $_POST['id'] ?? 0;
    $name = $_POST['name'] ?? '';
    $prefix = strtoupper($_POST['prefix'] ?? 'X');

    // Fetch old name for logging
    $oldStmt = $pdo->prepare("SELECT name FROM services WHERE id = ?");
    $oldStmt->execute([$id]);
    $oldName = $oldStmt->fetchColumn();

    $stmt = $pdo->prepare("UPDATE services SET name = ?, prefix = ? WHERE id = ?");
    $stmt->execute([$name, $prefix, $id]);

    // Log action
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_name, action, details, log_date) VALUES ('Admin', 'Service Updated', ?, CURDATE())");
    $logStmt->execute(["Service '$oldName' updated to '$name' ($prefix)."]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
