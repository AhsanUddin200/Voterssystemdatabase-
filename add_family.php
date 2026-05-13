<?php include "db.php"; ?>

<?php

if ($_POST) {

    // ✅ REQUIRED FIELDS
    if (empty($_POST['name']) || empty($_POST['cnic']) || empty($_POST['family_id']) || empty($_POST['current_address'])) {
        die("❌ Name, CNIC, Family, and Current Address are required!");
    }

    $name = trim($_POST['name']);
    $cnic = trim($_POST['cnic']);
    $family_role = $_POST['family_role'] ?? 'member';
    $gender = $_POST['gender'] ?? '';
    $current_address = trim($_POST['current_address']);
    $status = $_POST['status'] ?? 'active'; // ✅ Default active

    // CNIC VALIDATION
    if (!preg_match("/^[0-9]{5}-[0-9]{7}-[0-9]{1}$/", $cnic)) {
        die("❌ Invalid CNIC format! Use format: 12345-1234567-1");
    }

    // DUPLICATE CNIC CHECK
    $check = $conn->query("SELECT id FROM members WHERE cnic='$cnic'");
    if ($check->num_rows > 0) {
        die("❌ CNIC already exists!");
    }

    // ================= FAMILY LOGIC =================
    if ($_POST['family_id'] == "new") {
        if ($family_role != "head") {
            die("❌ Sirf Head of Family naya family bana sakta hai!");
        }
        if (empty($_POST['new_family_name'])) {
            die("❌ Please enter Family Name!");
        }
        $family_name = trim($_POST['new_family_name']);
        $conn->query("INSERT INTO families (family_name) VALUES ('$family_name')");
        $family_id = $conn->insert_id;
    } else {
        $family_id = $_POST['family_id'];
        $family_role = 'member';
    }

    // ================= TANZEEM =================
    $tanzeem_input = $_POST['tanzeem'] ?? 'other';
    
    if ($tanzeem_input == "jamaat") {
        $tanzeem = "Jamaat";
    } elseif ($tanzeem_input == "ijt") {
        $tanzeem = "Islamic Jamiat Talba";
    } elseif ($tanzeem_input == "ijtiyat") {
        $tanzeem = "Islami Jamiat Talibat";
    } else {
        $tanzeem = "Other";
    }

    // ✅ ROLE LOGIC
    if ($tanzeem_input == "jamaat") {
        $role = $_POST['role'] ?? 'karkun';
    } else {
        $role = 'karkun';
    }

    // ================= FILE UPLOAD =================
    $residenceType = $_POST['residence_type'] ?? '';
    $residenceDoc = '';

    if ($family_role == 'head') {
        if (!empty($_FILES['residence_document']['name'])) {
            $fileName = time() . "_" . basename($_FILES['residence_document']['name']);
            move_uploaded_file($_FILES['residence_document']['tmp_name'], "uploads/" . $fileName);
            $residenceDoc = $fileName;
            $residenceType = $_POST['residence_type'] ?? '';
        }
    }

    // ================= INSERT WITH STATUS =================
    $insert = $conn->query("
        INSERT INTO members (
            family_id,
            family_role,
            role,
            name,
            cnic,
            whatsapp,
            halqa,
            current_address,
            vote_at_current,
            old_vote_location,
            education,
            tanzeem,
            age,
            gender,
            residence_type,
            residence_document,
            status
        )
        VALUES (
            '$family_id',
            '$family_role',
            '$role',
            '$name',
            '$cnic',
            '{$_POST['whatsapp']}',
            '{$_POST['halqa']}',
            '$current_address',
            '{$_POST['vote_at_current']}',
            '{$_POST['old_vote_location']}',
            '{$_POST['education']}',
            '$tanzeem',
            '{$_POST['age']}',
            '$gender',
            '$residenceType',
            '$residenceDoc',
            '$status'
        )
    ");

    if ($insert) {
        echo "<script>
            alert('✅ Member Added Successfully!');
            window.location='dashboard.php';
        </script>";
    } else {
        echo "❌ Error: " . $conn->error;
    }
}

?>
<!DOCTYPE html>
<html>

<head>
    <title>Add Family Member</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-[#eef3f8] min-h-screen p-10">

<div class="flex justify-between items-center mb-8">
    <h1 class="text-4xl font-bold text-[#006300]">Add Family Member</h1>
    <a href="dashboard.php" class="bg-[#006300] text-white px-5 py-3 rounded-xl shadow-lg hover:bg-green-800">
        ← Dashboard
    </a>
</div>

<div class="max-w-6xl mx-auto bg-white rounded-3xl shadow-2xl p-10">

<form method="POST" enctype="multipart/form-data" id="memberForm">

    <!-- FAMILY SECTION -->
    <div class="mb-10">
        <h2 class="text-2xl font-bold text-[#006300] mb-6">Family Information</h2>
        
        <div class="grid grid-cols-2 gap-6">
            <div>
                <label class="font-semibold block mb-2 text-red-600">Select Family *</label>
                <select name="family_id" id="familySelect" onchange="handleFamilyChange()" required class="w-full border p-4 rounded-xl">
                    <option value="">Select Family</option>
                    <option value="new">➕ Create New Family</option>
                    <?php
                    $families = $conn->query("SELECT * FROM families ORDER BY family_name ASC");
                    while($family = $families->fetch_assoc()) {
                        echo "<option value='{$family['id']}'>{$family['family_name']}</option>";
                    }
                    ?>
                </select>
            </div>

            <div id="familyRoleContainer" style="display: none;">
                <label class="font-semibold block mb-2 text-red-600">Family Position *</label>
                <select name="family_role" id="familyRole" class="w-full border p-4 rounded-xl">
                    <option value="head">Head of Family</option>
                    <option value="member">Family Member</option>
                </select>
                <p id="roleHelpText" class="text-sm text-blue-600 mt-1"></p>
            </div>

            <div id="autoMemberMessage" class="hidden">
                <div class="bg-green-50 border border-green-200 rounded-xl p-4">
                    <p class="text-green-700 font-semibold">✅ Auto Assigned: Family Member</p>
                    <p class="text-sm text-green-600 mt-1">You are joining existing family as a member.</p>
                </div>
            </div>
        </div>

        <div id="newFamilyBox" class="hidden mt-6">
            <label class="font-semibold block mb-2 text-red-600">New Family Name *</label>
            <input type="text" name="new_family_name" placeholder="Enter Family Name (e.g., Khan Family)" class="w-full border p-4 rounded-xl">
            <p class="text-sm text-amber-600 mt-1">ℹ️ You will be the Head of this new family.</p>
        </div>
    </div>

    <!-- MEMBER INFO -->
    <div>
        <h2 class="text-2xl font-bold text-[#006300] mb-6">Member Information</h2>
        <div class="grid grid-cols-2 gap-6">
            <div>
                <label class="font-semibold block mb-2 text-red-600">Full Name *</label>
                <input type="text" name="name" placeholder="Full Name" required class="w-full border p-4 rounded-xl">
            </div>
            
            <div>
                <label class="font-semibold block mb-2 text-red-600">CNIC *</label>
                <input type="text" name="cnic" placeholder="42101-1234567-1" required class="w-full border p-4 rounded-xl">
            </div>
            
            <div>
                <label class="font-semibold block mb-2">WhatsApp Number</label>
                <input type="text" name="whatsapp" placeholder="WhatsApp Number" class="w-full border p-4 rounded-xl">
            </div>
            
            <div>
                <label class="font-semibold block mb-2">Age</label>
                <input type="number" name="age" placeholder="Age" class="w-full border p-4 rounded-xl">
            </div>
            
            <div>
                <label class="font-semibold block mb-2">Select Tanzeem</label>
                <select name="tanzeem" id="tanzeemSelect" class="w-full border p-4 rounded-xl">
                    <option value="">Select Tanzeem</option>
                    <option value="jamaat">Jamaat</option>
                    <option value="ijt">Islamic Jamiat Talba</option>
                    <option value="ijtiyat">Islami Jamiat Talibat</option>
                    <option value="other">Other</option>
                </select>
            </div>
            
            <div>
                <label class="font-semibold block mb-2">Halqa / Area</label>
                <input type="text" name="halqa" placeholder="Halqa / Area" class="w-full border p-4 rounded-xl">
            </div>
            
            <div>
                <label class="font-semibold block mb-2">Education</label>
                <input type="text" name="education" placeholder="Education" class="w-full border p-4 rounded-xl">
            </div>
            
            <div>
                <label class="font-semibold block mb-2 text-red-600">Gender *</label>
                <select name="gender" required class="w-full border p-4 rounded-xl">
                    <option value="">Select Gender</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                </select>
            </div>

            <div id="roleSection">
                <label class="font-semibold block mb-2">Jamaat Role</label>
                <select name="role" id="roleSelect" class="w-full border p-4 rounded-xl">
                    <option value="">Select Jamaat Role</option>
                    <option value="rukun">Rukun</option>
                    <option value="karkun">Karkun</option>
                    <option value="umeedwar">Umeedwar</option>
                </select>
                <p id="autoRoleMsg" class="text-sm text-gray-500 mt-1 hidden">⚡ Auto set to: <strong>Karkun</strong> (Non-Jamaat member)</p>
            </div>

            <!-- ✅ ACTIVE/INACTIVE STATUS FIELD -->
            <div>
                <label class="font-semibold block mb-2 text-red-600">Member Status *</label>
                <select name="status" required class="w-full border p-4 rounded-xl">
                    <option value="active">✅ Active</option>
                    <option value="inactive">❌ Inactive</option>
                </select>
                <p class="text-sm text-gray-500 mt-1">Active members will appear in dashboard counts</p>
            </div>
        </div>
    </div>

    <!-- ADDRESS -->
    <div class="mt-10">
        <h2 class="text-2xl font-bold text-[#006300] mb-6">Address Information</h2>
        <div class="grid grid-cols-2 gap-6">
            <div>
                <label class="font-semibold block mb-2 text-red-600">Current Address *</label>
                <textarea name="current_address" placeholder="Complete current address" required class="w-full border p-4 rounded-xl h-32"></textarea>
            </div>
            <div>
                <label class="font-semibold block mb-2">Old Vote Location</label>
                <input type="text" name="old_vote_location" placeholder="Previous voting area" class="w-full border p-4 rounded-xl">
            </div>
            <div>
                <label class="font-semibold block mb-2">Vote at Current Address</label>
                <select name="vote_at_current" class="w-full border p-4 rounded-xl">
                    <option value="yes">Yes, vote at current address</option>
                    <option value="no">No, vote at other area</option>
                </select>
            </div>
        </div>
    </div>

    <!-- RESIDENCE DOCUMENTS -->
    <div class="mt-10" id="residenceDocumentsSection" style="display: none;">
        <h2 class="text-2xl font-bold text-[#006300] mb-6">Residence Documents</h2>
        <div class="grid grid-cols-2 gap-6">
            <select name="residence_type" id="residenceType" class="w-full border p-4 rounded-xl">
                <option value="">Select Document Type</option>
                <option value="house_paper">🏠 House Paper</option>
                <option value="rent_agreement">📄 Kiraya Nama</option>
            </select>
            <input type="file" name="residence_document" id="residenceDoc" class="w-full border p-3 rounded-xl bg-white">
        </div>
        <p class="text-sm text-gray-500 mt-2">📎 Optional: Upload as Head of Family</p>
    </div>

    <!-- BUTTON -->
    <div class="mt-10">
        <button type="submit" class="bg-[#006300] text-white px-10 py-4 rounded-2xl text-lg shadow-lg hover:bg-green-800 transition w-full md:w-auto">
            💾 Save Member
        </button>
    </div>

</form>

</div>

<script>

function handleFamilyChange() {
    var familyValue = document.getElementById('familySelect').value;
    var newFamilyBox = document.getElementById('newFamilyBox');
    var familyRoleContainer = document.getElementById('familyRoleContainer');
    var autoMemberMessage = document.getElementById('autoMemberMessage');
    var residenceSection = document.getElementById('residenceDocumentsSection');
    var familyRoleSelect = document.getElementById('familyRole');
    
    if(familyValue === "new") {
        newFamilyBox.style.display = 'block';
        familyRoleContainer.style.display = 'block';
        autoMemberMessage.classList.add('hidden');
        familyRoleSelect.value = 'head';
        residenceSection.style.display = 'block';
        document.getElementById('roleHelpText').innerHTML = '🏠 You are creating a new family, so you will be the Head.';
    } 
    else if(familyValue === "") {
        newFamilyBox.style.display = 'none';
        familyRoleContainer.style.display = 'none';
        autoMemberMessage.classList.add('hidden');
        residenceSection.style.display = 'none';
    }
    else {
        newFamilyBox.style.display = 'none';
        familyRoleContainer.style.display = 'none';
        autoMemberMessage.classList.remove('hidden');
        familyRoleSelect.value = 'member';
        residenceSection.style.display = 'none';
    }
}

// TANZEEM KE HISAB SE ROLE
document.getElementById('tanzeemSelect').addEventListener('change', function() {
    var tanzeem = this.value;
    var roleSelect = document.getElementById('roleSelect');
    var autoMsg = document.getElementById('autoRoleMsg');
    
    if(tanzeem === 'jamaat') {
        roleSelect.disabled = false;
        roleSelect.required = false;
        autoMsg.classList.add('hidden');
        roleSelect.value = '';
    } 
    else if(tanzeem === '') {
        roleSelect.disabled = false;
        roleSelect.required = false;
        autoMsg.classList.add('hidden');
    }
    else {
        roleSelect.value = 'karkun';
        roleSelect.disabled = true;
        autoMsg.classList.remove('hidden');
    }
});

// Page load pe initialize
document.addEventListener('DOMContentLoaded', function() {
    handleFamilyChange();
    document.getElementById('tanzeemSelect').dispatchEvent(new Event('change'));
});

</script>

</body>
</html>