<?php
// Authentication helper functions

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /pages/login.php');
        exit();
    }
}

function getUserName() {
    if (isLoggedIn()) {
        global $conn;
        $user_id = $_SESSION['user_id'];
        $result = $conn->query("SELECT username FROM users WHERE id = $user_id");
        if ($result && $row = $result->fetch_assoc()) {
            return $row['username'];
        }
    }
    return null;
}

function logout() {
    session_destroy();
    header('Location: /index.php');
    exit();
}
?>
