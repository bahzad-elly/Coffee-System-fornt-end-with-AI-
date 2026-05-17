<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Redirect based on role
switch ($_SESSION['role']) {
    case 'admin':
        header("Location: admin/dashboard.php");
        break;
    case 'waiter':
        header("Location: waiter/dashboard.php");
        break;
    case 'cashier':
        header("Location: cashier/dashboard.php");
        break;
    default:
        // If role is unknown, logout
        header("Location: logout.php");
        break;
}
exit();
?>