<?php include "db.php"; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>User Dashboard | Voter Registration System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { background: #eef3f8; font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        .search-input:focus { ring: 2px solid #006300; border-color: #006300; outline: none; }
        .result-card { transition: all 0.3s ease; }
        .result-card:hover { transform: translateX(5px); background-color: #f0fdf4; }
        .vote-badge { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 20px; font-size: 11px; font-weight: 500; }
        @media (max-width: 640px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .stat-number { font-size: 1.5rem; }
        }
        .perspective-1000 { perspective: 1000px; }
        .transform-style-3d { transform-style: preserve-3d; }
        .translate-z-20 { transform: translateZ(20px); }
        .translate-z-10 { transform: translateZ(10px); }
        @keyframes shine {
            0% { transform: translateX(-100%) rotate(45deg); }
            20% { transform: translateX(100%) rotate(45deg); }
            100% { transform: translateX(100%) rotate(45deg); }
        }
        .animate-shine { animation: shine 3s ease-in-out infinite; }
        .hover\:translate-y-\[-8px\]:hover { transform: translateY(-8px); }
        .hover\:translate-z-20:hover { transform: translateZ(20px); }
        .shadow-2xl { box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); }
    </style>
</head>
<body class="bg-[#eef3f8] text-gray-800">

<?php
session_start();
$is_admin = isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin';
$search_results = null;
$search_type = '';
$search_value = '';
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

// For stats - ACTUAL DATABASE COUNTS
$totalMembers = 0;
$totalFamilies = 0;
$totalActive = 0;
if (isset($conn) && $conn) {
    $resMem = $conn->query("SELECT COUNT(*) as cnt FROM members");
    if($resMem && $row = $resMem->fetch_assoc()) $totalMembers = $row['cnt'];
    $resFam = $conn->query("SELECT COUNT(*) as cnt FROM families");
    if($resFam && $row = $resFam->fetch_assoc()) $totalFamilies = $row['cnt'];
    $resAct = $conn->query("SELECT COUNT(*) as cnt FROM members WHERE status = 'active'");
    if($resAct && $row = $resAct->fetch_assoc()) $totalActive = $row['cnt'];
}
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
    
    <!-- 3D PREMIUM BANNER -->
    <div class="relative mb-12 perspective-1000">
        <div class="relative transform-style-3d transition-all duration-500 hover:translate-y-[-8px]">
            <div class="absolute -inset-1 bg-gradient-to-r from-emerald-500 via-green-500 to-blue-500 rounded-2xl blur-xl opacity-50 group-hover:opacity-75 transition duration-500"></div>
            
            <div class="relative bg-gradient-to-br from-gray-900 to-gray-800 rounded-2xl overflow-hidden shadow-2xl transform transition-all duration-500 min-h-[320px] md:min-h-[380px]">
                
                <div class="absolute inset-0 overflow-hidden">
                    <img 
                        src="https://static.wixstatic.com/media/290a4a_ca760668557542b79bad40e91eb5e565~mv2.jpg/v1/fill/w_640,h_272,al_c,q_80,usm_0.66_1.00_0.01,enc_avif,quality_auto/290a4a_ca760668557542b79bad40e91eb5e565~mv2.jpg"
                        class="w-full h-full object-cover transition-transform duration-700 hover:scale-110"
                        style="object-position: center -1%"
                        alt="voter banner"
                    >
                    <div class="absolute inset-0 bg-gradient-to-r from-black/80 via-black/50 to-transparent"></div>
                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                </div>

                <div class="relative z-10 p-8 md:p-10 lg:p-12">
                    <div class="flex flex-col lg:flex-row items-center gap-8 lg:gap-12">
                        <div class="flex-1 text-center lg:text-left transform transition-all duration-500 hover:translate-z-10">
                            <div class="inline-flex items-center gap-2 px-4 py-1.5 bg-gradient-to-r from-emerald-500 to-green-600 rounded-full text-white text-xs font-bold mb-4 shadow-lg transform hover:scale-105 transition">
                                <span class="relative flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-green-300"></span>
                                </span>
                                <span> OFFICIAL VOTER SYSTEM </span>
                            </div>
                            <h2 class="text-3xl md:text-4xl lg:text-5xl font-black text-white mb-3 tracking-tight" style="text-shadow: 0 5px 15px rgba(0,0,0,0.5), 0 2px 0 rgba(255,255,255,0.1);">
                                Welcome to<br>
                                <span class="bg-gradient-to-r from-emerald-300 to-green-400 bg-clip-text text-transparent">Voter System</span>
                            </h2>
                            <p class="text-white/90 text-base md:text-lg mb-4 max-w-lg mx-auto lg:mx-0">
                                Search any voter by Name, CNIC, or Phone Number
                            </p>
                            <div class="flex flex-wrap gap-3 justify-center lg:justify-start mt-4">
                                <div class="group relative">
                                    <div class="absolute inset-0 bg-gradient-to-r from-blue-500 to-cyan-500 rounded-xl blur opacity-0 group-hover:opacity-50 transition"></div>
                                    <div class="relative flex items-center gap-2 px-4 py-2 bg-white/10 backdrop-blur-md rounded-xl border border-white/20 transform transition-all duration-300 hover:scale-105 hover:bg-white/20 shadow-lg">
                                        <i data-lucide="search" class="w-4 h-4 text-emerald-300"></i>
                                        <span class="text-white text-sm font-medium">Search Members</span>
                                    </div>
                                </div>
                                <div class="group relative">
                                    <div class="absolute inset-0 bg-gradient-to-r from-purple-500 to-pink-500 rounded-xl blur opacity-0 group-hover:opacity-50 transition"></div>
                                    <div class="relative flex items-center gap-2 px-4 py-2 bg-white/10 backdrop-blur-md rounded-xl border border-white/20 transform transition-all duration-300 hover:scale-105 hover:bg-white/20 shadow-lg">
                                        <i data-lucide="map-pin" class="w-4 h-4 text-emerald-300"></i>
                                        <span class="text-white text-sm font-medium">Vote Location</span>
                                    </div>
                                </div>
                                <div class="group relative">
                                    <div class="absolute inset-0 bg-gradient-to-r from-orange-500 to-red-500 rounded-xl blur opacity-0 group-hover:opacity-50 transition"></div>
                                    <div class="relative flex items-center gap-2 px-4 py-2 bg-white/10 backdrop-blur-md rounded-xl border border-white/20 transform transition-all duration-300 hover:scale-105 hover:bg-white/20 shadow-lg">
                                        <i data-lucide="users" class="w-4 h-4 text-emerald-300"></i>
                                        <span class="text-white text-sm font-medium">Family Info</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="hidden xl:block transform transition-all duration-500 hover:translate-x-[-10px]">
                            <div class="bg-white/10 backdrop-blur-md rounded-2xl p-5 border border-white/20 shadow-xl transform rotate-3 hover:rotate-0 transition">
                                <div class="text-center">
                                    <i data-lucide="bar-chart-3" class="w-8 h-8 text-emerald-300 mx-auto mb-2"></i>
                                    <p class="text-white/70 text-xs">Quick Stats</p>
                                    <div class="mt-3 space-y-2">
                                        <div class="flex justify-between gap-4 text-sm">
                                            <span class="text-white/60">Members</span>
                                            <span class="text-white font-bold"><?php echo $totalMembers; ?></span>
                                        </div>
                                        <div class="flex justify-between gap-4 text-sm">
                                            <span class="text-white/60">Families</span>
                                            <span class="text-white font-bold"><?php echo $totalFamilies; ?></span>
                                        </div>
                                        <div class="flex justify-between gap-4 text-sm">
                                            <span class="text-white/60">Active</span>
                                            <span class="text-white font-bold"><?php echo $totalActive; ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="absolute bottom-0 left-0 right-0 h-20 bg-gradient-to-t from-black/60 to-transparent pointer-events-none"></div>
            </div>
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
                                <div class="col-span-2 mt-1">
                                    <?php if($member['vote_at_current'] == 'yes') { ?>
                                        <span class="vote-badge bg-green-100 text-green-700">🗳️ Vote at: <?php echo htmlspecialchars($member['current_address']); ?></span>
                                    <?php } else { ?>
                                        <span class="vote-badge bg-yellow-100 text-yellow-700">⚠️ Vote at old location</span>
                                    <?php } ?>
                                    <?php if(!empty($member['old_vote_location'])) { ?>
                                        <span class="vote-badge bg-gray-100 text-gray-600 ml-2">📍 Old Vote: <?php echo htmlspecialchars($member['old_vote_location']); ?></span>
                                    <?php } ?>
                                    <?php if(!empty($member['vote_transfer_date']) && $member['vote_transfer_date'] != '0000-00-00') { ?>
                                        <span class="vote-badge bg-purple-100 text-purple-700 ml-2">📅 Transferred: <?php echo date('d/m/Y', strtotime($member['vote_transfer_date'])); ?></span>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <a href="?view_family=<?php echo $member['family_id']; ?>&search_type=<?php echo $search_type; ?>&search=<?php echo urlencode($search_value); ?>" class="bg-blue-500 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-600 transition whitespace-nowrap">
                                <i data-lucide="eye" class="w-4 h-4 inline"></i> View Family
                            </a>
                            <!-- NEW PRINT FAMILY BUTTON -->
                            <a href="print_family.php" onclick="return setFamilyId(<?php echo $member['family_id']; ?>)" class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-green-700 transition whitespace-nowrap">
                                <i data-lucide="printer" class="w-4 h-4 inline"></i> Print Family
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

    <!-- VIEW SINGLE FAMILY DETAILS -->
    <?php if($view_family > 0 && isset($family_info)) { ?>
    <div class="bg-white rounded-2xl shadow-xl p-6">
        <div class="flex justify-between items-center mb-6 flex-wrap gap-3">
            <h3 class="text-2xl font-bold text-[#006300] flex items-center gap-2">
                <i data-lucide="home" class="w-6 h-6"></i> 
                Family: <?php echo htmlspecialchars($family_info['family_name']); ?>
            </h3>
            <div class="flex gap-2">
                <a href="?search_type=<?php echo $search_type; ?>&search=<?php echo urlencode($search_value); ?>" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition text-sm">
                    ← Back to Results
                </a>
                <!-- PRINT FAMILY BUTTON IN FAMILY VIEW -->
                <a href="print_family.php?id=<?php echo $view_family; ?>" target="_blank" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition text-sm flex items-center gap-2">
                    <i data-lucide="printer" class="w-4 h-4"></i> Print Family Report
                </a>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-100">
                    <tr><th class="p-3">Name</th><th class="p-3">CNIC</th><th class="p-3">Gender</th><th class="p-3">Role</th><th class="p-3">Family Position</th><th class="p-3">Vote Location</th><th class="p-3">Status</th></tr>
                </thead>
                <tbody>
                    <?php if($family_members && $family_members->num_rows > 0) {
                        while($member = $family_members->fetch_assoc()) { ?>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="p-3 font-medium"><?php echo htmlspecialchars($member['name']); ?></td>
                            <td class="p-3"><?php echo htmlspecialchars($member['cnic']); ?></td>
                            <td class="p-3 capitalize"><span class="px-2 py-1 rounded-full text-xs <?php echo ($member['gender'] == 'male') ? 'bg-blue-100 text-blue-700' : 'bg-pink-100 text-pink-700'; ?>"><?php echo $member['gender']; ?></span></td>
                            <td class="p-3 capitalize"><?php echo $member['role'] ?: 'N/A'; ?></td>
                            <td class="p-3 capitalize"><span class="px-2 py-1 rounded-full text-xs <?php echo ($member['family_role'] == 'head') ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600'; ?>"><?php echo ($member['family_role'] == 'head') ? '👑 Head of Family' : 'Family Member'; ?></span></td>
                            <td class="p-3">
                                <?php if($member['vote_at_current'] == 'yes') { ?>
                                    <div class="text-xs"><span class="text-green-600 font-medium">✅ Current Address</span><br><span class="text-gray-500 text-xs"><?php echo htmlspecialchars(substr($member['current_address'], 0, 30)); ?></span></div>
                                <?php } else { ?>
                                    <div class="text-xs"><span class="text-yellow-600 font-medium">⚠️ Old Location</span><br><span class="text-gray-500 text-xs"><?php echo htmlspecialchars($member['old_vote_location']) ?: 'Not recorded'; ?></span></div>
                                <?php } ?>
                                <?php if(!empty($member['vote_transfer_date']) && $member['vote_transfer_date'] != '0000-00-00') { ?>
                                    <div class="text-xs text-purple-500 mt-1">📅 Transferred: <?php echo date('d/m/Y', strtotime($member['vote_transfer_date'])); ?></div>
                                <?php } ?>
                            </td>
                            <td class="p-3"><span class="px-2 py-1 rounded-full text-xs <?php echo ($member['status'] == 'active') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>"><?php echo ucfirst($member['status']); ?></span></td>
                        </tr>
                    <?php }
                    } else { ?>
                        <tr><td colspan="7" class="p-8 text-center text-gray-400">No members in this family</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php } ?>

    <?php if($search_results === null && $view_family == 0) { ?>
    <div class="mt-8 text-center text-gray-400 text-sm">
        <i data-lucide="search" class="w-12 h-12 mx-auto mb-3 text-gray-300"></i>
        <p>🔍 Use the search box above to find members</p>
        <p class="mt-1">You can search by Name, CNIC, or Phone Number</p>
        <p class="mt-4 text-xs">© Voter Registration System | Read Only Access</p>
    </div>
    <?php } ?>
</div>

<!-- JavaScript to store family ID in session/localStorage before redirecting -->
<script>
    function setFamilyId(familyId) {
        // Store family ID in localStorage
        localStorage.setItem('print_family_id', familyId);
        // Also store in sessionStorage as backup
        sessionStorage.setItem('print_family_id', familyId);
        return true;
    }
    
    // Check if we have stored family ID and redirect to print page
    window.onload = function() {
        const urlParams = new URLSearchParams(window.location.search);
        const viewFamily = urlParams.get('view_family');
        
        // If print_family.php is loaded without ID, check storage
        if (window.location.pathname.includes('print_family.php') && !window.location.search.includes('id=')) {
            const storedId = localStorage.getItem('print_family_id') || sessionStorage.getItem('print_family_id');
            if (storedId) {
                window.location.href = 'print_family.php?id=' + storedId;
            }
        }
    };
    
    lucide.createIcons();
</script>
</body>
</html>