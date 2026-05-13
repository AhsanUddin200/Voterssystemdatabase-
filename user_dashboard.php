<?php include "db.php"; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>User Dashboard | Voter Registration System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { background: #eef3f8; font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        .card-hover { transition: transform 0.2s ease, box-shadow 0.2s ease; cursor: pointer; }
        .card-hover:hover { transform: translateY(-4px); box-shadow: 0 20px 25px -12px rgba(0, 0, 0, 0.1); }
        .stat-number { font-feature-settings: "tnum"; font-variant-numeric: tabular-nums; }
        .search-input:focus { ring: 2px solid #006300; border-color: #006300; outline: none; }
        .result-card { transition: all 0.3s ease; }
        .result-card:hover { transform: translateX(5px); background-color: #f0fdf4; }
        @media (max-width: 640px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .stat-card { padding: 12px; }
            .stat-number { font-size: 1.5rem; }
        }
    </style>
</head>
<body class="bg-[#eef3f8] text-gray-800">

<?php
// Check if user is logged in (simple session check)
session_start();
$is_admin = isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin';
$search_results = null;
$search_type = '';
$search_value = '';
$family_data = null;
$view_family = isset($_GET['view_family']) ? intval($_GET['view_family']) : 0;

// Handle search
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_type = $_GET['search_type'] ?? 'name';
    $search_value = mysqli_real_escape_string($conn, $_GET['search']);
    
    if ($search_type == 'name') {
        $search_results = $conn->query("SELECT * FROM members WHERE name LIKE '%$search_value%' ORDER BY name ASC");
    } elseif ($search_type == 'cnic') {
        $search_results = $conn->query("SELECT * FROM members WHERE cnic LIKE '%$search_value%' ORDER BY name ASC");
    } elseif ($search_type == 'phone') {
        $search_results = $conn->query("SELECT * FROM members WHERE whatsapp LIKE '%$search_value%' ORDER BY name ASC");
    }
}

// View single family data
if ($view_family > 0) {
    $family_info = $conn->query("SELECT * FROM families WHERE id = $view_family")->fetch_assoc();
    $family_members = $conn->query("SELECT * FROM members WHERE family_id = $view_family ORDER BY family_role DESC, name ASC");
}

// Get all families for the view families section
$all_families = $conn->query("SELECT families.*, COUNT(members.id) as member_count FROM families LEFT JOIN members ON families.id = members.family_id GROUP BY families.id ORDER BY families.family_name ASC");

// Basic counts for stats
function safe_fetch($conn, $sql) {
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['total'] ?? 0;
    }
    return 0;
}

$totalMembers = safe_fetch($conn, "SELECT COUNT(*) as total FROM members");
$totalMale = safe_fetch($conn, "SELECT COUNT(*) as total FROM members WHERE gender='male'");
$totalFemale = safe_fetch($conn, "SELECT COUNT(*) as total FROM members WHERE gender='female'");
$totalFamilies = safe_fetch($conn, "SELECT COUNT(*) as total FROM families");
$totalActive = safe_fetch($conn, "SELECT COUNT(*) as total FROM members WHERE status='active'");
?>

<!-- TOP NAVBAR -->
<div class="bg-[#006300] text-white px-4 sm:px-6 py-4 flex flex-col sm:flex-row justify-between items-center shadow-md sticky top-0 z-10 gap-3">
    <div class="flex items-center gap-3">
        <i data-lucide="shield" class="w-7 h-7"></i>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight">Voter Registration System</h1>
    </div>
    <div class="flex gap-3 items-center">
        <div class="bg-white/20 backdrop-blur-sm px-4 py-2 rounded-full text-sm font-medium">
            👤 User Access | Read Only
        </div>
        <?php if($is_admin) { ?>
        <a href="dashboard.php" class="bg-white text-[#006300] px-4 py-2 rounded-full text-sm font-bold hover:bg-gray-100">
            Admin Panel →
        </a>
        <?php } ?>
    </div>
</div>

<div class="max-w-7xl mx-auto p-4 sm:p-6 md:p-8">
    
    <!-- Welcome Section with Image -->
    <div class="bg-gradient-to-r from-green-50 to-blue-50 rounded-2xl p-6 mb-8 flex flex-col md:flex-row items-center gap-6 shadow-lg">
        <div class="w-32 h-32 md:w-40 md:h-40 rounded-full bg-[#006300] flex items-center justify-center shadow-xl">
            <i data-lucide="vote" class="w-16 h-16 text-white"></i>
        </div>
        <div class="text-center md:text-left">
            <h2 class="text-2xl md:text-3xl font-bold text-[#006300]">Welcome to Voter System</h2>
            <p class="text-gray-600 mt-2">Search any voter by Name, CNIC, or Phone Number</p>
            <p class="text-sm text-gray-500 mt-1">🔍 You can view member details and family information</p>
        </div>
    </div>

    <!-- SEARCH SECTION -->
    <div class="bg-white rounded-2xl shadow-xl p-6 mb-8">
        <h3 class="text-xl font-bold text-[#006300] mb-4 flex items-center gap-2">
            <i data-lucide="search" class="w-5 h-5"></i> Search Member
        </h3>
        <form method="GET" class="flex flex-col sm:flex-row gap-3">
            <select name="search_type" class="w-full sm:w-40 border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-[#006300]">
                <option value="name" <?php echo ($search_type == 'name') ? 'selected' : ''; ?>>🔍 By Name</option>
                <option value="cnic" <?php echo ($search_type == 'cnic') ? 'selected' : ''; ?>>🆔 By CNIC</option>
                <option value="phone" <?php echo ($search_type == 'phone') ? 'selected' : ''; ?>>📞 By Phone</option>
            </select>
            <input type="text" name="search" placeholder="Enter search term..." value="<?php echo htmlspecialchars($search_value); ?>" class="flex-1 border border-gray-300 rounded-xl px-4 py-3 search-input" required>
            <button type="submit" class="bg-[#006300] text-white px-6 py-3 rounded-xl hover:bg-green-700 transition font-medium">
                <i data-lucide="search" class="w-4 h-4 inline"></i> Search
            </button>
        </form>
    </div>

    <!-- SEARCH RESULTS -->
    <?php if($search_results !== null) { ?>
    <div class="bg-white rounded-2xl shadow-xl p-6 mb-8">
        <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
            <i data-lucide="users" class="w-5 h-5 text-[#006300]"></i> 
            Search Results (<?php echo $search_results->num_rows; ?> found)
        </h3>
        
        <?php if($search_results->num_rows > 0) { ?>
            <div class="space-y-3">
                <?php while($member = $search_results->fetch_assoc()) { 
                    // Get family name
                    $fam = $conn->query("SELECT family_name FROM families WHERE id = {$member['family_id']}")->fetch_assoc();
                ?>
                <div class="border rounded-xl p-4 result-card hover:shadow-md transition">
                    <div class="flex flex-col sm:flex-row justify-between items-start gap-3">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h4 class="font-bold text-lg text-gray-800"><?php echo htmlspecialchars($member['name']); ?></h4>
                                <span class="text-xs px-2 py-1 rounded-full <?php echo ($member['gender'] == 'male') ? 'bg-blue-100 text-blue-700' : 'bg-pink-100 text-pink-700'; ?>">
                                    <?php echo ucfirst($member['gender']); ?>
                                </span>
                                <span class="text-xs px-2 py-1 rounded-full <?php echo ($member['status'] == 'active') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                                    <?php echo ucfirst($member['status']); ?>
                                </span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-2 text-sm text-gray-600">
                                <div>🆔 CNIC: <?php echo htmlspecialchars($member['cnic']); ?></div>
                                <div>📞 Phone: <?php echo htmlspecialchars($member['whatsapp']) ?: 'N/A'; ?></div>
                                <div>📍 Halqa: <?php echo htmlspecialchars($member['halqa']) ?: 'N/A'; ?></div>
                                <div>🏠 Family: <?php echo htmlspecialchars($fam['family_name'] ?? 'N/A'); ?></div>
                                <div>⭐ Role: <?php echo ucfirst($member['role']) ?: 'N/A'; ?></div>
                                <div>📚 Tanzeem: <?php echo htmlspecialchars($member['tanzeem']) ?: 'N/A'; ?></div>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <a href="?view_family=<?php echo $member['family_id']; ?>" class="bg-blue-500 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-600 transition whitespace-nowrap">
                                <i data-lucide="eye" class="w-4 h-4 inline"></i> View Family
                            </a>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>
        <?php } else { ?>
            <div class="text-center py-8 text-gray-400">
                <i data-lucide="user-x" class="w-12 h-12 mx-auto mb-2"></i>
                <p>No members found matching your search.</p>
            </div>
        <?php } ?>
    </div>
    <?php } ?>

    <!-- STATS CARDS (Read-only - Just for info) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-5 mb-8 stats-grid">
        <div class="bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-md border-l-4 border-[#006300]">
            <p class="text-gray-500 text-xs sm:text-sm uppercase">Total Members</p>
            <p class="text-xl sm:text-3xl font-black stat-number"><?php echo $totalMembers; ?></p>
        </div>
        <div class="bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-md border-l-4 border-blue-600">
            <p class="text-gray-500 text-xs sm:text-sm uppercase">Male</p>
            <p class="text-xl sm:text-3xl font-black stat-number text-blue-700"><?php echo $totalMale; ?></p>
        </div>
        <div class="bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-md border-l-4 border-pink-500">
            <p class="text-gray-500 text-xs sm:text-sm uppercase">Female</p>
            <p class="text-xl sm:text-3xl font-black stat-number text-pink-500"><?php echo $totalFemale; ?></p>
        </div>
        <div class="bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-md border-l-4 border-green-500">
            <p class="text-gray-500 text-xs sm:text-sm uppercase">Active</p>
            <p class="text-xl sm:text-3xl font-black stat-number text-green-600"><?php echo $totalActive; ?></p>
        </div>
        <div class="bg-white rounded-xl sm:rounded-2xl p-3 sm:p-5 shadow-md border-l-4 border-orange-500">
            <p class="text-gray-500 text-xs sm:text-sm uppercase">Families</p>
            <p class="text-xl sm:text-3xl font-black stat-number text-orange-600"><?php echo $totalFamilies; ?></p>
        </div>
    </div>

    <!-- VIEW SINGLE FAMILY DETAILS -->
    <?php if($view_family > 0 && isset($family_info)) { ?>
    <div class="bg-white rounded-2xl shadow-xl p-6 mb-8">
        <div class="flex justify-between items-center mb-6 flex-wrap gap-3">
            <h3 class="text-2xl font-bold text-[#006300] flex items-center gap-2">
                <i data-lucide="home" class="w-6 h-6"></i> 
                Family: <?php echo htmlspecialchars($family_info['family_name']); ?>
            </h3>
            <a href="?search_type=<?php echo $search_type; ?>&search=<?php echo urlencode($search_value); ?>" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition text-sm">
                ← Back to Results
            </a>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="p-3">Name</th>
                        <th class="p-3">CNIC</th>
                        <th class="p-3">Gender</th>
                        <th class="p-3">Role</th>
                        <th class="p-3">Family Position</th>
                        <th class="p-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($family_members && $family_members->num_rows > 0) {
                        while($member = $family_members->fetch_assoc()) { ?>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="p-3 font-medium"><?php echo htmlspecialchars($member['name']); ?></td>
                            <td class="p-3"><?php echo htmlspecialchars($member['cnic']); ?></td>
                            <td class="p-3 capitalize">
                                <span class="px-2 py-1 rounded-full text-xs <?php echo ($member['gender'] == 'male') ? 'bg-blue-100 text-blue-700' : 'bg-pink-100 text-pink-700'; ?>">
                                    <?php echo $member['gender']; ?>
                                </span>
                            </td>
                            <td class="p-3 capitalize"><?php echo $member['role'] ?: 'N/A'; ?></td>
                            <td class="p-3 capitalize">
                                <span class="px-2 py-1 rounded-full text-xs <?php echo ($member['family_role'] == 'head') ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600'; ?>">
                                    <?php echo ($member['family_role'] == 'head') ? 'Head of Family' : 'Family Member'; ?>
                                </span>
                            </td>
                            <td class="p-3">
                                <span class="px-2 py-1 rounded-full text-xs <?php echo ($member['status'] == 'active') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                                    <?php echo ucfirst($member['status']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php }
                    } else { ?>
                        <tr><td colspan="6" class="p-8 text-center text-gray-400">No members in this family</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php } ?>

    <!-- ALL FAMILIES SECTION -->
    <div class="bg-white rounded-2xl shadow-xl p-6">
        <h3 class="text-xl font-bold text-[#006300] mb-4 flex items-center gap-2">
            <i data-lucide="folder-tree" class="w-5 h-5"></i> All Families
        </h3>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="p-3">Family ID</th>
                        <th class="p-3">Family Name</th>
                        <th class="p-3">Members</th>
                        <th class="p-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($all_families && $all_families->num_rows > 0) {
                        while($family = $all_families->fetch_assoc()) { ?>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="p-3">#<?php echo $family['id']; ?></td>
                            <td class="p-3 font-semibold"><?php echo htmlspecialchars($family['family_name']); ?></td>
                            <td class="p-3">
                                <span class="bg-gray-100 px-3 py-1 rounded-full text-sm"><?php echo $family['member_count']; ?> members</span>
                            </td>
                            <td class="p-3">
                                <a href="?view_family=<?php echo $family['id']; ?>" class="bg-blue-500 text-white px-3 py-1.5 rounded-lg text-sm hover:bg-blue-600 transition inline-flex items-center gap-1">
                                    <i data-lucide="eye" class="w-3 h-3"></i> View Details
                                </a>
                            </td>
                        </tr>
                    <?php }
                    } else { ?>
                        <tr><td colspan="4" class="p-8 text-center text-gray-400">No families found</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- FOOTER NOTE -->
    <div class="mt-8 text-center text-gray-400 text-sm">
        <p>🔒 This is a read-only user interface. Contact admin for modifications.</p>
        <p class="mt-1">© Voter Registration System | User Access Only</p>
    </div>
</div>

<script>
    lucide.createIcons();
</script>
</body>
</html>