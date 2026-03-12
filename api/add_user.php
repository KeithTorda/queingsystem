<?php
require_once '../db/db.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

// Only admin can add users
if (!isset($_SESSION['admin_id']) || ($_SESSION['admin_role'] ?? 'admin') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

try {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'admin';

    if (empty($username) || empty($password)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Username and password are required']);
        exit;
    }

    if (!in_array($role, ['admin', 'cashier', 'staff'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid role']);
        exit;
    }

    // Check if username already exists
    $checkStmt = $pdo->prepare("SELECT id FROM admins WHERE username = ?");
    $checkStmt->execute([$username]);
    if ($checkStmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Username already exists']);
        exit;
    }

    // Hash password
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // Insert user
    $stmt = $pdo->prepare("INSERT INTO admins (username, password_hash, role) VALUES (?, ?, ?)");
    $stmt->execute([$username, $passwordHash, $role]);

    // Log action
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_name, action, details, log_date) VALUES (?, 'User Added', ?, CURDATE())");
    $logStmt->execute([$_SESSION['admin_username'], "User $username ($role) added"]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
