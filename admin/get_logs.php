<?php
require_once '../includes/functions.php';
secure_session_start();
require_login();

$student_id = $_GET['id'] ?? 0;
if (!$student_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid ID']);
    exit;
}

$pdo = get_db_connection();
$stmt = $pdo->prepare("SELECT * FROM student_logs WHERE student_id = ? ORDER BY created_at DESC");
$stmt->execute([$student_id]);
$logs = $stmt->fetchAll();

header('Content-Type: application/json');
echo json_encode($logs);
