<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']) || isset($_SESSION['ngo_id']) || isset($_SESSION['admin_id']);
}

function getUserType() {
    if (isset($_SESSION['admin_id'])) return 'admin';
    if (isset($_SESSION['ngo_id'])) return 'ngo';
    if (isset($_SESSION['user_id'])) return 'user';
    return null;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../auth/login.php");
        exit();
    }
}

function requireAdmin() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: ../auth/login.php");
        exit();
    }
}

function requireNGO() {
    if (!isset($_SESSION['ngo_id'])) {
        header("Location: ../auth/login.php");
        exit();
    }
}

function requireUser() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../auth/login.php");
        exit();
    }
}
?>