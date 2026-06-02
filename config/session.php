<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auto-load language system for every page
require_once __DIR__ . '/lang.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function getRole() {
    return $_SESSION['role'] ?? null;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /smart-clicnk/auth/login.php');
        exit;
    }
}

function requireRole($role) {
    requireLogin();
    if (getRole() !== $role) {
        header('Location: /smart-clicnk/auth/unauthorized.php');
        exit;
    }
}

function redirectByRole() {
    $role = getRole();
    $routes = [
        'admin'        => '/smart-clicnk/modules/admin/dashboard.php',
        'doctor'       => '/smart-clicnk/modules/doctor/dashboard.php',
        'patient'      => '/smart-clicnk/modules/patient/dashboard.php',
        'receptionist' => '/smart-clicnk/modules/receptionist/dashboard.php',
        'pharmacy'     => '/smart-clicnk/modules/pharmacy/dashboard.php',
    ];
    if (isset($routes[$role])) {
        header('Location: ' . $routes[$role]);
        exit;
    }
    header('Location: /smart-clicnk/auth/login.php');
    exit;
}
