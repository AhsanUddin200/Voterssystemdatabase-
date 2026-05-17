<?php
require 'vendor/autoload.php';
include "db.php";

use Dompdf\Dompdf;

// Function to get member details
function getMemberDetails($conn, $member_id) {
    $result = $conn->query("SELECT * FROM members WHERE id = $member_id");
    return $result->fetch_assoc();
}

// Function to get family details by ID
function getFamilyDetails($conn, $family_id) {
    $result = $conn->query("SELECT * FROM families WHERE id = $family_id");
    return $result->fetch_assoc();
}

// Function to get all family members
function getFamilyMembers($conn, $family_id) {
    return $conn->query("SELECT * FROM members WHERE family_id = $family_id");
}

// Function to get family head
function getFamilyHead($conn, $family_id) {
    $result = $conn->query("SELECT name FROM members WHERE family_id = $family_id AND family_role = 'head' LIMIT 1");
    if($result && $result->num_rows > 0) {
        return $result->fetch_assoc()['name'];
    }
    $result = $conn->query("SELECT name FROM members WHERE family_id = $family_id ORDER BY id ASC LIMIT 1");
    if($result && $result->num_rows > 0) {
        return $result->fetch_assoc()['name'];
    }
    return "Not Assigned";
}

// Function to get family by ID
function getFamilyById($conn, $family_id) {
    $result = $conn->query("SELECT * FROM families WHERE id = '$family_id'");
    if($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}

// Function to get family by Family Name
function getFamilyByName($conn, $family_name) {
    $result = $conn->query("SELECT * FROM families WHERE family_name LIKE '%$family_name%'");
    if($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}

// Function to get family by Head Name
function getFamilyByHeadName($conn, $head_name) {
    $result = $conn->query("SELECT DISTINCT f.* FROM families f 
                            LEFT JOIN members m ON f.id = m.family_id 
                            WHERE m.name LIKE '%$head_name%' 
                            LIMIT 1");
    if($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}

// Function to get member by CNIC or Name
function getMemberBySearch($conn, $search_term) {
    $result = $conn->query("SELECT * FROM members WHERE cnic = '$search_term' OR name LIKE '%$search_term%' LIMIT 1");
    return $result->fetch_assoc();
}

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $print_type = $_POST['print_type'];
    $search_term = mysqli_real_escape_string($conn, $_POST['search_term']);
    $search_by = isset($_POST['search_by']) ? $_POST['search_by'] : 'id';
    
    if ($print_type == 'member') {
        $member = getMemberBySearch($conn, $search_term);
        if ($member) {
            printMemberPDF($conn, $member);
        } else {
            $error = "No member found with CNIC/Name: $search_term";
        }
    } 
    elseif ($print_type == 'family') {
        $family = null;
        if($search_by == 'id' && is_numeric($search_term)) {
            $family = getFamilyById($conn, $search_term);
        } elseif($search_by == 'family_name') {
            $family = getFamilyByName($conn, $search_term);
        } elseif($search_by == 'head_name') {
            $family = getFamilyByHeadName($conn, $search_term);
        }
        
        if ($family) {
            printFamilyPDF($conn, $family);
        } else {
            $error = "No family found! Please check the ID, Family Name, or Head Name.";
        }
    }
}

// Function to print member PDF
function printMemberPDF($conn, $member) {
    $dompdf = new Dompdf();
    
    $vote_value = trim($member['vote_at_current']);
    $has_voted = ($vote_value == 'yes' || $vote_value == 'Yes' || $vote_value == '1');
    $vote_text = $has_voted ? 'VOTED' : 'NOT VOTED';
    $transfer_date = !empty($member['vote_transfer_date']) ? date('d/m/Y', strtotime($member['vote_transfer_date'])) : 'N/A';
    
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Member Report - ' . htmlspecialchars($member['name']) . '</title>
        <style>
            body { 
                font-family: Arial, sans-serif; 
                margin: 20px; 
                color: #000000;
            }
            .header {
                text-align: center;
                margin-bottom: 20px;
                border-bottom: 1px solid #000;
                padding-bottom: 10px;
            }
            .header h1 {
                font-size: 20px;
                margin: 0;
                color: #000000;
            }
            .header p {
                font-size: 12px;
                margin: 5px 0 0 0;
                color: #000000;
            }
            .member-info {
                margin-bottom: 20px;
            }
            .section {
                margin-bottom: 15px;
            }
            .section-title {
                font-weight: bold;
                font-size: 14px;
                background: #f0f0f0;
                padding: 5px;
                margin-bottom: 10px;
                color: #000000;
            }
            .row {
                margin: 5px 0;
                padding: 3px;
            }
            .label {
                font-weight: bold;
                display: inline-block;
                width: 150px;
                color: #000000;
            }
            .value {
                display: inline-block;
                color: #000000;
            }
            .footer {
                text-align: center;
                font-size: 10px;
                margin-top: 20px;
                border-top: 1px solid #ccc;
                padding-top: 10px;
                color: #000000;
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>INDIVIDUAL MEMBER REPORT</h1>
            <p>Voter Management System</p>
        </div>
        
        <div class="member-info">
            <div class="row">
                <span class="label">Member Name:</span>
                <span class="value">' . htmlspecialchars($member['name']) . '</span>
            </div>
            <div class="row">
                <span class="label">CNIC Number:</span>
                <span class="value">' . htmlspecialchars($member['cnic']) . '</span>
            </div>
            <div class="row">
                <span class="label">WhatsApp:</span>
                <span class="value">' . htmlspecialchars($member['whatsapp']) . '</span>
            </div>
            <div class="row">
                <span class="label">Gender:</span>
                <span class="value">' . ucfirst($member['gender']) . '</span>
            </div>
            <div class="row">
                <span class="label">Education:</span>
                <span class="value">' . htmlspecialchars($member['education']) . '</span>
            </div>
            <div class="row">
                <span class="label">Family Role:</span>
                <span class="value">' . ucfirst($member['family_role']) . '</span>
            </div>
        </div>
        
        <div class="section">
            <div class="section-title">ADDRESS INFORMATION</div>
            <div class="row">
                <span class="label">Current Address:</span>
                <span class="value">' . htmlspecialchars($member['current_address']) . '</span>
            </div>
            <div class="row">
                <span class="label">Halqa/Constituency:</span>
                <span class="value">' . htmlspecialchars($member['halqa']) . '</span>
            </div>
        </div>
        
        <div class="section">
            <div class="section-title">VOTE INFORMATION</div>
            <div class="row">
                <span class="label">Current Vote Status:</span>
                <span class="value">' . $vote_text . '</span>
            </div>
            <div class="row">
                <span class="label">Old Vote Location:</span>
                <span class="value">' . (!empty($member['old_vote_location']) ? htmlspecialchars($member['old_vote_location']) : 'N/A') . '</span>
            </div>
            <div class="row">
                <span class="label">Vote Transfer Date:</span>
                <span class="value">' . $transfer_date . '</span>
            </div>
            <div class="row">
                <span class="label">Transfer Reason:</span>
                <span class="value">' . (!empty($member['vote_transfer_reason']) ? htmlspecialchars($member['vote_transfer_reason']) : 'N/A') . '</span>
            </div>
            <div class="row">
                <span class="label">Transfer Notes:</span>
                <span class="value">' . (!empty($member['vote_transfer_notes']) ? htmlspecialchars($member['vote_transfer_notes']) : 'N/A') . '</span>
            </div>
        </div>
        
        <div class="footer">
            <p>Report Generated: ' . date('d-m-Y h:i A') . '</p>
        </div>
    </body>
    </html>';
    
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream("Member_" . $member['name'] . "_Report.pdf", array("Attachment" => 1));
    exit();
}

// Function to print family PDF
function printFamilyPDF($conn, $family) {
    $dompdf = new Dompdf();
    $members = getFamilyMembers($conn, $family['id']);
    $head_name = getFamilyHead($conn, $family['id']);
    
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Family Report - ' . htmlspecialchars($family['family_name']) . '</title>
        <style>
            body { 
                font-family: Arial, sans-serif; 
                margin: 20px; 
                color: #000000;
            }
            .header {
                text-align: center;
                margin-bottom: 20px;
                border-bottom: 2px solid #000;
                padding-bottom: 10px;
            }
            .header h1 {
                font-size: 24px;
                margin: 0;
                color: #000000;
            }
            .header p {
                font-size: 12px;
                margin: 5px 0 0 0;
                color: #000000;
            }
            .family-info {
                margin-bottom: 20px;
                padding: 15px;
                border: 1px solid #000;
                background: #f9f9f9;
            }
            .family-info h3 {
                margin: 0 0 10px 0;
                color: #000000;
            }
            .family-info-row {
                margin: 5px 0;
            }
            .family-label {
                font-weight: bold;
                display: inline-block;
                width: 120px;
                color: #000000;
            }
            .family-value {
                display: inline-block;
                color: #000000;
            }
            .members-section {
                margin-top: 20px;
            }
            .section-title {
                font-weight: bold;
                font-size: 18px;
                background: #000;
                color: #fff;
                padding: 8px;
                margin: 15px 0 10px 0;
            }
            .member-card {
                border: 1px solid #ccc;
                margin-bottom: 15px;
                padding: 10px;
                page-break-inside: avoid;
                background: #fff;
            }
            .member-name {
                font-weight: bold;
                font-size: 16px;
                background: #2196F3;
                color: #fff;
                padding: 8px;
                margin: -10px -10px 10px -10px;
            }
            .member-detail {
                margin: 5px 0;
                padding: 2px;
            }
            .detail-label {
                font-weight: bold;
                display: inline-block;
                width: 140px;
                color: #000000;
            }
            .detail-value {
                display: inline-block;
                color: #000000;
            }
            .vote-yes {
                color: #4CAF50;
                font-weight: bold;
            }
            .vote-no {
                color: #f44336;
                font-weight: bold;
            }
            .footer {
                text-align: center;
                font-size: 10px;
                margin-top: 20px;
                border-top: 1px solid #ccc;
                padding-top: 10px;
                color: #000000;
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>COMPLETE FAMILY REPORT</h1>
            <p>Voter Management System</p>
        </div>
        
        <div class="family-info">
            <h3>FAMILY INFORMATION</h3>
            <div class="family-info-row">
                <span class="family-label">Family Name:</span>
                <span class="family-value">' . htmlspecialchars($family['family_name']) . '</span>
            </div>
            <div class="family-info-row">
                <span class="family-label">Family ID:</span>
                <span class="family-value">#' . $family['id'] . '</span>
            </div>
            <div class="family-info-row">
                <span class="family-label">Family Head:</span>
                <span class="family-value">' . htmlspecialchars($head_name) . '</span>
            </div>
            <div class="family-info-row">
                <span class="family-label">Total Members:</span>
                <span class="family-value">' . $members->num_rows . '</span>
            </div>
            <div class="family-info-row">
                <span class="family-label">Created Date:</span>
                <span class="family-value">' . $family['created_at'] . '</span>
            </div>
        </div>
        
        <div class="members-section">
            <div class="section-title">FAMILY MEMBERS DETAILS</div>';
    
    if ($members && $members->num_rows > 0) {
        while ($row = $members->fetch_assoc()) {
            $vote_value = trim($row['vote_at_current']);
            $has_voted = ($vote_value == 'yes' || $vote_value == 'Yes' || $vote_value == '1');
            $vote_text = $has_voted ? 'VOTED' : 'NOT VOTED';
            $vote_class = $has_voted ? 'vote-yes' : 'vote-no';
            $is_head = ($row['name'] == $head_name);
            $head_text = $is_head ? ' [HEAD]' : '';
            $transfer_date = !empty($row['vote_transfer_date']) ? date('d/m/Y', strtotime($row['vote_transfer_date'])) : 'N/A';
            
            $html .= '
            <div class="member-card">
                <div class="member-name">' . htmlspecialchars($row['name']) . $head_text . '</div>
                <div class="member-detail">
                    <span class="detail-label">CNIC:</span>
                    <span class="detail-value">' . htmlspecialchars($row['cnic']) . '</span>
                </div>
                <div class="member-detail">
                    <span class="detail-label">WhatsApp:</span>
                    <span class="detail-value">' . htmlspecialchars($row['whatsapp']) . '</span>
                </div>
                <div class="member-detail">
                    <span class="detail-label">Current Address:</span>
                    <span class="detail-value">' . htmlspecialchars($row['current_address']) . '</span>
                </div>
                <div class="member-detail">
                    <span class="detail-label">Gender:</span>
                    <span class="detail-value">' . ucfirst($row['gender']) . '</span>
                </div>
                <div class="member-detail">
                    <span class="detail-label">Education:</span>
                    <span class="detail-value">' . htmlspecialchars($row['education']) . '</span>
                </div>
                <div class="member-detail">
                    <span class="detail-label">Family Role:</span>
                    <span class="detail-value">' . ucfirst($row['family_role']) . '</span>
                </div>
                <div class="member-detail">
                    <span class="detail-label">Current Vote:</span>
                    <span class="detail-value ' . $vote_class . '">' . $vote_text . '</span>
                </div>
                <div class="member-detail">
                    <span class="detail-label">Old Vote Location:</span>
                    <span class="detail-value">' . (!empty($row['old_vote_location']) ? htmlspecialchars($row['old_vote_location']) : 'N/A') . '</span>
                </div>
                <div class="member-detail">
                    <span class="detail-label">Vote Transfer Date:</span>
                    <span class="detail-value">' . $transfer_date . '</span>
                </div>
                <div class="member-detail">
                    <span class="detail-label">Transfer Reason:</span>
                    <span class="detail-value">' . (!empty($row['vote_transfer_reason']) ? htmlspecialchars($row['vote_transfer_reason']) : 'N/A') . '</span>
                </div>
                <div class="member-detail">
                    <span class="detail-label">Transfer Notes:</span>
                    <span class="detail-value">' . (!empty($row['vote_transfer_notes']) ? htmlspecialchars($row['vote_transfer_notes']) : 'N/A') . '</span>
                </div>
            </div>';
        }
    } else {
        $html .= '<p>No members found in this family.</p>';
    }
    
    $html .= '
        </div>
        <div class="footer">
            <p>Report Generated: ' . date('d-m-Y h:i A') . ' | Voter Management System</p>
        </div>
    </body>
    </html>';
    
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream("Family_" . $family['family_name'] . "_Report.pdf", array("Attachment" => 1));
    exit();
}

// If no POST request, show the form
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Report - Voter System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        .print-option {
            transition: all 0.3s ease;
        }
        .print-option:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.02);
        }
        .search-type-btn {
            transition: all 0.2s ease;
        }
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 via-indigo-50 to-purple-50 min-h-screen">
    <div class="container mx-auto px-4 py-12">
        <div class="max-w-5xl mx-auto">
            <!-- Header -->
            <div class="text-center mb-12">
                <div class="inline-block p-3 bg-white rounded-full shadow-lg mb-4">
                    <svg class="w-12 h-12 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                    </svg>
                </div>
                <h1 class="text-5xl font-bold text-gray-800 mb-3">Print Report</h1>
                <p class="text-lg text-gray-500">Generate professional reports for members and families</p>
            </div>
            
            <?php if(isset($error)): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg shadow-md" role="alert">
                <p class="font-bold">⚠️ Error</p>
                <p><?php echo $error; ?></p>
            </div>
            <?php endif; ?>
            
            <div class="grid md:grid-cols-2 gap-8">
                <!-- Member Print Option -->
                <div class="print-option bg-white rounded-2xl shadow-xl overflow-hidden">
                    <div class="gradient-bg p-6">
                        <div class="flex items-center justify-between">
                            <h2 class="text-2xl font-bold text-white">Individual Member</h2>
                            <svg class="w-10 h-10 text-white opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                        </div>
                        <p class="text-white opacity-80 mt-2">Print report for a single family member</p>
                    </div>
                    <div class="p-6">
                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="print_type" value="member">
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">Search by CNIC or Name</label>
                                <input type="text" name="search_term" required 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                                       placeholder="Enter CNIC number or Name">
                            </div>
                            <button type="submit" 
                                    class="w-full bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-bold py-3 px-4 rounded-xl transition duration-300 transform hover:scale-[1.02]">
                                <svg class="inline w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                </svg>
                                Print Member Report
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Family Print Option -->
                <div class="print-option bg-white rounded-2xl shadow-xl overflow-hidden">
                    <div class="bg-gradient-to-r from-green-600 to-teal-600 p-6">
                        <div class="flex items-center justify-between">
                            <h2 class="text-2xl font-bold text-white">Complete Family</h2>
                            <svg class="w-10 h-10 text-white opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                            </svg>
                        </div>
                        <p class="text-white opacity-80 mt-2">Print report for entire family with all members</p>
                    </div>
                    <div class="p-6">
                        <form method="POST" id="familyForm" class="space-y-4">
                            <input type="hidden" name="print_type" value="family">
                            <input type="hidden" name="search_by" id="searchBy" value="id">
                            
                            <!-- Search Type Selection -->
                            <div class="grid grid-cols-3 gap-2">
                                <button type="button" id="searchByIdBtn" class="search-type-btn py-2 px-3 bg-blue-600 text-white rounded-lg font-medium text-sm">
                                    🔢 ID
                                </button>
                                <button type="button" id="searchByFamilyNameBtn" class="search-type-btn py-2 px-3 bg-gray-200 text-gray-700 rounded-lg font-medium text-sm">
                                    📛 Family Name
                                </button>
                                <button type="button" id="searchByHeadNameBtn" class="search-type-btn py-2 px-3 bg-gray-200 text-gray-700 rounded-lg font-medium text-sm">
                                    👤 Head Name
                                </button>
                            </div>
                            
                            <!-- ID Search -->
                            <div id="idSearchDiv">
                                <label class="block text-gray-700 font-medium mb-2">Family ID</label>
                                <input type="number" name="search_term" id="idSearch" 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                       placeholder="Enter Family ID (e.g., 1, 2, 3)">
                                <p class="text-xs text-gray-400 mt-1">Example: 1, 2, 3, 4</p>
                            </div>
                            
                            <!-- Family Name Search -->
                            <div id="familyNameSearchDiv" style="display: none;">
                                <label class="block text-gray-700 font-medium mb-2">Family Name</label>
                                <input type="text" name="search_term_family" id="familyNameSearch" 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                       placeholder="Enter Family Name">
                                <p class="text-xs text-gray-400 mt-1">Example: Nasir Uddin, Ghayas Uddin</p>
                            </div>
                            
                            <!-- Head Name Search -->
                            <div id="headNameSearchDiv" style="display: none;">
                                <label class="block text-gray-700 font-medium mb-2">Family Head Name</label>
                                <input type="text" name="search_term_head" id="headNameSearch" 
                                       class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                       placeholder="Enter Head Name">
                                <p class="text-xs text-gray-400 mt-1">Example: Nasir, Ghayas, Saima</p>
                            </div>
                            
                            <button type="submit" 
                                    class="w-full bg-gradient-to-r from-green-600 to-teal-600 hover:from-green-700 hover:to-teal-700 text-white font-bold py-3 px-4 rounded-xl transition duration-300 transform hover:scale-[1.02] mt-4">
                                <svg class="inline w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                </svg>
                                Print Family Report
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Quick Links -->
       <!-- Quick Links -->
<div class="mt-8 text-center">
    <div class="inline-flex gap-4">
        <a href="javascript:void(0)" onclick="showDashboardOptions()" class="inline-flex items-center gap-2 text-gray-600 hover:text-gray-800 transition bg-white px-6 py-3 rounded-xl shadow-md">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Back to Dashboard
        </a>
    </div>
</div>

<!-- Custom Modal for Dashboard Selection -->
<div id="dashboardModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50" style="display: none;">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 transform transition-all">
        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 rounded-t-2xl p-5">
            <h3 class="text-xl font-bold text-white text-center">Select Dashboard</h3>
        </div>
        <div class="p-6">
            <p class="text-gray-600 text-center mb-6">Where would you like to go?</p>
            <div class="space-y-3">
                <a href="user_dashboard.php" class="flex items-center justify-between w-full p-4 bg-blue-50 hover:bg-blue-100 rounded-xl transition border border-blue-200">
                    <div class="flex items-center gap-3">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                        <span class="font-semibold text-gray-800">User Dashboard</span>
                    </div>
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
                <a href="dashboard.php" class="flex items-center justify-between w-full p-4 bg-purple-50 hover:bg-purple-100 rounded-xl transition border border-purple-200">
                    <div class="flex items-center gap-3">
                        <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"></path>
                        </svg>
                        <span class="font-semibold text-gray-800">Main Dashboard</span>
                    </div>
                    <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
            <button onclick="closeModal()" class="w-full mt-4 py-2 text-gray-500 hover:text-gray-700 transition">
                Cancel
            </button>
        </div>
    </div>
</div>

<script>
    function showDashboardOptions() {
        document.getElementById('dashboardModal').style.display = 'flex';
    }
    
    function closeModal() {
        document.getElementById('dashboardModal').style.display = 'none';
    }
    
    // Close modal when clicking outside
    document.getElementById('dashboardModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });
</script>
    
    <script>
        const searchByIdBtn = document.getElementById('searchByIdBtn');
        const searchByFamilyNameBtn = document.getElementById('searchByFamilyNameBtn');
        const searchByHeadNameBtn = document.getElementById('searchByHeadNameBtn');
        const idSearchDiv = document.getElementById('idSearchDiv');
        const familyNameSearchDiv = document.getElementById('familyNameSearchDiv');
        const headNameSearchDiv = document.getElementById('headNameSearchDiv');
        const searchByInput = document.getElementById('searchBy');
        const idSearch = document.getElementById('idSearch');
        const familyNameSearch = document.getElementById('familyNameSearch');
        const headNameSearch = document.getElementById('headNameSearch');
        const familyForm = document.getElementById('familyForm');
        
        function resetButtons() {
            [searchByIdBtn, searchByFamilyNameBtn, searchByHeadNameBtn].forEach(btn => {
                btn.classList.remove('bg-blue-600', 'text-white');
                btn.classList.add('bg-gray-200', 'text-gray-700');
            });
        }
        
        function hideAllDivs() {
            idSearchDiv.style.display = 'none';
            familyNameSearchDiv.style.display = 'none';
            headNameSearchDiv.style.display = 'none';
        }
        
        searchByIdBtn.onclick = () => {
            resetButtons();
            searchByIdBtn.classList.add('bg-blue-600', 'text-white');
            hideAllDivs();
            idSearchDiv.style.display = 'block';
            searchByInput.value = 'id';
            idSearch.required = true;
            familyNameSearch.required = false;
            headNameSearch.required = false;
        };
        
        searchByFamilyNameBtn.onclick = () => {
            resetButtons();
            searchByFamilyNameBtn.classList.add('bg-blue-600', 'text-white');
            hideAllDivs();
            familyNameSearchDiv.style.display = 'block';
            searchByInput.value = 'family_name';
            idSearch.required = false;
            familyNameSearch.required = true;
            headNameSearch.required = false;
        };
        
        searchByHeadNameBtn.onclick = () => {
            resetButtons();
            searchByHeadNameBtn.classList.add('bg-blue-600', 'text-white');
            hideAllDivs();
            headNameSearchDiv.style.display = 'block';
            searchByInput.value = 'head_name';
            idSearch.required = false;
            familyNameSearch.required = false;
            headNameSearch.required = true;
        };
        
        familyForm.onsubmit = (e) => {
            const searchType = searchByInput.value;
            const existingHidden = familyForm.querySelector('input[name="search_term"]');
            if(existingHidden) existingHidden.remove();
            
            if(searchType === 'id') {
                if(!idSearch.value) {
                    e.preventDefault();
                    alert('Please enter Family ID');
                }
            } else if(searchType === 'family_name') {
                if(!familyNameSearch.value) {
                    e.preventDefault();
                    alert('Please enter Family Name');
                } else {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'search_term';
                    hidden.value = familyNameSearch.value;
                    familyForm.appendChild(hidden);
                }
            } else if(searchType === 'head_name') {
                if(!headNameSearch.value) {
                    e.preventDefault();
                    alert('Please enter Head Name');
                } else {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'search_term';
                    hidden.value = headNameSearch.value;
                    familyForm.appendChild(hidden);
                }
            }
        };
        
        // Initialize
        searchByIdBtn.click();
    </script>
</body>
</html>