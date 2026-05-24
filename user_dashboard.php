<?php
session_start();
include "db.php";

// Check if user is logged in
if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// If admin tries to access user dashboard, redirect to admin dashboard
if(isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin') {
    header("Location: dashboard.php");
    exit();
}

$search_results = null;
$search_type = '';
$search_value = '';
$view_family = isset($_GET['view_family']) ? intval($_GET['view_family']) : 0;

// Handle search
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_type = $_GET['search_type'] ?? 'name';
    $search_value = mysqli_real_escape_string($conn, $_GET['search']);
    
    if ($search_type == 'name') {
        $search_results = $conn->query("SELECT * FROM members WHERE name LIKE '%$search_value%' ORDER BY name ASC");
    } elseif ($search_type == 'cnic') {
        $search_results = $conn->query("SELECT * FROM members WHERE cnic LIKE '%$search_value%' ORDER BY name ASC");
    } elseif ($search_type == 'phone') {
        $search_results = $conn->query("SELECT * FROM members WHERE whatsapp LIKE '%$search_value%' ORDER BY name ASC");
    }
}

// View single family data
if ($view_family > 0) {
    $family_info = $conn->query("SELECT * FROM families WHERE id = $view_family")->fetch_assoc();
    $family_members = $conn->query("SELECT * FROM members WHERE family_id = $view_family ORDER BY family_role DESC, name ASC");
}

// For stats
$totalMembers = 0;
$totalFamilies = 0;
$totalActive = 0;
if (isset($conn) && $conn) {
    $resMem = $conn->query("SELECT COUNT(*) as cnt FROM members");
    if($resMem && $row = $resMem->fetch_assoc()) $totalMembers = $row['cnt'];
    $resFam = $conn->query("SELECT COUNT(*) as cnt FROM families");
    if($resFam && $row = $resFam->fetch_assoc()) $totalFamilies = $row['cnt'];
    $resAct = $conn->query("SELECT COUNT(*) as cnt FROM members WHERE status = 'active'");
    if($resAct && $row = $resAct->fetch_assoc()) $totalActive = $row['cnt'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>User Dashboard | Voter Registration System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { background: #eef3f8; font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        .search-input:focus { ring: 2px solid #006300; border-color: #006300; outline: none; }
        .result-card { transition: all 0.3s ease; }
        .result-card:hover { transform: translateX(5px); background-color: #f0fdf4; }
        .vote-badge { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 20px; font-size: 11px; font-weight: 500; }
        @media (max-width: 640px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .stat-number { font-size: 1.5rem; }
        }
        .perspective-1000 { perspective: 1000px; }
        .transform-style-3d { transform-style: preserve-3d; }
        .translate-z-20 { transform: translateZ(20px); }
        .translate-z-10 { transform: translateZ(10px); }
        @keyframes shine {
            0% { transform: translateX(-100%) rotate(45deg); }
            20% { transform: translateX(100%) rotate(45deg); }
            100% { transform: translateX(100%) rotate(45deg); }
        }
        .animate-shine { animation: shine 3s ease-in-out infinite; }
        .hover\:translate-y-\[-8px\]:hover { transform: translateY(-8px); }
        .hover\:translate-z-20:hover { transform: translateZ(20px); }
        .shadow-2xl { box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); }
        
        /* ========== CHATBOT STYLES - Bottom Right Corner ========== */
        .chatbot-container {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 1000;
            font-family: 'Inter', system-ui, sans-serif;
        }
        .chat-toggle-btn {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #006300, #00a300);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.3), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            border: none;
            color: white;
        }
        .chat-toggle-btn:hover {
            transform: scale(1.08);
            background: linear-gradient(135deg, #008000, #00b300);
            box-shadow: 0 20px 30px -10px rgba(0, 99, 0, 0.5);
        }
        .chat-window {
            position: absolute;
            bottom: 80px;
            right: 0;
            width: 380px;
            max-width: calc(100vw - 40px);
            background: white;
            border-radius: 28px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
            transform-origin: bottom right;
            border: 1px solid rgba(0, 99, 0, 0.2);
        }
        .chat-window.closed {
            transform: scale(0);
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }
        .chat-header {
            background: #006300;
            padding: 14px 18px;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        .chat-header h4 {
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .close-chat {
            cursor: pointer;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
        }
        .close-chat:hover { background: rgba(255,255,255,0.4); }
        .chat-messages {
            height: 380px;
            overflow-y: auto;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            background: #fafcf8;
        }
        .message {
            display: flex;
            flex-direction: column;
            max-width: 85%;
        }
        .bot-msg {
            align-items: flex-start;
        }
        .user-msg {
            align-items: flex-end;
            margin-left: auto;
        }
        .bubble {
            padding: 10px 14px;
            border-radius: 20px;
            font-size: 14px;
            line-height: 1.4;
            word-wrap: break-word;
        }
        .bot-bubble {
            background: #e9f0e6;
            color: #1e2a1e;
            border-bottom-left-radius: 6px;
            box-shadow: 0 1px 1px rgba(0,0,0,0.05);
        }
        .user-bubble {
            background: #006300;
            color: white;
            border-bottom-right-radius: 6px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1);
        }
        .typing-indicator {
            display: flex;
            gap: 5px;
            padding: 8px 12px;
            background: #e9f0e6;
            border-radius: 20px;
            width: fit-content;
        }
        .typing-indicator span {
            width: 8px;
            height: 8px;
            background: #5e7c5c;
            border-radius: 50%;
            display: inline-block;
            animation: typing 1.4s infinite ease-in-out both;
        }
        .typing-indicator span:nth-child(1) { animation-delay: -0.32s; }
        .typing-indicator span:nth-child(2) { animation-delay: -0.16s; }
        @keyframes typing {
            0%, 80%, 100% { transform: scale(0.6); opacity: 0.5; }
            40% { transform: scale(1); opacity: 1; }
        }
        .chat-input-area {
            display: flex;
            padding: 12px 16px;
            background: white;
            border-top: 1px solid #e2e8f0;
            gap: 10px;
            align-items: center;
        }
        .chat-input-area input {
            flex: 1;
            border: 1px solid #cddfc7;
            border-radius: 40px;
            padding: 10px 16px;
            outline: none;
            font-size: 14px;
            transition: 0.2s;
        }
        .chat-input-area input:focus {
            border-color: #006300;
            box-shadow: 0 0 0 2px rgba(0, 99, 0, 0.2);
        }
        .send-btn {
            background: #006300;
            border: none;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            cursor: pointer;
            transition: 0.2s;
        }
        .send-btn:hover { background: #008000; transform: scale(1.02); }
        .quick-replies {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding: 8px 12px 12px;
            background: #fefefe;
            border-top: 1px solid #eff3ea;
        }
        .quick-reply-btn {
            background: #f0f4ec;
            border: 1px solid #cbdcc1;
            border-radius: 40px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 500;
            color: #2b4b1e;
            cursor: pointer;
            transition: all 0.2s;
        }
        .quick-reply-btn:hover {
            background: #e0f0da;
            border-color: #006300;
            transform: translateY(-1px);
        }
        .chat-footer-note {
            font-size: 10px;
            text-align: center;
            padding: 6px;
            background: #f7faf5;
            color: #6b7280;
            border-top: 1px solid #e5e7e0;
        }
        /* Clarification options styling */
        .clarification-options {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 8px;
        }
        .clarification-btn {
            background: #e8f0e8;
            border: 1px solid #006300;
            border-radius: 20px;
            padding: 5px 12px;
            font-size: 11px;
            font-weight: 500;
            color: #006300;
            cursor: pointer;
            transition: all 0.2s;
        }
        .clarification-btn:hover {
            background: #006300;
            color: white;
        }
    </style>
</head>
<body class="bg-[#eef3f8] text-gray-800">

<!-- TOP NAVBAR WITH LOGOUT -->
<div class="bg-[#006300] text-white px-4 sm:px-6 py-4 flex flex-col sm:flex-row justify-between items-center shadow-md sticky top-0 z-10 gap-3">
    <div class="flex items-center gap-3">
        <i data-lucide="shield" class="w-7 h-7"></i>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight">Voter Registration System</h1>
    </div>
    <div class="flex gap-3 items-center">
        <div class="bg-white/20 backdrop-blur-sm px-4 py-2 rounded-full text-sm font-medium">
            👤 Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>
        </div>
        <a href="logout.php" class="bg-white/20 hover:bg-white/30 px-4 py-2 rounded-full text-sm font-medium transition flex items-center gap-1">
            <i data-lucide="log-out" class="w-4 h-4"></i> Logout
        </a>
    </div>
</div>

<div class="max-w-7xl mx-auto p-4 sm:p-6 md:p-8">
    
    <!-- 3D PREMIUM BANNER -->
    <div class="relative mb-12 perspective-1000">
        <div class="relative transform-style-3d transition-all duration-500 hover:translate-y-[-8px]">
            <div class="absolute -inset-1 bg-gradient-to-r from-emerald-500 via-green-500 to-blue-500 rounded-2xl blur-xl opacity-50 group-hover:opacity-75 transition duration-500"></div>
            
            <div class="relative bg-gradient-to-br from-gray-900 to-gray-800 rounded-2xl overflow-hidden shadow-2xl transform transition-all duration-500 min-h-[320px] md:min-h-[380px]">
                
                <div class="absolute inset-0 overflow-hidden">
                    <img 
                        src="https://static.wixstatic.com/media/290a4a_ca760668557542b79bad40e91eb5e565~mv2.jpg/v1/fill/w_640,h_272,al_c,q_80,usm_0.66_1.00_0.01,enc_avif,quality_auto/290a4a_ca760668557542b79bad40e91eb5e565~mv2.jpg"
                        class="w-full h-full object-cover transition-transform duration-700 hover:scale-110"
                        style="object-position: center -1%"
                        alt="voter banner"
                    >
                    <div class="absolute inset-0 bg-gradient-to-r from-black/80 via-black/50 to-transparent"></div>
                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                </div>

                <div class="relative z-10 p-8 md:p-10 lg:p-12">
                    <div class="flex flex-col lg:flex-row items-center gap-8 lg:gap-12">
                        <div class="flex-1 text-center lg:text-left transform transition-all duration-500 hover:translate-z-10">
                            <div class="inline-flex items-center gap-2 px-4 py-1.5 bg-gradient-to-r from-emerald-500 to-green-600 rounded-full text-white text-xs font-bold mb-4 shadow-lg transform hover:scale-105 transition">
                                <span class="relative flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-green-300"></span>
                                </span>
                                <span> OFFICIAL VOTER SYSTEM </span>
                            </div>
                            <h2 class="text-3xl md:text-4xl lg:text-5xl font-black text-white mb-3 tracking-tight" style="text-shadow: 0 5px 15px rgba(0,0,0,0.5), 0 2px 0 rgba(255,255,255,0.1);">
                                Welcome to<br>
                                <span class="bg-gradient-to-r from-emerald-300 to-green-400 bg-clip-text text-transparent">Voter System</span>
                            </h2>
                            <p class="text-white/90 text-base md:text-lg mb-4 max-w-lg mx-auto lg:mx-0">
                                Search any voter by Name, CNIC, or Phone Number
                            </p>
                            <div class="flex flex-wrap gap-3 justify-center lg:justify-start mt-4">
                                <div class="group relative">
                                    <div class="absolute inset-0 bg-gradient-to-r from-blue-500 to-cyan-500 rounded-xl blur opacity-0 group-hover:opacity-50 transition"></div>
                                    <div class="relative flex items-center gap-2 px-4 py-2 bg-white/10 backdrop-blur-md rounded-xl border border-white/20 transform transition-all duration-300 hover:scale-105 hover:bg-white/20 shadow-lg">
                                        <i data-lucide="search" class="w-4 h-4 text-emerald-300"></i>
                                        <span class="text-white text-sm font-medium">Search Members</span>
                                    </div>
                                </div>
                                <div class="group relative">
                                    <div class="absolute inset-0 bg-gradient-to-r from-purple-500 to-pink-500 rounded-xl blur opacity-0 group-hover:opacity-50 transition"></div>
                                    <div class="relative flex items-center gap-2 px-4 py-2 bg-white/10 backdrop-blur-md rounded-xl border border-white/20 transform transition-all duration-300 hover:scale-105 hover:bg-white/20 shadow-lg">
                                        <i data-lucide="map-pin" class="w-4 h-4 text-emerald-300"></i>
                                        <span class="text-white text-sm font-medium">Vote Location</span>
                                    </div>
                                </div>
                                <div class="group relative">
                                    <div class="absolute inset-0 bg-gradient-to-r from-orange-500 to-red-500 rounded-xl blur opacity-0 group-hover:opacity-50 transition"></div>
                                    <div class="relative flex items-center gap-2 px-4 py-2 bg-white/10 backdrop-blur-md rounded-xl border border-white/20 transform transition-all duration-300 hover:scale-105 hover:bg-white/20 shadow-lg">
                                        <i data-lucide="users" class="w-4 h-4 text-emerald-300"></i>
                                        <span class="text-white text-sm font-medium">Family Info</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="hidden xl:block transform transition-all duration-500 hover:translate-x-[-10px]">
                            <div class="bg-white/10 backdrop-blur-md rounded-2xl p-5 border border-white/20 shadow-xl transform rotate-3 hover:rotate-0 transition">
                                <div class="text-center">
                                    <i data-lucide="bar-chart-3" class="w-8 h-8 text-emerald-300 mx-auto mb-2"></i>
                                    <p class="text-white/70 text-xs">Quick Stats</p>
                                    <div class="mt-3 space-y-2">
                                        <div class="flex justify-between gap-4 text-sm">
                                            <span class="text-white/60">Members</span>
                                            <span class="text-white font-bold"><?php echo $totalMembers; ?></span>
                                        </div>
                                        <div class="flex justify-between gap-4 text-sm">
                                            <span class="text-white/60">Families</span>
                                            <span class="text-white font-bold"><?php echo $totalFamilies; ?></span>
                                        </div>
                                        <div class="flex justify-between gap-4 text-sm">
                                            <span class="text-white/60">Active</span>
                                            <span class="text-white font-bold"><?php echo $totalActive; ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="absolute bottom-0 left-0 right-0 h-20 bg-gradient-to-t from-black/60 to-transparent pointer-events-none"></div>
            </div>
        </div>
    </div>

    <!-- SEARCH SECTION -->
    <div class="bg-white rounded-2xl shadow-xl p-6 mb-8">
        <h3 class="text-xl font-bold text-[#006300] mb-4 flex items-center gap-2">
            <i data-lucide="search" class="w-5 h-5"></i> Search Member
        </h3>
        <form method="GET" class="flex flex-col sm:flex-row gap-3">
            <select name="search_type" class="w-full sm:w-40 border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-[#006300]">
                <option value="name" <?php echo ($search_type == 'name') ? 'selected' : ''; ?>>🔍 By Name</option>
                <option value="cnic" <?php echo ($search_type == 'cnic') ? 'selected' : ''; ?>>🆔 By CNIC</option>
                <option value="phone" <?php echo ($search_type == 'phone') ? 'selected' : ''; ?>>📞 By Phone</option>
            </select>
            <input type="text" name="search" placeholder="Enter search term..." value="<?php echo htmlspecialchars($search_value); ?>" class="flex-1 border border-gray-300 rounded-xl px-4 py-3 search-input" required>
            <button type="submit" class="bg-[#006300] text-white px-6 py-3 rounded-xl hover:bg-green-700 transition font-medium">
                <i data-lucide="search" class="w-4 h-4 inline"></i> Search
            </button>
        </form>
    </div>

    <!-- SEARCH RESULTS -->
    <?php if($search_results !== null) { ?>
    <div class="bg-white rounded-2xl shadow-xl p-6 mb-8">
        <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
            <i data-lucide="users" class="w-5 h-5 text-[#006300]"></i> 
            Search Results (<?php echo $search_results->num_rows; ?> found)
        </h3>
        
        <?php if($search_results->num_rows > 0) { ?>
            <div class="space-y-3">
                <?php while($member = $search_results->fetch_assoc()) { 
                    $fam = $conn->query("SELECT family_name FROM families WHERE id = {$member['family_id']}")->fetch_assoc();
                ?>
                <div class="border rounded-xl p-4 result-card hover:shadow-md transition">
                    <div class="flex flex-col sm:flex-row justify-between items-start gap-3">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h4 class="font-bold text-lg text-gray-800"><?php echo htmlspecialchars($member['name']); ?></h4>
                                <span class="text-xs px-2 py-1 rounded-full <?php echo ($member['gender'] == 'male') ? 'bg-blue-100 text-blue-700' : 'bg-pink-100 text-pink-700'; ?>">
                                    <?php echo ucfirst($member['gender']); ?>
                                </span>
                                <span class="text-xs px-2 py-1 rounded-full <?php echo ($member['status'] == 'active') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                                    <?php echo ucfirst($member['status']); ?>
                                </span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-2 text-sm text-gray-600">
                                <div>🆔 CNIC: <?php echo htmlspecialchars($member['cnic']); ?></div>
                                <div>📞 Phone: <?php echo htmlspecialchars($member['whatsapp']) ?: 'N/A'; ?></div>
                                <div>📍 Halqa: <?php echo htmlspecialchars($member['halqa']) ?: 'N/A'; ?></div>
                                <div>🏠 Family: <?php echo htmlspecialchars($fam['family_name'] ?? 'N/A'); ?></div>
                                <div>⭐ Role: <?php echo ucfirst($member['role']) ?: 'N/A'; ?></div>
                                <div>📚 Tanzeem: <?php echo htmlspecialchars($member['tanzeem']) ?: 'N/A'; ?></div>
                                <div class="col-span-2 mt-1">
                                    <?php if($member['vote_at_current'] == 'yes') { ?>
                                        <span class="vote-badge bg-green-100 text-green-700">🗳️ Vote at: <?php echo htmlspecialchars($member['current_address']); ?></span>
                                    <?php } else { ?>
                                        <span class="vote-badge bg-yellow-100 text-yellow-700">⚠️ Vote at old location</span>
                                    <?php } ?>
                                    <?php if(!empty($member['old_vote_location'])) { ?>
                                        <span class="vote-badge bg-gray-100 text-gray-600 ml-2">📍 Old Vote: <?php echo htmlspecialchars($member['old_vote_location']); ?></span>
                                    <?php } ?>
                                    <?php if(!empty($member['vote_transfer_date']) && $member['vote_transfer_date'] != '0000-00-00') { ?>
                                        <span class="vote-badge bg-purple-100 text-purple-700 ml-2">📅 Transferred: <?php echo date('d/m/Y', strtotime($member['vote_transfer_date'])); ?></span>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <a href="?view_family=<?php echo $member['family_id']; ?>&search_type=<?php echo $search_type; ?>&search=<?php echo urlencode($search_value); ?>" class="bg-blue-500 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-600 transition whitespace-nowrap">
                                <i data-lucide="eye" class="w-4 h-4 inline"></i> View Family
                            </a>
                            <a href="print_family.php?id=<?php echo $member['family_id']; ?>" target="_blank" class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-green-700 transition whitespace-nowrap">
                                <i data-lucide="printer" class="w-4 h-4 inline"></i> Print Family
                            </a>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>
        <?php } else { ?>
            <div class="text-center py-8 text-gray-400">
                <i data-lucide="user-x" class="w-12 h-12 mx-auto mb-2"></i>
                <p>No members found matching your search.</p>
            </div>
        <?php } ?>
    </div>
    <?php } ?>

    <!-- VIEW SINGLE FAMILY DETAILS -->
    <?php if($view_family > 0 && isset($family_info)) { ?>
    <div class="bg-white rounded-2xl shadow-xl p-6">
        <div class="flex justify-between items-center mb-6 flex-wrap gap-3">
            <h3 class="text-2xl font-bold text-[#006300] flex items-center gap-2">
                <i data-lucide="home" class="w-6 h-6"></i> 
                Family: <?php echo htmlspecialchars($family_info['family_name']); ?>
            </h3>
            <div class="flex gap-2">
                <a href="?search_type=<?php echo $search_type; ?>&search=<?php echo urlencode($search_value); ?>" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition text-sm">
                    ← Back to Results
                </a>
                <a href="print_family.php?id=<?php echo $view_family; ?>" target="_blank" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition text-sm flex items-center gap-2">
                    <i data-lucide="printer" class="w-4 h-4"></i> Print Family Report
                </a>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-100">
                    <tr><th class="p-3">Name</th><th class="p-3">CNIC</th><th class="p-3">Gender</th><th class="p-3">Role</th><th class="p-3">Family Position</th><th class="p-3">Vote Location</th><th class="p-3">Status</th></tr>
                </thead>
                <tbody>
                    <?php if($family_members && $family_members->num_rows > 0) {
                        while($member = $family_members->fetch_assoc()) { ?>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="p-3 font-medium"><?php echo htmlspecialchars($member['name']); ?></td>
                            <td class="p-3"><?php echo htmlspecialchars($member['cnic']); ?></td>
                            <td class="p-3 capitalize"><span class="px-2 py-1 rounded-full text-xs <?php echo ($member['gender'] == 'male') ? 'bg-blue-100 text-blue-700' : 'bg-pink-100 text-pink-700'; ?>"><?php echo $member['gender']; ?></span></td>
                            <td class="p-3 capitalize"><?php echo $member['role'] ?: 'N/A'; ?></td>
                            <td class="p-3 capitalize"><span class="px-2 py-1 rounded-full text-xs <?php echo ($member['family_role'] == 'head') ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600'; ?>"><?php echo ($member['family_role'] == 'head') ? '👑 Head of Family' : 'Family Member'; ?></span></td>
                            <td class="p-3">
                                <?php if($member['vote_at_current'] == 'yes') { ?>
                                    <div class="text-xs"><span class="text-green-600 font-medium">✅ Current Address</span><br><span class="text-gray-500 text-xs"><?php echo htmlspecialchars(substr($member['current_address'], 0, 30)); ?></span></div>
                                <?php } else { ?>
                                    <div class="text-xs"><span class="text-yellow-600 font-medium">⚠️ Old Location</span><br><span class="text-gray-500 text-xs"><?php echo htmlspecialchars($member['old_vote_location']) ?: 'Not recorded'; ?></span></div>
                                <?php } ?>
                                <?php if(!empty($member['vote_transfer_date']) && $member['vote_transfer_date'] != '0000-00-00') { ?>
                                    <div class="text-xs text-purple-500 mt-1">📅 Transferred: <?php echo date('d/m/Y', strtotime($member['vote_transfer_date'])); ?></div>
                                <?php } ?>
                            </td>
                            <td class="p-3"><span class="px-2 py-1 rounded-full text-xs <?php echo ($member['status'] == 'active') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>"><?php echo ucfirst($member['status']); ?></span></td>
                        </tr>
                    <?php }
                    } else { ?>
                        <tr><td colspan="7" class="p-8 text-center text-gray-400">No members in this family</td><tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php } ?>

    <?php if($search_results === null && $view_family == 0) { ?>
    <div class="mt-8 text-center text-gray-400 text-sm">
        <i data-lucide="search" class="w-12 h-12 mx-auto mb-3 text-gray-300"></i>
        <p>🔍 Use the search box above to find members</p>
        <p class="mt-1">You can search by Name, CNIC, or Phone Number</p>
        <p class="mt-4 text-xs">© Voter Registration System | Read Only Access</p>
    </div>
    <?php } ?>
</div>

<!-- ========== ENHANCED CHATBOT WITH CLARIFYING QUESTIONS ========== -->
<div class="chatbot-container">
    <!-- Floating toggle button -->
    <div class="chat-toggle-btn" id="chatToggleBtn">
        <i data-lucide="message-circle" class="w-7 h-7"></i>
    </div>
    
    <!-- Chat Window -->
    <div class="chat-window closed" id="chatWindow">
        <div class="chat-header">
            <h4><i data-lucide="bot" class="w-5 h-5"></i> Voter Assistant</h4>
            <div class="close-chat" id="closeChatBtn">
                <i data-lucide="x" class="w-4 h-4"></i>
            </div>
        </div>
        <div class="chat-messages" id="chatMessages">
            <div class="message bot-msg">
                <div class="bubble bot-bubble">
                    👋 Assalam-o-Alaikum! I'm your Voter Info Bot. Ask me anything about voter registration, CNIC, family details, or election process.
                </div>
            </div>
            <div class="message bot-msg">
                <div class="bubble bot-bubble">
                    💡 I'll ask clarifying questions if needed instead of saying "Under Construction". Try asking me about voting!
                </div>
            </div>
        </div>
        <div class="quick-replies" id="quickReplies"></div>
        <div class="chat-input-area">
            <input type="text" id="chatInput" placeholder="Ask a question..." autocomplete="off">
            <button class="send-btn" id="sendBtn">
                <i data-lucide="send" class="w-4 h-4"></i>
            </button>
        </div>
        <div class="chat-footer-note">
            🤖 Smart assistant • Asks clarifying questions • Bilingual (English/Urdu)
        </div>
    </div>
</div>

<script>
    lucide.createIcons();
    
    // ========== ENHANCED CHATBOT WITH INTENT RECOGNITION & CLARIFYING QUESTIONS ==========
    
    // Define intents and their patterns, responses, and clarifying questions
        const intentDatabase = [
    // ========== GREETINGS & GENERAL (English + Urdu) ==========
    {
        name: "greeting",
        keywords: ["hi", "hello", "hey", "salam", "assalam", "assalamualaikum", "good morning", "good evening", "kaise ho", "kia haal", "adab", "ہیلو", "سلام", "السلام علیکم", "کیسے ہو", "کیا حال", "ادب"],
        response: "Assalam-o-Alaikum! 👋 I'm your Voter Assistant.\n\nمیں آپ کا ووٹنگ اسسٹنٹ ہوں۔\n\nI can help you with / میں آپ کی مدد کر سکتا ہوں:\n• 📝 Voter Registration / ووٹ رجسٹریشن\n• 🪪 CNIC Information / شناختی کارڈ\n• 📍 Polling Station / پولنگ اسٹیشن\n• 🔄 Vote Transfer / ووٹ منتقلی\n• 🏠 Family Data / خاندانی معلومات\n• 📊 Election Info / الیکشن معلومات\n\nWhat would you like to know? / آپ کیا جاننا چاہیں گے؟",
        needsClarification: false
    },
    {
        name: "goodbye",
        keywords: ["bye", "goodbye", "allah hafiz", "khuda hafiz", "see you", "tata", "اللہ حافظ", "خدا حافظ", "معاف کریں", "چلتے ہیں"],
        response: "Allah Hafiz! 👋 Stay informed and vote responsibly.\n\nاللہ حافظ! باخبر رہیں اور ذمہ داری سے ووٹ دیں۔\n\nCome back if you have more questions!",
        needsClarification: false
    },
    {
        name: "thanks",
        keywords: ["thanks", "thank you", "shukriya", "jazakallah", "bohat shukriya", "شکریہ", "جزاک اللہ", "بہت شکریہ"],
        response: "You're most welcome! 😊 Feel free to ask if you need anything else.\n\nآپ کا بہت شکریہ! 😊 اگر کوئی اور سوال ہو تو پوچھیں۔",
        needsClarification: false
    },

    // ========== VOTE REGISTRATION (English + Urdu) ==========
    {
        name: "vote_registration",
        keywords: ["register vote", "vote registration", "register my vote", "new voter", "vote kaise register", "vote register kare", "voter registration", "form 21", "how to register", "ووٹ رجسٹریشن", "ووٹ رجسٹر کرو", "نیا ووٹر", "ووٹ کیسے رجسٹر کریں", "فارم 21"],
        response: "📝 To register your vote / ووٹ رجسٹر کروانے کے لیے:\n\n1️⃣ Visit nearest NADRA or Election Commission office\n   قریبی نادرا یا الیکشن کمیشن آفس جائیں\n2️⃣ Bring original valid CNIC\n   اصلی شناختی کارڈ ساتھ لے جائیں\n3️⃣ Fill Form-21 (voter registration form)\n   فارم 21 پُر کریں\n4️⃣ Complete biometric verification\n   بائیو میٹرک تصدیق کروائیں\n5️⃣ Receive voter slip within 30 days\n   30 دنوں میں ووٹر سلپ مل جائے گی\n\nWhat specific information do you need? / آپ کون سی خاص معلومات چاہیں گے؟",
        needsClarification: true,
        clarificationQuestion: "Please select what you'd like to know / براہ کرم انتخاب کریں:",
        clarificationOptions: ["Documents required / مطلوبہ دستاویزات", "Registration centers near me / قریبی رجسٹریشن سینٹر", "Form-21 details / فارم 21 کی تفصیلات", "Age requirement / عمر کی شرط", "Registration fee / رجسٹریشن فیس"]
    },

    // ========== CNIC INFORMATION (English + Urdu) ==========
    {
        name: "cnic_info",
        keywords: ["cnic", "شناختی کارڈ", "national id", "identity card", "id card", "shenakhti card", "شناسی کارڈ", "شناختی نمبر"],
        response: "🪪 CNIC (Computerized National Identity Card) is mandatory for voting.\n\nووٹ ڈالنے کے لیے شناختی کارڈ لازمی ہے۔\n\nKey points / اہم نکات:\n• Must be valid (not expired) / درست ہونا چاہیے (ایکسپائرڈ نہ ہو)\n• Original CNIC required at polling station / پولنگ اسٹیشن پر اصلی کارڈ چاہیے\n• No photocopies accepted / فوٹو کاپی قبول نہیں\n\nWhat would you like to know about CNIC? / شناختی کارڈ کے بارے میں کیا جاننا چاہیں گے؟",
        needsClarification: true,
        clarificationQuestion: "Which CNIC-related topic interests you? / شناختی کارڈ سے متعلق کون سا موضوع چاہیے؟",
        clarificationOptions: ["Lost CNIC process / گم شدہ شناختی کارڈ", "Expired CNIC renewal / ایکسپائرڈ کارڈ کی تجدید", "CNIC for overseas / بیرون ملک کے لیے CNIC", "CNIC correction / شناختی کارڈ میں تصحیح", "CNIC barcode / شناختی کارڈ بارکوڈ"]
    },
    {
        name: "lost_cnic",
        keywords: ["lost cnic", "cnic kho gaya", "cnic gum", "missing cnic", "cnic report", "cnic chori", "شناختی کارڈ گم", "کارڈ چوری", "cnic کھو گیا"],
        response: "🔴 If you lost your CNIC / اگر آپ کا شناختی کارڈ گم ہو گیا ہے:\n\n1️⃣ File FIR at nearest police station\n   قریبی پولیس اسٹیشن میں ایف آئی آر درج کروائیں\n2️⃣ Visit NADRA office with FIR copy\n   ایف آئی آر کی کاپی لے کر نادرا آفس جائیں\n3️⃣ Pay duplicate fee (~Rs. 500-1000)\n   ڈپلیکیٹ فیس ادا کریں (500-1000 روپے)\n4️⃣ Get new CNIC in 7-14 days\n   7-14 دنوں میں نیا شناختی کارڈ لے لیں\n5️⃣ Update voter record at ECP office\n   ECP آفس میں ووٹر ریکارڈ اپڈیٹ کروائیں\n\n⚠️ Without valid CNIC, you cannot vote! / بغیر شناختی کارڈ کے ووٹ نہیں ڈال سکتے!",
        needsClarification: false
    },
    {
        name: "expired_cnic",
        keywords: ["expired cnic", "cnic expire", "cnic renewal", "cnic renew", "purana cnic", "ایکسپائرڈ کارڈ", "شناختی کارڈ ایکسپائر", "کارڈ ری نیو"],
        response: "🔄 Expired CNIC renewal / ایکسپائرڈ شناختی کارڈ کی تجدید:\n\n• Visit nearest NADRA office / قریبی نادرا آفس جائیں\n• Bring old expired CNIC / پرانا ایکسپائرڈ کارڈ لے جائیں\n• Pay renewal fee (~Rs. 400-800) / تجدید فیس ادا کریں (400-800 روپے)\n• Get renewed CNIC (valid for 10 years) / نیا کارڈ لیں (10 سال کے لیے درست)\n• Processing time: 7-10 working days / 7-10 کام کے دن لگتے ہیں\n\n⚠️ You CANNOT vote with expired CNIC! / ایکسپائرڈ شناختی کارڈ سے ووٹ نہیں ڈال سکتے!",
        needsClarification: false
    },

    // ========== POLLING STATION (English + Urdu) ==========
    {
        name: "polling_station",
        keywords: ["where to vote", "polling station", "vote location", "voting center", "mera polling station", "vote kahan dalna", "check vote location", "polling booth", "پولنگ اسٹیشن", "ووٹ کہاں ڈالنا ہے", "ووٹ لوکیشن", "میرا پولنگ اسٹیشن"],
        response: "📍 To find your polling station / اپنا پولنگ اسٹیشن معلوم کرنے کے لیے:\n\n📱 SMS your CNIC number (without dashes) to 8300\n   اپنا شناختی کارڈ نمبر (بغیر ڈیش کے) 8300 پر SMS کریں\n   Example / مثال: 1234567890123\n\n📄 Check your voter slip / اپنی ووٹر سلپ چیک کریں\n\n💻 Visit ECP Pakistan website: ecp.gov.pk\n   ECP پاکستان ویب سائٹ دیکھیں\n\nDo you need help with? / کیا آپ کو مدد چاہیے؟",
        needsClarification: true,
        clarificationQuestion: "Do you need help with / کس چیز میں مدد چاہیے:",
        clarificationOptions: ["SMS service 8300 / SMS سروس 8300", "Changing polling station / پولنگ اسٹیشن تبدیل کرنا", "Understanding voter slip / ووٹر سلپ سمجھنا", "Polling timings / پولنگ کا وقت"]
    },
    {
        name: "sms_8300",
        keywords: ["8300", "sms service", "8300 sms", "cnic sms", "8300 number", "message 8300", "8300 سروس", "ایس ایم ایس 8300"],
        response: "📱 8300 SMS Service - Check your voter info:\n\nStep-by-step / مرحلہ وار:\n1️⃣ Open your phone's messaging app\n   اپنا میسجنگ ایپ کھولیں\n2️⃣ Type your CNIC number WITHOUT dashes\n   اپنا شناختی کارڈ نمبر بغیر ڈیش کے لکھیں\n   Example: 1234567890123\n3️⃣ Send to 8300\n   8300 پر بھیجیں\n4️⃣ You'll receive / آپ کو ملے گا:\n   • Polling station address / پولنگ اسٹیشن کا پتہ\n   • Vote status (Active/Inactive) / ووٹ سٹیٹس\n   • Constituency/halqa number / حلقہ نمبر\n   • Serial number in voter list / ووٹر لسٹ میں نمبر\n\n⚠️ Standard SMS charges apply (Rs. 2-5) / معمولی چارجز لگ سکتے ہیں",
        needsClarification: false
    },

    // ========== VOTE TRANSFER (English + Urdu) ==========
    {
        name: "vote_transfer",
        keywords: ["vote transfer", "transfer vote", "vote shift", "vote منتقل", "constituency change", "vote transfer kaise", "address change vote", "ووٹ منتقلی", "ووٹ شفٹ", "ووٹ ٹرانسفر", "پتہ تبدیل"],
        response: "🔄 To transfer your vote to a new constituency / ووٹ نئی حلقے میں منتقل کرنے کے لیے:\n\n1️⃣ Visit Election Commission office in NEW area\n   نئی علاقے کے الیکشن کمیشن آفس جائیں\n2️⃣ Fill Form-21 (vote transfer form)\n   فارم 21 پُر کریں\n3️⃣ Submit proof of new address (utility bill, rent agreement)\n   نئے پتے کا ثبوت دیں (بجلی بل، کرایہ نامہ)\n4️⃣ Provide valid CNIC / اصلی شناختی کارڈ دیں\n5️⃣ Takes 30-45 days for approval / 30-45 دن لگتے ہیں\n\nWhat would you like to know? / آپ کیا جاننا چاہیں گے؟",
        needsClarification: true,
        clarificationQuestion: "Select specific information / مخصوص معلومات منتخب کریں:",
        clarificationOptions: ["Required documents / مطلوبہ دستاویزات", "Processing time / پروسیسنگ کا وقت", "Fees involved / فیس", "Transfer deadline / آخری تاریخ"]
    },

    // ========== FAMILY INFO (English + Urdu) ==========
    {
        name: "family_info",
        keywords: ["family", "family head", "family id", "family report", "family system", "ghar", "family data", "family members", "khadan", "خاندان", "گھر", "فیملی", "فیملی ہیڈ", "گھر کے افراد"],
        response: "🏠 Family system in voter registration / ووٹر رجسٹریشن میں فیملی سسٹم:\n\n• Each family has a unique Family ID / ہر فیملی کی منفرد فیملی ID ہوتی ہے\n• Family Head manages all member records / فیملی ہیڈ تمام ریکارڈ منظم کرتا ہے\n• You can view complete family details on dashboard / آپ ڈیش بورڈ پر پوری فیملی دیکھ سکتے ہیں\n• Print family report using 'Print Family' button / 'پرنٹ فیملی' بٹن سے رپورٹ پرنٹ کریں\n\nWhat family-related help do you need? / فیملی سے متعلق کیا مدد چاہیے؟",
        needsClarification: true,
        clarificationQuestion: "What family-related help do you need? / فیملی سے متعلق کیا مدد چاہیے؟",
        clarificationOptions: ["How to view family members / فیملی ممبرز دیکھنا", "Family head responsibilities / فیملی ہیڈ کے فرائض", "Print family report / فیملی رپورٹ پرنٹ کرنا", "Add/update family member / فیملی ممبر شامل کرنا"]
    },

    // ========== VOTE STATUS (English + Urdu) ==========
    {
        name: "vote_status",
        keywords: ["vote status", "active status", "check vote", "mera vote active", "status check", "vote eligibility", "vote active hai", "ووٹ سٹیٹس", "ووٹ ایکٹو ہے", "ووٹ چیک کریں", "میرا ووٹ"],
        response: "✅ To check your voter status / اپنا ووٹر سٹیٹس چیک کرنے کے لیے:\n\n📱 SMS your CNIC to 8300\n   اپنا شناختی کارڈ نمبر 8300 پر SMS کریں\n   Example: 1234567890123\n\nYou'll receive reply showing / آپ کو جواب ملے گا:\n• Active/Inactive status / ایکٹو یا ان ایکٹو\n• Polling station details / پولنگ اسٹیشن کی تفصیلات\n• Constituency information / حلقہ معلومات\n\nActive = You can vote / ایکٹو = آپ ووٹ ڈال سکتے ہیں\nInactive = Visit ECP office immediately / ان ایکٹو = فوراً ECP آفس جائیں",
        needsClarification: false
    },

    // ========== ELECTION INFO (English + Urdu) ==========
    {
        name: "election_info",
        keywords: ["election date", "election kab hai", "next election", "election schedule", "general election", "election commission", "ecp", "الیکشن", "الیکشن کب ہے", "الیکشن شیڈول", "الیکشن کمیشن"],
        response: "🗳️ Election dates are officially announced by Election Commission of Pakistan (ECP).\n\nالیکشن کی تاریخوں کا اعلان الیکشن کمیشن پاکستان کرتا ہے۔\n\nFor latest updates / تازہ معلومات کے لیے:\n• Check ECP website: www.ecp.gov.pk\n• Watch national news channels / نیوز چینل دیکھیں\n• Follow ECP social media / ECP کے سوشل میڈیا فالو کریں\n\nWhat election information are you looking for? / الیکشن کے بارے میں کیا جاننا چاہیں گے؟",
        needsClarification: true,
        clarificationQuestion: "What election information are you looking for? / الیکشن کے بارے میں کیا جاننا چاہیں گے؟",
        clarificationOptions: ["Past election results / پچھلے الیکشن کے نتائج", "Candidate information / امیدواروں کی معلومات", "ECP contact number / ECP رابطہ نمبر", "Election commission role / الیکشن کمیشن کا کردار"]
    },

    // ========== WOMEN VOTING (English + Urdu) ==========
    {
        name: "women_voting",
        keywords: ["women vote", "khawateen vote", "female voter", "women registration", "ladies polling", "aurat vote", "khatoon", "خواتین ووٹ", "عورتوں کا ووٹ", "خواتین رجسٹریشن", "لیڈیز پولنگ"],
        response: "👩 Women voter information / خواتین ووٹرز کی معلومات:\n\n✓ Dedicated female registration counters at NADRA/ECP\n   نادرا اور ECP میں خواتین کے لیے علیحدہ کاؤنٹر\n✓ Separate polling booths for women / خواتین کے لیے علیحدہ پولنگ بوتھ\n✓ Female staff available for assistance / خواتین سٹاف موجود\n✓ Same registration process as men / مردوں جیسا ہی رجسٹریشن عمل\n✓ Special assistance for elderly women / بڑی عمر کی خواتین کے لیے خصوصی مدد\n\nDo you have specific questions? / کوئی خاص سوال؟",
        needsClarification: true,
        clarificationQuestion: "What would you like to know about women voters? / خواتین ووٹرز کے بارے میں کیا جاننا چاہیں گے؟",
        clarificationOptions: ["Registration process for women / خواتین کے لیے رجسٹریشن", "Women-only polling stations / صرف خواتین کے پولنگ اسٹیشن", "Women voter rights / خواتین کے ووٹر حقوق", "Female candidates / خواتین امیدوار"]
    },

    // ========== OVERSEAS VOTING (English + Urdu) ==========
    {
        name: "overseas_voting",
        keywords: ["overseas", "abroad vote", "overseas pakistani", "i voting", "foreign vote", "bahar vote", "videsh vote", "overseas voter", "بیرون ملک", "اوورسیز", "باہر ووٹ", "غیر ملکی پاکستانی"],
        response: "🌍 Overseas Pakistanis voting / بیرون ملک پاکستانیوں کے لیے ووٹنگ:\n\n✓ i-Voting facility available / آئی ووٹنگ سہولت موجود\n✓ Register through NADRA/ECP website / نادرا اور ECP ویب سائٹ پر رجسٹر کریں\n✓ Must have valid CNIC/NICOP / درست CNIC یا NICOP ہونا چاہیے\n✓ Biometric verification required / بائیو میٹرک تصدیق ضروری\n✓ Special overseas polling stations in some countries / کچھ ممالک میں خصوصی پولنگ اسٹیشن\n\nWhat overseas voting help do you need? / بیرون ملک ووٹنگ میں کیا مدد چاہیے؟",
        needsClarification: true,
        clarificationQuestion: "What overseas voting help do you need? / بیرون ملک ووٹنگ میں کیا مدد چاہیے؟",
        clarificationOptions: ["i-Voting registration steps / آئی ووٹنگ رجسٹریشن", "NICOP requirements / NICOP کی شرائط", "Overseas polling stations / بیرون ملک پولنگ اسٹیشن", "Registration deadline / رجسٹریشن کی آخری تاریخ"]
    },

    // ========== AGE REQUIREMENT (English + Urdu) ==========
    {
        name: "age_requirement",
        keywords: ["minimum age", "age for vote", "18 years", "voting age", "kitni umar", "age limit", "umn", "umer", "ووٹ کی عمر", "کم از کم عمر", "18 سال", "عمر کی شرط"],
        response: "📅 Voting age requirement / ووٹنگ کے لیے عمر کی شرط:\n\n✓ Minimum age: 18 years / کم از کم عمر: 18 سال\n✓ Age calculated on election day / الیکشن والے دن عمر کا حساب ہوگا\n✓ Must have valid CNIC at 18 / 18 سال کی عمر میں درست شناختی کارڈ ہونا چاہیے\n✓ Can register as soon as you turn 18 / 18 سال کے ہوتے ہی رجسٹر کروا سکتے ہیں\n\nIf you're 18+, you can register to vote immediately!\nاگر آپ 18+ ہیں تو فوراً ووٹ رجسٹر کروا سکتے ہیں!",
        needsClarification: false
    },

    // ========== DOCUMENTS REQUIRED (English + Urdu) ==========
    {
        name: "documents_required",
        keywords: ["documents", "required documents", "paper required", "kya chahiye", "documents for vote", "kagazat", "documents needed", "دستاویزات", "کاغذات", "کیا چاہیے", "ووٹ کے لیے دستاویزات"],
        response: "📋 Documents required / مطلوبہ دستاویزات:\n\nFor VOTING (on election day) / ووٹ ڈالنے کے لیے:\n• ORIGINAL valid CNIC / اصلی درست شناختی کارڈ\n• Voter slip (recommended) / ووٹر سلپ (تجویز کردہ)\n\nFor REGISTRATION / رجسٹریشن کے لیے:\n• CNIC + Proof of residence (utility bill) / شناختی کارڈ + پتے کا ثبوت\n\nFor VOTE TRANSFER / ووٹ منتقلی کے لیے:\n• CNIC + New address proof + Form-21 / شناختی کارڈ + نیا پتہ + فارم 21\n\nWhich process's documents do you need? / کس عمل کی دستاویزات چاہیے؟",
        needsClarification: true,
        clarificationQuestion: "Select the process / عمل منتخب کریں:",
        clarificationOptions: ["Voter registration / ووٹ رجسٹریشن", "Vote transfer / ووٹ منتقلی", "CNIC renewal / شناختی کارڈ تجدید", "Overseas voting / بیرون ملک ووٹنگ"]
    },

    // ========== HALQA INFO (English + Urdu) ==========
    {
        name: "halqa_info",
        keywords: ["halqa", "حلقہ", "ward", "constituency", "area", "halqa number", "electoral area", "حلقہ نمبر", "وارڈ", "الیکٹورل ایریا"],
        response: "📍 Halqa (حلقہ) is your electoral ward/unit:\n\nحلقہ آپ کا الیکٹورل وارڈ/یونٹ ہے:\n\n✓ Each halqa has a political representative / ہر حلقے کا ایک سیاسی نمائندہ ہوتا ہے\n✓ Your polling station is located in your halqa / آپ کا پولنگ اسٹیشن آپ کے حلقے میں ہوتا ہے\n✓ Halqa determines which candidates you can vote for / حلقہ طے کرتا ہے کہ آپ کن امیدواروں کو ووٹ دے سکتے ہیں\n✓ Find your halqa number on voter slip or via 8300 SMS / ووٹر سلپ یا 8300 SMS پر حلقہ نمبر دیکھیں",
        needsClarification: false
    },

    // ========== TANZEEM INFO (English + Urdu) ==========
    {
        name: "tanzeem_info",
        keywords: ["tanzeem", "تنظیم", "organization", "group", "tanzeem kya hai", "تنظیم کیا ہے"],
        response: "🏛️ Tanzeem (تنظیم) refers to organizational grouping:\n\nتنظیم سے مراد منظم گروپنگ ہے:\n\n✓ Used for community coordination / کمیونٹی کوآرڈینیشن کے لیے\n✓ Helps with voter mobilization and awareness / ووٹرز کو آگاہی اور متحرک کرنے کے لیے\n✓ Different tanzeems for different areas / مختلف علاقوں کے لیے مختلف تنظیمیں\n\nFor specific tanzeem information, please contact your local office.\nمخصوص تنظیم کی معلومات کے لیے اپنے مقامی دفتر سے رابطہ کریں۔",
        needsClarification: false
    },

    // ========== VOTE COUNT (English + Urdu) ==========
    {
        name: "vote_count",
        keywords: ["how many vote", "kitne vote", "multiple votes", "one vote", "ek vote", "kitni vote", "votes per person", "کس نے کتنے ووٹ", "ایک ووٹ", "کتنے ووٹ ڈال سکتے ہیں"],
        response: "✅ Each citizen can cast only ONE vote in an election.\n\nہر شہری صرف ایک ووٹ ڈال سکتا ہے۔\n\n⚠️ Multiple voting is ILLEGAL and punishable by law:\nایک سے زیادہ ووٹ ڈالنا غیر قانونی ہے:\n• Fine up to Rs. 10,000 / 10,000 روپے تک جرمانہ\n• Possible imprisonment / ممکنہ قید\n• Your CNIC is linked to a single vote record / آپ کا CNIC صرف ایک ووٹ ریکارڈ سے منسلک ہے\n\nAlways vote only once! / ہمیشہ صرف ایک بار ووٹ دیں!",
        needsClarification: false
    },

    // ========== VOTE WITHOUT CNIC (English + Urdu) ==========
    {
        name: "vote_without_cnic",
        keywords: ["without cnic", "bina cnic", "no cnic vote", "cnic nahi", "cnic baghair", "cnic ki zaroorat", "بغیر شناختی کارڈ", "شناختی کارڈ کے بغیر"],
        response: "❌ NO, you CANNOT vote without original valid CNIC!\n\nنہیں، آپ بغیر اصلی شناختی کارڈ کے ووٹ نہیں ڈال سکتے!\n\nWhy? / کیوں؟\n• CNIC is the only government-approved voter ID\n  شناختی کارڈ واحد سرکاری ووٹر ID ہے\n• Copies, expired CNICs not accepted / کاپی یا ایکسپائرڈ کارڈ قبول نہیں\n• Each vote is linked to unique CNIC number / ہر ووٹ منفرد CNIC سے منسلک ہے\n\n✅ Always bring your ORIGINAL CNIC to the polling station!\n   ہمیشہ اپنا اصلی شناختی کارڈ پولنگ اسٹیشن پر لے جائیں!",
        needsClarification: false
    },

    // ========== NAME MISSING (English + Urdu) ==========
    {
        name: "name_missing",
        keywords: ["name missing", "list me nahi", "not in list", "can't find name", "mera naam nahi", "voter list missing", "نام غائب", "لسٹ میں نہیں", "میرا نام نہیں", "ووٹر لسٹ میں نام نہیں"],
        response: "🔍 If your name is missing from voter list / اگر آپ کا نام ووٹر لسٹ میں نہیں ہے:\n\n1️⃣ Visit nearest ECP office IMMEDIATELY / فوراً قریبی ECP آفس جائیں\n2️⃣ Bring your original CNIC / اپنا اصلی شناختی کارڈ لے جائیں\n3️⃣ Fill correction/registration form / تصحیح/رجسٹریشن فارم پُر کریں\n4️⃣ Request a new voter slip / نئی ووٹر سلپ کی درخواست کریں\n\n⚠️ DON'T wait until election day! / الیکشن والے دن تک مت انتظار کریں!\nProcess takes 15-30 days. / عمل میں 15-30 دن لگتے ہیں۔\n\n📞 ECP Helpline: 051-9204416",
        needsClarification: false
    },

    // ========== VOTE TIMING (English + Urdu) ==========
    {
        name: "vote_timing",
        keywords: ["vote timing", "polling time", "polls open", "kab vote", "timing", "schedule", "vote kab hota hai", "election timing", "ووٹ کا وقت", "پولنگ ٹائمنگ", "ووٹ کب ہوتا ہے"],
        response: "⏰ Standard polling timings / پولنگ کا معمول کا وقت:\n\n🕗 8:00 AM to 5:00 PM / صبح 8 سے شام 5 بجے\n• No break (continuous voting) / کوئی وقفہ نہیں\n• Arrive early to avoid long queues / لمبی قطاروں سے بچنے کے لیے جلدی آئیں\n• Check your voter slip for exact timings / اپنی ووٹر سلپ پر صحیح وقت دیکھیں\n\nBest time to vote: Morning 8-11 AM (less crowded)\nووٹ ڈالنے کا بہترین وقت: صبح 8-11 بجے (کم ہجوم)",
        needsClarification: false
    },

    // ========== FAMILY HEAD ROLE (English + Urdu) ==========
    {
        name: "family_head_role",
        keywords: ["family head", "head of family", "family role", "sardar", "ghar ka mukhiya", "family head responsibilities", "فیملی ہیڈ", "گھر کا مکھیا", "سربراہ خاندان"],
        response: "👑 Family Head responsibilities / فیملی ہیڈ کے فرائض:\n\n✓ Manage all family member voter records / تمام خاندان کے ووٹر ریکارڈ منظم کرنا\n✓ Authorize family data updates / خاندانی ڈیٹا اپڈیٹ کی اجازت دینا\n✓ Receive family voter notifications from ECP / ECP سے خاندانی ووٹر اطلاعات وصول کرنا\n✓ Help family members with registration / خاندان کے افراد کو رجسٹریشن میں مدد دینا\n✓ Update family address changes / خاندانی پتے کی تبدیلی اپڈیٹ کرنا\n\nTo change family head, visit ECP office with all adult family members.\nفیملی ہیڈ تبدیل کرنے کے لیے تمام بالغ افراد کے ساتھ ECP آفس جائیں۔",
        needsClarification: false
    },

    // ========== PROXY VOTING (English + Urdu) ==========
    {
        name: "proxy_voting",
        keywords: ["proxy voting", "proxy vote", "someone else vote", "agent vote", "doosra vote", "پراکسی ووٹ", "دوسرے سے ووٹ ڈلوانا", "ایجنٹ ووٹ"],
        response: "❌ Proxy voting is NOT allowed in Pakistan!\n\nپاکستان میں پراکسی ووٹنگ کی اجازت نہیں ہے!\n\nRules / اصول:\n• Only the registered voter can cast their vote / صرف رجسٹرڈ ووٹر خود ووٹ ڈال سکتا ہے\n• No one can vote on behalf of another person / کوئی دوسرے کی طرف سے ووٹ نہیں ڈال سکتا\n• Each voter must personally visit the polling station / ہر ووٹر کو خود پولنگ اسٹیشن جانا ہوگا\n• Biometric verification prevents proxy voting / بائیو میٹرک تصدیق پراکسی ووٹنگ روکتی ہے\n\nIf you cannot vote due to illness/disability, contact ECP.\nاگر آپ بیماری/معذوری کی وجہ سے ووٹ نہیں ڈال سکتے تو ECP سے رابطہ کریں۔",
        needsClarification: false
    },

    // ========== CORRUPTION / COMPLAINT (English + Urdu) ==========
    {
        name: "complaint",
        keywords: ["complaint", "shikayat", "شکایت", "corruption", "بدعنوانی", "rigging", "دھاندلی", "report complaint", "شکایت کریں"],
        response: "📞 To report a complaint / شکایت رپورٹ کرنے کے لیے:\n\n• ECP Helpline / ECP ہیلپ لائن: 051-9204416\n• SMS to 8300 / 8300 پر SMS کریں\n• Visit nearest ECP office / قریبی ECP آفس جائیں\n• Email: complaints@ecp.gov.pk\n\nYour complaint is important! / آپ کی شکایت اہم ہے!\nECP takes all complaints seriously. / ECP تمام شکایات کو سنجیدگی سے لیتا ہے۔",
        needsClarification: false
    }
];
    
    // Detailed answers for clarification options
    const detailedAnswers = {
        "vote_registration": {
            "Documents required": "📄 Documents needed for voter registration:\n• Original valid CNIC\n• Proof of residence (utility bill, rent agreement, property document)\n• Recent passport-size photographs (2 copies)\n• Form-21 (available free at ECP office)\n\nAll documents must be original, no photocopies!",
            "Registration centers near me": "📍 To find nearest registration center:\n• Visit ECP website: ecp.gov.pk\n• Call NADRA helpline: 1777\n• Use 8300 SMS service\n• Google Maps: 'Election Commission office near me'\n• Ask at your local Union Council office",
            "Form-21 details": "📋 Form-21 is the voter registration form.\n\nIt requires:\n• Personal information (name, CNIC, DOB, father/husband name)\n• Complete address details\n• Family information\n• Signature or thumbprint\n\nAvailable FREE at all ECP and NADRA offices. Female staff available at all centers.",
            "Age requirement": "📅 You must be 18 years or older on election day.\n\nIf you turn 18:\n• Before elections → You can register immediately!\n• On or after election day → Register for next elections\n• CNIC must be issued at age 18\n\nBring your CNIC to register as soon as you turn 18!",
            "Registration fee": "💰 Voter registration is COMPLETELY FREE!\n\nNo fee for:\n• Form-21\n• Registration process\n• Biometric verification\n• Voter slip\n\n⚠️ Beware of fraudsters asking for money! Report to ECP helpline: 051-9204416"
        },
        "cnic_info": {
            "Lost CNIC process": "🔴 Lost CNIC process:\n\n1️⃣ File FIR at nearest police station\n2️⃣ Get duplicate CNIC application from NADRA\n3️⃣ Visit NADRA with FIR copy\n4️⃣ Pay duplicate fee (~Rs. 500-1000)\n5️⃣ Get new CNIC in 7-14 days\n6️⃣ Update voter record at ECP office\n\n⚠️ Without valid CNIC = Cannot vote!",
            "Expired CNIC renewal": "🔄 Expired CNIC renewal:\n\n• Visit nearest NADRA office\n• Bring old expired CNIC\n• Pay renewal fee: Rs. 400-800\n• Get renewed CNIC (valid for 10 years)\n• Processing: 7-10 working days\n\n⚠️ You CANNOT vote with expired CNIC!",
            "CNIC for overseas": "🌍 Overseas Pakistanis:\n\nGet NICOP (National Identity Card for Overseas Pakistanis)\n• Apply online through NADRA\n• Delivery worldwide\n• Allows voting rights\n• Dual nationality benefits\n\nWebsite: id.nadra.gov.pk",
            "CNIC correction": "✏️ CNIC correction process:\n\n1️⃣ Visit NADRA office with supporting documents\n2️⃣ Fill correction form\n3️⃣ Pay fee (if applicable) ~Rs. 200-400\n4️⃣ Receive corrected CNIC in 7-10 days\n5️⃣ Update ECP records with corrected CNIC\n\nCommon corrections: Name spelling, date of birth, address",
            "CNIC barcode": "📱 CNIC barcode information:\n\n• Each CNIC has a unique barcode\n• Scanned at polling stations for verification\n• Contains encrypted voter data\n• Prevents fake votes\n• Always keep CNIC barcode visible and undamaged!"
        },
        "polling_station": {
            "SMS service 8300": "📱 8300 SMS Service - Complete guide:\n\n1️⃣ Open messaging app\n2️⃣ Type CNIC without dashes (13 digits)\n3️⃣ Send to 8300\n4️⃣ Receive reply with:\n   • Polling station name & address\n   • Vote status (Active/Inactive)\n   • Constituency/halqa number\n   • Serial number in voter list\n\nCost: Standard SMS rates apply (Rs. 2-5)",
            "Changing polling station": "🔄 To change polling station:\n\n• Complete vote transfer process first\n• Fill Form-21 at new area's ECP office\n• Provide new address proof\n• Takes 30-45 days for approval\n\n⚠️ Apply at least 60 days before elections!",
            "Understanding voter slip": "📄 Voter slip contains:\n\n✓ Your name and CNIC number\n✓ Polling station: Full name and complete address\n✓ Serial number in voter list\n✓ Halqa/constituency number\n✓ Election details and date\n✓ Space for thumbprint\n\nKeep this slip safe and bring it with CNIC on election day!",
            "Polling timings": "⏰ Polling timings details:\n\nStandard: 8:00 AM to 5:00 PM\n• No lunch break\n• Continuous voting\n\nBest times to vote:\n• Morning: 8-11 AM (less crowded)\n• Afternoon: 2-4 PM\n\nAvoid: 11 AM - 1 PM (peak hours)\n\nArrive at least 1 hour before closing if voting late!"
        },
        "vote_transfer": {
            "Required documents": "📋 Vote transfer documents:\n\n✓ Original valid CNIC\n✓ New address proof (any ONE):\n   • Utility bill (electricity, gas, water)\n   • Rent agreement\n   • Property ownership document\n   • Bank statement with new address\n✓ Form-21 (available at ECP office)\n✓ Previous voter slip (if available)\n\nAll documents must be original!",
            "Processing time": "⏱️ Vote transfer processing:\n\n• Standard: 30-45 days for approval\n• Express: 15-20 days (additional fee may apply)\n• Apply well before elections (at least 60 days)\n• Receive confirmation via SMS or letter\n\n⚠️ Don't wait until last minute!",
            "Fees involved": "💰 Vote transfer fees:\n\n• Standard processing: FREE at ECP offices!\n• Express processing: May have nominal fee\n• Duplicate voter slip: Rs. 50-100\n\n⚠️ Be aware of fraudsters asking for large fees! ECP services are mostly free.",
            "Transfer deadline": "📅 Vote transfer deadline:\n\n⚠️ Usually 60-90 days before election day!\n\nExample:\nIf election is on Dec 31st, deadline is Oct 31st\n\nCheck ECP announcements for exact deadlines each election.\nApply as early as possible!"
        },
        "family_info": {
            "How to view family members": "👨‍👩‍👧‍👦 To view family members:\n\n1️⃣ Search for any family member using search box\n2️⃣ Click 'View Family' button on their result card\n3️⃣ Complete family list will appear in table format\n4️⃣ Shows all members with CNIC, roles, vote locations\n\nYou can also print the family report using 'Print Family' button!",
            "Family head responsibilities": "👑 Family Head responsibilities:\n\n✓ Manage all family member voter records\n✓ Authorize family data updates at ECP\n✓ Receive family voter notifications\n✓ Help family members with registration\n✓ Update family address changes\n✓ Coordinate family voting on election day\n\nTo change family head, all adult members must visit ECP office together.",
            "Print family report": "🖨️ To print family report:\n\n1️⃣ Search and view a family member\n2️⃣ Click 'View Family' to see complete family\n3️⃣ Click 'Print Family Report' button (green)\n4️⃣ Report opens in new tab\n5️⃣ Use browser print (Ctrl+P) or download as PDF\n\nReport includes all family members with complete details!",
            "Add/update family member": "✏️ To add or update family members:\n\nFor regular users (read-only):\n• You can only VIEW family data\n• Cannot add, edit, or delete members\n\nFor updates, contact:\n• Your local ECP office\n• Family head (if applicable)\n• System administrator\n\nAll changes require official verification with CNIC!"
        },
        "election_info": {
            "Past election results": "📊 Past election results:\n\nVisit ECP website: ecp.gov.pk\n• Complete results database\n• Constituency-wise winners\n• Party positions\n• Voter turnout statistics\n\nResults available from 1970 to present!",
            "Candidate information": "👤 Candidate information:\n\nTo find candidates in your constituency:\n1️⃣ Check your halqa number from voter slip\n2️⃣ Visit ecp.gov.pk\n3️⃣ Search by constituency/halqa\n4️⃣ View:\n   • Candidate names\n   • Party affiliations\n   • Symbols\n   • Contact information\n\nInformation updated before each election.",
            "ECP contact number": "📞 Election Commission of Pakistan (ECP):\n\nHeadquarters Islamabad:\n• Phone: 051-9204416\n• Fax: 051-9204470\n• Email: info@ecp.gov.pk\n\nProvincial offices in:\n• Lahore, Karachi, Peshawar, Quetta\n\nHelpline: 8300 (SMS service)\nWebsite: www.ecp.gov.pk",
            "Election commission role": "🏛️ Election Commission of Pakistan (ECP) responsibilities:\n\n✓ Conducting free and fair elections\n✓ Preparing and updating voter lists\n✓ Managing polling stations\n✓ Counting and announcing results\n✓ Taking action against electoral violations\n✓ Educating voters about their rights\n\nECP is constitutionally independent!"
        },
        "women_voting": {
            "Registration process for women": "👩 Women voter registration:\n\nSame process as men:\n1️⃣ Visit NADRA or ECP office\n2️⃣ Bring original CNIC\n3️⃣ Fill Form-21\n4️⃣ Complete biometric verification\n\nSpecial facilities:\n• Female staff at registration counters\n• Private registration areas\n• Assistance for elderly women\n\nWomen's votes are powerful - register today!",
            "Women-only polling stations": "👩 Women-only polling stations:\n\n• Available in major cities\n• All-female staff (polling officers, security)\n• Private voting booths\n• Comfortable environment for women\n\nTo find nearest women-only station:\n• Check voter slip\n• SMS CNIC to 8300\n• Ask at local ECP office",
            "Women voter rights": "⚖️ Women voter rights:\n\n✓ Equal voting rights as men\n✓ Right to register independently\n✓ Right to vote secretly\n✓ Right to choose any candidate\n✓ Right to report harassment\n\nHarassment at polling stations? Report immediately to:\n• Female polling staff\n• ECP helpline: 8300\n• Police at polling station\n\nYour vote, your right!",
            "Female candidates": "👩‍💼 Female candidates:\n\nPakistan reserves seats for women:\n• National Assembly: 60 reserved seats\n• Provincial Assemblies: 132 reserved seats\n• General seats: Women can also contest\n\nTo find female candidates in your area:\n• Check ECP website\n• Look for party symbols\n• Review candidate lists at polling stations"
        },
        "overseas_voting": {
            "i-Voting registration steps": "🌍 i-Voting registration steps:\n\n1️⃣ Visit ECP overseas voting portal\n2️⃣ Create account with NICOP/CNIC\n3️⃣ Verify identity through NADRA\n4️⃣ Complete biometric verification (fingerprints)\n5️⃣ Receive voter ID via email\n6️⃣ Cast vote online during election period\n\nPortal: overseas.ecp.gov.pk",
            "NICOP requirements": "🪪 NICOP requirements:\n\n• Pakistani citizenship proof\n• Valid passport\n• Overseas address proof\n• Recent photographs\n• Application fee (~USD 30-50)\n\nApply online: id.nadra.gov.pk\nDelivery: 15-30 days worldwide\n\nNICOP = Voting rights + dual nationality benefits!",
            "Overseas polling stations": "🌍 Overseas polling stations:\n\nCountries with polling stations:\n• UAE (Abu Dhabi, Dubai)\n• Saudi Arabia (Jeddah, Riyadh)\n• UK (London, Manchester, Birmingham)\n• USA (Washington DC, New York)\n• Canada (Toronto)\n\nCheck ECP website for complete list and addresses!",
            "Registration deadline": "📅 Overseas voting deadlines:\n\n• Registration closes 45 days before election\n• Apply AT LEAST 60 days in advance\n• NICOP processing: 15-30 days\n• i-Voting registration: 7-14 days\n\n⚠️ Don't wait - register early to ensure you can vote!"
        },
        "documents_required": {
            "Voter registration": "📋 Voter registration documents:\n\n✓ Original valid CNIC\n✓ Proof of residence (ONE of):\n   • Utility bill (electricity, gas, water)\n   • Rent agreement\n   • Property document\n   • Bank statement\n✓ Recent passport-size photos (2 copies)\n\nAll documents must be original!",
            "Vote transfer": "📋 Vote transfer documents:\n\n✓ Original CNIC\n✓ New address proof:\n   • Utility bill (last 3 months)\n   • Rent/lease agreement\n   • Property document\n✓ Form-21 (at ECP office)\n✓ Old voter slip (if available)\n\nBoth old and new address proofs may be required.",
            "CNIC renewal": "📋 CNIC renewal documents:\n\n✓ Expired CNIC (original)\n✓ Fresh photographs\n✓ Proof of current address\n✓ Fee payment receipt\n\nIf address changed, also bring:\n• New address proof\n• Updated family registration certificate\n\nProcessing: 7-10 working days",
            "Overseas voting": "📋 Overseas voting documents:\n\n✓ Valid NICOP (not CNIC)\n✓ Valid passport\n✓ Overseas address proof\n✓ Email address\n✓ Pakistani mobile number (for verification)\n\nApply at: overseas.ecp.gov.pk\nAll documents must be clear scans!"
        }
    };
    
    // Store conversation context
    let lastIntent = null;
    let waitingForClarification = false;
    let lastClarificationIntent = null;
    
    // Helper: Find best matching intent
    function findIntent(userMessage) {
        let msg = userMessage.toLowerCase().trim();
        msg = msg.replace(/[؟؟!@#$%^&*()]/g, '');
        
        let bestMatch = null;
        let bestScore = 0;
        
        for (let intent of intentDatabase) {
            let maxKeywordScore = 0;
            for (let keyword of intent.keywords) {
                let keywordLower = keyword.toLowerCase();
                if (msg.includes(keywordLower)) {
                    let score = keywordLower.length / Math.max(msg.length, 1);
                    if (score > maxKeywordScore) maxKeywordScore = score;
                } else {
                    let msgWords = msg.split(/\s+/);
                    for (let word of msgWords) {
                        if (word.length > 2 && keywordLower.includes(word)) {
                            let score = (word.length / Math.max(keywordLower.length, 1)) * 0.7;
                            if (score > maxKeywordScore) maxKeywordScore = score;
                        }
                    }
                }
            }
            
            if (maxKeywordScore > bestScore && maxKeywordScore > 0.2) {
                bestScore = maxKeywordScore;
                bestMatch = intent;
            }
        }
        
        return { intent: bestMatch, score: bestScore };
    }
    
    function getDetailedAnswer(intentName, specificTopic) {
        if (detailedAnswers[intentName] && detailedAnswers[intentName][specificTopic]) {
            return detailedAnswers[intentName][specificTopic];
        }
        return "📌 For detailed information on '" + specificTopic + "', please visit your nearest Election Commission office or call ECP helpline 051-9204416.\n\nIs there anything else I can help with?";
    }
    
    function getBotReply(userMessage) {
        // If waiting for clarification response
        if (waitingForClarification && lastClarificationIntent) {
            waitingForClarification = false;
            let userLower = userMessage.toLowerCase();
            
            // Check if user selected an option (by matching keywords)
            if (lastClarificationIntent.clarificationOptions) {
                for (let option of lastClarificationIntent.clarificationOptions) {
                    if (userLower.includes(option.toLowerCase()) || 
                        userLower.includes(option.toLowerCase().split(' ')[0]) ||
                        userLower.includes(option.toLowerCase().replace(/ /g, ''))) {
                        return getDetailedAnswer(lastClarificationIntent.name, option);
                    }
                }
            }
            
            // Generic yes/no response or help
            if (userLower.includes("yes") || userLower.includes("haan") || userLower.includes("ji") || userLower.includes("ok")) {
                let optionsText = lastClarificationIntent.clarificationOptions.join(" | ");
                return lastClarificationIntent.clarificationQuestion + " " + optionsText + "\n\nPlease type your choice or type 'back' to start over.";
            } 
            else if (userLower.includes("no") || userLower.includes("nahi")) {
                return "No problem! Feel free to ask any other question about voter registration, CNIC, polling stations, or family info. What would you like to know?";
            }
            else if (userLower.includes("back") || userLower.includes("start over")) {
                lastClarificationIntent = null;
                return "Let's start over! 👋 What would you like to know about? (Voter registration, CNIC, polling station, vote transfer, family info, or election)";
            }
            else {
                // Try to match with new intent
                let { intent, score } = findIntent(userMessage);
                if (intent && score > 0.3) {
                    if (intent.needsClarification) {
                        waitingForClarification = true;
                        lastClarificationIntent = intent;
                        return intent.response;
                    }
                    return intent.response;
                }
                let optionsText = lastClarificationIntent.clarificationOptions.join(" | ");
                return "I didn't understand that. " + lastClarificationIntent.clarificationQuestion + " " + optionsText + "\n\nType 'back' to ask something else.";
            }
        }
        
        // Check for greetings first
        let msgLower = userMessage.toLowerCase();
        if (msgLower.includes("hi") || msgLower.includes("hello") || msgLower.includes("hey") || 
            msgLower.includes("salam") || msgLower.includes("assalam") || msgLower.includes("greetings")) {
            return "Assalam-o-Alaikum! 👋 I'm your Voter Assistant.\n\nI can help you with:\n• 📝 Voter Registration\n• 🪪 CNIC Information\n• 📍 Polling Station Location\n• 🔄 Vote Transfer\n• 🏠 Family Data\n• 📊 Election Info\n• 👩 Women & Overseas Voting\n\nWhat would you like to know?";
        }
        
        // Find intent
        let { intent, score } = findIntent(userMessage);
        
        if (intent && score > 0.25) {
            if (intent.needsClarification) {
                waitingForClarification = true;
                lastClarificationIntent = intent;
                return intent.response;
            }
            return intent.response;
        }
        
        // No intent found - ask clarifying question with suggestions
        return "🤔 I want to help you, but I'm not sure what you're asking about.\n\nPlease try asking about one of these topics:\n\n• How to register vote?\n• Where to vote / polling station?\n• CNIC required for vote?\n• Vote transfer process\n• Family information\n• Vote status check\n• Election information\n• Women or overseas voting\n\nOr type your question more clearly. I understand both English and Urdu! 🇵🇰";
    }
    
    // Chat UI logic
    const chatWindow = document.getElementById('chatWindow');
    const toggleBtn = document.getElementById('chatToggleBtn');
    const closeChatBtn = document.getElementById('closeChatBtn');
    const chatMessagesDiv = document.getElementById('chatMessages');
    const chatInput = document.getElementById('chatInput');
    const sendBtn = document.getElementById('sendBtn');
    const quickRepliesDiv = document.getElementById('quickReplies');
    
    const quickSuggestions = [
        "How to register vote", "Where to vote", "Vote transfer", "CNIC info", 
        "Family head role", "Vote status", "Lost CNIC", "Election date",
        "Overseas voting", "Women voting"
    ];
    
    function renderQuickReplies() {
        quickRepliesDiv.innerHTML = '';
        quickSuggestions.forEach(suggestion => {
            const btn = document.createElement('div');
            btn.className = 'quick-reply-btn';
            btn.innerText = suggestion.length > 25 ? suggestion.slice(0,22)+'..' : suggestion;
            btn.addEventListener('click', () => {
                chatInput.value = suggestion;
                sendUserMessage();
            });
            quickRepliesDiv.appendChild(btn);
        });
    }
    
    function appendMessage(text, isUser = false) {
        const msgDiv = document.createElement('div');
        msgDiv.className = `message ${isUser ? 'user-msg' : 'bot-msg'}`;
        const bubble = document.createElement('div');
        bubble.className = `bubble ${isUser ? 'user-bubble' : 'bot-bubble'}`;
        // Preserve line breaks
        bubble.style.whiteSpace = 'pre-wrap';
        bubble.innerText = text;
        msgDiv.appendChild(bubble);
        chatMessagesDiv.appendChild(msgDiv);
        chatMessagesDiv.scrollTop = chatMessagesDiv.scrollHeight;
    }
    
    function showTypingIndicator() {
        const typingDiv = document.createElement('div');
        typingDiv.className = 'message bot-msg';
        typingDiv.id = 'typingIndicator';
        typingDiv.innerHTML = `<div class="typing-indicator"><span></span><span></span><span></span></div>`;
        chatMessagesDiv.appendChild(typingDiv);
        chatMessagesDiv.scrollTop = chatMessagesDiv.scrollHeight;
    }
    
    function removeTypingIndicator() {
        const indicator = document.getElementById('typingIndicator');
        if(indicator) indicator.remove();
    }
    
    function sendUserMessage() {
        const message = chatInput.value.trim();
        if(message === "") return;
        appendMessage(message, true);
        chatInput.value = "";
        
        showTypingIndicator();
        setTimeout(() => {
            removeTypingIndicator();
            const reply = getBotReply(message);
            appendMessage(reply, false);
        // Random delay between 400-800ms for natural feel
        }, 400 + Math.random() * 400);
    }
    
    sendBtn.addEventListener('click', sendUserMessage);
    chatInput.addEventListener('keypress', (e) => {
        if(e.key === 'Enter') sendUserMessage();
    });
    
    toggleBtn.addEventListener('click', () => {
        chatWindow.classList.toggle('closed');
        if (!chatWindow.classList.contains('closed')) {
            lucide.createIcons();
        }
    });
    
    closeChatBtn.addEventListener('click', () => {
        chatWindow.classList.add('closed');
    });
    
    renderQuickReplies();
    
    // Reset clarification state when chat is opened (optional)
    // Refresh icons periodically
    setInterval(() => {
        if(document.querySelectorAll('[data-lucide]').length) lucide.createIcons();
    }, 500);
</script>
</body>
</html>     