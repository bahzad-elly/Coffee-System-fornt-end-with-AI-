<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    ob_end_flush();
    exit;
}
