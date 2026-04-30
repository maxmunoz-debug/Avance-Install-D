<?php
if (session_status() === PHP_SESSION_NONE) session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        // Works from both root and pages/ subfolder
        $loginPath = (strpos($_SERVER['SCRIPT_FILENAME'], DIRECTORY_SEPARATOR.'pages'.DIRECTORY_SEPARATOR) !== false)
            ? '../login.php'
            : 'login.php';
        header('Location: '.$loginPath);
        exit;
    }
}

function getUserName() {
    return $_SESSION['user_name'] ?? 'Usuario';
}

function getUserId() {
    return $_SESSION['user_id'] ?? null;
}
?>
