<?php
session_start();
include "db.php";

// Check if admin is logged in
if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_type'] != 'admin') {
    header("Location: login.php");
    exit();
}

// ---------------------- SAFE METRICS WITH ERROR HANDLING -------------------------
function safe_fetch($conn, $sql) {
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['total'] ?? 0;
    }
    return 0;
}

// Basic counts
$totalMembers = safe_fetch($conn, "SELECT COUNT(*) as total FROM members");
$totalRukun = safe_fetch($conn, "SELECT COUNT(*) as total FROM members WHERE role='arkan' OR role='rukun'");
$totalKarkun = safe_fetch($conn, "SELECT COUNT(*) as total FROM members WHERE role='karkun'");
$totalUmeedwar = safe_fetch($conn, "SELECT COUNT(*) as total FROM members WHERE role='umeedwar'");
$activeMembers = safe_fetch($conn, "SELECT COUNT(*) as total FROM members WHERE status='active'");
$totalMale = safe_fetch($conn, "SELECT COUNT(*) as total FROM members WHERE gender='male'");
$totalFemale = safe_fetch($conn, "SELECT COUNT(*) as total FROM members WHERE gender='female'");

// ========== TANZEEM COUNTS (4 CARDS) ==========
$totalJamiatTalba = safe_fetch($conn, "SELECT COUNT(*) as total FROM members WHERE tanzeem LIKE '%Islamic Jamiat Talba%' OR tanzeem LIKE '%ijt%'");
$totalJamiatTalibat = safe_fetch($conn, "SELECT COUNT(*) as total FROM members WHERE tanzeem LIKE '%Islami Jamiat Talibat%' OR tanzeem LIKE '%ijtiyat%'");
$totalJamaat = safe_fetch($conn, "SELECT COUNT(*) as total FROM members WHERE tanzeem = 'Jamaat' OR tanzeem LIKE '%Jamaat-e-Islami%' OR tanzeem = 'jamaat'");
$totalOtherTanzeem = safe_fetch($conn, "SELECT COUNT(*) as total FROM members WHERE tanzeem IS NOT NULL AND tanzeem != '' AND tanzeem NOT LIKE '%Islamic Jamiat Talba%' AND tanzeem NOT LIKE '%ijt%' AND tanzeem NOT LIKE '%Islami Jamiat Talibat%' AND tanzeem NOT LIKE '%ijtiyat%' AND tanzeem != 'Jamaat' AND tanzeem != 'jamaat' AND tanzeem NOT LIKE '%Jamaat-e-Islami%'");

// AGE BRACKETS
$ageData = [];
$ageQuery = "
SELECT
    CASE
        WHEN age BETWEEN 18 AND 25 THEN '18-25'
        WHEN age BETWEEN 26 AND 40 THEN '26-40'
        WHEN age BETWEEN 41 AND 59 THEN '41-59'
        WHEN age BETWEEN 60 AND 70 THEN '60-70'
        ELSE '70+'
    END AS age_group,
    COUNT(*) AS total
FROM members
GROUP BY age_group
ORDER BY MIN(age) ASC
";
$ageResult = $conn->query($ageQuery);
if ($ageResult) {
    while($row = $ageResult->fetch_assoc()) {
        $ageData[] = $row;
    }
}

// HALQA DATA
$halqaData = [];
$halqaQuery = "SELECT halqa, COUNT(*) as total FROM members WHERE halqa IS NOT NULL AND halqa != '' GROUP BY halqa ORDER BY halqa";
$halqaResult = $conn->query($halqaQuery);
if ($halqaResult) {
    while($row = $halqaResult->fetch_assoc()) {
        $halqaData[] = $row;
    }
}

// Leadership percentage
$totalArkaanCount = safe_fetch($conn, "SELECT COUNT(*) as total FROM members WHERE role='arkan' OR role='rukun'");

// Modal data
$modalMembers = null;
$modalTitle = '';
$showModal = false;

if(isset($_GET['view']) && !empty($_GET['view'])) {
    $viewType = $_GET['view'];
    $showModal = true;
    
    switch($viewType) {
        case 'all':
            $modalTitle = 'All Members';
            $modalMembers = $conn->query("SELECT * FROM members ORDER BY name ASC");
            break;
        case 'arkan':
            $modalTitle = 'Arkaan / Rukun Members';
            $modalMembers = $conn->query("SELECT * FROM members WHERE role='arkan' OR role='rukun' ORDER BY name ASC");
            break;
        case 'umeedwar':
            $modalTitle = 'Umeedwar Members';
            $modalMembers = $conn->query("SELECT * FROM members WHERE role='umeedwar' ORDER BY name ASC");
            break;
        case 'karkun':
            $modalTitle = 'Karkun Members';
            $modalMembers = $conn->query("SELECT * FROM members WHERE role='karkun' ORDER BY name ASC");
            break;
        case 'active':
            $modalTitle = 'Active Members';
            $modalMembers = $conn->query("SELECT * FROM members WHERE status='active' ORDER BY name ASC");
            break;
        case 'male':
            $modalTitle = 'Male Members';
            $modalMembers = $conn->query("SELECT * FROM members WHERE gender='male' ORDER BY name ASC");
            break;
        case 'female':
            $modalTitle = 'Female Members';
            $modalMembers = $conn->query("SELECT * FROM members WHERE gender='female' ORDER BY name ASC");
            break;
    }
}

if(isset($_GET['view_tanzeem']) && !empty($_GET['view_tanzeem'])) {
    $tanzeemType = $_GET['view_tanzeem'];
    $showModal = true;
    
    if($tanzeemType == 'talba') {
        $modalTitle = 'Islamic Jamiat Talba Members';
        $modalMembers = $conn->query("SELECT * FROM members WHERE tanzeem LIKE '%Islamic Jamiat Talba%' OR tanzeem LIKE '%ijt%' ORDER BY name ASC");
    } elseif($tanzeemType == 'talibat') {
        $modalTitle = 'Islami Jamiat Talibat Members';
        $modalMembers = $conn->query("SELECT * FROM members WHERE tanzeem LIKE '%Islami Jamiat Talibat%' OR tanzeem LIKE '%ijtiyat%' ORDER BY name ASC");
    } elseif($tanzeemType == 'jamaat') {
        $modalTitle = 'Jamaat-e-Islami Members';
        $modalMembers = $conn->query("SELECT * FROM members WHERE tanzeem = 'Jamaat' OR tanzeem LIKE '%Jamaat-e-Islami%' OR tanzeem = 'jamaat' ORDER BY name ASC");
    } elseif($tanzeemType == 'other') {
        $modalTitle = 'Other Tanzeem Members';
        $modalMembers = $conn->query("SELECT * FROM members WHERE tanzeem IS NOT NULL AND tanzeem != '' AND tanzeem NOT LIKE '%Islamic Jamiat Talba%' AND tanzeem NOT LIKE '%ijt%' AND tanzeem NOT LIKE '%Islami Jamiat Talibat%' AND tanzeem NOT LIKE '%ijtiyat%' AND tanzeem != 'Jamaat' AND tanzeem != 'jamaat' AND tanzeem NOT LIKE '%Jamaat-e-Islami%' ORDER BY name ASC");
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Analytics Dashboard | Voter Registration System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { background: #eef3f8; font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        .card-hover { transition: transform 0.2s ease, box-shadow 0.2s ease; cursor: pointer; }
        .card-hover:hover { transform: translateY(-4px); box-shadow: 0 20px 25px -12px rgba(0, 0, 0, 0.1); }
        .sidebar-link { transition: all 0.2s; }
        .sidebar-link:hover { background-color: #e6f7e6; color: #006300; }
        .stat-number { font-feature-settings: "tnum"; font-variant-numeric: tabular-nums; }
        .data-table th { font-weight: 600; letter-spacing: 0.3px; }
        .search-input:focus { ring: 2px solid #006300; border-color: #006300; outline: none; }
        .modal { transition: all 0.3s ease; }
    </style>
</head>
<body class="bg-[#eef3f8] text-gray-800">

<!-------------------- TOP NAVBAR -------------------->
<div class="bg-[#006300] text-white px-6 py-4 flex justify-between items-center shadow-md sticky top-0 z-10">
    <div class="flex items-center gap-3">
        <i data-lucide="shield" class="w-7 h-7"></i>
        <h1 class="text-2xl font-bold tracking-tight">Voter Registration System</h1>
    </div>
    <div class="flex items-center gap-3">
        <div class="bg-white/20 backdrop-blur-sm px-5 py-2 rounded-full text-sm font-medium shadow-inner">
            📊 Admin Analytics Dashboard
        </div>
        <a href="logout.php" class="bg-white/20 hover:bg-white/30 px-4 py-2 rounded-full text-sm font-medium transition">
            Logout
        </a>
    </div>
</div>

<div class="flex flex-col md:flex-row">
    <!-- SIDEBAR -->
    <aside class="w-full md:w-72 bg-white shadow-xl p-5 md:min-h-screen border-r border-gray-100">
        <h2 class="text-xl font-bold text-[#006300] flex items-center gap-2 mb-8">
            <i data-lucide="menu" class="w-5 h-5"></i> Dashboard Menu
        </h2>
       <ul class="space-y-2">
    <li>
        <a href="dashboard.php" class="flex items-center gap-3 p-3 rounded-xl sidebar-link font-medium text-gray-700 bg-green-50 text-[#006300]">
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
        <a href="approve_user.php" class="flex items-center gap-3 p-3 rounded-xl sidebar-link font-medium text-gray-700">
            <i data-lucide="user-check" class="w-5 h-5"></i> User Approvals
            <?php
            // Get pending count for badge
            $pending_count_query = $conn->query("SELECT COUNT(*) as cnt FROM users WHERE status = 'pending'");
            $pending_count = $pending_count_query ? $pending_count_query->fetch_assoc()['cnt'] : 0;
            if($pending_count > 0): ?>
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
                <i data-lucide="database" class="w-3 h-3"></i> Real-time analytics
            </div>
            <div class="text-xs text-gray-400 flex items-center gap-1 mt-2">
                <i data-lucide="users" class="w-3 h-3"></i> Access: Admin Only
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="flex-1 p-6 md:p-8">
        <div class="mb-6">
            <h1 class="text-3xl md:text-4xl font-extrabold text-[#006300] tracking-tight">Organization Analytics</h1>
            <p class="text-gray-500 mt-1">Comprehensive overview of members, roles & demographics</p>
        </div>

        <!-- STAT CARDS - Row 1 (7 cards) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7 gap-5 mb-8">
            <div class="bg-white rounded-2xl p-5 shadow-md border-l-8 border-[#006300] card-hover" onclick="window.location.href='?view=all'">
                <div class="flex justify-between items-start">
                    <div><p class="text-gray-500 text-sm uppercase tracking-wide">Total Members</p><p class="text-4xl font-black stat-number mt-1"><?php echo $totalMembers; ?></p></div>
                    <i data-lucide="users" class="w-9 h-9 text-[#006300] opacity-80"></i>
                </div>
            </div>
            <div class="bg-white rounded-2xl p-5 shadow-md border-l-8 border-indigo-500 card-hover" onclick="window.location.href='?view=arkan'">
                <div><p class="text-gray-500 text-sm uppercase">Arkaan / Rukun</p><p class="text-4xl font-black stat-number"><?php echo $totalRukun; ?></p></div>
                <i data-lucide="shield-check" class="w-8 h-8 text-indigo-500 mt-1"></i>
            </div>
            <div class="bg-white rounded-2xl p-5 shadow-md border-l-8 border-purple-500 card-hover" onclick="window.location.href='?view=umeedwar'">
                <div><p class="text-gray-500 text-sm uppercase">Umeedwar</p><p class="text-4xl font-black stat-number"><?php echo $totalUmeedwar; ?></p></div>
                <i data-lucide="user" class="w-8 h-8 text-purple-500"></i>
            </div>
            <div class="bg-white rounded-2xl p-5 shadow-md border-l-8 border-orange-500 card-hover" onclick="window.location.href='?view=karkun'">
                <div><p class="text-gray-500 text-sm uppercase">Karkunan</p><p class="text-4xl font-black stat-number"><?php echo $totalKarkun; ?></p></div>
                <i data-lucide="briefcase" class="w-8 h-8 text-orange-500"></i>
            </div>
            <div class="bg-white rounded-2xl p-5 shadow-md border-l-8 border-green-500 card-hover" onclick="window.location.href='?view=active'">
                <div><p class="text-gray-500 text-sm uppercase">Active Members</p><p class="text-4xl font-black stat-number"><?php echo $activeMembers; ?></p></div>
                <i data-lucide="activity" class="w-8 h-8 text-green-500"></i>
            </div>
            <div class="bg-white rounded-2xl p-5 shadow-md border-l-8 border-blue-700 card-hover" onclick="window.location.href='?view=male'">
                <div><p class="text-gray-500 text-sm uppercase">Male</p><p class="text-4xl font-black stat-number"><?php echo $totalMale; ?></p></div>
                <i data-lucide="user" class="w-8 h-8 text-blue-700"></i>
            </div>
            <div class="bg-white rounded-2xl p-5 shadow-md border-l-8 border-pink-500 card-hover" onclick="window.location.href='?view=female'">
                <div><p class="text-gray-500 text-sm uppercase">Female</p><p class="text-4xl font-black stat-number"><?php echo $totalFemale; ?></p></div>
                <i data-lucide="user" class="w-8 h-8 text-pink-500"></i>
            </div>
        </div>

        <!-- TANZEEM CARDS - Row 2 (4 cards) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
            <div class="bg-white rounded-2xl p-5 shadow-md border-l-8 border-blue-500 card-hover" onclick="window.location.href='?view_tanzeem=talba'">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-gray-500 text-sm uppercase tracking-wide">Islamic Jamiat Talba</p>
                        <p class="text-4xl font-black stat-number mt-1"><?php echo $totalJamiatTalba; ?></p>
                    </div>
                    <i data-lucide="graduation-cap" class="w-9 h-9 text-blue-500 opacity-80"></i>
                </div>
            </div>

            <div class="bg-white rounded-2xl p-5 shadow-md border-l-8 border-pink-500 card-hover" onclick="window.location.href='?view_tanzeem=talibat'">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-gray-500 text-sm uppercase tracking-wide">Islami Jamiat Talibat</p>
                        <p class="text-4xl font-black stat-number mt-1"><?php echo $totalJamiatTalibat; ?></p>
                    </div>
                    <i data-lucide="graduation-cap" class="w-9 h-9 text-pink-500 opacity-80"></i>
                </div>
            </div>

            <div class="bg-white rounded-2xl p-5 shadow-md border-l-8 border-emerald-500 card-hover" onclick="window.location.href='?view_tanzeem=jamaat'">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-gray-500 text-sm uppercase tracking-wide">Jamaat-e-Islami</p>
                        <p class="text-4xl font-black stat-number mt-1"><?php echo $totalJamaat; ?></p>
                    </div>
                    <i data-lucide="flag" class="w-9 h-9 text-emerald-500 opacity-80"></i>
                </div>
            </div>

            <div class="bg-white rounded-2xl p-5 shadow-md border-l-8 border-gray-500 card-hover" onclick="window.location.href='?view_tanzeem=other'">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-gray-500 text-sm uppercase tracking-wide">Other Tanzeem</p>
                        <p class="text-4xl font-black stat-number mt-1"><?php echo $totalOtherTanzeem; ?></p>
                    </div>
                    <i data-lucide="users" class="w-9 h-9 text-gray-500 opacity-80"></i>
                </div>
            </div>
        </div>

        <!-- MODAL / POPUP FOR MEMBERS LIST -->
        <?php if($showModal && $modalMembers && $modalMembers->num_rows > 0) { ?>
        <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" style="backdrop-filter: blur(3px);">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-5xl max-h-[85vh] overflow-hidden mx-4">
                <div class="bg-[#006300] text-white px-6 py-4 flex justify-between items-center">
                    <h3 class="text-xl font-bold"><?php echo $modalTitle; ?></h3>
                    <button onclick="window.location.href='dashboard.php'" class="text-white hover:text-gray-200 text-2xl">&times;</button>
                </div>
                <div class="overflow-y-auto p-6 max-h-[calc(85vh-80px)]">
                    <table class="w-full text-left">
                        <thead class="bg-gray-100 sticky top-0">
                            <tr><th class="p-3">#</th><th class="p-3">Name</th><th class="p-3">CNIC</th><th class="p-3">Age</th><th class="p-3">Gender</th><th class="p-3">Halqa</th><th class="p-3">Role</th><th class="p-3">Tanzeem</th><th class="p-3">Status</th></tr>
                        </thead>
                        <tbody>
                            <?php 
                            $counter = 1;
                            while($member = $modalMembers->fetch_assoc()) { 
                            ?>
                            <tr class="border-b hover:bg-gray-50">
                                <td class="p-3"><?php echo $counter++; ?></td>
                                <td class="p-3 font-medium"><?php echo htmlspecialchars($member['name']); ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($member['cnic']); ?></td>
                                <td class="p-3"><?php echo $member['age']; ?></td>
                                <td class="p-3 capitalize"><?php echo $member['gender']; ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($member['halqa']); ?></td>
                                <td class="p-3 capitalize"><?php echo $member['role'] ?: 'N/A'; ?></td>
                                <td class="p-3"><?php echo htmlspecialchars($member['tanzeem']); ?></td>
                                <td class="p-3"><span class="px-2 py-1 rounded-full text-xs <?php echo ($member['status'] == 'active') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>"><?php echo ucfirst($member['status']); ?></span></td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                <div class="bg-gray-100 px-6 py-3 flex justify-end">
                    <button onclick="window.location.href='dashboard.php'" class="bg-[#006300] text-white px-5 py-2 rounded-lg hover:bg-green-700">Close</button>
                </div>
            </div>
        </div>
        <?php } elseif($showModal && (!$modalMembers || $modalMembers->num_rows == 0)) { ?>
        <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50" style="backdrop-filter: blur(3px);">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4">
                <div class="bg-[#006300] text-white px-6 py-4 flex justify-between items-center">
                    <h3 class="text-xl font-bold"><?php echo $modalTitle; ?></h3>
                    <button onclick="window.location.href='dashboard.php'" class="text-white hover:text-gray-200 text-2xl">&times;</button>
                </div>
                <div class="p-8 text-center">
                    <i data-lucide="users" class="w-16 h-16 text-gray-300 mx-auto mb-3"></i>
                    <p class="text-gray-500 text-lg">No members found</p>
                </div>
                <div class="bg-gray-100 px-6 py-3 flex justify-end">
                    <button onclick="window.location.href='dashboard.php'" class="bg-[#006300] text-white px-5 py-2 rounded-lg hover:bg-green-700">Close</button>
                </div>
            </div>
        </div>
        <?php } ?>

        <!-- CHARTS SECTION -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-10">
            <div class="bg-white rounded-2xl shadow-xl p-6">
                <div class="flex justify-between items-center border-b pb-3 mb-4">
                    <h2 class="text-2xl font-bold flex items-center gap-2"><i data-lucide="bar-chart-2" class="w-6 h-6 text-[#006300]"></i> Age Distribution</h2>
                    <span class="text-xs bg-gray-100 px-3 py-1 rounded-full">by members</span>
                </div>
                <div class="relative h-80">
                    <canvas id="ageChartModern" style="max-height: 280px; width: 100%;"></canvas>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-xl p-6">
                <div class="flex justify-between items-center border-b pb-3 mb-4">
                    <h2 class="text-2xl font-bold flex items-center gap-2"><i data-lucide="pie-chart" class="w-6 h-6 text-[#006300]"></i> Halqa Distribution</h2>
                    <span class="text-xs bg-gray-100 px-3 py-1 rounded-full">by geographic halqa</span>
                </div>
                <div id="halqaDonutChart" class="w-full flex justify-center" style="min-height: 320px;"></div>
            </div>
        </div>

        <!-- INSIGHT CARDS -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-gradient-to-br from-white to-gray-50 rounded-2xl shadow p-5 flex items-center gap-4">
                <div class="bg-green-100 p-3 rounded-full"><i data-lucide="target" class="w-7 h-7 text-green-700"></i></div>
                <div><p class="text-gray-500 text-sm">Active Ratio</p><p class="text-2xl font-bold"><?php echo ($totalMembers > 0) ? round(($activeMembers / $totalMembers)*100, 1) : 0; ?>%</p></div>
            </div>
            <div class="bg-gradient-to-br from-white to-gray-50 rounded-2xl shadow p-5 flex items-center gap-4">
                <div class="bg-blue-100 p-3 rounded-full"><i data-lucide="users" class="w-7 h-7 text-blue-700"></i></div>
                <div><p class="text-gray-500 text-sm">Gender Ratio</p><p class="text-2xl font-bold"><?php echo $totalMale; ?> : <?php echo $totalFemale; ?></p></div>
            </div>
            <div class="bg-gradient-to-br from-white to-gray-50 rounded-2xl shadow p-5 flex items-center gap-4">
                <div class="bg-purple-100 p-3 rounded-full"><i data-lucide="crown" class="w-7 h-7 text-purple-700"></i></div>
                <div><p class="text-gray-500 text-sm">Leadership</p><p class="text-2xl font-bold"><?php echo ($totalMembers > 0) ? round(($totalArkaanCount / $totalMembers)*100, 1) : 0; ?>%</p></div>
            </div>
        </div>

        <!-- FAMILY RECORDS TABLE -->
        <div class="bg-white rounded-2xl shadow-xl p-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
                <h2 class="text-2xl font-bold text-[#006300] flex items-center gap-2"><i data-lucide="folder-tree"></i> Family Records</h2>
                <form method="GET" class="flex gap-2 w-full sm:w-auto">
                    <input type="text" name="search" placeholder="🔍 Search by family name..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" class="search-input w-full sm:w-80 px-5 py-2.5 border border-gray-300 rounded-xl">
                    <button class="bg-[#006300] text-white px-6 rounded-xl hover:bg-[#004d00] transition font-medium">Search</button>
                </form>
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-100">
                <table class="w-full text-left">
                    <thead class="bg-gray-100">
                        <tr><th class="p-3">Family ID</th><th class="p-3">Family Name</th><th class="p-3">👥 Members</th><th class="p-3">Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php
                    $search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
                    $query = "SELECT families.id, families.family_name, COUNT(members.id) AS total_members FROM families LEFT JOIN members ON families.id = members.family_id";
                    if($search != ''){
                        $query .= " WHERE families.family_name LIKE '%$search%'";
                    }
                    $query .= " GROUP BY families.id ORDER BY families.family_name ASC";
                    $familyResult = $conn->query($query);
                    if($familyResult && $familyResult->num_rows > 0){
                        while($row = $familyResult->fetch_assoc()){
                            echo "<tr class='border-b hover:bg-gray-50'>
                                    <td class='p-3'>#{$row['id']}</td>
                                    <td class='p-3 font-semibold'>{$row['family_name']}</td>
                                    <td class='p-3'><span class='bg-gray-100 px-3 py-1 rounded-full text-sm'>{$row['total_members']}</span></td>
                                    <td class='p-3 flex gap-2'>
                                        <a href='view_family.php?id={$row['id']}' class='bg-blue-500 text-white px-3 py-1.5 rounded-lg text-sm hover:bg-blue-600'>View</a>
                                        <a href='edit_family.php?id={$row['id']}' class='bg-green-600 text-white px-3 py-1.5 rounded-lg text-sm hover:bg-green-700'>Edit</a>
                                    </td>
                                   </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4' class='p-8 text-center text-gray-400'>No families found.</td></tr>";
                    }
                    ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<script>
    lucide.createIcons();

    const ageLabels = [<?php foreach($ageData as $d){ echo "'".addslashes($d['age_group'])."',"; } ?>];
    const ageTotals = [<?php foreach($ageData as $d){ echo intval($d['total']).","; } ?>];
    
    new Chart(document.getElementById('ageChartModern'), {
        type: 'bar',
        data: { labels: ageLabels, datasets: [{ label: 'Members', data: ageTotals, backgroundColor: 'rgba(0, 99, 0, 0.7)', borderColor: '#006300', borderWidth: 1.5, borderRadius: 8 }] },
        options: { responsive: true, maintainAspectRatio: true, scales: { y: { beginAtZero: true } } }
    });

    const halqaLabels = [<?php foreach($halqaData as $d){ echo "'".addslashes($d['halqa'])."',"; } ?>];
    const halqaValues = [<?php foreach($halqaData as $d){ echo intval($d['total']).","; } ?>];
    
    if(halqaLabels.length > 0) {
        new ApexCharts(document.querySelector("#halqaDonutChart"), {
            series: halqaValues, chart: { type: 'donut', width: '100%', height: 340 }, labels: halqaLabels,
            colors: ['#006300', '#2b7e2b', '#4c9a4c', '#6db56d', '#3b82f6', '#f59e0b', '#8b5cf6', '#ec489a'],
            legend: { position: 'bottom' }, plotOptions: { pie: { donut: { size: '45%' } } }
        }).render();
    } else {
        document.getElementById('halqaDonutChart').innerHTML = '<div class="text-center text-gray-400 py-16"><i data-lucide="map-pin-off" class="w-12 h-12 mx-auto mb-2"></i><p>No Halqa data</p></div>';
    }

    setTimeout(() => lucide.createIcons(), 100);
</script>
</body>
</html>