<?php
/**
 * User Management & Login Fixer
 * This script allows you to add new users and fix the admin account.
 */
require_once 'config.php';

$message = '';
$messageType = 'info';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add_user') {
        $name = trim($_POST['name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'admin';

        if ($name && $username && $password) {
            try {
                // Check if username exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
                $stmt->execute([$username]);
                if ($stmt->fetch()) {
                    $message = "Username '{$username}' already exists!";
                    $messageType = "danger";
                } else {
                    $hashedPassword = md5($password);
                    $stmt = $pdo->prepare("INSERT INTO users (name, username, password, role) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$name, $username, $hashedPassword, $role]);
                    $message = "User '{$username}' added successfully!";
                    $messageType = "success";
                }
            } catch (PDOException $e) {
                $message = "Error: " . $e->getMessage();
                $messageType = "danger";
            }
        } else {
            $message = "All fields are required!";
            $messageType = "warning";
        }
    }
}

// Fetch all users to display
$users = [];
try {
    $stmt = $pdo->query("SELECT id, name, username, role, created_at FROM users ORDER BY id DESC");
    $users = $stmt->fetchAll();
} catch (Exception $e) {
    // Database might not be setup yet
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Recovery & User Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6F4E37;
            --primary-dark: #3c2a1e;
            --accent: #d4a373;
            --bg: #f8f9fa;
            --card-bg: #ffffff;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg);
            color: #2d3436;
            margin: 0;
            padding: 40px 0;
        }

        .container {
            max-width: 900px;
        }

        .glass-card {
            background: var(--card-bg);
            border-radius: 20px;
            border: 1px solid rgba(0,0,0,0.05);
            box-shadow: 0 15px 35px rgba(0,0,0,0.05);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .card-header {
            background: var(--primary);
            color: white;
            padding: 25px;
            border: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-header h2 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .card-body {
            padding: 40px;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #636e72;
        }

        .form-control, .form-select {
            padding: 12px 15px;
            border-radius: 10px;
            border: 2px solid #eee;
            transition: all 0.3s;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(111, 78, 55, 0.1);
        }

        .btn-primary {
            background: var(--primary);
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .user-table th {
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 1px;
            color: #b2bec3;
            border-top: none;
        }

        .badge-role {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-admin { background: #ffeaa7; color: #d63031; }
        .badge-waiter { background: #fab1a0; color: #e17055; }
        .badge-cashier { background: #81ecec; color: #00818a; }

        .alert {
            border-radius: 15px;
            border: none;
            padding: 15px 20px;
            font-weight: 500;
        }

        .icon-box {
            width: 50px;
            height: 50px;
            background: rgba(255,255,255,0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="text-center mb-5">
        <h1 class="fw-bold"><i class="fas fa-coffee text-primary me-2"></i>Coffee Shop</h1>
        <p class="text-muted">System Management & User Recovery</p>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?> shadow-sm mb-4">
        <i class="fas fa-info-circle me-2"></i> <?= $message ?>
    </div>
    <?php endif; ?>

    <div class="row">
        <!-- Add User Form -->
        <div class="col-md-5">
            <div class="glass-card">
                <div class="card-header">
                    <h2><i class="fas fa-user-plus me-2"></i>Add User</h2>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="add_user">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. John Doe" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" placeholder="e.g. admin" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-select">
                                <option value="admin">Admin</option>
                                <option value="waiter">Waiter</option>
                                <option value="cashier">Cashier</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            Create Account
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- User List -->
        <div class="col-md-7">
            <div class="glass-card">
                <div class="card-header">
                    <h2><i class="fas fa-users me-2"></i>Existing Users</h2>
                    <span class="badge bg-white text-dark rounded-pill"><?= count($users) ?></span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table user-table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-4">User</th>
                                    <th>Role</th>
                                    <th class="text-end pe-4">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="3" class="text-center py-5 text-muted">
                                        No users found in database.
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold"><?= htmlspecialchars($user['name']) ?></div>
                                            <div class="small text-muted">@<?= htmlspecialchars($user['username']) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge-role badge-<?= $user['role'] ?>">
                                                <?= strtoupper($user['role']) ?>
                                            </span>
                                        </td>
                                        <td class="text-end pe-4">
                                            <i class="fas fa-check-circle text-success"></i>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="alert alert-light border shadow-sm">
                <h5 class="fw-bold"><i class="fas fa-lightbulb text-warning me-2"></i>Login Troubles?</h5>
                <p class="small mb-0">
                    1. Ensure your MySQL is running in XAMPP.<br>
                    2. This script uses <strong>MD5</strong> hashing to match your current system.<br>
                    3. If you can't see users above, check your <code>config.php</code> settings.
                </p>
            </div>
        </div>
    </div>
    
    <div class="text-center mt-4">
        <a href="login.php" class="text-decoration-none text-muted small">
            <i class="fas fa-arrow-left me-1"></i> Back to Login Page
        </a>
    </div>
</div>

</body>
</html>
