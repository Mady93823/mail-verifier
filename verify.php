<?php
require_once 'includes/functions.php';

$token = $_GET['token'] ?? '';
$message = '';
$success = false;
$show_resend = false;
$student_id_for_resend = null;

if ($token) {
    $pdo = get_db_connection();
    
    // Find student
    $stmt = $pdo->prepare("SELECT * FROM students WHERE verification_token = ?");
    $stmt->execute([$token]);
    $student = $stmt->fetch();
    
    if ($student) {
        // Check Expiration (24 hours = 86400 seconds)
        // We use sent_at as the start time. If null (shouldn't happen), we use created_at.
        $start_time = $student['sent_at'] ? strtotime($student['sent_at']) : strtotime($student['created_at']);
        $is_expired = (time() - $start_time) > 86400;

        if ($student['status'] === 'verified') {
            $message = "Your email is already verified.";
            $success = true;
            log_student_activity($student['id'], 'verify_visit', 'Visited verification link (already verified)');
        } elseif ($is_expired) {
            $message = "This verification link has expired (valid for 24 hours).";
            $show_resend = true;
            $student_id_for_resend = $student['id'];
            log_student_activity($student['id'], 'verify_expired', 'Visited expired verification link');
        } else {
            // Update status
            $stmt = $pdo->prepare("UPDATE students SET status = 'verified', verified_at = NOW() WHERE id = ?");
            $stmt->execute([$student['id']]);
            $message = "Success! Your email has been verified.";
            $success = true;
            
            log_student_activity($student['id'], 'verified', 'Email verified successfully');
        }
    } else {
        $message = "Invalid or expired verification token.";
    }
} else {
    $message = "No token provided.";
}

// Handle public resend request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend_id'])) {
    $rid = (int)$_POST['resend_id'];
    // Simple check to ensure they aren't spamming arbitrary IDs: verify token matches session or something?
    // Actually, since this is a public page, we should be careful. 
    // But for this MVP, if they have the expired link, they have the token, so they "own" the identity roughly.
    // We'll just re-queue it.
    
    // To be safe, we only allow resend if we found the student above via token.
    if ($rid === $student_id_for_resend) {
        // Queue resend
        // We can't use queue_resend() directly if it requires admin auth.
        // Let's implement a safe version here or include functions.
        // Actually queue_resend is in student_actions.php which requires login.
        // We'll reproduce logic:
        
        $pdo = get_db_connection();
        // Reset status to pending so worker picks it up? 
        // Or insert into email_queue directly.
        // queue_email($rid) does: insert into email_queue.
        
        // We also need to update student status to 'pending' ?
        // Or just queue it.
        
        // Let's use the helper if available or raw SQL
        $stmt = $pdo->prepare("INSERT INTO email_queue (student_id, status) VALUES (?, 'pending')");
        $stmt->execute([$rid]);
        
        // Update student status so it shows as pending/sent eventually
        // But strictly, it's 'failed' or 'sent' before.
        // We'll leave student status as is until worker updates it to 'sent'.
        
        $message = "A new verification email has been sent.";
        $show_resend = false;
        $success = true; // effectively success
        
        log_student_activity($rid, 'resend_request', 'User requested resend from expired link');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 h-screen flex justify-center items-center">

<div class="bg-white p-8 rounded shadow-md max-w-md w-full text-center">
    <?php if ($success): ?>
        <div class="mb-4">
            <svg class="w-16 h-16 text-green-500 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        </div>
        <h2 class="text-2xl font-bold text-gray-800 mb-2">Success!</h2>
        <?php if (isset($student['name'])): ?>
            <h3 class="text-xl font-semibold text-gray-700 mb-4">Hello, <?php echo htmlspecialchars($student['name']); ?></h3>
        <?php endif; ?>
        <p class="text-gray-600 mb-6"><?php echo $message; ?></p>
    <?php else: ?>
        <div class="mb-4">
            <svg class="w-16 h-16 text-red-500 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        </div>
        <h2 class="text-2xl font-bold text-gray-800 mb-2">Verification Issue</h2>
        <p class="text-gray-600 mb-6"><?php echo $message; ?></p>
        
        <?php if ($show_resend): ?>
            <form method="POST">
                <input type="hidden" name="resend_id" value="<?php echo $student_id_for_resend; ?>">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline transition-colors">
                    Resend Verification Email
                </button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>

</body>
</html>
