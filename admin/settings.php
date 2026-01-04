<?php
require_once '../includes/functions.php';
secure_session_start();
require_login();

$page_title = 'Settings';
$pdo = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token']);
    
    if (isset($_POST['update_smtp'])) {
        update_setting('smtp_host', trim($_POST['smtp_host']));
        update_setting('smtp_port', trim($_POST['smtp_port']));
        update_setting('smtp_user', trim($_POST['smtp_user']));
        if (!empty($_POST['smtp_pass'])) {
             // Do not trim spaces, but remove newlines which might be accidental copy-paste
             $clean_pass = str_replace(["\r", "\n"], '', $_POST['smtp_pass']);
             update_setting('smtp_pass', $clean_pass);
        }
        update_setting('smtp_enc', trim($_POST['smtp_enc']));
        update_setting('from_email', trim($_POST['from_email']));
        update_setting('from_name', trim($_POST['from_name']));
        update_setting('email_subject', trim($_POST['email_subject']));
        update_setting('batch_size', (int)$_POST['batch_size']);
        
        set_flash_message('success', "SMTP settings updated.");

    } elseif (isset($_POST['update_imap'])) {
        update_setting('imap_host', trim($_POST['imap_host']));
        update_setting('imap_port', trim($_POST['imap_port']));
        update_setting('imap_user', trim($_POST['imap_user']));
        if (!empty($_POST['imap_pass'])) {
             $clean_pass = str_replace(["\r", "\n"], '', $_POST['imap_pass']);
             update_setting('imap_pass', $clean_pass);
        }
        update_setting('imap_ssl', isset($_POST['imap_ssl']) ? 'true' : 'false');
        
        set_flash_message('success', "IMAP settings updated.");
        
    } elseif (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        $stmt = $pdo->prepare("SELECT password_hash FROM admins WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch();
        
        if (password_verify($current_password, $admin['password_hash'])) {
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 8) {
                    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE admins SET password_hash = ? WHERE id = ?");
                    $stmt->execute([$new_hash, $_SESSION['admin_id']]);
                    set_flash_message('success', "Password changed successfully.");
                } else {
                    set_flash_message('error', "New password must be at least 8 characters.");
                }
            } else {
                set_flash_message('error', "New passwords do not match.");
            }
        } else {
            set_flash_message('error', "Incorrect current password.");
        }
    } elseif (isset($_POST['send_test_email'])) {
        $test_email = trim($_POST['test_email']);
        if (filter_var($test_email, FILTER_VALIDATE_EMAIL)) {
            // Load PHPMailer
            if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
                require_once __DIR__ . '/../vendor/autoload.php';
            } else {
                set_flash_message('error', "Composer dependencies not found.");
                redirect('settings.php');
            }
            
            try {
                $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                
                // Enable debug output
                $mail->SMTPDebug = 2; // Client and server messages
                $debug_output = '';
                $mail->Debugoutput = function($str, $level) use (&$debug_output) {
                    $debug_output .= "$str\n";
                };

                $mail->isSMTP();
                $mail->Host = get_setting('smtp_host');
                $mail->SMTPAuth = true;
                $mail->Username = get_setting('smtp_user');
                $mail->Password = get_setting('smtp_pass');
                $mail->SMTPSecure = get_setting('smtp_enc', 'ssl');
                $mail->Port = get_setting('smtp_port', 465);
                $mail->setFrom(get_setting('from_email'), get_setting('from_name'));
                $mail->addAddress($test_email);
                $mail->isHTML(true);
                $mail->Subject = "Test Email from College Verifier";
                $mail->Body = "<h1>Test Email</h1><p>If you see this, your SMTP settings are correct.</p>";
                
                $mail->send();
                set_flash_message('success', "Test email sent to $test_email.");
            } catch (Exception $e) {
                // Log debug output to error log or show in flash (truncated)
                $error_msg = "Failed to send test email: " . $mail->ErrorInfo;
                $error_msg .= "\n\nDebug Info:";
                $error_msg .= "\nStored Password Length: " . strlen(get_setting('smtp_pass'));
                $error_msg .= "\n\nDebug Log:\n" . substr($debug_output, -1000); // Show last 1000 chars
                set_flash_message('error', nl2br(htmlspecialchars($error_msg)));
            }
        } else {
            set_flash_message('error', "Invalid email address.");
        }
    }
    redirect('settings.php');
}

$smtp_host = get_setting('smtp_host');
$smtp_port = get_setting('smtp_port', '465');
$smtp_user = get_setting('smtp_user');
$smtp_pass_len = strlen(get_setting('smtp_pass'));
$smtp_enc = get_setting('smtp_enc', 'ssl');
$from_email = get_setting('from_email');
$from_name = get_setting('from_name', 'College Verification');
$email_subject = get_setting('email_subject', 'Verify your Student Email');
$batch_size = get_setting('batch_size', '50');

$imap_host = get_setting('imap_host', 'imap.gmail.com');
$imap_port = get_setting('imap_port', '993');
$imap_user = get_setting('imap_user');
$imap_pass_len = strlen(get_setting('imap_pass'));
$imap_ssl = get_setting('imap_ssl', 'true') === 'true';

require_once '../templates/admin_header.php';
?>

<div class="mb-8">
    <h2 class="text-2xl font-bold text-gray-800">Settings</h2>
    <p class="text-gray-500 text-sm mt-1">Configure application settings and security</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    <!-- SMTP Settings -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center gap-3 mb-6">
            <div class="p-2 bg-blue-50 rounded-lg">
                <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
            </div>
            <h3 class="text-lg font-bold text-gray-800">SMTP Configuration</h3>
        </div>
        
        <form action="settings.php" method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="update_smtp" value="1">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1" for="smtp_host">SMTP Host</label>
                    <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="smtp_host" name="smtp_host" type="text" value="<?php echo htmlspecialchars($smtp_host); ?>" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1" for="smtp_port">Port</label>
                    <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="smtp_port" name="smtp_port" type="number" value="<?php echo htmlspecialchars($smtp_port); ?>" required>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1" for="smtp_enc">Encryption</label>
                <select class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all bg-white" id="smtp_enc" name="smtp_enc">
                    <option value="ssl" <?php if ($smtp_enc === 'ssl') echo 'selected'; ?>>SSL (465)</option>
                    <option value="tls" <?php if ($smtp_enc === 'tls') echo 'selected'; ?>>TLS (587)</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1" for="smtp_user">Username</label>
                <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="smtp_user" name="smtp_user" type="text" value="<?php echo htmlspecialchars($smtp_user); ?>" required>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1" for="smtp_pass">Password</label>
                <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="smtp_pass" name="smtp_pass" type="password" placeholder="Leave blank to keep current">
                <p class="text-xs text-gray-500 mt-1">Stored password length: <?php echo $smtp_pass_len; ?> characters</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1" for="from_email">From Email</label>
                <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="from_email" name="from_email" type="email" value="<?php echo htmlspecialchars($from_email); ?>" required>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1" for="from_name">From Name</label>
                <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="from_name" name="from_name" type="text" value="<?php echo htmlspecialchars($from_name); ?>" required>
            </div>
            
             <div>
                <label class="block text-sm font-medium text-gray-700 mb-1" for="email_subject">Email Subject</label>
                <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="email_subject" name="email_subject" type="text" value="<?php echo htmlspecialchars($email_subject); ?>" required>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1" for="batch_size">Batch Size (Emails per Cron Run)</label>
                <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="batch_size" name="batch_size" type="number" value="<?php echo htmlspecialchars($batch_size); ?>" min="1" max="500" required>
            </div>

            <div class="pt-2">
                <button class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2.5 rounded-lg transition-colors shadow-sm" type="submit">
                    Save SMTP Settings
                </button>
            </div>
        </form>
    </div>

    <div class="space-y-8">
        <!-- IMAP Settings -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center gap-3 mb-6">
                <div class="p-2 bg-purple-50 rounded-lg">
                    <svg class="w-6 h-6 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 4H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-2m-4-1v8m0 0l3-3m-3 3L9 8m-5 5h2.586a1 1 0 01.707.293l2.414 2.414a1 1 0 00.707.293h3.172a1 1 0 00.707-.293l2.414-2.414a1 1 0 01.707-.293H20"></path></svg>
                </div>
                <h3 class="text-lg font-bold text-gray-800">Bounce Handler (IMAP)</h3>
            </div>
            
            <form action="settings.php" method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="update_imap" value="1">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1" for="imap_host">IMAP Host</label>
                        <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="imap_host" name="imap_host" type="text" value="<?php echo htmlspecialchars($imap_host); ?>" placeholder="imap.gmail.com">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1" for="imap_port">Port</label>
                        <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="imap_port" name="imap_port" type="number" value="<?php echo htmlspecialchars($imap_port); ?>" placeholder="993">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1" for="imap_user">Username</label>
                    <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="imap_user" name="imap_user" type="text" value="<?php echo htmlspecialchars($imap_user); ?>" placeholder="Same as SMTP user">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1" for="imap_pass">Password</label>
                    <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="imap_pass" name="imap_pass" type="password" placeholder="Leave blank to keep current">
                    <p class="text-xs text-gray-500 mt-1">Stored password length: <?php echo $imap_pass_len; ?> characters</p>
                </div>

                <div class="flex items-center mt-2">
                    <input type="checkbox" id="imap_ssl" name="imap_ssl" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500" <?php echo $imap_ssl ? 'checked' : ''; ?>>
                    <label for="imap_ssl" class="ml-2 block text-sm text-gray-900">Use SSL/TLS</label>
                </div>

                <div class="pt-2">
                    <button class="w-full bg-purple-600 hover:bg-purple-700 text-white font-medium py-2.5 rounded-lg transition-colors shadow-sm" type="submit">
                        Save IMAP Settings
                    </button>
                </div>
            </form>
        </div>

        <!-- Test Email -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-6">
            <div class="flex items-center gap-3 mb-6">
                <div class="p-2 bg-green-50 rounded-lg">
                    <svg class="w-6 h-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 19v-8.93a2 2 0 01.89-1.664l7-4.666a2 2 0 012.22 0l7 4.666A2 2 0 0121 10.07V19M3 19a2 2 0 002 2h14a2 2 0 002-2M3 19l6.75-4.5M21 19l-6.75-4.5M3 10l6.75 4.5M21 10l-6.75 4.5m0 0l-1.14.76a2 2 0 01-2.22 0l-1.14-.76"></path></svg>
                </div>
                <h3 class="text-lg font-bold text-gray-800">Send Test Email</h3>
            </div>
            
            <form action="settings.php" method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="send_test_email" value="1">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1" for="test_email">Recipient Email</label>
                    <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="test_email" name="test_email" type="email" placeholder="you@example.com" required>
                </div>

                <div class="pt-2">
                    <button class="w-full bg-green-600 hover:bg-green-700 text-white font-medium py-2.5 rounded-lg transition-colors shadow-sm" type="submit">
                        Send Test Email
                    </button>
                </div>
            </form>
        </div>

        <!-- Security -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-6">
            <div class="flex items-center gap-3 mb-6">
                <div class="p-2 bg-red-50 rounded-lg">
                    <svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                </div>
                <h3 class="text-lg font-bold text-gray-800">Change Password</h3>
            </div>
            
            <form action="settings.php" method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <input type="hidden" name="change_password" value="1">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1" for="current_password">Current Password</label>
                    <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="current_password" name="current_password" type="password" required>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1" for="new_password">New Password</label>
                    <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="new_password" name="new_password" type="password" required>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1" for="confirm_password">Confirm New Password</label>
                    <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="confirm_password" name="confirm_password" type="password" required>
                </div>

                <div class="pt-2">
                    <button class="w-full bg-red-600 hover:bg-red-700 text-white font-medium py-2.5 rounded-lg transition-colors shadow-sm" type="submit">
                        Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../templates/admin_footer.php'; ?>
