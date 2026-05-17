<?php
ob_start();
session_start();
require_once 'config.php';

echo "<html><head><title>Login Debugger</title><style>
    body { font-family: sans-serif; line-height: 1.6; padding: 20px; background: #f4f4f4; }
    .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 600px; margin: auto; }
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    pre { background: #eee; padding: 10px; border-radius: 4px; }
</style></head><body><div class='card'>";

echo "<h2>🔍 Coffee Shop System Diagnostic</h2>";

// 1. Check Connection
try {
    $pdo->query("SELECT 1");
    echo "<p class='success'>✅ Database Connection: OK (Host: $host)</p>";
} catch (Exception $e) {
    echo "<p class='error'>❌ Database Connection: FAILED</p>";
    echo "<pre>" . $e->getMessage() . "</pre>";
    exit;
}

// 2. Check Users Table
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $count = $stmt->fetchColumn();
    echo "<p class='success'>✅ Users Table: EXISTS ($count users found)</p>";
} catch (Exception $e) {
    echo "<p class='error'>❌ Users Table: MISSING or EMPTY</p>";
    echo "<pre>" . $e->getMessage() . "</pre>";
}

// 3. Check specific user 'admin'
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = 'admin'");
$stmt->execute();
$admin = $stmt->fetch();

if ($admin) {
    echo "<p class='success'>✅ User 'admin' found.</p>";
    $testPass = 'admin123';
    $hashed = md5($testPass);
    if ($admin['password'] === $hashed) {
        echo "<p class='success'>✅ Password for 'admin' is correct (MD5: $hashed).</p>";
    } else {
        echo "<p class='error'>❌ Password for 'admin' is NOT 'admin123'.</p>";
        echo "<p>DB Hash: <code>" . $admin['password'] . "</code></p>";
        echo "<p>Expected: <code>" . $hashed . "</code></p>";
        echo "<form method='POST'><button name='fix_admin' style='padding:10px;background:orange;border:none;border-radius:5px;cursor:pointer'>Fix Admin Password to 'admin123'</button></form>";
    }
} else {
    echo "<p class='error'>❌ User 'admin' NOT found.</p>";
    echo "<form method='POST'><button name='create_admin' style='padding:10px;background:green;color:white;border:none;border-radius:5px;cursor:pointer'>Create Default Admin (admin/admin123)</button></form>";
}

// Handle Fixes
if (isset($_POST['fix_admin'])) {
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    $stmt->execute([md5('admin123')]);
    echo "<p class='success'>Updated admin password! Please refresh.</p>";
}

if (isset($_POST['create_admin'])) {
    $stmt = $pdo->prepare("INSERT INTO users (name, username, password, role) VALUES ('Admin', 'admin', ?, 'admin')");
    $stmt->execute([md5('admin123')]);
    echo "<p class='success'>Created admin user! Please refresh.</p>";
}

echo "<hr><p><strong>Browser Info:</strong><br>";
echo "URL: " . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] . "<br>";
echo "Session ID: " . session_id() . "</p>";

echo "<a href='login.php' style='display:block;text-align:center;margin-top:20px;color:#6F4E37;font-weight:bold'>Go to Login Page</a>";

echo "</div></body></html>";
?>
