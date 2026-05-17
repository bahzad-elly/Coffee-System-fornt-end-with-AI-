<?php
require_once 'config.php';

$stmt = $pdo->query("SELECT COUNT(*) FROM users");
if ($stmt->fetchColumn() > 0) {
    echo '<div style="font-family:sans-serif;padding:30px;max-width:500px;margin:50px auto;background:#fff3cd;border:1px solid #ffc107;border-radius:12px;">
        <h3>&#9888; Already Installed</h3>
        <p>Users already exist. Delete this file for security.</p>
        <a href="login.php" style="background:#6F4E37;color:white;padding:10px 20px;border-radius:8px;text-decoration:none;">Go to Login</a>
    </div>';
    exit;
}

$users = [
    ['Admin User',   'admin',    'admin123',  'admin'],
    ['Waiter One',   'waiter1',  'admin123',  'waiter'],
    ['Cashier One',  'cashier1', 'admin123',  'cashier'],
];

$stmt = $pdo->prepare("INSERT INTO users (name, username, password, role) VALUES (?, ?, ?, ?)");
foreach ($users as $u) {
    $stmt->execute([$u[0], $u[1], md5($u[2]), $u[3]]);
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Install - Coffee Shop</title>
<style>
body{font-family:'Segoe UI',sans-serif;background:linear-gradient(135deg,#3E2723,#6F4E37);min-height:100vh;display:flex;align-items:center;justify-content:center;margin:0}
.box{background:white;border-radius:16px;padding:40px;max-width:500px;width:90%;box-shadow:0 20px 60px rgba(0,0,0,0.3)}
h2{color:#3E2723}table{width:100%;border-collapse:collapse;margin:15px 0}
td,th{padding:10px;border:1px solid #ddd;text-align:left}th{background:#6F4E37;color:white}
.btn{background:#6F4E37;color:white;padding:12px 24px;border-radius:8px;text-decoration:none;display:inline-block;margin-top:15px;font-weight:600}
.warn{background:#fff3cd;padding:12px;border-radius:8px;margin-top:15px;font-size:.9rem}
</style>
</head>
<body>
<div class="box">
    <h2>&#9749; Installation Complete!</h2>
    <p>Default credentials (password: <strong>admin123</strong>):</p>
    <table>
        <tr><th>Role</th><th>Username</th><th>Password</th></tr>
        <tr><td>Admin</td><td>admin</td><td>admin123</td></tr>
        <tr><td>Waiter</td><td>waiter1</td><td>admin123</td></tr>
        <tr><td>Cashier</td><td>cashier1</td><td>admin123</td></tr>
    </table>
    <a href="login.php" class="btn">&#10132; Go to Login</a>
    <div class="warn">&#128274; <strong>Delete install.php</strong> after first use!</div>
</div>
</body>
</html>
