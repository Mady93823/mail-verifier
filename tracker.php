<?php
require_once 'includes/functions.php';

$token = $_GET['token'] ?? '';

if ($token) {
    try {
        $pdo = get_db_connection();
        
        // Find student first to get ID
        $stmt = $pdo->prepare("SELECT id, opened_at FROM students WHERE verification_token = ?");
        $stmt->execute([$token]);
        $student = $stmt->fetch();
        
        if ($student) {
            if (!$student['opened_at']) {
                $stmt = $pdo->prepare("UPDATE students SET opened_at = NOW() WHERE id = ?");
                $stmt->execute([$student['id']]);
                
                log_student_activity($student['id'], 'email_opened', 'Email opened by user');
            }
        }
    } catch (Exception $e) {
        // Ignore errors
    }
}

// Serve 1x1 transparent GIF
header('Content-Type: image/gif');
echo base64_decode('R0lGODlhAQABAJAAAP8AAAAAACH5BAUQAAAALAAAAAABAAEAAAICBAEAOw==');
