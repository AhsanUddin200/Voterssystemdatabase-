<?php
session_start();
include "db.php";

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$action = isset($_GET['action']) ? $_GET['action'] : '';
$msg = '';
$msg_type = '';

// Check if admin is logged in
$is_admin_logged_in = isset($_SESSION['logged_in']) && $_SESSION['user_type'] == 'admin';

if($id > 0 && $action == 'approve') {
    $result = $conn->query("UPDATE users SET status = 'active' WHERE id = $id");
    
    if($result) {
        // Get user data for auto-login
        $user_data = $conn->query("SELECT * FROM users WHERE id = $id")->fetch_assoc();
        
        // If admin is logged in, also update the user's pending session
        if($user_data) {
            // Create or update session for auto-login
            $_SESSION['auto_approve_user_id'] = $user_data['id'];
            $_SESSION['auto_approve_user_name'] = $user_data['name'];
            $_SESSION['auto_approve_user_cnic'] = $user_data['cnic'];
        }
        
        $msg = "✅ User ID #$id has been approved successfully!";
        $msg_type = 'success';
    } else {
        $msg = "❌ Failed to approve user!";
        $msg_type = 'error';
    }
} elseif($id > 0 && $action == 'reject') {
    $result = $conn->query("UPDATE users SET status = 'rejected' WHERE id = $id");
    if($result) {
        $msg = "❌ User ID #$id has been rejected!";
        $msg_type = 'error';
    } else {
        $msg = "❌ Failed to reject user!";
        $msg_type = 'error';
    }
} elseif($id > 0 && $action == '') {
    $msg = "⚠️ No action specified!";
    $msg_type = 'warning';
} elseif($id == 0) {
    $msg = "⚠️ Invalid user ID!";
    $msg_type = 'warning';
}

// Get pending users for display
$pending_users = $conn->query("SELECT * FROM users WHERE status = 'pending' ORDER BY created_at DESC");
$active_users = $conn->query("SELECT * FROM users WHERE status = 'active' ORDER BY created_at DESC");
$rejected_users = $conn->query("SELECT * FROM users WHERE status = 'rejected' ORDER BY created_at DESC");

// Count totals
$pending_count = $pending_users ? $pending_users->num_rows : 0;
$active_count = $active_users ? $active_users->num_rows : 0;
$rejected_count = $rejected_users ? $rejected_users->num_rows : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Approvals | Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body { background: #eef3f8; }
        .sidebar-link { transition: all 0.2s; }
        .sidebar-link:hover { background-color: #e6f7e6; color: #006300; }
    </style>
</head>
<body class="bg-[#eef3f8]">

<div class="flex flex-col md:flex-row">
    <!-- SIDEBAR -->
    <aside class="w-full md:w-72 bg-white shadow-xl p-5 md:min-h-screen border-r border-gray-100">
        <h2 class="text-xl font-bold text-[#006300] flex items-center gap-2 mb-8">
            <i data-lucide="menu" class="w-5 h-5"></i> Dashboard Menu
        </h2>
        <ul class="space-y-2">
            <li>
                <a href="dashboard.php" class="flex items-center gap-3 p-3 rounded-xl sidebar-link font-medium text-gray-700">
                    <i data-lucide="layout-dashboard" class="w-5 h-5"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="add_family.php" class="flex items-center gap-3 p-3 rounded-xl sidebar-link font-medium text-gray-700">
                    <i data-lucide="home" class="w-5 h-5"></i> Add Family
                </a>
            </li>
            <li>
                <a href="add_member.php" class="flex items-center gap-3 p-3 rounded-xl sidebar-link font-medium text-gray-700">
                    <i data-lucide="user-plus" class="w-5 h-5"></i> Add Member
                </a>
            </li>
            <li>
                <a href="families.php" class="flex items-center gap-3 p-3 rounded-xl sidebar-link font-medium text-gray-700">
                    <i data-lucide="eye" class="w-5 h-5"></i> View Families
                </a>
            </li>
            <li>
                <a href="all_families.php" class="flex items-center gap-3 p-3 rounded-xl sidebar-link font-medium text-gray-700">
                    <i data-lucide="folder-tree" class="w-5 h-5"></i> All Families
                </a>
            </li>
            <li>
                <a href="print_family.php" class="flex items-center gap-3 p-3 rounded-xl sidebar-link font-medium text-gray-700">
                    <i data-lucide="printer" class="w-5 h-5"></i> Print Report
                </a>
            </li>
            <li>
                <a href="approve_user.php" class="flex items-center gap-3 p-3 rounded-xl sidebar-link font-medium text-gray-700 bg-yellow-50 text-yellow-700">
                    <i data-lucide="user-check" class="w-5 h-5"></i> User Approvals
                    <?php if($pending_count > 0): ?>
                        <span class="ml-auto bg-yellow-500 text-white text-xs px-2 py-0.5 rounded-full"><?php echo $pending_count; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="mt-4 pt-3 border-t border-gray-200">
                <a href="logout.php" class="flex items-center gap-3 p-3 rounded-xl sidebar-link font-medium text-red-600 hover:bg-red-50">
                    <i data-lucide="log-out" class="w-5 h-5"></i> Logout
                </a>
            </li>
        </ul>
        <div class="mt-10 pt-6 border-t border-gray-100">
            <div class="text-xs text-gray-400 flex items-center gap-1">
                <i data-lucide="shield" class="w-3 h-3"></i> Admin Access Only
            </div>
            <div class="text-xs text-gray-400 flex items-center gap-1 mt-2">
                <i data-lucide="users" class="w-3 h-3"></i> User Management
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="flex-1 p-6 md:p-8">
        
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl md:text-4xl font-extrabold text-[#006300] tracking-tight">User Approvals</h1>
            <p class="text-gray-500 mt-1">Manage and approve new user registrations</p>
        </div>

        <!-- Message Alert -->
        <?php if($msg): ?>
            <div class="mb-6 p-4 rounded-lg shadow <?php echo $msg_type == 'success' ? 'bg-green-100 border-l-4 border-green-500 text-green-700' : ($msg_type == 'error' ? 'bg-red-100 border-l-4 border-red-500 text-red-700' : 'bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700'); ?>">
                <?php echo $msg; ?>
            </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-2xl shadow-xl p-6 border-l-8 border-yellow-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Pending Approvals</p>
                        <p class="text-4xl font-bold text-yellow-600"><?php echo $pending_count; ?></p>
                    </div>
                    <i data-lucide="clock" class="w-12 h-12 text-yellow-400"></i>
                </div>
            </div>
            <div class="bg-white rounded-2xl shadow-xl p-6 border-l-8 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Active Users</p>
                        <p class="text-4xl font-bold text-green-600"><?php echo $active_count; ?></p>
                    </div>
                    <i data-lucide="users" class="w-12 h-12 text-green-400"></i>
                </div>
            </div>
            <div class="bg-white rounded-2xl shadow-xl p-6 border-l-8 border-red-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Rejected Users</p>
                        <p class="text-4xl font-bold text-red-600"><?php echo $rejected_count; ?></p>
                    </div>
                    <i data-lucide="ban" class="w-12 h-12 text-red-400"></i>
                </div>
            </div>
        </div>

        <!-- Pending Users -->
        <div class="bg-white rounded-2xl shadow-xl p-6 mb-8">
            <h2 class="text-2xl font-bold text-yellow-600 mb-4 flex items-center gap-2">
                <i data-lucide="clock" class="w-6 h-6"></i> Pending Approvals 
            </h2>
            
            <?php if($pending_users && $pending_users->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-gray-100">
                            <tr><th class="p-3">ID</th><th class="p-3">Name</th><th class="p-3">CNIC</th><th class="p-3">Registered On</th><th class="p-3">Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php while($user = $pending_users->fetch_assoc()): ?>
                            <tr class="border-b hover:bg-gray-50">
                                <td class="p-3 font-medium">#<?php echo $user['id']; ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($user['name']); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($user['cnic']); ?></td>
                                <td class="p-3"><?php echo date('d-m-Y H:i', strtotime($user['created_at'])); ?></td>
                                <td class="p-3 flex gap-2">
                                    <a href="approve_user.php?id=<?php echo $user['id']; ?>&action=approve" class="bg-green-500 text-white px-3 py-1.5 rounded-lg text-sm hover:bg-green-600 transition">
                                        ✅ Approve
                                    </a>
                                    <a href="approve_user.php?id=<?php echo $user['id']; ?>&action=reject" class="bg-red-500 text-white px-3 py-1.5 rounded-lg text-sm hover:bg-red-600 transition">
                                        ❌ Reject
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-8 text-gray-400">
                    <i data-lucide="check-circle" class="w-12 h-12 mx-auto mb-2"></i>
                    <p>No pending approvals</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Active Users -->
        <div class="bg-white rounded-2xl shadow-xl p-6 mb-8">
            <h2 class="text-2xl font-bold text-green-600 mb-4 flex items-center gap-2">
                <i data-lucide="users" class="w-6 h-6"></i> Active Users
            </h2>
            
            <?php if($active_users && $active_users->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-gray-100">
                            <tr><th class="p-3">ID</th><th class="p-3">Name</th><th class="p-3">CNIC</th><th class="p-3">Approved On</th></tr>
                        </thead>
                        <tbody>
                            <?php while($user = $active_users->fetch_assoc()): ?>
                            <tr class="border-b hover:bg-gray-50">
                                <td class="p-3">#<?php echo $user['id']; ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($user['name']); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($user['cnic']); ?></td>
                                <td class="p-3"><?php echo date('d-m-Y H:i', strtotime($user['created_at'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-8 text-gray-400">
                    <p>No active users</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
    lucide.createIcons();
    
    // Auto-refresh to show updated counts
    setTimeout(function() {
        location.reload();
    }, 3000);
</script>

</body>
</html>