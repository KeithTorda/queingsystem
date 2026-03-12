<?php
require_once 'c:/xampp/htdocs/que/db/db.php';
$stmt = $pdo->query("SELECT * FROM queues ORDER BY id DESC LIMIT 5");
$queues = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($queues, JSON_PRETTY_PRINT);
?>
