<?php include "db.php"; ?>

<?php

if ($_POST) {

    if (empty($_POST['name']) || empty($_POST['cnic'])) {
        die("❌ Name and CNIC required!");
    }

    $name = trim($_POST['name']);
    $cnic = trim($_POST['cnic']);

    $family_role = $_POST['family_role'] ?? '';
    $role = $_POST['role'] ?? '';   // ✅ THIS IS FINAL ROLE
    $gender = $_POST['gender'] ?? '';

    // CNIC VALIDATION
    if (!preg_match("/^[0-9]{5}-[0-9]{7}-[0-9]{1}$/", $cnic)) {
        die("❌ Invalid CNIC format!");
    }

    // DUPLICATE CNIC CHECK
    $check = $conn->query("SELECT id FROM members WHERE cnic='$cnic'");
    if ($check->num_rows > 0) {
        die("❌ CNIC already exists!");
    }

    // ================= FAMILY =================
    if ($_POST['family_id'] == "new") {

        if ($family_role != "head") {
            die("❌ Only Head can create family!");
        }

        if (empty($_POST['new_family_name'])) {
            die("❌ Enter Family Name!");
        }

        $family_name = trim($_POST['new_family_name']);

        $conn->query("INSERT INTO families (family_name) VALUES ('$family_name')");
        $family_id = $conn->insert_id;

    } else {
        $family_id = $_POST['family_id'];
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
        $tanzeem = "Other Brother Tanzeem";
    }

    // ================= FILE =================
    $residenceType = $_POST['residence_type'] ?? '';
    $residenceDoc = '';

    if (!empty($_FILES['residence_document']['name'])) {

        $fileName = time() . "_" . basename($_FILES['residence_document']['name']);

        move_uploaded_file($_FILES['residence_document']['tmp_name'], "uploads/" . $fileName);

        $residenceDoc = $fileName;
    }

    // ================= INSERT (FINAL FIX HERE) =================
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
            residence_document
        )
        VALUES (
            '$family_id',
            '$family_role',
            '$role',
            '$name',
            '$cnic',
            '{$_POST['whatsapp']}',
            '{$_POST['halqa']}',
            '{$_POST['current_address']}',
            '{$_POST['vote_at_current']}',
            '{$_POST['old_vote_location']}',
            '{$_POST['education']}',
            '$tanzeem',
            '{$_POST['age']}',
            '$gender',
            '$residenceType',
            '$residenceDoc'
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

    <h1 class="text-4xl font-bold text-[#006300]">
        Add Family Member
    </h1>

    <a href="dashboard.php"
       class="bg-[#006300] text-white px-5 py-3 rounded-xl shadow-lg hover:bg-green-800">

        ← Dashboard

    </a>

</div>

<div class="max-w-6xl mx-auto bg-white rounded-3xl shadow-2xl p-10">

<form method="POST" enctype="multipart/form-data">

    <!-- FAMILY SECTION -->
    <div class="mb-10">

        <h2 class="text-2xl font-bold text-[#006300] mb-6">
            Family Information
        </h2>

        <div class="grid grid-cols-2 gap-6">

            <!-- FAMILY -->
            <div>

                <label class="font-semibold block mb-2">
                    Select Family
                </label>

                <select name="family_id"
                        id="familySelect"
                        onchange="toggleNewFamily(this.value)"
                        required
                        class="w-full border p-4 rounded-xl">

                    <option value="">Select Family</option>

                    <option value="new">
                        ➕ Create New Family
                    </option>

                    <?php

                    $families = $conn->query("SELECT * FROM families");

                    while($family = $families->fetch_assoc()) {

                        echo "
                        <option value='{$family['id']}'>
                            {$family['family_name']}
                        </option>
                        ";
                    }

                    ?>

                </select>

            </div>

            <!-- FAMILY ROLE -->
            <div>

                <label class="font-semibold block mb-2">
                    Family Position
                </label>

                <select name="family_role"
                        required
                        class="w-full border p-4 rounded-xl">

                    <option value="">Select Position</option>

                    <option value="head">
                        Head of Family
                    </option>

                    <option value="member">
                        Family Member
                    </option>

                </select>

            </div>

        </div>

        <!-- NEW FAMILY -->
        <div id="newFamilyBox" class="hidden mt-6">

            <label class="font-semibold block mb-2">
                Family Name
            </label>

            <input type="text"
                   name="new_family_name"
                   placeholder="Enter Family Name"
                   class="w-full border p-4 rounded-xl">

        </div>

    </div>

    <!-- MEMBER INFO -->
    <div>

        <h2 class="text-2xl font-bold text-[#006300] mb-6">
            Member Information
        </h2>

        <div class="grid grid-cols-2 gap-6">

            <input type="text"
                   name="name"
                   placeholder="Full Name"
                   required
                   class="border p-4 rounded-xl">

            <input type="text"
                   name="cnic"
                   placeholder="42101-1234567-1"
                   required
                   class="border p-4 rounded-xl">

            <input type="text"
                   name="whatsapp"
                   placeholder="WhatsApp Number"
                   class="border p-4 rounded-xl">

            <input type="number"
                   name="age"
                   placeholder="Age"
                   class="border p-4 rounded-xl">

            <select name="tanzeem" required class="border p-4 rounded-xl">

    <option value="">Select Tanzeem</option>

    <option value="jamaat">Jamaat</option>
    <option value="ijt">Islamic Jamiat Talba</option>
    <option value="ijtiyat">Islami Jamiat Talibat</option>
    <option value="other">Other</option>

</select>

            <input type="text"
                   name="halqa"
                   placeholder="Halqa / Area"
                   class="border p-4 rounded-xl">

            <input type="text"
                   name="education"
                   placeholder="Education"
                   class="border p-4 rounded-xl">

                   <!-- GENDER -->
<select name="gender"
        required
        class="border p-4 rounded-xl">

    <option value="">
        Select Gender
    </option>

    <option value="male">
        Male
    </option>

    <option value="female">
        Female
    </option>

</select>

            <!-- ROLE -->
            <select name="role"
                    required
                    class="border p-4 rounded-xl">

                <option value="">Select Jamaat Role</option>

                <option value="rukun">Rukun</option>

                <option value="karkun">Karkun</option>

                <option value="umeedwar">Umeedwar</option>

            </select>

        </div>

    </div>

    

    <!-- ADDRESS -->
    <div class="mt-10">

        <h2 class="text-2xl font-bold text-[#006300] mb-6">
            Address Information
        </h2>

        <div class="grid grid-cols-2 gap-6">

            <textarea name="current_address"
                      placeholder="Current Address"
                      class="border p-4 rounded-xl h-32"></textarea>

            <input type="text"
                   name="old_vote_location"
                   placeholder="Old Vote Location"
                   class="border p-4 rounded-xl">

            <select name="vote_at_current"
                    class="border p-4 rounded-xl">

                <option value="yes">
                    Vote Current Address
                </option>

                <option value="no">
                    Vote Other Area
                </option>

            </select>

        </div>

    </div>

    <!-- DOCUMENT -->
    <div class="mt-10">

        <h2 class="text-2xl font-bold text-[#006300] mb-6">
            Residence Documents
        </h2>

        <div class="grid grid-cols-2 gap-6">

            <select name="residence_type"
                    required
                    class="w-full border p-4 rounded-xl">

                <option value="">Select Type</option>

                <option value="house_paper">
                    House Paper
                </option>

                <option value="rent_agreement">
                    Kiraya Nama
                </option>

            </select>

            <input type="file"
                   name="residence_document"
                   required
                   class="w-full border p-3 rounded-xl bg-white">

        </div>

    </div>

    <!-- BUTTON -->
    <div class="mt-10">

        <button type="submit"
                class="bg-[#006300] text-white px-10 py-4 rounded-2xl text-lg shadow-lg hover:bg-green-800 transition">

            Save Member

        </button>

    </div>

</form>

</div>

<script>

function toggleNewFamily(value) {

    document.getElementById("newFamilyBox").style.display =
        (value === "new") ? "block" : "none";
}

</script>

</body>
</html>