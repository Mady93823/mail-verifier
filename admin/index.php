<?php
require_once '../includes/functions.php';
secure_session_start();
require_login();

$page_title = 'Dashboard';

// Fetch Stats
$stats = get_student_stats();

// Fetch Recent Activity
$recent_students = get_recent_students(5);
$non_verified_students = get_non_verified_students(5);

require_once '../templates/admin_header.php';
?>

<!-- Stats Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Total Students -->
    <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6 border border-gray-100 flex items-center justify-between">
        <div>
            <p class="text-sm font-medium text-gray-500 mb-1">Total Students</p>
            <h3 class="text-2xl sm:text-3xl font-bold text-gray-800"><?php echo number_format($stats['total']); ?></h3>
        </div>
        <div class="p-3 bg-blue-50 rounded-full">
            <svg class="w-8 h-8 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
        </div>
    </div>

    <!-- Verified -->
    <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6 border border-gray-100 flex items-center justify-between">
        <div>
            <p class="text-sm font-medium text-gray-500 mb-1">Verified</p>
            <h3 class="text-2xl sm:text-3xl font-bold text-gray-800"><?php echo number_format($stats['verified']); ?></h3>
            <p class="text-xs text-green-500 mt-1 font-medium">
                <?php echo $stats['total'] > 0 ? round(($stats['verified'] / $stats['total']) * 100, 1) : 0; ?>% Rate
            </p>
        </div>
        <div class="p-3 bg-green-50 rounded-full">
            <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        </div>
    </div>

    <!-- Sent/Pending -->
    <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6 border border-gray-100 flex items-center justify-between">
        <div>
            <p class="text-sm font-medium text-gray-500 mb-1">Sent / Pending</p>
            <div class="flex items-baseline gap-2">
                <h3 class="text-2xl sm:text-3xl font-bold text-gray-800"><?php echo number_format($stats['sent']); ?></h3>
                <span class="text-sm text-gray-400">/ <?php echo number_format($stats['pending']); ?></span>
            </div>
        </div>
        <div class="p-3 bg-yellow-50 rounded-full">
            <svg class="w-8 h-8 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
        </div>
    </div>

    <!-- Failed -->
    <div class="bg-white rounded-xl shadow-sm p-4 sm:p-6 border border-gray-100 flex items-center justify-between">
        <div>
            <p class="text-sm font-medium text-gray-500 mb-1">Failed</p>
            <h3 class="text-2xl sm:text-3xl font-bold text-gray-800"><?php echo number_format($stats['failed']); ?></h3>
        </div>
        <div class="p-3 bg-red-50 rounded-full">
             <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Recent Activity -->
    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-4 sm:p-6 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-bold text-gray-800 text-lg">Recent Students</h3>
            <a href="students.php" class="text-blue-500 hover:text-blue-700 text-sm font-medium">View All</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3 sm:px-6 font-medium">Name</th>
                        <th class="px-4 py-3 sm:px-6 font-medium">Email</th>
                        <th class="px-4 py-3 sm:px-6 font-medium">Status</th>
                        <th class="px-4 py-3 sm:px-6 font-medium">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (count($recent_students) > 0): ?>
                        <?php foreach ($recent_students as $student): ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-4 py-3 sm:px-6 sm:py-4 text-gray-800 font-medium"><?php echo htmlspecialchars($student['name']); ?></td>
                            <td class="px-4 py-3 sm:px-6 sm:py-4 text-gray-600"><?php echo htmlspecialchars($student['email']); ?></td>
                            <td class="px-4 py-3 sm:px-6 sm:py-4">
                                <?php 
                                $statusColor = 'bg-gray-100 text-gray-600';
                                if ($student['status'] === 'verified') $statusColor = 'bg-green-100 text-green-700';
                                if ($student['status'] === 'sent') $statusColor = 'bg-blue-100 text-blue-700';
                                if ($student['status'] === 'failed') $statusColor = 'bg-red-100 text-red-700';
                                if ($student['status'] === 'pending') $statusColor = 'bg-yellow-100 text-yellow-700';
                                ?>
                                <span class="<?php echo $statusColor; ?> px-3 py-1 rounded-full text-xs font-medium uppercase tracking-wider">
                                    <?php echo $student['status']; ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 sm:px-6 sm:py-4 text-gray-500 text-sm"><?php echo date('M d, Y', strtotime($student['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="px-4 py-6 sm:px-6 sm:py-8 text-center text-gray-500">No students found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Non Verified Students -->
    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-4 sm:p-6 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-bold text-gray-800 text-lg">Non Verified Students</h3>
            <a href="students.php?filter=pending" class="text-blue-500 hover:text-blue-700 text-sm font-medium">View All</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3 sm:px-6 font-medium">Name</th>
                        <th class="px-4 py-3 sm:px-6 font-medium">Email</th>
                        <th class="px-4 py-3 sm:px-6 font-medium">Status</th>
                        <th class="px-4 py-3 sm:px-6 font-medium">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (count($non_verified_students) > 0): ?>
                        <?php foreach ($non_verified_students as $student): ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-4 py-3 sm:px-6 sm:py-4 text-gray-800 font-medium"><?php echo htmlspecialchars($student['name']); ?></td>
                            <td class="px-4 py-3 sm:px-6 sm:py-4 text-gray-600"><?php echo htmlspecialchars($student['email']); ?></td>
                            <td class="px-4 py-3 sm:px-6 sm:py-4">
                                <?php 
                                $statusColor = 'bg-gray-100 text-gray-600';
                                if ($student['status'] === 'sent') $statusColor = 'bg-blue-100 text-blue-700';
                                if ($student['status'] === 'failed') $statusColor = 'bg-red-100 text-red-700';
                                if ($student['status'] === 'pending') $statusColor = 'bg-yellow-100 text-yellow-700';
                                ?>
                                <span class="<?php echo $statusColor; ?> px-3 py-1 rounded-full text-xs font-medium uppercase tracking-wider">
                                    <?php echo $student['status']; ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 sm:px-6 sm:py-4 text-gray-500 text-sm"><?php echo date('M d, Y', strtotime($student['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="px-4 py-6 sm:px-6 sm:py-8 text-center text-gray-500">No pending students found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="flex flex-col gap-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-6">
            <h3 class="font-bold text-gray-800 text-lg mb-4">Quick Actions</h3>
            <div class="space-y-3">
                <button onclick="window.location.href='students.php'" class="w-full flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-blue-50 hover:text-blue-600 transition-colors group">
                    <div class="flex items-center gap-3">
                        <div class="bg-blue-100 text-blue-600 p-2 rounded-lg group-hover:bg-blue-200">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        </div>
                        <span class="font-medium">Add Student</span>
                    </div>
                    <svg class="w-5 h-5 text-gray-400 group-hover:text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                </button>

                <button onclick="window.location.href='settings.php'" class="w-full flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors group">
                    <div class="flex items-center gap-3">
                        <div class="bg-gray-200 text-gray-600 p-2 rounded-lg">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        </div>
                        <span class="font-medium">SMTP Settings</span>
                    </div>
                     <svg class="w-5 h-5 text-gray-400 group-hover:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                </button>
            </div>
        </div>

        <div class="bg-indigo-600 rounded-xl shadow-lg p-6 text-white relative overflow-hidden">
            <div class="relative z-10">
                <h3 class="font-bold text-xl mb-2">System Status</h3>
                <p class="text-indigo-100 text-sm mb-4">Worker is active. Emails are being processed.</p>
                <div class="flex items-center gap-2 text-sm font-medium">
                    <span class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></span>
                    Running
                </div>
            </div>
            <!-- Decorative circle -->
            <div class="absolute -bottom-6 -right-6 w-24 h-24 bg-indigo-500 rounded-full opacity-50"></div>
        </div>
    </div>
</div>

<?php require_once '../templates/admin_footer.php'; ?>
