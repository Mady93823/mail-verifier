<?php
// cron/bounce_handler.php
// This script checks the configured IMAP account for bounce messages and updates student statuses.
// It should be run periodically via cron.

require_once __DIR__ . '/../includes/functions.php';

// Prevent timeout
set_time_limit(300);

echo "Starting Bounce Handler...\n";

// Check for IMAP extension
if (!function_exists('imap_open')) {
    die("Error: PHP IMAP extension is not installed or enabled.\n");
}

$pdo = get_db_connection();
$settings = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch(PDO::FETCH_ASSOC);

// Check if IMAP is configured
if (empty($settings['imap_host']) || empty($settings['imap_user']) || empty($settings['imap_pass'])) {
    die("Error: IMAP settings are not configured in Admin > Settings.\n");
}

$host = $settings['imap_host'];
$port = $settings['imap_port'] ?? 993;
$user = $settings['imap_user'];
$pass = $settings['imap_pass'];
$ssl = ($settings['imap_ssl'] === 'true') ? '/ssl' : '/novalidate-cert';

// Connection string
// Common formats: {imap.gmail.com:993/imap/ssl}INBOX
$mailbox = "{{$host}:{$port}/imap{$ssl}}INBOX";

echo "Connecting to $mailbox...\n";

try {
    $mbox = imap_open($mailbox, $user, $pass);
} catch (Throwable $e) {
    die("Connection failed: " . $e->getMessage() . "\n" . imap_last_error() . "\n");
}

if (!$mbox) {
    die("Connection failed: " . imap_last_error() . "\n");
}

echo "Connected. Searching for bounce messages...\n";

// Search for bounce messages. 
// Standard bounce subjects often contain "Undelivered", "Returned mail", "Delivery Status Notification"
// Or we can search for all unseen messages if this mailbox is dedicated to bounces.
// For now, let's search UNSEEN messages.
$emails = imap_search($mbox, 'UNSEEN');

if ($emails) {
    echo "Found " . count($emails) . " unseen messages.\n";
    
    foreach ($emails as $msg_number) {
        $header = imap_headerinfo($mbox, $msg_number);
        $subject = $header->subject;
        $from = $header->from[0]->mailbox . "@" . $header->from[0]->host;
        $body = imap_fetchbody($mbox, $msg_number, 1);
        
        echo "Processing message #$msg_number: $subject from $from\n";
        
        // Simple bounce detection logic
        // 1. Check subject for keywords
        $is_bounce = false;
        if (stripos($subject, 'Undelivered') !== false || 
            stripos($subject, 'Returned mail') !== false || 
            stripos($subject, 'Delivery Status Notification') !== false ||
            stripos($subject, 'failure') !== false) {
            $is_bounce = true;
        }
        
        // 2. Or check From address (mailer-daemon, postmaster)
        if (stripos($from, 'mailer-daemon') !== false || stripos($from, 'postmaster') !== false) {
            $is_bounce = true;
        }
        
        if ($is_bounce) {
            echo "  -> Identified as bounce/failure.\n";
            
            // Try to extract the original recipient email from the body
            // This is tricky and depends on the MTA. We'll look for standard patterns.
            $bounced_email = null;
            
            // Regex for email addresses
            // We look for "Final-Recipient: rfc822; user@example.com" or just email in body
            if (preg_match('/Final-Recipient: rfc822; (.*)/i', $body, $matches)) {
                $bounced_email = trim($matches[1]);
            } elseif (preg_match('/Failed recipient: (.*)/i', $body, $matches)) {
                 $bounced_email = trim($matches[1]);
            } else {
                // Fallback: Find all emails in body and check against our database
                // This is expensive but necessary if format is unknown
                preg_match_all('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $body, $matches);
                if (!empty($matches[0])) {
                    foreach ($matches[0] as $email) {
                        $email = trim($email);
                        // Check if this email exists in our students table
                        $stmt = $pdo->prepare("SELECT id FROM students WHERE email = ?");
                        $stmt->execute([$email]);
                        if ($stmt->fetch()) {
                            $bounced_email = $email;
                            break; 
                        }
                    }
                }
            }
            
            if ($bounced_email) {
                echo "  -> Found bounced email: $bounced_email\n";
                
                // Update student status
                $stmt = $pdo->prepare("SELECT id, status FROM students WHERE email = ?");
                $stmt->execute([$bounced_email]);
                $student = $stmt->fetch();
                
                if ($student) {
                    // Update status to failed if not already verified
                    if ($student['status'] !== 'verified') {
                        $update = $pdo->prepare("UPDATE students SET status = 'failed' WHERE id = ?");
                        $update->execute([$student['id']]);
                        echo "  -> Updated student status to 'failed'.\n";
                    }
                    
                    // Log the activity
                    log_student_activity($student['id'], 'email_bounced', "Bounce received: $subject");
                    
                    // Mark email queue as failed if any pending/processing exists
                    $q_update = $pdo->prepare("UPDATE email_queue SET status = 'failed', error_message = ? WHERE student_id = ? AND status IN ('pending', 'processing')");
                    $q_update->execute(["Bounce: $subject", $student['id']]);
                }
            } else {
                echo "  -> Could not identify original recipient.\n";
            }
            
        } else {
            echo "  -> Not a bounce message (skipped).\n";
        }
    }
} else {
    echo "No new messages found.\n";
}

imap_close($mbox);
echo "Bounce Handler finished.\n";
