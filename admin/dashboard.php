<?php
require_once '../includes/auth.php';
if ($_SESSION['role'] !== 'admin') { header("Location: ../login.php"); exit; }
require_once '../config.php';

$tables_count   = $pdo->query("SELECT COUNT(*) FROM `tables`")->fetchColumn();
$drinks_count   = $pdo->query("SELECT COUNT(*) FROM drinks")->fetchColumn();
$users_count    = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$pending_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
$today_rev      = $pdo->query("SELECT COALESCE(SUM(total),0) FROM payments WHERE DATE(paid_at)=CURDATE()")->fetchColumn();
$total_rev      = $pdo->query("SELECT COALESCE(SUM(total),0) FROM payments")->fetchColumn();

$recent = $pdo->query("
    SELECT o.id, o.total, o.status, o.created_at,
           t.name AS table_name, u.name AS waiter_name
    FROM orders o
    JOIN `tables` t ON o.table_id = t.id
    JOIN users u ON o.waiter_id = u.id
    ORDER BY o.created_at DESC LIMIT 8
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Coffee Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="dashboard">
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main-content">
    <div class="topbar">
        <h4><i class="fas fa-tachometer-alt me-2 text-muted"></i>Dashboard</h4>
        <span class="user-info"><i class="fas fa-user-circle me-1"></i><?= htmlspecialchars($_SESSION['name']) ?></span>
    </div>
    <div class="page-content">

        <!-- Stats -->
        <div class="row g-3 mb-4">
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card">
                    <div class="icon"><i class="fas fa-chair"></i></div>
                    <h3><?= $tables_count ?></h3>
                    <p>Tables</p>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card">
                    <div class="icon"><i class="fas fa-mug-hot"></i></div>
                    <h3><?= $drinks_count ?></h3>
                    <p>Drinks</p>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card">
                    <div class="icon"><i class="fas fa-users"></i></div>
                    <h3><?= $users_count ?></h3>
                    <p>Users</p>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card" style="border-color:#f59e0b">
                    <div class="icon" style="background:#fffbeb;color:#f59e0b"><i class="fas fa-clock"></i></div>
                    <h3><?= $pending_orders ?></h3>
                    <p>Pending Orders</p>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card" style="border-color:#10b981">
                    <div class="icon" style="background:#d1fae5;color:#10b981"><i class="fas fa-dollar-sign"></i></div>
                    <h3>$<?= number_format($today_rev, 2) ?></h3>
                    <p>Today Revenue</p>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-6">
                <div class="stat-card" style="border-color:#3b82f6">
                    <div class="icon" style="background:#dbeafe;color:#3b82f6"><i class="fas fa-chart-line"></i></div>
                    <h3>$<?= number_format($total_rev, 2) ?></h3>
                    <p>Total Revenue</p>
                </div>
            </div>
        </div>

        <!-- Quick links -->
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-6">
                <a href="users.php" class="btn btn-coffee w-100 py-3">
                    <i class="fas fa-users d-block mb-1" style="font-size:1.5rem"></i>Manage Users
                </a>
            </div>
            <div class="col-md-3 col-6">
                <a href="tables.php" class="btn btn-coffee w-100 py-3">
                    <i class="fas fa-chair d-block mb-1" style="font-size:1.5rem"></i>Manage Tables
                </a>
            </div>
            <div class="col-md-3 col-6">
                <a href="drinks.php" class="btn btn-coffee w-100 py-3">
                    <i class="fas fa-mug-hot d-block mb-1" style="font-size:1.5rem"></i>Manage Drinks
                </a>
            </div>
            <div class="col-md-3 col-6">
                <a href="reports.php" class="btn btn-coffee w-100 py-3">
                    <i class="fas fa-chart-bar d-block mb-1" style="font-size:1.5rem"></i>View Reports
                </a>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="card-coffee">
            <div class="card-header"><i class="fas fa-receipt me-2"></i>Recent Orders</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                <table class="table table-coffee mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Table</th>
                            <th>Waiter</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No orders yet</td></tr>
                        <?php else: foreach ($recent as $o): ?>
                        <tr>
                            <td class="ps-3 fw-bold">#<?= $o['id'] ?></td>
                            <td><?= htmlspecialchars($o['table_name']) ?></td>
                            <td><?= htmlspecialchars($o['waiter_name']) ?></td>
                            <td class="fw-semibold">$<?= number_format($o['total'], 2) ?></td>
                            <td>
                                <span class="badge-<?= $o['status'] ?>"><?= ucfirst($o['status']) ?></span>
                            </td>
                            <td class="text-muted small"><?= date('M d, H:i', strtotime($o['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>
