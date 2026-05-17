<?php
// Fix Admin Script — run once, then delete this file
require_once 'config.php';

$actions = [];

// Check if admin user exists
$stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = 'admin'");
$stmt->execute();
$admin = $stmt->fetch();

$correctHash = md5('admin123');

if (!$admin) {
    // Insert admin user
    $stmt = $pdo->prepare("INSERT INTO users (name, username, password, role) VALUES ('Admin User', 'admin', ?, 'admin')");
    $stmt->execute([$correctHash]);
    $actions[] = "Admin user created with username=<strong>admin</strong> and password=<strong>admin123</strong>";
} elseif ($admin['password'] !== $correctHash) {
    // Fix password
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    $stmt->execute([$correctHash]);
    $actions[] = "Admin password reset to <strong>admin123</strong>";
} else {
    $actions[] = "Admin user is correct. Credentials: username=<strong>admin</strong> password=<strong>admin123</strong>";
}

// Also verify role is admin
if ($admin && $admin['role'] !== 'admin') {
    $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE username = 'admin'");
    $stmt->execute();
    $actions[] = "Admin role fixed.";
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Fix Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh">
    <div class="card shadow" style="max-width:480px;width:90%">
        <div class="card-body p-4">
            <h4 class="mb-3 text-success">Fix Admin — Done</h4>
            <ul class="list-group mb-4">
                <?php foreach ($actions as $a): ?>
                    <li class="list-group-item"><?= $a ?></li>
                <?php endforeach; ?>
            </ul>
            <a href="login.php" class="btn btn-primary w-100">Go to Login</a>
            <p class="text-muted small mt-3 mb-0">
                <strong>Delete this file after use:</strong> <code>c:\xampp\htdocs\coffe\fix_admin.php</code>
            </p>
        </div>
    </div>
</body>
</html>
