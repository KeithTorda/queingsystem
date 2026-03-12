<?php
require_once '../db/db.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

// Only admin can update users
if (!isset($_SESSION['admin_id']) || ($_SESSION['admin_role'] ?? 'admin') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $id = $_POST['id'] ?? null;
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'admin';

    if (!$id || empty($username)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Missing required fields']);
        exit;
    }

    if (!in_array($role, ['admin', 'cashier', 'staff'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid role']);
        exit;
    }

    // Check if username already exists (excluding current user)
    $checkStmt = $pdo->prepare("SELECT id FROM admins WHERE username = ? AND id != ?");
    $checkStmt->execute([$username, $id]);
    if ($checkStmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Username already exists']);
        exit;
    }

    // Update user
    if (!empty($password)) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE admins SET username = ?, password_hash = ?, role = ? WHERE id = ?");
        $stmt->execute([$username, $passwordHash, $role, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE admins SET username = ?, role = ? WHERE id = ?");
        $stmt->execute([$username, $role, $id]);
    }

    // Log action
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_name, action, details, log_date) VALUES (?, 'User Updated', ?, CURDATE())");
    $logStmt->execute([$_SESSION['admin_username'], "User $username ($role) updated"]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
