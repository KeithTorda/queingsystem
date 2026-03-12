<?php
require_once '../db/db.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

// Only admin can delete users
if (!isset($_SESSION['admin_id']) || ($_SESSION['admin_role'] ?? 'admin') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $id = $_POST['id'] ?? null;

    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing ID']);
        exit;
    }

    // Prevent deleting own account
    if ($id == $_SESSION['admin_id']) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Cannot delete your own account']);
        exit;
    }

    // Get username for logging
    $userStmt = $pdo->prepare("SELECT username FROM admins WHERE id = ?");
    $userStmt->execute([$id]);
    $user = $userStmt->fetch();

    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'User not found']);
        exit;
    }

    // Delete user
    $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
    $stmt->execute([$id]);

    // Log action
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_name, action, details, log_date) VALUES (?, 'User Deleted', ?, CURDATE())");
    $logStmt->execute([$_SESSION['admin_username'], "User {$user['username']} deleted"]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
