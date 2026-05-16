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

// Function to get family head (first try role='head', then first member)
function getFamilyHead($conn, $family_id) {
    // First try to find member with role = 'head'
    $result = $conn->query("SELECT name FROM members WHERE family_id = $family_id AND family_role = 'head' LIMIT 1");
    if($result && $result->num_rows > 0) {
        return $result->fetch_assoc()['name'];
    }
    
    // If no head found, get the first member of the family
    $result = $conn->query("SELECT name FROM members WHERE family_id = $family_id ORDER BY id ASC LIMIT 1");
    if($result && $result->num_rows > 0) {
        return $result->fetch_assoc()['name'];
    }
    
    return "No member found";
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

// Function to get family by Head Name (search in members table)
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
        // Search for member by CNIC or Name
        $member = getMemberBySearch($conn, $search_term);
        
        if ($member) {
            printMemberPDF($conn, $member);
        } else {
            $error = "No member found with CNIC/Name: $search_term";
        }
    } 
    elseif ($print_type == 'family') {
        // Search for family based on search type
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
    
    $vote_badge = ($member['vote_at_current'] == 'yes' || $member['vote_at_current'] == 'Yes' || $member['vote_at_current'] == 1) 
        ? '✓ Voted' : '✗ Not Voted';
    
    $html = <<<HTML
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Member Report - {$member['name']}</title>
        <style>
            body { font-family: 'Segoe UI', Arial, sans-serif; padding: 40px; }
            .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #2196F3; padding-bottom: 20px; }
            .header h1 { color: #2196F3; }
            .member-card { border: 2px solid #2196F3; border-radius: 10px; padding: 30px; max-width: 600px; margin: 0 auto; }
            .member-header { background: #2196F3; color: white; padding: 15px; margin: -30px -30px 20px -30px; border-radius: 10px 10px 0 0; font-size: 24px; text-align: center; }
            .detail { margin-bottom: 15px; padding: 10px; background: #f5f5f5; border-radius: 5px; }
            .detail strong { display: inline-block; width: 120px; }
            .footer { text-align: center; margin-top: 30px; font-size: 12px; color: #999; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>📄 Individual Member Report</h1>
            <p>Voter Management System</p>
        </div>
        <div class="member-card">
            <div class="member-header">
                👤 Member Details
            </div>
            <div class="detail">
                <strong>Full Name:</strong> {$member['name']}
            </div>
            <div class="detail">
                <strong>CNIC:</strong> {$member['cnic']}
            </div>
            <div class="detail">
                <strong>WhatsApp:</strong> {$member['whatsapp']}
            </div>
            <div class="detail">
                <strong>Address:</strong> {$member['current_address']}
            </div>
            <div class="detail">
                <strong>Vote Status:</strong> $vote_badge
            </div>
            <div class="detail">
                <strong>Family ID:</strong> {$member['family_id']}
            </div>
            <div class="detail">
                <strong>Family Role:</strong> {$member['family_role']}
            </div>
        </div>
        <div class="footer">
            <p>Generated on: " . date('d-m-Y h:i A') . "</p>
        </div>
    </body>
    </html>
    HTML;
    
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream("Member_{$member['name']}_Report.pdf", array("Attachment" => 1));
    exit();
}

// Function to print family PDF
function printFamilyPDF($conn, $family) {
    $dompdf = new Dompdf();
    
    $members = getFamilyMembers($conn, $family['id']);
    
    // Get family head
    $head_name = getFamilyHead($conn, $family['id']);
    
    $html = <<<HTML
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Family Report - {$family['family_name']}</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: 'Segoe UI', Arial, sans-serif; padding: 40px; }
            .header { text-align: center; margin-bottom: 30px; border-bottom: 3px solid #2196F3; padding-bottom: 20px; }
            .header h1 { color: #2196F3; }
            .family-info { background: #f5f5f5; padding: 15px; border-radius: 8px; margin-bottom: 30px; border-left: 4px solid #2196F3; }
            .family-info p { margin: 5px 0; }
            .members-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 20px; margin-top: 20px; }
            .member-card { background: white; border: 1px solid #e0e0e0; border-radius: 10px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); page-break-inside: avoid; }
            .member-header { background: #2196F3; color: white; padding: 10px; margin: -20px -20px 15px -20px; border-radius: 10px 10px 0 0; font-weight: bold; }
            .detail { margin-bottom: 10px; padding-bottom: 5px; border-bottom: 1px solid #f0f0f0; }
            .detail strong { display: inline-block; width: 100px; }
            .badge-yes { background: #4CAF50; color: white; padding: 3px 8px; border-radius: 4px; display: inline-block; }
            .badge-no { background: #f44336; color: white; padding: 3px 8px; border-radius: 4px; display: inline-block; }
            .badge-head { background: #FF9800; color: white; padding: 3px 8px; border-radius: 4px; display: inline-block; font-size: 12px; margin-left: 10px; }
            .footer { text-align: center; margin-top: 40px; font-size: 12px; color: #999; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>🏠 Family Report</h1>
            <p>Voter Management System</p>
        </div>
        <div class="family-info">
            <h3>Family Name: {$family['family_name']}</h3>
            <p><strong>Family ID:</strong> #{$family['id']}</p>
            <p><strong>Family Head:</strong> $head_name</p>
            <p><strong>Total Members:</strong> {$members->num_rows}</p>
            <p><strong>Created At:</strong> {$family['created_at']}</p>
        </div>
        <div class="members-grid">
HTML;
    
    if ($members && $members->num_rows > 0) {
        while ($row = $members->fetch_assoc()) {
            $vote_class = ($row['vote_at_current'] == 'yes' || $row['vote_at_current'] == 'Yes' || $row['vote_at_current'] == 1) 
                ? 'badge-yes' : 'badge-no';
            $vote_text = ($row['vote_at_current'] == 'yes' || $row['vote_at_current'] == 'Yes' || $row['vote_at_current'] == 1) 
                ? '✓ Voted' : '✗ Not Voted';
            
            $is_head = ($row['name'] == $head_name);
            $head_badge = $is_head ? '<span class="badge-head">👑 Family Head</span>' : '';
            
            $html .= <<<HTML
            <div class="member-card">
                <div class="member-header">
                    👤 {$row['name']} $head_badge
                </div>
                <div class="detail"><strong>CNIC:</strong> {$row['cnic']}</div>
                <div class="detail"><strong>WhatsApp:</strong> {$row['whatsapp']}</div>
                <div class="detail"><strong>Address:</strong> {$row['current_address']}</div>
                <div class="detail"><strong>Vote:</strong> <span class="$vote_class">$vote_text</span></div>
                <div class="detail"><strong>Gender:</strong> {$row['gender']}</div>
                <div class="detail"><strong>Education:</strong> {$row['education']}</div>
                <div class="detail"><strong>Role:</strong> {$row['family_role']}</div>
            </div>
HTML;
        }
    } else {
        $html .= '<p style="grid-column: 1/-1; text-align: center;">No members found in this family.</p>';
    }
    
    $html .= <<<HTML
        </div>
        <div class="footer">
            <p>Generated on: " . date('d-m-Y h:i A') . "</p>
        </div>
    </body>
    </html>
    HTML;
    
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream("Family_{$family['family_name']}_Report.pdf", array("Attachment" => 1));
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
    <style>
        .print-option {
            transition: all 0.3s ease;
        }
        .print-option:hover {
            transform: translateY(-5px);
        }
        .search-type-btn {
            transition: all 0.2s ease;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen">
    <div class="container mx-auto px-4 py-12">
        <div class="max-w-4xl mx-auto">
            <!-- Header -->
            <div class="text-center mb-10">
                <h1 class="text-4xl font-bold text-gray-800 mb-3">📄 Print Report</h1>
                <p class="text-gray-600">Select what you want to print</p>
            </div>
            
            <?php if(isset($error)): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded" role="alert">
                <p class="font-bold">⚠️ Error!</p>
                <p><?php echo $error; ?></p>
            </div>
            <?php endif; ?>
            
            <div class="grid md:grid-cols-2 gap-6">
                <!-- Member Print Option -->
                <div class="print-option bg-white rounded-xl shadow-lg overflow-hidden">
                    <div class="bg-blue-600 p-4">
                        <h2 class="text-xl font-bold text-white text-center">👤 Individual Member</h2>
                    </div>
                    <div class="p-6">
                        <p class="text-gray-600 mb-4 text-center">Print report for a single family member</p>
                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="print_type" value="member">
                            <div>
                                <label class="block text-gray-700 font-medium mb-2">Search by CNIC or Name:</label>
                                <input type="text" name="search_term" required 
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                       placeholder="Enter CNIC number or Name">
                            </div>
                            <button type="submit" 
                                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition duration-300">
                                🔍 Print Member Report
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Family Print Option -->
                <div class="print-option bg-white rounded-xl shadow-lg overflow-hidden">
                    <div class="bg-green-600 p-4">
                        <h2 class="text-xl font-bold text-white text-center">🏠 Complete Family</h2>
                    </div>
                    <div class="p-6">
                        <p class="text-gray-600 mb-4 text-center">Print report for entire family with all members</p>
                        <form method="POST" class="space-y-4" id="familyForm">
                            <input type="hidden" name="print_type" value="family">
                            <input type="hidden" name="search_by" id="searchBy" value="id">
                            
                            <!-- Search Type Selection -->
                            <div class="grid grid-cols-3 gap-2 mb-4">
                                <button type="button" id="searchByIdBtn" class="search-type-btn py-2 px-2 bg-blue-600 text-white rounded-lg text-sm font-medium">
                                    🔢 ID
                                </button>
                                <button type="button" id="searchByFamilyNameBtn" class="search-type-btn py-2 px-2 bg-gray-300 text-gray-700 rounded-lg text-sm font-medium">
                                    📛 Family Name
                                </button>
                                <button type="button" id="searchByHeadNameBtn" class="search-type-btn py-2 px-2 bg-gray-300 text-gray-700 rounded-lg text-sm font-medium">
                                    👤 Head Name
                                </button>
                            </div>
                            
                            <!-- ID Search -->
                            <div id="idSearchDiv">
                                <label class="block text-gray-700 font-medium mb-2">Family ID:</label>
                                <input type="number" name="search_term" id="idSearch" 
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500"
                                       placeholder="Enter Family ID (e.g., 1, 2, 3, 4)">
                                <p class="text-xs text-gray-500 mt-1">Example: 1, 2, 3, 4</p>
                            </div>
                            
                            <!-- Family Name Search -->
                            <div id="familyNameSearchDiv" style="display: none;">
                                <label class="block text-gray-700 font-medium mb-2">Family Name:</label>
                                <input type="text" name="search_term_family" id="familyNameSearch" 
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500"
                                       placeholder="Enter Family Name (e.g., Nasir Uddin)">
                                <p class="text-xs text-gray-500 mt-1">Example: Nasir Uddin, Ghayas Uddin, Saima Tariq</p>
                            </div>
                            
                            <!-- Head Name Search -->
                            <div id="headNameSearchDiv" style="display: none;">
                                <label class="block text-gray-700 font-medium mb-2">Family Head Name:</label>
                                <input type="text" name="search_term_head" id="headNameSearch" 
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500"
                                       placeholder="Enter Head Name (e.g., Nasir)">
                                <p class="text-xs text-gray-500 mt-1">Example: Nasir, Ghayas, Saima</p>
                            </div>
                            
                            <button type="submit" 
                                    class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg transition duration-300">
                                🖨️ Print Family Report
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Quick Links -->
            <div class="mt-6 text-center">
                <a href="user_dashboard.php" class="text-blue-600 hover:text-blue-800 inline-flex items-center gap-2">
                    ← Back to Dashboard
                </a>
            </div>
        </div>
    </div>
    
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
            searchByIdBtn.classList.remove('bg-blue-600', 'text-white');
            searchByIdBtn.classList.add('bg-gray-300', 'text-gray-700');
            searchByFamilyNameBtn.classList.remove('bg-blue-600', 'text-white');
            searchByFamilyNameBtn.classList.add('bg-gray-300', 'text-gray-700');
            searchByHeadNameBtn.classList.remove('bg-blue-600', 'text-white');
            searchByHeadNameBtn.classList.add('bg-gray-300', 'text-gray-700');
        }
        
        function hideAllDivs() {
            idSearchDiv.style.display = 'none';
            familyNameSearchDiv.style.display = 'none';
            headNameSearchDiv.style.display = 'none';
        }
        
        searchByIdBtn.addEventListener('click', function() {
            resetButtons();
            searchByIdBtn.classList.remove('bg-gray-300', 'text-gray-700');
            searchByIdBtn.classList.add('bg-blue-600', 'text-white');
            hideAllDivs();
            idSearchDiv.style.display = 'block';
            searchByInput.value = 'id';
            idSearch.required = true;
            familyNameSearch.required = false;
            headNameSearch.required = false;
        });
        
        searchByFamilyNameBtn.addEventListener('click', function() {
            resetButtons();
            searchByFamilyNameBtn.classList.remove('bg-gray-300', 'text-gray-700');
            searchByFamilyNameBtn.classList.add('bg-blue-600', 'text-white');
            hideAllDivs();
            familyNameSearchDiv.style.display = 'block';
            searchByInput.value = 'family_name';
            idSearch.required = false;
            familyNameSearch.required = true;
            headNameSearch.required = false;
        });
        
        searchByHeadNameBtn.addEventListener('click', function() {
            resetButtons();
            searchByHeadNameBtn.classList.remove('bg-gray-300', 'text-gray-700');
            searchByHeadNameBtn.classList.add('bg-blue-600', 'text-white');
            hideAllDivs();
            headNameSearchDiv.style.display = 'block';
            searchByInput.value = 'head_name';
            idSearch.required = false;
            familyNameSearch.required = false;
            headNameSearch.required = true;
        });
        
        familyForm.addEventListener('submit', function(e) {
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
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'search_term';
                    hiddenInput.value = familyNameSearch.value;
                    familyForm.appendChild(hiddenInput);
                }
            } else if(searchType === 'head_name') {
                if(!headNameSearch.value) {
                    e.preventDefault();
                    alert('Please enter Head Name');
                } else {
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'search_term';
                    hiddenInput.value = headNameSearch.value;
                    familyForm.appendChild(hiddenInput);
                }
            }
        });
    </script>
</body>
</html>
