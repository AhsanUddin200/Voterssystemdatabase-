<?php
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function sendApprovalMail($to_email, $name, $user_id) {
    global $conn;
    
    // Create a secure token for auto-login
    $token = bin2hex(random_bytes(32));
    $conn->query("UPDATE users SET auto_login_token = '$token' WHERE id = $user_id");
    
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'ahsanuddin160@gmail.com';
        $mail->Password   = 'atgudjjjxkrfkyer'; // Your app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // Disable SSL verification (for localhost only)
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        // Recipients
        $mail->setFrom('ahsanuddin160@gmail.com', 'Voter Management System');
        $mail->addAddress($to_email, 'Admin');
        
        // Auto-login approval link
        $auto_approve_link = "http://localhost/voter-system/auto_approve.php?id=$user_id&token=$token";
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'New User Registration - Pending Approval';
        $mail->Body = "
        <html>
        <head><title>New User Registration</title></head>
        <body style='font-family: Arial, sans-serif;'>
            <div style='max-width:600px; margin:0 auto; padding:20px; border:1px solid #ddd; border-radius:10px;'>
                <h2 style='color:#006300;'>🗳️ New User Registered</h2>
                <p><strong>👤 Name:</strong> $name</p>
                <p><strong>⏰ Registration Time:</strong> " . date('Y-m-d H:i:s') . "</p>
                <hr>
                <p><strong>Click the button below to approve and auto-login the user:</strong></p>
                <div style='margin:20px 0; text-align:center;'>
                    <a href='$auto_approve_link' style='background:green; color:white; padding:12px 30px; text-decoration:none; border-radius:5px; display:inline-block;'>
                        ✅ Approve & Auto-Login User
                    </a>
                </div>
                <p style='font-size:12px; color:#666;'>Note: This link will automatically log in the user after approval.</p>
            </div>
        </body>
        </html>
        ";
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mail Error: " . $mail->ErrorInfo);
        return false;
    }
}

function sendUserApprovedMail($to_email, $name) {
    $mail = new PHPMailer(true);
    
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'ahsanuddin160@gmail.com';
        $mail->Password   = 'atgudjjjxkrfkyer';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        $mail->setFrom('ahsanuddin160@gmail.com', 'Voter Management System');
        $mail->addAddress($to_email, $name);
        
        $mail->isHTML(true);
        $mail->Subject = '✅ Your Account Has Been Approved!';
        $mail->Body = "
        <html>
        <head><title>Account Approved</title></head>
        <body style='font-family: Arial, sans-serif;'>
            <div style='max-width:600px; margin:0 auto; padding:20px; border:1px solid #ddd; border-radius:10px;'>
                <h2 style='color:#006300;'>🗳️ Voter Management System</h2>
                <h3>Dear $name,</h3>
                <p>Your account has been <strong style='color:green'>✅ APPROVED</strong> by the admin.</p>
                <p>You can now login to the Voter Management System using your CNIC.</p>
                <br>
                <a href='http://localhost/voter-system/login.php' style='background:#006300; color:white; padding:10px 20px; text-decoration:none; border-radius:5px;'>🔐 Click Here to Login</a>
                <br><br>
                <p>Thank you!</p>
            </div>
        </body>
        </html>
        ";
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mail Error: " . $mail->ErrorInfo);
        return false;
    }
}
?>