<?php
include "db.php";

$family_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($family_id == 0) {
    die("❌ Invalid family ID. <a href='families.php'>Go back to Families</a>");
}

// Get family info
$familyQuery = $conn->prepare("SELECT * FROM families WHERE id = ?");
$familyQuery->bind_param("i", $family_id);
$familyQuery->execute();
$family = $familyQuery->get_result()->fetch_assoc();

if (!$family) {
    die("❌ Family not found. <a href='families.php'>Go back to Families</a>");
}

// Get all members of this family
$membersQuery = $conn->prepare("SELECT * FROM members WHERE family_id = ? ORDER BY 
    CASE WHEN family_role = 'head' THEN 0 ELSE 1 END, 
    gender DESC, 
    name ASC");
$membersQuery->bind_param("i", $family_id);
$membersQuery->execute();
$members = $membersQuery->get_result();

// Calculate stats
$totalMembers = $members->num_rows;
$maleCount = 0;
$femaleCount = 0;
$activeCount = 0;
$headName = null;

$membersArray = [];
while($member = $members->fetch_assoc()) {
    $membersArray[] = $member;
    if($member['gender'] == 'male') $maleCount++;
    if($member['gender'] == 'female') $femaleCount++;
    if($member['status'] == 'active') $activeCount++;
    if($member['family_role'] == 'head') $headName = $member['name'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($family['family_name']); ?> - Family Details</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { background: linear-gradient(135deg, #eef3f8 0%, #e2e8f0 100%); font-family: 'Inter', system-ui, sans-serif; }
        .member-card { transition: all 0.3s ease; }
        .member-card:hover { transform: translateY(-5px); box-shadow: 0 20px 25px -12px rgba(0, 0, 0, 0.2); }
        .head-card { background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border: 2px solid #006300; }
        .btn-action { transition: all 0.2s ease; }
        .btn-action:hover { transform: translateY(-2px); }
        .stat-card { transition: all 0.2s ease; }
        .stat-card:hover { transform: scale(1.02); }
    </style>
</head>
<body class="p-6">

<div class="max-w-7xl mx-auto">
    <!-- Header with Navigation -->
    <div class="flex justify-between items-center mb-6">
        <div class="flex items-center gap-3">
            <div class="bg-[#006300] p-2 rounded-xl shadow-lg">
                <i data-lucide="home" class="w-7 h-7 text-white"></i>
            </div>
            <div>
                <h1 class="text-3xl font-bold text-[#006300]"><?php echo htmlspecialchars($family['family_name']); ?></h1>
                <p class="text-gray-500 text-sm mt-1">Family ID: #<?php echo $family['id']; ?></p>
            </div>
        </div>
        <div class="flex gap-3">
            <a href="families.php" class="bg-gray-600 hover:bg-gray-700 text-white px-5 py-2.5 rounded-xl transition flex items-center gap-2 shadow-md btn-action">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> All Families
            </a>
            <a href="dashboard.php" class="bg-[#006300] hover:bg-green-700 text-white px-5 py-2.5 rounded-xl transition flex items-center gap-2 shadow-md btn-action">
                <i data-lucide="layout-dashboard" class="w-4 h-4"></i> Dashboard
            </a>
        </div>
    </div>

    <!-- Family Statistics Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-2xl shadow-md p-4 border-l-8 border-[#006300] stat-card">
            <div class="flex justify-between items-center">
                <div>
                    <p class="text-gray-500 text-xs uppercase">Total Members</p>
                    <p class="text-3xl font-bold text-[#006300]"><?php echo $totalMembers; ?></p>
                </div>
                <i data-lucide="users" class="w-8 h-8 text-[#006300] opacity-70"></i>
            </div>
        </div>
        <div class="bg-white rounded-2xl shadow-md p-4 border-l-8 border-blue-500 stat-card">
            <div class="flex justify-between items-center">
                <div>
                    <p class="text-gray-500 text-xs uppercase">Male Members</p>
                    <p class="text-3xl font-bold text-blue-600"><?php echo $maleCount; ?></p>
                </div>
                <i data-lucide="user" class="w-8 h-8 text-blue-500 opacity-70"></i>
            </div>
        </div>
        <div class="bg-white rounded-2xl shadow-md p-4 border-l-8 border-pink-500 stat-card">
            <div class="flex justify-between items-center">
                <div>
                    <p class="text-gray-500 text-xs uppercase">Female Members</p>
                    <p class="text-3xl font-bold text-pink-600"><?php echo $femaleCount; ?></p>
                </div>
                <i data-lucide="user" class="w-8 h-8 text-pink-500 opacity-70"></i>
            </div>
        </div>
        <div class="bg-white rounded-2xl shadow-md p-4 border-l-8 border-green-500 stat-card">
            <div class="flex justify-between items-center">
                <div>
                    <p class="text-gray-500 text-xs uppercase">Active Members</p>
                    <p class="text-3xl font-bold text-green-600"><?php echo $activeCount; ?></p>
                </div>
                <i data-lucide="activity" class="w-8 h-8 text-green-500 opacity-70"></i>
            </div>
        </div>
    </div>

    <!-- Family Head Card -->
    <?php if($headName): ?>
    <div class="bg-gradient-to-r from-emerald-50 to-green-50 rounded-2xl shadow-md p-5 mb-8 border border-emerald-200">
        <div class="flex items-center gap-4">
            <div class="bg-[#006300] p-3 rounded-full shadow-lg">
                <i data-lucide="crown" class="w-6 h-6 text-white"></i>
            </div>
            <div>
                <p class="text-gray-500 text-sm uppercase tracking-wide">Head of Family</p>
                <p class="text-2xl font-bold text-[#006300]"><?php echo htmlspecialchars($headName); ?></p>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Members Section -->
    <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
        <div class="bg-gradient-to-r from-[#006300] to-green-700 px-6 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center gap-2">
                    <i data-lucide="users" class="w-5 h-5 text-white"></i>
                    <h2 class="text-xl font-bold text-white">Family Members</h2>
                </div>
                <a href="add_member.php?family_id=<?php echo $family_id; ?>" class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg transition flex items-center gap-2 text-sm">
                    <i data-lucide="user-plus" class="w-4 h-4"></i> Add Member
                </a>
            </div>
        </div>

        <?php if(count($membersArray) > 0): ?>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach($membersArray as $member): 
                    $isHead = ($member['family_role'] == 'head');
                    $bgGradient = $isHead ? 'from-emerald-50 to-green-50' : ($member['gender'] == 'female' ? 'from-pink-50 to-rose-50' : 'from-white to-gray-50');
                    $borderColor = $isHead ? 'border-emerald-400' : ($member['gender'] == 'female' ? 'border-pink-200' : 'border-gray-200');
                ?>
                <div class="bg-gradient-to-br <?php echo $bgGradient; ?> border <?php echo $borderColor; ?> rounded-xl overflow-hidden shadow-md member-card">
                    <!-- Header with Name and Status -->
                    <div class="p-4 border-b <?php echo $isHead ? 'bg-emerald-100/50' : 'bg-white/50'; ?>">
                        <div class="flex justify-between items-start">
                            <div class="flex-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="font-bold text-gray-800 text-lg"><?php echo htmlspecialchars($member['name']); ?></h3>
                                    <?php if($isHead): ?>
                                        <span class="bg-[#006300] text-white text-xs px-2 py-1 rounded-full flex items-center gap-1">
                                            <i data-lucide="crown" class="w-3 h-3"></i> Head
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="flex items-center gap-2 mt-1">
                                    <span class="text-xs <?php echo $member['gender'] == 'female' ? 'text-pink-600' : 'text-blue-600'; ?> font-medium">
                                        <?php echo $member['gender'] == 'female' ? '👩 Female' : '👨 Male'; ?>
                                    </span>
                                    <span class="text-xs px-2 py-0.5 rounded-full <?php echo $member['status'] == 'active' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                                        <?php echo ucfirst($member['status']); ?>
                                    </span>
                                </div>
                            </div>
                            <!-- Role Badge -->
                            <?php if($member['role']): ?>
                            <span class="text-xs px-2 py-1 rounded-full <?php 
                                echo match($member['role']) {
                                    'arkan' => 'bg-purple-100 text-purple-700',
                                    'rukun' => 'bg-indigo-100 text-indigo-700',
                                    'karkun' => 'bg-orange-100 text-orange-700',
                                    'umeedwar' => 'bg-blue-100 text-blue-700',
                                    default => 'bg-gray-100 text-gray-600'
                                };
                            ?>">
                                <?php echo ucfirst($member['role']); ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Details -->
                    <div class="p-4 space-y-2">
                        <?php if($member['cnic']): ?>
                        <div class="flex items-center gap-2 text-sm">
                            <i data-lucide="id-card" class="w-4 h-4 text-gray-400"></i>
                            <span class="text-gray-600 font-mono text-xs"><?php echo htmlspecialchars($member['cnic']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if($member['whatsapp']): ?>
                        <div class="flex items-center gap-2 text-sm">
                            <i data-lucide="phone" class="w-4 h-4 text-gray-400"></i>
                            <span class="text-gray-600"><?php echo htmlspecialchars($member['whatsapp']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if($member['age']): ?>
                        <div class="flex items-center gap-2 text-sm">
                            <i data-lucide="cake" class="w-4 h-4 text-gray-400"></i>
                            <span class="text-gray-600">Age: <?php echo $member['age']; ?> years</span>
                        </div>
                        <?php endif; ?>
                        <?php if($member['halqa']): ?>
                        <div class="flex items-center gap-2 text-sm">
                            <i data-lucide="map-pin" class="w-4 h-4 text-gray-400"></i>
                            <span class="text-gray-600">Halqa: <?php echo htmlspecialchars($member['halqa']); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if($member['education']): ?>
                        <div class="flex items-center gap-2 text-sm">
                            <i data-lucide="graduation-cap" class="w-4 h-4 text-gray-400"></i>
                            <span class="text-gray-600">Education: <?php echo htmlspecialchars($member['education']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Actions -->
                    <div class="p-4 bg-gray-50 border-t flex gap-3 justify-end">
                        <a href="edit_member.php?id=<?php echo $member['id']; ?>&family_id=<?php echo $family_id; ?>" 
                           class="text-emerald-600 hover:text-emerald-800 transition flex items-center gap-1 text-sm font-medium btn-action">
                            <i data-lucide="edit-2" class="w-4 h-4"></i> Edit
                        </a>
                        <button onclick="if(confirm('⚠️ Are you sure you want to delete <?php echo addslashes($member['name']); ?>?')) location.href='delete_member.php?id=<?php echo $member['id']; ?>&family_id=<?php echo $family_id; ?>'" 
                                class="text-red-600 hover:text-red-800 transition flex items-center gap-1 text-sm font-medium btn-action">
                            <i data-lucide="trash-2" class="w-4 h-4"></i> Delete
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php else: ?>
        <div class="text-center py-12">
            <div class="flex flex-col items-center gap-3">
                <i data-lucide="users" class="w-16 h-16 text-gray-300"></i>
                <p class="text-gray-400 text-lg">No members found in this family</p>
                <a href="add_member.php?family_id=<?php echo $family_id; ?>" class="mt-2 bg-[#006300] text-white px-6 py-2.5 rounded-xl hover:bg-green-700 transition inline-flex items-center gap-2">
                    <i data-lucide="user-plus" class="w-4 h-4"></i> Add First Member
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Footer Actions -->
    <div class="flex justify-between items-center mt-8">
        <div class="text-xs text-gray-400 flex items-center gap-2">
            <i data-lucide="info" class="w-3 h-3"></i>
            <span><?php echo $totalMembers; ?> total members | <?php echo $activeCount; ?> active</span>
        </div>
        <div class="flex gap-3">
            <a href="edit_family.php?id=<?php echo $family_id; ?>" class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2 rounded-xl transition flex items-center gap-2 text-sm shadow-md">
                <i data-lucide="edit-3" class="w-4 h-4"></i> Edit Family
            </a>
            <button onclick="if(confirm('⚠️ WARNING: This will delete the ENTIRE family and ALL members! This cannot be undone.')) location.href='families.php?delete_id=<?php echo $family_id; ?>'" 
                    class="bg-red-600 hover:bg-red-700 text-white px-5 py-2 rounded-xl transition flex items-center gap-2 text-sm shadow-md">
                <i data-lucide="trash-2" class="w-4 h-4"></i> Delete Family
            </button>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();
</script>
</body>
</html>