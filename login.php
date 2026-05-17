<?php
session_start();
include "db.php";
require 'send_mail.php';

$error = '';
$success = '';
$login_type = isset($_GET['type']) ? $_GET['type'] : '';

// Already logged in
if(isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    if($_SESSION['user_type'] == 'admin') {
        header("Location: dashboard.php");
        exit();
    } else {
        header("Location: user_dashboard.php");
        exit();
    }
}

// ================= ADMIN LOGIN =================
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['admin_login'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    if($email == 'ahsanuddin160@gmail.com' && $password == 'Ahsan@123') {
        $_SESSION['logged_in'] = true;
        $_SESSION['user_type'] = 'admin';
        $_SESSION['user_name'] = 'Ahsan Nasir';
        $_SESSION['user_email'] = $email;
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid Admin Credentials!";
    }
}

// ================= USER LOGIN / REGISTRATION =================
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['user_login'])) {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $cnic = mysqli_real_escape_string($conn, trim($_POST['cnic']));

    // Check existing user
    $result = $conn->query("SELECT * FROM users WHERE cnic = '$cnic' LIMIT 1");

    if($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        if(strtolower(trim($user['name'])) == strtolower($name)) {
            if($user['status'] == 'active') {
                $_SESSION['logged_in'] = true;
                $_SESSION['user_type'] = 'user';
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_cnic'] = $user['cnic'];
                header("Location: user_dashboard.php");
                exit();
            } elseif($user['status'] == 'pending') {
                $error = "⏳ Your account is pending approval. Please wait for admin to activate your account.";
            } elseif($user['status'] == 'rejected') {
                $error = "❌ Your account has been rejected. Please contact admin.";
            }
        } else {
            $error = "Name does not match with CNIC record!";
        }
    } else {
        // New User Registration - Create account with pending status
        $insert_user = $conn->query("
            INSERT INTO users (name, cnic, status, created_at)
            VALUES ('$name', '$cnic', 'pending', NOW())
        ");

        if($insert_user) {
            $new_user_id = $conn->insert_id;
            
            // Create session for pending user (for AJAX checking)
            $_SESSION['pending_user_id'] = $new_user_id;
            $_SESSION['pending_user_name'] = $name;
            
            $mail_sent = sendApprovalMail('ahsanuddin160@gmail.com', $name, $new_user_id);
            
            if($mail_sent) {
                $success = "✅ Registration successful! Admin has been notified. You will be automatically logged in once approved.";
            } else {
                $success = "✅ Registration successful! Please wait for admin approval. You will be auto-logged in once approved.";
            }
        } else {
            $error = "Failed to create account! Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Voter Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body {
            background-image: url('https://static.wixstatic.com/media/290a4a_ca760668557542b79bad40e91eb5e565~mv2.jpg/v1/fill/w_640,h_272,al_c,q_80,usm_0.66_1.00_0.01,enc_avif,quality_auto/290a4a_ca760668557542b79bad40e91eb5e565~mv2.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            min-height: 100vh;
            position: relative;
        }
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            z-index: 0;
        }
        .glass {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255,255,255,0.2);
            position: relative;
            z-index: 1;
        }
        .tab-btn { transition: 0.3s; }
        .tab-btn.active {
            background: linear-gradient(to right, #16a34a, #059669);
            color: white;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        .fade { animation: fade .5s ease; }
        @keyframes fade {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .auto-redirect {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 100;
        }
    </style>
</head>
<body class="flex items-center justify-center p-4 relative">

<div class="w-full max-w-md fade relative z-10">

    <!-- Logo -->
    <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-24 h-24 rounded-3xl bg-white/10 border border-white/20 backdrop-blur-xl shadow-2xl mb-5">
            <span class="text-5xl">🗳️</span>
        </div>
        <h1 class="text-4xl font-bold text-white mb-2">Voter System</h1>
        <p class="text-slate-200">Login or Create Account</p>
    </div>

    <!-- Alerts -->
    <?php if($error): ?>
        <div class="mb-5 bg-red-500/20 border border-red-400/50 text-red-100 px-5 py-4 rounded-2xl backdrop-blur-xl">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <?php if($success): ?>
        <div class="mb-5 bg-green-500/20 border border-green-400/50 text-green-100 px-5 py-4 rounded-2xl backdrop-blur-xl">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <!-- Card -->
    <div class="glass rounded-3xl overflow-hidden shadow-2xl">
        <div class="grid grid-cols-2">
            <button id="adminBtn" class="tab-btn py-4 font-semibold <?php echo ($login_type == 'admin' || $login_type == '') ? 'active' : 'bg-white/5 text-slate-200'; ?>">
                👑 Admin
            </button>
            <button id="userBtn" class="tab-btn py-4 font-semibold <?php echo ($login_type == 'user') ? 'active' : 'bg-white/5 text-slate-200'; ?>">
                👤 User
            </button>
        </div>

        <!-- ADMIN FORM -->
        <div id="adminForm" class="p-8 <?php echo ($login_type == 'user') ? 'hidden' : ''; ?>">
            <h2 class="text-2xl font-bold text-white mb-6">Admin Login</h2>
            <form method="POST">
                <div class="mb-5">
                    <label class="text-slate-200 block mb-2">Email Address</label>
                    <input type="email" name="email" required placeholder="Enter Email"
                           class="w-full px-5 py-4 rounded-2xl bg-white/10 border border-white/20 text-white placeholder-slate-300 outline-none focus:ring-2 focus:ring-green-500">
                </div>
                <div class="mb-6">
                    <label class="text-slate-200 block mb-2">Password</label>
                    <input type="password" name="password" required placeholder="Enter Password"
                           class="w-full px-5 py-4 rounded-2xl bg-white/10 border border-white/20 text-white placeholder-slate-300 outline-none focus:ring-2 focus:ring-green-500">
                </div>
                <button type="submit" name="admin_login"
                        class="w-full py-4 rounded-2xl bg-gradient-to-r from-green-600 to-emerald-500 text-white font-bold text-lg hover:opacity-90 transition shadow-xl">
                    🔐 Login as Admin
                </button>
            </form>
        </div>

        <!-- USER FORM -->
        <div id="userForm" class="p-8 <?php echo ($login_type == 'user') ? '' : 'hidden'; ?>">
            <h2 class="text-2xl font-bold text-white mb-2">User Login / Signup</h2>
            <p class="text-sm text-slate-200 mb-6">
                🔹 <strong>Existing User:</strong> Login with Name + CNIC<br>
                🔹 <strong>New User:</strong> Register and wait for admin approval - You'll be auto-logged in!
            </p>

            <form method="POST" id="userLoginForm">
                <div class="mb-5">
                    <label class="text-slate-200 block mb-2">Full Name</label>
                    <input type="text" name="name" id="userName" required placeholder="Enter Full Name"
                           class="w-full px-5 py-4 rounded-2xl bg-white/10 border border-white/20 text-white placeholder-slate-300 outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="mb-6">
                    <label class="text-slate-200 block mb-2">CNIC Number</label>
                    <input type="text" name="cnic" id="userCnic" required placeholder="42181-9876455-9"
                           class="w-full px-5 py-4 rounded-2xl bg-white/10 border border-white/20 text-white placeholder-slate-300 outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <button type="submit" name="user_login"
                        class="w-full py-4 rounded-2xl bg-gradient-to-r from-blue-600 to-cyan-500 text-white font-bold text-lg hover:opacity-90 transition shadow-xl">
                    🚀 Register / Login
                </button>
            </form>

            <div class="mt-5 p-4 rounded-2xl bg-white/10 border border-white/20 text-sm text-slate-200">
                💡 <strong>Note:</strong> Once admin approves, you'll be automatically logged in without refreshing!
            </div>
        </div>
    </div>

    <div class="text-center mt-8 text-slate-300 text-sm">
        © 2026 Voter Management System
    </div>
</div>

<!-- Auto Approval Status Indicator -->
<div id="autoRedirectStatus" class="auto-redirect hidden">
    <div class="bg-green-500 text-white px-4 py-2 rounded-lg shadow-lg">
        ✅ Account approved! Redirecting...
    </div>
</div>

<script>
const adminBtn = document.getElementById('adminBtn');
const userBtn = document.getElementById('userBtn');
const adminForm = document.getElementById('adminForm');
const userForm = document.getElementById('userForm');

adminBtn.onclick = () => {
    adminBtn.classList.add('active');
    userBtn.classList.remove('active');
    adminForm.classList.remove('hidden');
    userForm.classList.add('hidden');
    const url = new URL(window.location);
    url.searchParams.set('type', 'admin');
    window.history.pushState({}, '', url);
};

userBtn.onclick = () => {
    userBtn.classList.add('active');
    adminBtn.classList.remove('active');
    userForm.classList.remove('hidden');
    adminForm.classList.add('hidden');
    const url = new URL(window.location);
    url.searchParams.set('type', 'user');
    window.history.pushState({}, '', url);
};

const params = new URLSearchParams(window.location.search);
if(params.get('type') === 'user') {
    userBtn.click();
} else {
    adminBtn.click();
}

// ========== AUTO APPROVAL CHECKER ==========
let approvalCheckInterval = null;
let isChecking = false;

function startApprovalCheck() {
    if(isChecking) return;
    isChecking = true;
    
    console.log("Starting approval check...");
    
    approvalCheckInterval = setInterval(function() {
        fetch('check_approval_status.php')
            .then(response => response.json())
            .then(data => {
                console.log("Status check:", data);
                
                if(data.status === 'approved') {
                    // Stop checking
                    clearInterval(approvalCheckInterval);
                    isChecking = false;
                    
                    // Show redirect message
                    const statusDiv = document.getElementById('autoRedirectStatus');
                    statusDiv.classList.remove('hidden');
                    
                    // Redirect to user dashboard
                    setTimeout(function() {
                        window.location.href = 'user_dashboard.php';
                    }, 1000);
                }
            })
            .catch(error => {
                console.log("Error checking approval:", error);
            });
    }, 3000); // Check every 3 seconds
}

// Check if user just registered (has pending session)
function checkPendingStatus() {
    fetch('check_approval_status.php')
        .then(response => response.json())
        .then(data => {
            console.log("Initial status:", data);
            if(data.status === 'pending') {
                startApprovalCheck();
            }
        })
        .catch(error => console.log("Error:", error));
}

// Start checking when page loads
document.addEventListener('DOMContentLoaded', function() {
    checkPendingStatus();
});

// Also check after form submission (new registration)
const userFormElement = document.getElementById('userLoginForm');
if(userFormElement) {
    userFormElement.addEventListener('submit', function() {
        // Small delay to let session get set
        setTimeout(function() {
            checkPendingStatus();
        }, 1000);
    });
}
</script>

</body>
</html>