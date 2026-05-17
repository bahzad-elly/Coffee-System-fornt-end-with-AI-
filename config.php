<?php


// Show PHP errors (remove these two lines in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

$host    = '127.0.0.1';
$dbname  = 'coffee_shop';
$db_user = 'root';
$db_pass = '';  // Change this if your MySQL root has a password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('
    <html><head><title>Setup Error</title>
    <style>
        body{font-family:Arial,sans-serif;background:#1a0a05;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
        .box{background:white;border-radius:16px;padding:40px;max-width:540px;width:90%;box-shadow:0 20px 60px rgba(0,0,0,.5)}
        h2{color:#c0392b;margin-top:0}
        code{background:#f8f8f8;padding:10px;display:block;border-radius:8px;font-size:.9rem;word-break:break-all}
        ol{line-height:2;color:#333}
        .step{background:#6F4E37;color:white;padding:8px 16px;border-radius:8px;display:inline-block;margin-top:15px;text-decoration:none}
    </style></head><body>
    <div class="box">
        <h2>&#9888; Database Not Found</h2>
        <p><strong>Error:</strong></p>
        <code>' . htmlspecialchars($e->getMessage()) . '</code>
        <p><strong>Follow these steps:</strong></p>
        <ol>
            <li>Make sure XAMPP MySQL is <strong>running</strong></li>
            <li>Open <strong>phpMyAdmin</strong> → <a href="http://localhost/phpmyadmin" target="_blank">localhost/phpmyadmin</a></li>
            <li>Click <strong>Import</strong> tab at the top</li>
            <li>Choose file: <code>c:\xampp\htdocs\coffe\database.sql</code></li>
            <li>Click <strong>Go</strong> to import</li>
            <li>Come back and refresh this page</li>
        </ol>
    </div></body></html>');
}
