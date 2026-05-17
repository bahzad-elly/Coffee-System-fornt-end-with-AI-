<?php
require_once 'config.php';
try {
    $stmt = $pdo->prepare("INSERT INTO users (name, username, password, role) VALUES (?, ?, ?, ?)");
    $stmt->execute(['Administrator', 'admin', md5('admin123'), 'admin']);
    echo "Default admin (admin / admin123) created successfully.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
