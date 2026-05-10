<?php include "db.php"; ?>

<?php

$id = $_GET['id'] ?? 0;

/* ================= FAMILY ================= */
$familyResult = $conn->query("SELECT * FROM families WHERE id='$id'");
if (!$familyResult || $familyResult->num_rows == 0) {
    die("❌ Family not found!");
}
$family = $familyResult->fetch_assoc();

/* ================= MEMBERS ================= */
$members = $conn->query("SELECT * FROM members WHERE family_id='$id'");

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

/* ================= UPDATE MEMBER ================= */
if (isset($_POST['update_member'])) {
    $member_id = intval($_POST['member_id']);
    $name = trim($_POST['name']);
    $age = intval($_POST['age']);
    $role = trim($_POST['role']);
    $halqa = trim($_POST['halqa']);
    $status = trim($_POST['status']);
    
    // Direct update query
    $sql = "UPDATE members SET 
            name = '$name',
            age = '$age',
            role = '$role',
            halqa = '$halqa',
            status = '$status'
            WHERE id = '$member_id'";
    
    if ($conn->query($sql)) {
        header("Location: edit_family.php?id=$id");
        exit();
    } else {
        die("❌ Error: " . $conn->error);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Family</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#eef3f8] p-10">

<div class="max-w-5xl mx-auto">
    <div class="mb-6">
        <a href="dashboard.php" class="bg-[#006300] text-white px-5 py-3 rounded-xl inline-block">
            ← Back to Dashboard
        </a>
    </div>

    <!-- EDIT FAMILY SECTION -->
    <div class="bg-white p-6 rounded-xl shadow mb-8">
        <h2 class="text-2xl font-bold text-[#006300] mb-4">Edit Family</h2>
        <form method="POST">
            <input type="text" name="family_name" value="<?php echo htmlspecialchars($family['family_name']); ?>" class="w-full border p-3 rounded-xl mb-4">
            <button type="submit" name="update_family" class="bg-[#006300] text-white px-5 py-3 rounded-xl">Update Family</button>
        </form>
    </div>

    <!-- EDIT MEMBERS SECTION -->
    <div class="bg-white p-6 rounded-xl shadow">
        <h2 class="text-2xl font-bold text-[#006300] mb-4">Edit Members</h2>
        
        <?php if ($members && $members->num_rows > 0) { ?>
            <?php while ($member = $members->fetch_assoc()) { ?>
            <form method="POST" class="border p-4 rounded-xl mb-4 bg-gray-50">
                <input type="hidden" name="member_id" value="<?php echo $member['id']; ?>">
                
                <div class="grid grid-cols-2 gap-4">
                    <!-- Name -->
                    <div>
                        <label class="block text-sm font-medium mb-1">Name</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($member['name']); ?>" class="border p-2 rounded w-full" required>
                    </div>
                    
                    <!-- Age -->
                    <div>
                        <label class="block text-sm font-medium mb-1">Age</label>
                        <input type="number" name="age" value="<?php echo $member['age']; ?>" class="border p-2 rounded w-full">
                    </div>
                    
                    <!-- Role - Dropdown WITHOUT Arkan -->
                    <div>
                        <label class="block text-sm font-medium mb-1">Role</label>
                        <select name="role" required class="border p-2 rounded w-full">
                            <option value="">Select Role</option>
                            <option value="rukun" <?php echo ($member['role'] == "rukun") ? 'selected' : ''; ?>>Rukun</option>
                            <option value="karkun" <?php echo ($member['role'] == "karkun") ? 'selected' : ''; ?>>Karkun</option>
                            <option value="umeedwar" <?php echo ($member['role'] == "umeedwar") ? 'selected' : ''; ?>>Umeedwar</option>
                        </select>
                    </div>
                    
                    <!-- Halqa -->
                    <div>
                        <label class="block text-sm font-medium mb-1">Halqa</label>
                        <input type="text" name="halqa" value="<?php echo htmlspecialchars($member['halqa']); ?>" class="border p-2 rounded w-full">
                    </div>
                    
                    <!-- Status -->
                    <div>
                        <label class="block text-sm font-medium mb-1">Status</label>
                        <select name="status" class="border p-2 rounded w-full">
                            <option value="active" <?php echo ($member['status'] == "active") ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($member['status'] == "inactive") ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" name="update_member" class="mt-4 bg-blue-600 text-white px-5 py-2 rounded hover:bg-blue-700">
                    Update Member
                </button>
                
                <p class="text-xs text-gray-400 mt-2">Current role: <strong><?php echo $member['role'] ?: 'NULL'; ?></strong></p>
            </form>
            <?php } ?>
        <?php } else { ?>
            <p class="text-gray-500 text-center py-8">No members found in this family.</p>
        <?php } ?>
    </div>
</div>

</body>
</html>