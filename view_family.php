<?php
include "db.php";

$family_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($family_id == 0) {
    die("❌ Invalid family ID.");
}

// Fetch family details
$familyQuery = $conn->query("SELECT * FROM families WHERE id = $family_id");
if (!$familyQuery || $familyQuery->num_rows == 0) {
    die("❌ Family not found.");
}
$family = $familyQuery->fetch_assoc();

// Fetch all members of this family
$membersQuery = $conn->query("SELECT * FROM members WHERE family_id = $family_id ORDER BY id ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Family - <?php echo htmlspecialchars($family['family_name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { background: #eef3f8; font-family: 'Inter', system-ui, sans-serif; }
        .family-card { transition: all 0.2s ease; }
    </style>
</head>
<body class="bg-[#eef3f8] p-6">

<div class="max-w-7xl mx-auto">
    <!-- Header with Back Button -->
    <div class="flex justify-between items-center mb-6">
        <div class="flex items-center gap-3">
            <i data-lucide="users" class="w-8 h-8 text-[#006300]"></i>
            <h1 class="text-3xl font-bold text-[#006300]">Family Details</h1>
        </div>
        <a href="dashboard.php" class="bg-[#006300] text-white px-5 py-2.5 rounded-xl hover:bg-green-700 transition flex items-center gap-2">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Back to Dashboard
        </a>
    </div>

    <!-- Family Information Card -->
    <div class="bg-white rounded-2xl shadow-xl p-6 mb-8 family-card">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <div class="flex items-center gap-2 text-gray-500 text-sm mb-2">
                    <i data-lucide="hash" class="w-4 h-4"></i>
                    <span>Family ID: #<?php echo $family['id']; ?></span>
                </div>
                <h2 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
                    <i data-lucide="home" class="w-8 h-8 text-[#006300]"></i>
                    <?php echo htmlspecialchars($family['family_name']); ?>
                </h2>
            </div>
            <div class="flex gap-3">
                <a href="edit_family.php?id=<?php echo $family['id']; ?>" class="bg-green-600 text-white px-5 py-2.5 rounded-xl hover:bg-green-700 transition flex items-center gap-2">
                    <i data-lucide="edit-2" class="w-4 h-4"></i> Edit Family
                </a>
                <a href="add_member.php?family_id=<?php echo $family['id']; ?>" class="bg-blue-600 text-white px-5 py-2.5 rounded-xl hover:bg-blue-700 transition flex items-center gap-2">
                    <i data-lucide="user-plus" class="w-4 h-4"></i> Add Member
                </a>
            </div>
        </div>
    </div>

    <!-- Members Section -->
    <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
        <div class="bg-[#006300] text-white px-6 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center gap-2">
                    <i data-lucide="users" class="w-5 h-5"></i>
                    <h3 class="text-xl font-bold">Family Members</h3>
                </div>
                <span class="bg-white/20 px-3 py-1 rounded-full text-sm">
                    Total: <?php echo $membersQuery ? $membersQuery->num_rows : 0; ?> members
                </span>
            </div>
        </div>

        <div class="overflow-x-auto p-6">
            <?php if ($membersQuery && $membersQuery->num_rows > 0) { ?>
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b-2 border-gray-200">
                        <th class="pb-3 text-gray-600 font-semibold">#</th>
                        <th class="pb-3 text-gray-600 font-semibold">Name</th>
                        <th class="pb-3 text-gray-600 font-semibold">CNIC</th>
                        <th class="pb-3 text-gray-600 font-semibold">Age</th>
                        <th class="pb-3 text-gray-600 font-semibold">Gender</th>
                        <th class="pb-3 text-gray-600 font-semibold">Role</th>
                        <th class="pb-3 text-gray-600 font-semibold">Family Role</th>
                        <th class="pb-3 text-gray-600 font-semibold">Halqa</th>
                        <th class="pb-3 text-gray-600 font-semibold">Status</th>
                        <th class="pb-3 text-gray-600 font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $counter = 1;
                    while($member = $membersQuery->fetch_assoc()) { 
                        $roleDisplay = ucfirst($member['role'] ?: 'Not Assigned');
                        $roleColor = match($member['role']) {
                            'arkan' => 'bg-purple-100 text-purple-700',
                            'rukun' => 'bg-indigo-100 text-indigo-700',
                            'karkun' => 'bg-orange-100 text-orange-700',
                            'umeedwar' => 'bg-blue-100 text-blue-700',
                            default => 'bg-gray-100 text-gray-600'
                        };
                        $familyRoleDisplay = $member['family_role'] == 'head' ? 'Head of Family' : 'Member';
                        $familyRoleColor = $member['family_role'] == 'head' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600';
                        $statusColor = $member['status'] == 'active' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700';
                    ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50 transition">
                        <td class="py-3 text-gray-500"><?php echo $counter++; ?></td>
                        <td class="py-3 font-medium text-gray-800"><?php echo htmlspecialchars($member['name']); ?></td>
                        <td class="py-3 text-gray-600 font-mono text-sm"><?php echo htmlspecialchars($member['cnic']); ?></td>
                        <td class="py-3 text-gray-600"><?php echo $member['age']; ?></td>
                        <td class="py-3 capitalize text-gray-600"><?php echo $member['gender']; ?></td>
                        <td class="py-3">
                            <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo $roleColor; ?>">
                                <?php echo $roleDisplay; ?>
                            </span>
                        </td>
                        <td class="py-3">
                            <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo $familyRoleColor; ?>">
                                <?php echo $familyRoleDisplay; ?>
                            </span>
                        </td>
                        <td class="py-3 text-gray-600"><?php echo htmlspecialchars($member['halqa'] ?: 'N/A'); ?></td>
                        <td class="py-3">
                            <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo $statusColor; ?>">
                                <?php echo ucfirst($member['status']); ?>
                            </span>
                        </td>
                        <td class="py-3">
                            <div class="flex gap-2">
                                <a href="edit_family.php?member_id=<?php echo $member['id']; ?>" class="text-blue-600 hover:text-blue-800" title="Edit Member">
                                    <i data-lucide="edit-2" class="w-4 h-4"></i>
                                </a>
                                <button onclick="confirmDelete(<?php echo $member['id']; ?>)" class="text-red-600 hover:text-red-800" title="Delete Member">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
            <?php } else { ?>
            <div class="text-center py-12">
                <i data-lucide="users" class="w-16 h-16 text-gray-300 mx-auto mb-3"></i>
                <p class="text-gray-400 text-lg">No members found in this family.</p>
                <a href="add_member.php?family_id=<?php echo $family['id']; ?>" class="inline-block mt-4 bg-[#006300] text-white px-6 py-2 rounded-xl hover:bg-green-700 transition">
                    + Add First Member
                </a>
            </div>
            <?php } ?>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();

    function confirmDelete(memberId) {
        if(confirm('Are you sure you want to delete this member? This action cannot be undone.')) {
            window.location.href = 'delete_member.php?id=' + memberId + '&family_id=<?php echo $family_id; ?>';
        }
    }
</script>

</body>
</html>