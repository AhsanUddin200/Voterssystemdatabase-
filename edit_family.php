<?php include "db.php"; ?>

<?php

$id = $_GET['id'] ?? 0;

/* ================= FAMILY ================= */
$familyResult = $conn->query("SELECT * FROM families WHERE id='$id'");
if (!$familyResult || $familyResult->num_rows == 0) {
    die("❌ Family not found!");
}
$family = $familyResult->fetch_assoc();

/* ================= UPDATE FAMILY ================= */
if (isset($_POST['update_family'])) {
    $family_name = trim($_POST['family_name']);
    if ($family_name == "") {
        die("❌ Family name required!");
    }
    $conn->query("UPDATE families SET family_name='$family_name' WHERE id='$id'");
    header("Location: edit_family.php?id=$id");
    exit();
}

/* ================= UPDATE MEMBER with VOTE CHANGE ================= */
if (isset($_POST['update_member'])) {
    $member_id = intval($_POST['member_id']);
    $name = trim($_POST['name']);
    $age = intval($_POST['age']);
    $role = trim($_POST['role']);
    $halqa = trim($_POST['halqa']);
    $status = trim($_POST['status']);
    
    // ✅ VOTE CHANGE FIELDS
    $vote_changed = isset($_POST['vote_changed']) ? $_POST['vote_changed'] : 'no';
    $old_vote_location = trim($_POST['old_vote_location']);
    $new_vote_location = trim($_POST['new_vote_location']);
    $vote_transfer_date = trim($_POST['vote_transfer_date']);
    $vote_transfer_reason = trim($_POST['vote_transfer_reason']);
    $vote_transfer_notes = trim($_POST['vote_transfer_notes']);
    
    // Agar vote change kiya hai to update karo
    if ($vote_changed == 'yes') {
        // Convert date format from dd/mm/yyyy to yyyy-mm-dd
        if (!empty($vote_transfer_date)) {
            $date_parts = explode('/', $vote_transfer_date);
            if (count($date_parts) == 3) {
                $vote_transfer_date = $date_parts[2] . '-' . $date_parts[1] . '-' . $date_parts[0];
            }
        }
        
        $sql = "UPDATE members SET 
                name = '$name',
                age = '$age',
                role = '$role',
                halqa = '$halqa',
                status = '$status',
                old_vote_location = '$old_vote_location',
                current_address = '$new_vote_location',
                vote_transfer_date = '$vote_transfer_date',
                vote_transfer_reason = '$vote_transfer_reason',
                vote_transfer_notes = '$vote_transfer_notes',
                vote_at_current = 'yes'
                WHERE id = '$member_id'";
    } else {
        // Normal update without vote change
        $sql = "UPDATE members SET 
                name = '$name',
                age = '$age',
                role = '$role',
                halqa = '$halqa',
                status = '$status'
                WHERE id = '$member_id'";
    }
    
    if ($conn->query($sql)) {
        header("Location: edit_family.php?id=$id");
        exit();
    } else {
        die("❌ Error: " . $conn->error);
    }
}

/* ================= MEMBERS - REFRESH AFTER UPDATE ================= */
$members = $conn->query("SELECT * FROM members WHERE family_id='$id'");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Family - Vote Transfer Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#eef3f8] p-10">

<div class="max-w-6xl mx-auto">
    <div class="mb-6">
        <a href="dashboard.php" class="bg-[#006300] text-white px-5 py-3 rounded-xl inline-block">
            ← Back to Dashboard
        </a>
    </div>

    <!-- EDIT FAMILY SECTION -->
    <div class="bg-white p-6 rounded-xl shadow mb-8">
        <h2 class="text-2xl font-bold text-[#006300] mb-4">🏠 Edit Family</h2>
        <form method="POST">
            <input type="text" name="family_name" value="<?php echo htmlspecialchars($family['family_name']); ?>" class="w-full border p-3 rounded-xl mb-4">
            <button type="submit" name="update_family" class="bg-[#006300] text-white px-5 py-3 rounded-xl">Update Family Name</button>
        </form>
    </div>

    <!-- EDIT MEMBERS SECTION WITH VOTE CHANGE -->
    <div class="bg-white p-6 rounded-xl shadow">
        <h2 class="text-2xl font-bold text-[#006300] mb-4">👥 Edit Members & Vote Transfer</h2>
        
        <?php if ($members && $members->num_rows > 0) { 
            while ($member = $members->fetch_assoc()) { 
                // Format date for display
                $display_date = '';
                if (!empty($member['vote_transfer_date']) && $member['vote_transfer_date'] != '0000-00-00') {
                    $display_date = date('d/m/Y', strtotime($member['vote_transfer_date']));
                }
            ?>
            <form method="POST" class="border p-5 rounded-xl mb-6 bg-gray-50">
                <input type="hidden" name="member_id" value="<?php echo $member['id']; ?>">
                
                <!-- Member Basic Info -->
                <div class="border-b pb-3 mb-4">
                    <h3 class="text-lg font-bold text-gray-700">📋 Member Information</h3>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Full Name</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($member['name']); ?>" class="border p-2 rounded w-full" required>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">CNIC</label>
                        <input type="text" value="<?php echo htmlspecialchars($member['cnic']); ?>" class="border p-2 rounded w-full bg-gray-100" readonly disabled>
                        <p class="text-xs text-gray-400">CNIC cannot be changed</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Age</label>
                        <input type="number" name="age" value="<?php echo $member['age']; ?>" class="border p-2 rounded w-full">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Role</label>
                        <select name="role" required class="border p-2 rounded w-full">
                            <option value="">Select Role</option>
                            <option value="rukun" <?php echo ($member['role'] == "rukun") ? 'selected' : ''; ?>>Rukun</option>
                            <option value="karkun" <?php echo ($member['role'] == "karkun") ? 'selected' : ''; ?>>Karkun</option>
                            <option value="umeedwar" <?php echo ($member['role'] == "umeedwar") ? 'selected' : ''; ?>>Umeedwar</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Halqa / Area</label>
                        <input type="text" name="halqa" value="<?php echo htmlspecialchars($member['halqa']); ?>" class="border p-2 rounded w-full">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Status</label>
                        <select name="status" class="border p-2 rounded w-full">
                            <option value="active" <?php echo ($member['status'] == "active") ? 'selected' : ''; ?>>✅ Active</option>
                            <option value="inactive" <?php echo ($member['status'] == "inactive") ? 'selected' : ''; ?>>❌ Inactive</option>
                        </select>
                    </div>
                </div>
                
                <!-- VOTE TRANSFER SECTION -->
                <div class="border-t pt-4 mt-4 border-blue-200">
                    <div class="bg-blue-50 p-3 rounded-lg mb-3">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="vote_changed" value="yes" 
                                   id="vote_checkbox_<?php echo $member['id']; ?>" 
                                   onchange="toggleVoteSection(<?php echo $member['id']; ?>)"
                                   <?php echo (!empty($member['old_vote_location']) && $member['old_vote_location'] != '') ? 'checked' : ''; ?>
                                   class="w-5 h-5">
                            <span class="font-bold text-blue-700">🗳️ Has this member changed/transferred their vote?</span>
                        </label>
                    </div>
                    
                    <div id="vote_section_<?php echo $member['id']; ?>" 
                         style="display: <?php echo (!empty($member['old_vote_location']) && $member['old_vote_location'] != '') ? 'block' : 'none'; ?>;" 
                         class="ml-6 p-4 bg-yellow-50 rounded-lg border border-yellow-200">
                        <h4 class="font-bold text-amber-700 mb-3">📍 Vote Transfer Details</h4>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium mb-1 text-red-600">Previous Vote Location</label>
                                <input type="text" name="old_vote_location" 
                                       value="<?php echo htmlspecialchars($member['old_vote_location']); ?>" 
                                       placeholder="e.g., Old halqa or city name"
                                       class="border p-2 rounded w-full bg-gray-50">
                                <p class="text-xs text-gray-500 mt-1">Where was the vote previously?</p>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium mb-1 text-green-600">New/Current Vote Location</label>
                                <input type="text" name="new_vote_location" 
                                       value="<?php echo htmlspecialchars($member['current_address']); ?>" 
                                       placeholder="e.g., New address/Halqa"
                                       class="border p-2 rounded w-full bg-green-50">
                                <p class="text-xs text-gray-500 mt-1">Current address where vote is now</p>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium mb-1">Vote Transfer Date</label>
                                <input type="text" name="vote_transfer_date" 
                                       value="<?php echo $display_date; ?>" 
                                       placeholder="dd/mm/yyyy"
                                       class="border p-2 rounded w-full">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium mb-1">Transfer Reason</label>
                                <select name="vote_transfer_reason" class="border p-2 rounded w-full">
                                    <option value="">Select Reason</option>
                                    <option value="permanent_move" <?php echo ($member['vote_transfer_reason'] == "permanent_move") ? 'selected' : ''; ?>>🏠 Permanent Move</option>
                                    <option value="marriage" <?php echo ($member['vote_transfer_reason'] == "marriage") ? 'selected' : ''; ?>>💍 Marriage</option>
                                    <option value="job_transfer" <?php echo ($member['vote_transfer_reason'] == "job_transfer") ? 'selected' : ''; ?>>💼 Job Transfer</option>
                                    <option value="area_redesign" <?php echo ($member['vote_transfer_reason'] == "area_redesign") ? 'selected' : ''; ?>>🗺️ Area Redesign</option>
                                    <option value="other" <?php echo ($member['vote_transfer_reason'] == "other") ? 'selected' : ''; ?>>📝 Other</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <label class="block text-sm font-medium mb-1">Additional Notes</label>
                            <textarea name="vote_transfer_notes" rows="2" 
                                      placeholder="Any additional details about vote transfer..."
                                      class="border p-2 rounded w-full"><?php echo htmlspecialchars($member['vote_transfer_notes'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="mt-3 text-sm text-blue-600 bg-blue-100 p-2 rounded">
                            ⚡ After vote transfer, the member's current address will be updated automatically.
                        </div>
                    </div>
                </div>
                
                <!-- Current Vote Status Display -->
                <div class="mt-3 text-sm flex flex-wrap gap-2">
                    <?php if ($member['vote_at_current'] == 'yes') { ?>
                        <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full">✅ Vote at current address (<?php echo htmlspecialchars($member['current_address']); ?>)</span>
                    <?php } else { ?>
                        <span class="bg-yellow-100 text-yellow-700 px-3 py-1 rounded-full">⚠️ Vote at old location</span>
                    <?php } ?>
                    
                    <?php if (!empty($member['old_vote_location'])) { ?>
                        <span class="bg-gray-100 text-gray-600 px-3 py-1 rounded-full">
                            📍 Old: <?php echo htmlspecialchars($member['old_vote_location']); ?>
                        </span>
                    <?php } ?>
                    
                    <?php if (!empty($member['vote_transfer_date']) && $member['vote_transfer_date'] != '0000-00-00') { ?>
                        <span class="bg-purple-100 text-purple-700 px-3 py-1 rounded-full">
                            📅 Transfer Date: <?php echo date('d/m/Y', strtotime($member['vote_transfer_date'])); ?>
                        </span>
                    <?php } ?>
                </div>
                
                <button type="submit" name="update_member" class="mt-4 bg-blue-600 text-white px-5 py-2 rounded hover:bg-blue-700">
                    💾 Update Member & Vote Info
                </button>
            </form>
            <?php } ?>
        <?php } else { ?>
            <p class="text-gray-500 text-center py-8">No members found in this family.</p>
        <?php } ?>
    </div>
</div>

<script>
function toggleVoteSection(memberId) {
    var checkbox = document.getElementById('vote_checkbox_' + memberId);
    var voteSection = document.getElementById('vote_section_' + memberId);
    
    if (checkbox.checked) {
        voteSection.style.display = 'block';
    } else {
        voteSection.style.display = 'none';
    }
}
</script>

</body>
</html>