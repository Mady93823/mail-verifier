<?php
// cron/worker.php
// Run this via cron: * * * * * /usr/local/bin/php /path/to/cron/worker.php

// Adjust path to root
require_once __DIR__ . '/../includes/functions.php';

// Check for Composer autoloader
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
} else {
    // If no composer, maybe user manually uploaded PHPMailer to includes/PHPMailer?
    // For now, die with instructions.
    if (php_sapi_name() === 'cli') {
        die("Composer dependencies not found. Please run 'composer install' or upload vendor/ folder.");
    } else {
        throw new Exception("Composer dependencies not found.");
    }
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function process_email_queue($limit_override = null) {
    // Prevent multiple instances if possible (simple file lock)
    $lock_file = __DIR__ . '/worker.lock';
    if (file_exists($lock_file)) {
        // Check if stale (older than 10 mins)
        if (time() - filemtime($lock_file) > 600) {
            unlink($lock_file); // Remove stale lock
        } else {
            echo "Worker already running.\n";
            return;
        }
    }
    touch($lock_file);

    try {
        $pdo = get_db_connection();
        
        // Get settings
        $batch_size = (int)get_setting('batch_size', 50);
        if ($limit_override) {
            $batch_size = (int)$limit_override;
        }
        
        $smtp_host = get_setting('smtp_host');
        $smtp_port = get_setting('smtp_port', 465);
        $smtp_user = get_setting('smtp_user');
        $smtp_pass = get_setting('smtp_pass');
        $smtp_enc = get_setting('smtp_enc', 'ssl');
        $from_email = get_setting('from_email');
        $from_name = get_setting('from_name');
        $subject = get_setting('email_subject');
        
        if (!$smtp_host || !$from_email) {
            throw new Exception("SMTP settings not configured.");
        }

        // Fetch pending emails
        // We select items that are pending, OR failed but attempts < 3
        // Order by attempts ASC, id ASC
        $stmt = $pdo->prepare("SELECT q.id as queue_id, q.student_id, q.attempts, s.name, s.email, s.verification_token 
                               FROM email_queue q 
                               JOIN students s ON q.student_id = s.id 
                               WHERE q.status = 'pending' 
                               ORDER BY q.attempts ASC, q.id ASC 
                               LIMIT ?");
        $stmt->bindValue(1, $batch_size, PDO::PARAM_INT);
        $stmt->execute();
        $queue_items = $stmt->fetchAll();

        if (empty($queue_items)) {
            echo "No emails to send.\n";
            unlink($lock_file);
            return;
        }

        // Mark as processing
        $ids = array_column($queue_items, 'queue_id');
        $in_query = implode(',', array_fill(0, count($ids), '?'));
        $update_stmt = $pdo->prepare("UPDATE email_queue SET status = 'processing', last_attempt = NOW() WHERE id IN ($in_query)");
        $update_stmt->execute($ids);

        // Prepare Mailer
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $smtp_host;
        $mail->SMTPAuth = true;
        $mail->Username = $smtp_user;
        $mail->Password = $smtp_pass;
        $mail->SMTPSecure = $smtp_enc; // 'ssl' or 'tls'
        $mail->Port = $smtp_port;
        $mail->setFrom($from_email, $from_name);
        $mail->isHTML(true);
        $mail->Subject = $subject;

        $base_url = base_url();
        $template = file_get_contents(__DIR__ . '/../templates/email_template.html');
        
        // Domain Throttling
        $domain_last_sent = [];

        foreach ($queue_items as $item) {
            try {
                // Throttling Logic
                $domain = substr(strrchr($item['email'], "@"), 1);
                if (isset($domain_last_sent[$domain])) {
                    // If we sent to this domain recently, sleep for 2 seconds
                    usleep(2000000); 
                }
                
                $mail->clearAddresses();
                $mail->addAddress($item['email'], $item['name']);

                $verification_link = $base_url . 'verify.php?token=' . $item['verification_token'];
                $tracker_url = $base_url . 'tracker.php?token=' . $item['verification_token'];
                
                $body = str_replace(
                    ['{{name}}', '{{verification_link}}', '{{tracker_url}}', '{{year}}'],
                    [$item['name'], $verification_link, $tracker_url, date('Y')],
                    $template
                );
                
                $mail->Body = $body;
                $mail->AltBody = "Hello {$item['name']},\n\nPlease verify your email by visiting: $verification_link";

                $mail->send();

                // Success
                $stmt = $pdo->prepare("UPDATE email_queue SET status = 'completed' WHERE id = ?");
                $stmt->execute([$item['queue_id']]);
                
                $stmt = $pdo->prepare("UPDATE students SET status = 'sent', sent_at = NOW() WHERE id = ?");
                $stmt->execute([$item['student_id']]);
                
                // Activity Log
                log_student_activity($item['student_id'], 'email_sent', 'Email sent successfully via SMTP');
                
                echo "Sent to {$item['email']}\n";
                
                // Update throttling
                $domain_last_sent[$domain] = time();

            } catch (Exception $e) {
                // Failed
                $attempts = $item['attempts'] + 1;
                $status = ($attempts >= 3) ? 'failed' : 'pending'; // Retry if < 3
                $error = $mail->ErrorInfo;
                
                $stmt = $pdo->prepare("UPDATE email_queue SET status = ?, attempts = ?, error_message = ? WHERE id = ?");
                $stmt->execute([$status, $attempts, $error, $item['queue_id']]);
                
                if ($status === 'failed') {
                    $stmt = $pdo->prepare("UPDATE students SET status = 'failed' WHERE id = ?");
                    $stmt->execute([$item['student_id']]);
                    log_student_activity($item['student_id'], 'email_failed', 'Final failure: ' . $error);
                } else {
                    log_student_activity($item['student_id'], 'email_retry', 'Attempt ' . $attempts . ' failed: ' . $error);
                }
                
                echo "Failed to {$item['email']}: $error\n";
            }
            
            // General slight delay to be nice to local resource usage
            usleep(100000); // 0.1s
        }

    } catch (Exception $e) {
        echo "Worker Error: " . $e->getMessage() . "\n";
    }

    unlink($lock_file);
}

// Check if running from CLI
if (php_sapi_name() === 'cli' && realpath($argv[0]) === realpath(__FILE__)) {
    process_email_queue();
}
