<?php
// auth_check.php - Include this in all protected pages
session_start();

function checkAuth() {
    if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        header("Location: login.php");
        exit();
    }
    return $_SESSION;
}

function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin';
}

function isUser() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'user';
}
?>