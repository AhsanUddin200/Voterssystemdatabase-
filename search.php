<?php include "db.php"; ?>

<form method="GET">
    <input type="text" name="family_number" placeholder="Family Number">
    <button>Search</button>
</form>

<?php
if (isset($_GET['family_number'])) {

    $family_number = $_GET['family_number'];

    $result = $conn->query("
        SELECT * FROM families 
        JOIN members ON families.id = members.family_id
        WHERE family_number = '$family_number'
    ");

    while($row = $result->fetch_assoc()) {
        echo "<h3>$row[name] ($row[cnic])</h3>";
        echo "WhatsApp: $row[whatsapp] <br>";
        echo "Vote: $row[vote_at_current] <br><hr>";
    }
}
?>