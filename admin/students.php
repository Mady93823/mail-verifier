<?php
require_once '../includes/functions.php';
secure_session_start();
require_login();

$page_title = 'Manage Students';

// Pagination & Search
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter = isset($_GET['filter']) ? trim($_GET['filter']) : '';

// Count total for pagination
$total_rows = count_students($search, $filter);
$total_pages = ceil($total_rows / $limit);

// Fetch students
$students = get_students($limit, $offset, $search, $filter);

require_once '../templates/admin_header.php';
?>

<div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Students</h2>
        <p class="text-gray-500 text-sm mt-1">Manage student records and verification status</p>
    </div>
    <div class="flex flex-wrap gap-3">
        <form action="student_actions.php" method="POST" onsubmit="return confirm('Queue emails for ALL pending/failed students?');" class="inline">
            <input type="hidden" name="action" value="send_pending">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <button type="submit" class="flex items-center gap-2 bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2.5 rounded-lg transition-colors shadow-sm text-sm font-medium">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                Send to Pending
            </button>
        </form>
        <form action="student_actions.php" method="POST" onsubmit="return confirm('Re-queue emails for ALL students? This may take a while.');" class="inline">
            <input type="hidden" name="action" value="send_all">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <button type="submit" class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 rounded-lg transition-colors shadow-sm text-sm font-medium">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                Resend All
            </button>
        </form>
        <button onclick="openModal('addStudentModal')" class="flex items-center gap-2 bg-slate-800 hover:bg-slate-700 text-white px-4 py-2.5 rounded-lg transition-colors shadow-sm text-sm font-medium">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Add Student
        </button>
        <button onclick="openModal('importModal')" class="flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2.5 rounded-lg transition-colors shadow-sm text-sm font-medium">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
            Import CSV
        </button>
        <a href="student_actions.php?action=export" class="flex items-center gap-2 bg-white text-gray-700 border border-gray-200 hover:bg-gray-50 px-4 py-2.5 rounded-lg transition-colors text-sm font-medium shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
            Export CSV
        </a>
    </div>
</div>

<!-- Search & Filters -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5 mb-6">
    <form action="students.php" method="GET" class="flex flex-col md:flex-row gap-4">
        <div class="flex-1 relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name or email..." class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
        </div>
        <div class="w-full md:w-48">
            <select name="filter" class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all bg-white">
                <option value="">All Status</option>
                <option value="pending" <?php if ($filter === 'pending') echo 'selected'; ?>>Pending</option>
                <option value="sent" <?php if ($filter === 'sent') echo 'selected'; ?>>Sent</option>
                <option value="verified" <?php if ($filter === 'verified') echo 'selected'; ?>>Verified</option>
                <option value="failed" <?php if ($filter === 'failed') echo 'selected'; ?>>Failed</option>
            </select>
        </div>
        <button type="submit" class="px-6 py-2.5 bg-slate-800 text-white font-medium rounded-lg hover:bg-slate-700 transition-colors shadow-sm">
            Filter
        </button>
        <?php if($search || $filter): ?>
            <a href="students.php" class="px-6 py-2.5 bg-gray-100 text-gray-600 font-medium rounded-lg hover:bg-gray-200 transition-colors text-center">
                Reset
            </a>
        <?php endif; ?>
    </form>
</div>

<!-- Students Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50/50 border-b border-gray-100">
                    <th class="px-4 py-3 sm:px-6 sm:py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">ID</th>
                    <th class="px-4 py-3 sm:px-6 sm:py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Name</th>
                    <th class="px-4 py-3 sm:px-6 sm:py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Email</th>
                    <th class="px-4 py-3 sm:px-6 sm:py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider text-center">Status</th>
                    <th class="px-4 py-3 sm:px-6 sm:py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider text-center">Received</th>
                    <th class="px-4 py-3 sm:px-6 sm:py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider text-center">Verified At</th>
                    <th class="px-4 py-3 sm:px-6 sm:py-4 text-xs font-semibold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($students as $student): ?>
                <tr class="hover:bg-gray-50/50 transition-colors">
                    <td class="px-4 py-3 sm:px-6 sm:py-4 text-sm text-gray-500">#<?php echo $student['id']; ?></td>
                    <td class="px-4 py-3 sm:px-6 sm:py-4 text-sm font-medium text-gray-900"><?php echo htmlspecialchars($student['name']); ?></td>
                    <td class="px-4 py-3 sm:px-6 sm:py-4 text-sm text-gray-600"><?php echo htmlspecialchars($student['email']); ?></td>
                    <td class="px-4 py-3 sm:px-6 sm:py-4 text-center">
                        <?php 
                        $statusClasses = [
                            'verified' => 'bg-green-100 text-green-800 border-green-200',
                            'sent' => 'bg-blue-100 text-blue-800 border-blue-200',
                            'failed' => 'bg-red-100 text-red-800 border-red-200',
                            'pending' => 'bg-yellow-100 text-yellow-800 border-yellow-200'
                        ];
                        $statusClass = $statusClasses[$student['status']] ?? $statusClasses['pending'];
                        ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border <?php echo $statusClass; ?>">
                            <?php echo ucfirst($student['status']); ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 sm:px-6 sm:py-4 text-center">
                        <?php if ($student['opened_at']): ?>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-100 text-purple-800">
                                Yes (<?php echo date('M j', strtotime($student['opened_at'])); ?>)
                            </span>
                        <?php else: ?>
                            <span class="text-gray-400 text-xs">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 sm:px-6 sm:py-4 text-sm text-gray-500 text-center">
                        <?php echo $student['verified_at'] ? date('M j, Y H:i', strtotime($student['verified_at'])) : '-'; ?>
                    </td>
                    <td class="px-4 py-3 sm:px-6 sm:py-4 text-right space-x-2">
                        <button onclick='openEditModal(<?php echo json_encode($student); ?>)' class="text-blue-600 hover:text-blue-800 transition-colors" title="Edit">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        </button>
                        <form action="student_actions.php" method="POST" onsubmit="return confirm('Resend verification email?');" class="inline">
                            <input type="hidden" name="action" value="resend">
                            <input type="hidden" name="id" value="<?php echo $student['id']; ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <button type="submit" class="text-purple-600 hover:text-purple-800 transition-colors" title="Resend Email">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            </button>
                        </form>
                        <form action="student_actions.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this student?');" class="inline">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $student['id']; ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <button type="submit" class="text-red-600 hover:text-red-800 transition-colors" title="Delete">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($students)): ?>
                    <tr>
                        <td colspan="6" class="px-4 py-12 sm:px-6 text-center text-gray-500">
                            <div class="flex flex-col items-center justify-center">
                                <svg class="w-12 h-12 text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                <p class="text-base font-medium text-gray-600">No students found</p>
                                <p class="text-sm text-gray-400 mt-1">Try adjusting your filters or add a new student.</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="bg-gray-50 px-6 py-4 border-t border-gray-100 flex items-center justify-between">
        <div class="hidden sm:block text-sm text-gray-500">
            Page <span class="font-medium"><?php echo $page; ?></span> of <span class="font-medium"><?php echo $total_pages; ?></span>
        </div>
        <div class="flex space-x-1">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&filter=<?php echo urlencode($filter); ?>" class="px-3 py-1 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">Previous</a>
            <?php endif; ?>
            
            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&filter=<?php echo urlencode($filter); ?>" class="px-3 py-1 border <?php echo $i == $page ? 'border-blue-500 bg-blue-50 text-blue-600' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'; ?> rounded-md text-sm font-medium">
                        <?php echo $i; ?>
                    </a>
                <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                    <span class="px-3 py-1 text-gray-500">...</span>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&filter=<?php echo urlencode($filter); ?>" class="px-3 py-1 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">Next</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Import Modal -->
<div id="importModal" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6 relative">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-xl font-bold text-gray-900">Import Students (CSV)</h3>
            <button onclick="closeModal('importModal')" class="text-gray-400 hover:text-gray-500">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        
        <div class="space-y-4">
            <p class="text-sm text-gray-500">
                Format: Name, Email (No header required) <br>
                <a href="../sample_students.csv" download class="text-blue-600 hover:text-blue-700 font-medium hover:underline">Download Sample CSV</a>
            </p>
            
            <form action="student_actions.php?action=import" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                
                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg hover:border-blue-400 transition-colors group cursor-pointer" onclick="document.getElementById('csv_file').click()">
                    <div class="space-y-1 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400 group-hover:text-blue-500 transition-colors" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                            <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <div class="flex text-sm text-gray-600 justify-center">
                            <span class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500">
                                Upload a file
                            </span>
                        </div>
                        <p class="text-xs text-gray-500">CSV up to 10MB</p>
                    </div>
                </div>
                <input id="csv_file" name="csv_file" type="file" accept=".csv" class="hidden" required onchange="this.previousElementSibling.classList.add('border-blue-500', 'bg-blue-50')">
                
                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" onclick="closeModal('importModal')" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 font-medium text-sm">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 font-medium text-sm shadow-sm">Import</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Student Modal -->
<div id="addStudentModal" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6 relative">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-xl font-bold text-gray-900">Add New Student</h3>
            <button onclick="closeModal('addStudentModal')" class="text-gray-400 hover:text-gray-500">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        
        <form action="student_actions.php?action=add" method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1" for="add_name">Name</label>
                <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="add_name" name="name" type="text" required>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1" for="add_email">Email</label>
                <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="add_email" name="email" type="email" required>
            </div>
            
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="closeModal('addStudentModal')" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 font-medium text-sm">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium text-sm shadow-sm">Add Student</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Student Modal -->
<div id="editStudentModal" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-4 sm:p-6 relative">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-xl font-bold text-gray-900">Edit Student</h3>
            <button onclick="closeModal('editStudentModal')" class="text-gray-400 hover:text-gray-500">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        
        <form action="student_actions.php?action=edit" method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" id="edit_id" name="id">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1" for="edit_name">Name</label>
                <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="edit_name" name="name" type="text" required>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1" for="edit_email">Email</label>
                <input class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" id="edit_email" name="email" type="email" required>
            </div>
            
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="closeModal('editStudentModal')" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 font-medium text-sm">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium text-sm shadow-sm">Update Student</button>
            </div>
        </form>
    </div>
</div>

<!-- Logs Modal -->
<div id="logsModal" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full p-6 relative max-h-[80vh] flex flex-col">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-bold text-gray-900">Student Logs</h3>
            <button onclick="closeModal('logsModal')" class="text-gray-400 hover:text-gray-500">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        
        <div class="flex-1 overflow-y-auto pr-2">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100">
                        <th class="px-3 py-2 text-xs font-semibold text-gray-500 uppercase">Time</th>
                        <th class="px-3 py-2 text-xs font-semibold text-gray-500 uppercase">Action</th>
                        <th class="px-3 py-2 text-xs font-semibold text-gray-500 uppercase">Details</th>
                    </tr>
                </thead>
                <tbody id="logsTableBody" class="divide-y divide-gray-100">
                    <!-- Logs will be populated here -->
                </tbody>
            </table>
        </div>
        
        <div class="mt-6 flex justify-end">
            <button type="button" onclick="closeModal('logsModal')" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 font-medium text-sm">Close</button>
        </div>
    </div>
</div>

<script>
    function viewLogs(studentId) {
        const tbody = document.getElementById('logsTableBody');
        tbody.innerHTML = '<tr><td colspan="3" class="px-3 py-4 text-center text-gray-500">Loading...</td></tr>';
        openModal('logsModal');
        
        fetch('get_logs.php?id=' + studentId)
            .then(response => response.json())
            .then(data => {
                tbody.innerHTML = '';
                if (data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="3" class="px-3 py-4 text-center text-gray-500">No logs found</td></tr>';
                    return;
                }
                
                data.forEach(log => {
                    const tr = document.createElement('tr');
                    tr.className = 'hover:bg-gray-50/50';
                    tr.innerHTML = `
                        <td class="px-3 py-2 text-sm text-gray-500 whitespace-nowrap">${new Date(log.created_at).toLocaleString()}</td>
                        <td class="px-3 py-2 text-sm font-medium text-gray-900">${log.action}</td>
                        <td class="px-3 py-2 text-sm text-gray-600">${log.details || '-'}</td>
                    `;
                    tbody.appendChild(tr);
                });
            })
            .catch(error => {
                tbody.innerHTML = '<tr><td colspan="3" class="px-3 py-4 text-center text-red-500">Error loading logs</td></tr>';
                console.error('Error:', error);
            });
    }

    function openModal(modalId) {
        document.getElementById(modalId).classList.remove('hidden');
    }
    
    function closeModal(modalId) {
        document.getElementById(modalId).classList.add('hidden');
    }
    
    function openEditModal(student) {
        document.getElementById('edit_id').value = student.id;
        document.getElementById('edit_name').value = student.name;
        document.getElementById('edit_email').value = student.email;
        openModal('editStudentModal');
    }
</script>

<?php require_once '../templates/admin_footer.php'; ?>
