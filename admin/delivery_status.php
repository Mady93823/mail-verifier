<?php
require_once '../includes/functions.php';
secure_session_start();
require_login();

$page_title = 'Mail Delivery Status';

// Pagination for Queue
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';

$pdo = get_db_connection();

// --- Stats Overview ---
$stats_stmt = $pdo->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
    FROM email_queue");
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// --- Fetch Queue ---
$count_query = "SELECT COUNT(*) FROM email_queue";
$params = [];
if ($status_filter) {
    $count_query .= " WHERE status = ?";
    $params[] = $status_filter;
}
$stmt = $pdo->prepare($count_query);
$stmt->execute($params);
$total_rows = $stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$queue_query = "SELECT q.*, s.name as student_name, s.email as student_email 
          FROM email_queue q 
          JOIN students s ON q.student_id = s.id";
if ($status_filter) {
    $queue_query .= " WHERE q.status = ?";
}
$queue_query .= " ORDER BY q.created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($queue_query);
$stmt->execute($params);
$queue_items = $stmt->fetchAll();

// --- Fetch Recent Delivery Logs ---
// We want logs related to email delivery and verification
$log_query = "SELECT l.*, s.name as student_name, s.email as student_email 
              FROM student_logs l
              JOIN students s ON l.student_id = s.id
              WHERE l.action IN ('email_sent', 'email_failed', 'email_retry', 'email_bounced', 'verify_visit', 'verified', 'verify_expired', 'resend_request')
              ORDER BY l.created_at DESC LIMIT 50";
$logs = $pdo->query($log_query)->fetchAll();

require_once '../templates/admin_header.php';
?>

<div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Mail Delivery Status</h2>
        <p class="text-gray-500 text-sm mt-1">Monitor email sending queue, bounces, and delivery events</p>
    </div>
    <div class="flex flex-wrap gap-3">
        <form action="run_worker.php" method="POST" onsubmit="return confirm('Run email worker now? This might take a few seconds.');">
             <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <button type="submit" class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 rounded-lg transition-colors shadow-sm text-sm font-medium">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                Run Queue Now
            </button>
        </form>
    </div>
</div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100">
        <div class="text-gray-500 text-xs uppercase font-semibold">Pending</div>
        <div class="text-2xl font-bold text-yellow-600 mt-1"><?php echo $stats['pending'] ?? 0; ?></div>
    </div>
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100">
        <div class="text-gray-500 text-xs uppercase font-semibold">Processing</div>
        <div class="text-2xl font-bold text-blue-600 mt-1"><?php echo $stats['processing'] ?? 0; ?></div>
    </div>
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100">
        <div class="text-gray-500 text-xs uppercase font-semibold">Completed</div>
        <div class="text-2xl font-bold text-green-600 mt-1"><?php echo $stats['completed'] ?? 0; ?></div>
    </div>
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100">
        <div class="text-gray-500 text-xs uppercase font-semibold">Failed</div>
        <div class="text-2xl font-bold text-red-600 mt-1"><?php echo $stats['failed'] ?? 0; ?></div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    
    <!-- Left Column: Active Queue -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-bold text-gray-800">Current Queue</h3>
            <div class="flex gap-2">
                <a href="delivery_status.php" class="text-xs px-2 py-1 rounded <?php echo !$status_filter ? 'bg-gray-800 text-white' : 'bg-gray-100 text-gray-600'; ?>">All</a>
                <a href="delivery_status.php?status=pending" class="text-xs px-2 py-1 rounded <?php echo $status_filter === 'pending' ? 'bg-gray-800 text-white' : 'bg-gray-100 text-gray-600'; ?>">Pending</a>
                <a href="delivery_status.php?status=failed" class="text-xs px-2 py-1 rounded <?php echo $status_filter === 'failed' ? 'bg-gray-800 text-white' : 'bg-gray-100 text-gray-600'; ?>">Failed</a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Student</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Attempts</th>
                        <th class="px-4 py-3 font-medium">Last Updated</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($queue_items)): ?>
                        <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">Queue is empty</td></tr>
                    <?php else: ?>
                        <?php foreach ($queue_items as $item): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900"><?php echo htmlspecialchars($item['student_name']); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($item['student_email']); ?></div>
                                </td>
                                <td class="px-4 py-3">
                                    <?php
                                    $status_classes = [
                                        'pending' => 'bg-yellow-100 text-yellow-800',
                                        'processing' => 'bg-blue-100 text-blue-800',
                                        'completed' => 'bg-green-100 text-green-800',
                                        'failed' => 'bg-red-100 text-red-800'
                                    ];
                                    $cls = $status_classes[$item['status']] ?? 'bg-gray-100 text-gray-800';
                                    ?>
                                    <span class="px-2 py-1 rounded-full text-xs font-medium <?php echo $cls; ?>">
                                        <?php echo ucfirst($item['status']); ?>
                                    </span>
                                    <?php if($item['status'] === 'failed' && $item['error_message']): ?>
                                        <div class="text-xs text-red-500 mt-1 max-w-[150px] truncate" title="<?php echo htmlspecialchars($item['error_message']); ?>">
                                            <?php echo htmlspecialchars($item['error_message']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-gray-600"><?php echo $item['attempts']; ?></td>
                                <td class="px-4 py-3 text-gray-500 text-xs">
                                    <?php 
                                    $time_to_show = $item['last_attempt'] ?? $item['created_at'];
                                    echo date('M j, H:i', strtotime($time_to_show)); 
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="p-3 border-t border-gray-100 flex justify-center gap-2">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>&status=<?php echo htmlspecialchars($status_filter); ?>" 
                   class="px-3 py-1 rounded text-sm <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Right Column: Recent Activity Logs -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-4 border-b border-gray-100">
            <h3 class="font-bold text-gray-800">Recent Delivery Events (Last 50)</h3>
        </div>
        <div class="overflow-x-auto max-h-[600px] overflow-y-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-gray-600 sticky top-0">
                    <tr>
                        <th class="px-4 py-3 font-medium">Time</th>
                        <th class="px-4 py-3 font-medium">Event</th>
                        <th class="px-4 py-3 font-medium">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="3" class="px-4 py-8 text-center text-gray-400">No recent activity</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-xs text-gray-500 whitespace-nowrap">
                                    <?php echo date('M j, H:i:s', strtotime($log['created_at'])); ?>
                                </td>
                                <td class="px-4 py-3">
                                    <?php
                                    $badges = [
                                        'email_sent' => 'bg-green-100 text-green-800',
                                        'email_failed' => 'bg-red-100 text-red-800',
                                        'email_retry' => 'bg-yellow-100 text-yellow-800',
                                        'email_bounced' => 'bg-red-200 text-red-900',
                                        'verified' => 'bg-blue-100 text-blue-800',
                                        'verify_visit' => 'bg-gray-100 text-gray-600',
                                        'verify_expired' => 'bg-orange-100 text-orange-800',
                                        'resend_request' => 'bg-purple-100 text-purple-800',
                                    ];
                                    $badge = $badges[$log['action']] ?? 'bg-gray-100 text-gray-800';
                                    ?>
                                    <span class="px-2 py-0.5 rounded text-xs font-medium <?php echo $badge; ?>">
                                        <?php echo str_replace('_', ' ', $log['action']); ?>
                                    </span>
                                    <div class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($log['student_email']); ?></div>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-600">
                                    <?php echo htmlspecialchars($log['details'] ?? '-'); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../templates/admin_footer.php'; ?>
