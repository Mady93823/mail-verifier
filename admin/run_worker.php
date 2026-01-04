<?php
require_once '../includes/functions.php';
secure_session_start();
require_login();

// Verify CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("CSRF validation failed.");
    }

    // Include worker logic
    require_once '../cron/worker.php';

    // Capture output buffer to see what happened
    ob_start();
    try {
        process_email_queue(10); // Run a small batch (e.g., 10) to keep it responsive
        $output = ob_get_clean();
        
        // Log output if needed, or just set success
        set_flash_message('success', 'Email worker ran successfully. Output: ' . substr($output, 0, 100) . '...');
    } catch (Exception $e) {
        ob_end_clean();
        set_flash_message('error', 'Worker failed: ' . $e->getMessage());
    }

    redirect('delivery_status.php');
} else {
    redirect('delivery_status.php');
}
