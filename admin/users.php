<?php
require_once '../includes/auth.php';
if ($_SESSION['role'] !== 'admin') { header("Location: ../login.php"); exit; }
require_once '../config.php';

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $name     = trim($_POST['name']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role     = $_POST['role'];

    $chk = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $chk->execute([$username]);
    if ($chk->fetch()) {
        $msg = '<div class="alert alert-danger alert-auto">Username already exists!</div>';
    } else {
        $pdo->prepare("INSERT INTO users (name, username, password, role) VALUES (?,?,?,?)")
            ->execute([$name, $username, md5($password), $role]);
        $msg = '<div class="alert alert-success alert-auto">User added successfully!</div>';
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id === (int)$_SESSION['user_id']) {
        $msg = '<div class="alert alert-danger alert-auto">You cannot delete your own account!</div>';
    } else {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        $msg = '<div class="alert alert-success alert-auto">User deleted.</div>';
    }
}

$users = $pdo->query("SELECT * FROM users ORDER BY role, name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users - Coffee Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="dashboard">
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main-content">
    <div class="topbar">
        <h4><i class="fas fa-users me-2 text-muted"></i>Manage Users</h4>
        <span class="user-info"><i class="fas fa-user-circle me-1"></i><?= htmlspecialchars($_SESSION['name']) ?></span>
    </div>
    <div class="page-content">
        <?= $msg ?>
        <div class="row g-4">

            <!-- Add User -->
            <div class="col-lg-4">
                <div class="card-coffee">
                    <div class="card-header"><i class="fas fa-user-plus me-2"></i>Add New User</div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-muted">FULL NAME</label>
                                <input type="text" name="name" class="form-control" placeholder="Name User" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-muted">USERNAME</label>
                                <input type="text" name="username" class="form-control" placeholder="Username" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-muted">PASSWORD</label>
                                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label small fw-semibold text-muted">ROLE</label>
                                <select name="role" class="form-select" required>
                                    <option value="admin">Admin</option>
                                    <option value="waiter" selected>Waiter</option>
                                    <option value="cashier">Cashier</option>
                                </select>
                            </div>
                            <button type="submit" name="add_user" class="btn btn-coffee w-100">
                                <i class="fas fa-plus me-2"></i>Add User
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Users List -->
            <div class="col-lg-8">
                <div class="card-coffee">
                    <div class="card-header">
                        <i class="fas fa-list me-2"></i>All Users
                        <span class="badge bg-light text-dark ms-2"><?= count($users) ?></span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                        <table class="table table-coffee mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-3">#</th>
                                    <th>Name</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th>Joined</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                <tr>
                                    <td class="ps-3 text-muted"><?= $u['id'] ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($u['name']) ?></td>
                                    <td><?= htmlspecialchars($u['username']) ?></td>
                                    <td>
                                        <span class="badge badge-role-<?= $u['role'] ?> px-2 py-1">
                                            <?= ucfirst($u['role']) ?>
                                        </span>
                                    </td>
                                    <td class="text-muted small"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                                    <td>
                                        <?php if ($u['id'] == $_SESSION['user_id']): ?>
                                            <span class="badge bg-secondary">You</span>
                                        <?php else: ?>
                                            <a href="?delete=<?= $u['id'] ?>"
                                               class="btn btn-sm btn-danger confirm-delete">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
