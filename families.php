<?php
include "db.php";

// Delete family if requested
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    // First delete all members of this family
    $conn->query("DELETE FROM members WHERE family_id = $delete_id");
    // Then delete the family
    $conn->query("DELETE FROM families WHERE id = $delete_id");
    
    header("Location: families.php");
    exit();
}

// Get all families with member count and head name - FIXED QUERY
$familiesQuery = $conn->query("
    SELECT 
        f.id,
        f.family_name,
        COUNT(m.id) as member_count,
        SUM(CASE WHEN m.gender = 'male' THEN 1 ELSE 0 END) as male_count,
        SUM(CASE WHEN m.gender = 'female' THEN 1 ELSE 0 END) as female_count,
        (SELECT name FROM members WHERE family_id = f.id AND family_role = 'head' LIMIT 1) as head_name
    FROM families f
    LEFT JOIN members m ON f.id = m.family_id
    GROUP BY f.id
    ORDER BY f.family_name ASC
");

// Get total stats
$totalFamilies = $conn->query("SELECT COUNT(*) as total FROM families")->fetch_assoc();
$totalMembers = $conn->query("SELECT COUNT(*) as total FROM members")->fetch_assoc();
$totalMale = $conn->query("SELECT COUNT(*) as total FROM members WHERE gender = 'male'")->fetch_assoc();
$totalFemale = $conn->query("SELECT COUNT(*) as total FROM members WHERE gender = 'female'")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Families - Voter Registration System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { background: linear-gradient(135deg, #eef3f8 0%, #e2e8f0 100%); font-family: 'Inter', system-ui, sans-serif; }
        .card-hover { transition: all 0.3s ease; }
        .card-hover:hover { transform: translateY(-5px); box-shadow: 0 20px 25px -12px rgba(0, 0, 0, 0.15); }
        .table-row { transition: all 0.2s ease; }
        .table-row:hover { background-color: #f8fafc; }
        .btn-action { transition: all 0.2s ease; }
        .btn-action:hover { transform: translateY(-2px); }
    </style>
</head>
<body class="p-6">

<div class="max-w-7xl mx-auto">
    <!-- Header with Dashboard Button -->
    <div class="flex justify-between items-center mb-6">
        <div class="flex items-center gap-3">
            <div class="bg-[#006300] p-2 rounded-xl">
                <i data-lucide="users" class="w-7 h-7 text-white"></i>
            </div>
            <div>
                <h1 class="text-3xl font-bold text-[#006300]">Family Management</h1>
                <p class="text-gray-500 text-sm mt-1">Manage all registered families and their members</p>
            </div>
        </div>
        <a href="dashboard.php" class="bg-gray-600 hover:bg-gray-700 text-white px-5 py-2.5 rounded-xl transition flex items-center gap-2 shadow-md">
            <i data-lucide="layout-dashboard" class="w-4 h-4"></i> Back to Dashboard
        </a>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
        <div class="bg-white rounded-2xl shadow-lg p-5 border-l-8 border-[#006300] card-hover">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-gray-500 text-sm uppercase tracking-wide">Total Families</p>
                    <p class="text-4xl font-black text-[#006300] mt-1"><?php echo $totalFamilies['total']; ?></p>
                </div>
                <i data-lucide="home" class="w-10 h-10 text-[#006300] opacity-70"></i>
            </div>
        </div>
        <div class="bg-white rounded-2xl shadow-lg p-5 border-l-8 border-blue-500 card-hover">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-gray-500 text-sm uppercase tracking-wide">Total Members</p>
                    <p class="text-4xl font-black text-blue-600 mt-1"><?php echo $totalMembers['total']; ?></p>
                </div>
                <i data-lucide="users" class="w-10 h-10 text-blue-500 opacity-70"></i>
            </div>
        </div>
        <div class="bg-white rounded-2xl shadow-lg p-5 border-l-8 border-blue-600 card-hover">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-gray-500 text-sm uppercase tracking-wide">Male Members</p>
                    <p class="text-4xl font-black text-blue-700 mt-1"><?php echo $totalMale['total']; ?></p>
                </div>
                <i data-lucide="user" class="w-10 h-10 text-blue-600 opacity-70"></i>
            </div>
        </div>
        <div class="bg-white rounded-2xl shadow-lg p-5 border-l-8 border-pink-500 card-hover">
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-gray-500 text-sm uppercase tracking-wide">Female Members</p>
                    <p class="text-4xl font-black text-pink-600 mt-1"><?php echo $totalFemale['total']; ?></p>
                </div>
                <i data-lucide="user" class="w-10 h-10 text-pink-500 opacity-70"></i>
            </div>
        </div>
    </div>

    <!-- Add Family Button & Search -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
        <a href="add_family.php" class="bg-[#006300] hover:bg-green-700 text-white px-6 py-3 rounded-xl transition flex items-center gap-2 shadow-md font-medium btn-action">
            <i data-lucide="plus-circle" class="w-5 h-5"></i> Add New Family
        </a>
        <div class="relative">
            <i data-lucide="search" class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400"></i>
            <input type="text" id="searchInput" placeholder="Search family..." class="pl-10 pr-4 py-2.5 border border-gray-300 rounded-xl w-64 focus:outline-none focus:ring-2 focus:ring-[#006300] focus:border-transparent">
        </div>
    </div>

    <!-- Families Table -->
    <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
        <div class="bg-gradient-to-r from-[#006300] to-green-700 px-6 py-4">
            <div class="flex items-center gap-2">
                <i data-lucide="table" class="w-5 h-5 text-white"></i>
                <h2 class="text-xl font-bold text-white">Registered Families</h2>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full" id="familiesTable">
                <thead class="bg-gray-100 border-b-2 border-gray-200">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">#</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Family Name</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-700">Head of Family</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-gray-700">Total</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-gray-700">👨 Male</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-gray-700">👩 Female</th>
                        <th class="px-6 py-4 text-center text-sm font-semibold text-gray-700">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if($familiesQuery && $familiesQuery->num_rows > 0): ?>
                        <?php $sn = 1; while($family = $familiesQuery->fetch_assoc()): ?>
                            <tr class="table-row" data-family-name="<?php echo strtolower(htmlspecialchars($family['family_name'])); ?>">
                                <td class="px-6 py-4 text-sm text-gray-500 font-medium"><?php echo $sn++; ?></td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <i data-lucide="home" class="w-4 h-4 text-[#006300]"></i>
                                        <span class="font-semibold text-gray-800"><?php echo htmlspecialchars($family['family_name']); ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <i data-lucide="crown" class="w-4 h-4 text-amber-500"></i>
                                        <span class="text-gray-700 font-medium">
                                            <?php 
                                                $headName = $family['head_name'];
                                                echo !empty($headName) ? htmlspecialchars($headName) : '<span class="text-gray-400 text-sm">—</span>';
                                            ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-sm font-bold">
                                        <?php echo $family['member_count']; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center text-sm font-medium text-blue-600">
                                    <?php echo $family['male_count']; ?>
                                </td>
                                <td class="px-6 py-4 text-center text-sm font-medium text-pink-600">
                                    <?php echo $family['female_count']; ?>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <div class="flex gap-3 justify-center">
                                        <a href="view_family.php?id=<?php echo $family['id']; ?>" 
                                           class="text-blue-600 hover:text-blue-800 transition" title="View">
                                            <i data-lucide="eye" class="w-5 h-5"></i>
                                        </a>
                                        <a href="edit_family.php?id=<?php echo $family['id']; ?>" 
                                           class="text-emerald-600 hover:text-emerald-800 transition" title="Edit">
                                            <i data-lucide="edit-2" class="w-5 h-5"></i>
                                        </a>
                                        <button onclick="deleteFamily(<?php echo $family['id']; ?>, '<?php echo addslashes(htmlspecialchars($family['family_name'])); ?>')" 
                                                class="text-red-600 hover:text-red-800 transition" title="Delete">
                                            <i data-lucide="trash-2" class="w-5 h-5"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center gap-3">
                                    <i data-lucide="inbox" class="w-16 h-16 text-gray-300"></i>
                                    <p class="text-gray-400 text-lg">No families found</p>
                                    <a href="add_family.php" class="mt-2 bg-[#006300] text-white px-6 py-2 rounded-xl hover:bg-green-700 transition inline-flex items-center gap-2">
                                        <i data-lucide="plus-circle" class="w-4 h-4"></i> Add Your First Family
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Footer Note -->
    <div class="mt-6 text-center text-xs text-gray-400">
        <i data-lucide="info" class="w-3 h-3 inline"></i> Click on View to see family members | Edit to update | Delete to remove family and all members
    </div>
</div>

<script>
    lucide.createIcons();
    
    // Search functionality
    document.getElementById('searchInput').addEventListener('keyup', function() {
        let searchValue = this.value.toLowerCase();
        let rows = document.querySelectorAll('#familiesTable tbody tr');
        
        rows.forEach(row => {
            if(row.getAttribute('data-family-name')) {
                let familyName = row.getAttribute('data-family-name');
                if(familyName.includes(searchValue)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            }
        });
    });
    
    function deleteFamily(id, name) {
        if(confirm('⚠️ Are you sure you want to delete family "' + name + '" and ALL its members?\n\nThis action cannot be undone!')) {
            window.location.href = 'families.php?delete_id=' + id;
        }
    }
</script>

</body>
</html>