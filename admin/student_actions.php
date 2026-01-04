<?php
require_once '../includes/functions.php';
secure_session_start();
require_login();

$action = $_REQUEST['action'] ?? '';

if ($action === 'import') {
    verify_csrf_token($_POST['csrf_token']);
    
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['csv_file']['tmp_name'];
        
        // Validate MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file);
        // finfo_close($finfo); // deprecated in PHP 8.2+

        $allowed_mimes = [
            'text/csv', 
            'text/plain', 
            'application/vnd.ms-excel',
            'application/csv',
            'text/x-csv'
        ];

        if (!in_array($mime_type, $allowed_mimes)) {
            set_flash_message('error', "Invalid file type ($mime_type). Please upload a valid CSV file.");
            redirect('students.php');
        }

        $handle = fopen($file, "r");
        
        if ($handle) {
            $imported = 0;
            $skipped = 0;
            
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if (count($data) < 2) continue;
                
                $name = trim($data[0]);
                $email = trim($data[1]);
                
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    if (is_email_registered($email)) {
                        $skipped++;
                        continue;
                    }
                    
                    try {
                        $student_id = create_student($name, $email);
                        queue_email($student_id);
                        log_student_activity($student_id, 'created_import', 'Imported via CSV');
                        $imported++;
                    } catch (Exception $e) {
                        $skipped++;
                    }
                } else {
                    $skipped++;
                }
            }
            fclose($handle);
            set_flash_message('success', "Imported $imported students. Skipped $skipped.");
        } else {
            set_flash_message('error', "Could not open file.");
        }
    } else {
        set_flash_message('error', "Upload failed.");
    }
    redirect('students.php');

} elseif ($action === 'resend') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf_token($_POST['csrf_token']);
        $id = $_POST['id'];
        
        queue_resend($id);
        log_student_activity($id, 'resend_admin', 'Admin requested resend');
        
        set_flash_message('success', "Verification email queued for resend.");
        redirect('students.php');
    }

} elseif ($action === 'send_pending') {
    // Send to all students with status 'pending' or 'failed' (who haven't been verified)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf_token($_POST['csrf_token']);
        
        $pdo = get_db_connection();
        // Select students who are pending or failed, and NOT currently in queue with pending/processing status
        $sql = "SELECT id FROM students 
                WHERE status IN ('pending', 'failed') 
                AND id NOT IN (SELECT student_id FROM email_queue WHERE status IN ('pending', 'processing'))";
        $stmt = $pdo->query($sql);
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $count = 0;
        foreach ($ids as $id) {
            queue_resend($id);
            $count++;
        }
        
        set_flash_message('success', "Queued $count emails for sending.");
        redirect('students.php');
    }

} elseif ($action === 'send_all') {
    // Send to ALL students (re-send everything)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf_token($_POST['csrf_token']);
        
        $pdo = get_db_connection();
        // Select ALL students NOT currently in queue
        $sql = "SELECT id FROM students 
                WHERE id NOT IN (SELECT student_id FROM email_queue WHERE status IN ('pending', 'processing'))";
        $stmt = $pdo->query($sql);
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $count = 0;
        foreach ($ids as $id) {
            queue_resend($id);
            $count++;
        }
        
        set_flash_message('success', "Queued $count emails for resending.");
        redirect('students.php');
    }

} elseif ($action === 'delete') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf_token($_POST['csrf_token']);
        $id = $_POST['id'];
        
        delete_student($id);
        
        set_flash_message('success', "Student deleted.");
        redirect('students.php');
    }

} elseif ($action === 'add') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf_token($_POST['csrf_token']);
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        
        if (filter_var($email, FILTER_VALIDATE_EMAIL) && !empty($name)) {
            if (is_email_registered($email)) {
                set_flash_message('error', "Email already exists.");
            } else {
                $student_id = create_student($name, $email);
                // queue_email($student_id); // Disabled auto-queue
                set_flash_message('success', "Student added. Use 'Send to Pending' to email.");
            }
        } else {
            set_flash_message('error', "Invalid name or email.");
        }
        redirect('students.php');
    }

} elseif ($action === 'edit') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf_token($_POST['csrf_token']);
        $id = $_POST['id'];
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        
        if (filter_var($email, FILTER_VALIDATE_EMAIL) && !empty($name)) {
            if (is_email_registered($email, $id)) {
                set_flash_message('error', "Email already exists.");
            } else {
                update_student($id, $name, $email);
                log_student_activity($id, 'updated', "Updated name/email to $name / $email");
                set_flash_message('success', "Student updated.");
            }
        } else {
            set_flash_message('error', "Invalid name or email.");
        }
        redirect('students.php');
    }

} elseif ($action === 'export') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="students_export_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Name', 'Email', 'Status', 'Sent At', 'Opened At', 'Verified At', 'Created At']);
    
    $rows = get_all_students_for_export();
    foreach ($rows as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
} else {
    redirect('students.php');
}
