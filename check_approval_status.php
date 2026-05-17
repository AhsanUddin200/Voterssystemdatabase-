<?php
session_start();
include "db.php";

header('Content-Type: application/json');

// Check if user has a pending session from registration
if(isset($_SESSION['pending_user_id'])) {
    $user_id = $_SESSION['pending_user_id'];
    $result = $conn->query("SELECT status FROM users WHERE id = $user_id");
    
    if($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        if($user['status'] == 'active') {
            // User is approved! Create full session
            $user_data = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
            $_SESSION['logged_in'] = true;
            $_SESSION['user_type'] = 'user';
            $_SESSION['user_id'] = $user_data['id'];
            $_SESSION['user_name'] = $user_data['name'];
            $_SESSION['user_cnic'] = $user_data['cnic'];
            unset($_SESSION['pending_user_id']);
            
            echo json_encode(['status' => 'approved']);
        } else {
            echo json_encode(['status' => 'pending']);
        }
    } else {
        echo json_encode(['status' => 'not_found']);
    }
} 
// Check if admin approved from this panel and set auto-login
elseif(isset($_SESSION['auto_approve_user_id'])) {
    $user_id = $_SESSION['auto_approve_user_id'];
    $result = $conn->query("SELECT status FROM users WHERE id = $user_id");
    
    if($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        if($user['status'] == 'active') {
            // Create full session for auto-login
            $user_data = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
            $_SESSION['logged_in'] = true;
            $_SESSION['user_type'] = 'user';
            $_SESSION['user_id'] = $user_data['id'];
            $_SESSION['user_name'] = $user_data['name'];
            $_SESSION['user_cnic'] = $user_data['cnic'];
            unset($_SESSION['auto_approve_user_id']);
            
            echo json_encode(['status' => 'approved']);
        } else {
            echo json_encode(['status' => 'pending']);
        }
    } else {
        echo json_encode(['status' => 'not_found']);
    }
} else {
    echo json_encode(['status' => 'no_session']);
}
?>