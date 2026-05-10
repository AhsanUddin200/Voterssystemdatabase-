<?php
require 'vendor/autoload.php';
include "db.php";

use Dompdf\Dompdf;

$dompdf = new Dompdf();

// Get family ID
$family_id = $_GET['id'];

// Get family
$family = $conn->query("SELECT * FROM families WHERE id=$family_id")->fetch_assoc();

// Get members
$members = $conn->query("SELECT * FROM members WHERE family_id=$family_id");

// HTML start
$html = "
<h2>Family Report</h2>
<h3>Family Number: {$family['family_number']}</h3>
<hr>
";

while ($row = $members->fetch_assoc()) {
    $html .= "
    <p>
        <b>Name:</b> {$row['name']} <br>
        <b>CNIC:</b> {$row['cnic']} <br>
        <b>WhatsApp:</b> {$row['whatsapp']} <br>
        <b>Address:</b> {$row['current_address']} <br>
        <b>Vote:</b> {$row['vote_at_current']} <br>
    </p>
    <hr>
    ";
}

// Load HTML
$dompdf->loadHtml($html);

// Setup paper
$dompdf->setPaper('A4', 'portrait');

// Render PDF
$dompdf->render();

// Download PDF
$dompdf->stream("family_report.pdf", ["Attachment" => 1]);
?>