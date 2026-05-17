<?php
session_start();
include "db.php";

header('Content-Type: application/json');

// Get user's current status from session
if(isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $result = $conn->query("SELECT status FROM users WHERE id = $user_id");
    
    if($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        echo json_encode(['status' => $user['status']]);
    } else {
        echo json_encode(['status' => 'not_found']);
    }
} else {
    echo json_encode(['status' => 'no_session']);
}
?>