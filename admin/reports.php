<?php
require_once '../includes/auth.php';
if ($_SESSION['role'] !== 'admin') { header("Location: ../login.php"); exit; }
require_once '../config.php';

// Date filter
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

// Summary stats
$total_orders  = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE DATE(created_at) BETWEEN ? AND ?");
$total_orders->execute([$from, $to]);
$total_orders = $total_orders->fetchColumn();

$paid_orders = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE DATE(paid_at) BETWEEN ? AND ?");
$paid_orders->execute([$from, $to]);
$paid_orders = $paid_orders->fetchColumn();

$revenue = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM payments WHERE DATE(paid_at) BETWEEN ? AND ?");
$revenue->execute([$from, $to]);
$revenue = $revenue->fetchColumn();

$avg_order = $paid_orders > 0 ? $revenue / $paid_orders : 0;

// Top drinks
$top_drinks = $pdo->prepare("
    SELECT d.name, SUM(oi.quantity) as total_qty, SUM(oi.quantity * oi.price) as total_revenue
    FROM order_items oi
    JOIN drinks d ON oi.drink_id = d.id
    JOIN orders o ON oi.order_id = o.id
    WHERE DATE(o.created_at) BETWEEN ? AND ? AND o.status = 'paid'
    GROUP BY d.id, d.name
    ORDER BY total_qty DESC
    LIMIT 8
");
$top_drinks->execute([$from, $to]);
$top_drinks = $top_drinks->fetchAll();

// Daily revenue
$daily = $pdo->prepare("
    SELECT DATE(paid_at) as day, SUM(total) as revenue, COUNT(*) as orders
    FROM payments
    WHERE DATE(paid_at) BETWEEN ? AND ?
    GROUP BY DATE(paid_at)
    ORDER BY day ASC
");
$daily->execute([$from, $to]);
$daily = $daily->fetchAll();

// Payments history
$payments = $pdo->prepare("
    SELECT p.*, o.id as order_id, t.name as table_name, u.name as cashier_name
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    JOIN `tables` t ON o.table_id = t.id
    JOIN users u ON p.cashier_id = u.id
    WHERE DATE(p.paid_at) BETWEEN ? AND ?
    ORDER BY p.paid_at DESC
    LIMIT 50
");
$payments->execute([$from, $to]);
$payments = $payments->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Coffee Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="dashboard">
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main-content">
    <div class="topbar">
        <h4><i class="fas fa-chart-bar me-2 text-muted"></i>Reports</h4>
        <span class="user-info"><i class="fas fa-user-circle me-1"></i><?= htmlspecialchars($_SESSION['name']) ?></span>
    </div>
    <div class="page-content">

        <!-- Date Filter -->
        <div class="card-coffee mb-4">
            <div class="card-body py-3">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-muted">FROM</label>
                        <input type="date" name="from" class="form-control" value="<?= $from ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-muted">TO</label>
                        <input type="date" name="to" class="form-control" value="<?= $to ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-coffee w-100">
                            <i class="fas fa-filter me-1"></i>Filter
                        </button>
                    </div>
                    <div class="col-md-2">
                        <a href="reports.php" class="btn btn-outline-secondary w-100">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary Stats -->
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="icon"><i class="fas fa-receipt"></i></div>
                    <h3><?= $total_orders ?></h3>
                    <p>Total Orders</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card" style="border-color:#10b981">
                    <div class="icon" style="background:#d1fae5;color:#10b981"><i class="fas fa-check-circle"></i></div>
                    <h3><?= $paid_orders ?></h3>
                    <p>Paid Orders</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card" style="border-color:#3b82f6">
                    <div class="icon" style="background:#dbeafe;color:#3b82f6"><i class="fas fa-dollar-sign"></i></div>
                    <h3>$<?= number_format($revenue, 2) ?></h3>
                    <p>Total Revenue</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card" style="border-color:#f59e0b">
                    <div class="icon" style="background:#fffbeb;color:#f59e0b"><i class="fas fa-calculator"></i></div>
                    <h3>$<?= number_format($avg_order, 2) ?></h3>
                    <p>Avg Order Value</p>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <!-- Daily Revenue -->
            <div class="col-md-6">
                <div class="card-coffee">
                    <div class="card-header"><i class="fas fa-calendar-alt me-2"></i>Daily Revenue</div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height:300px;overflow-y:auto">
                        <table class="table table-coffee mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-3">Date</th>
                                    <th>Orders</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($daily)): ?>
                                <tr><td colspan="3" class="text-center py-3 text-muted">No data</td></tr>
                                <?php else: foreach ($daily as $d): ?>
                                <tr>
                                    <td class="ps-3"><?= date('M d, Y', strtotime($d['day'])) ?></td>
                                    <td><?= $d['orders'] ?></td>
                                    <td class="fw-bold text-success">$<?= number_format($d['revenue'], 2) ?></td>
                                </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Drinks -->
            <div class="col-md-6">
                <div class="card-coffee">
                    <div class="card-header"><i class="fas fa-star me-2"></i>Top Selling Drinks</div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height:300px;overflow-y:auto">
                        <table class="table table-coffee mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-3">Drink</th>
                                    <th>Qty Sold</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($top_drinks)): ?>
                                <tr><td colspan="3" class="text-center py-3 text-muted">No data</td></tr>
                                <?php else: foreach ($top_drinks as $d): ?>
                                <tr>
                                    <td class="ps-3 fw-semibold"><?= htmlspecialchars($d['name']) ?></td>
                                    <td><?= $d['total_qty'] ?></td>
                                    <td class="fw-bold text-success">$<?= number_format($d['total_revenue'], 2) ?></td>
                                </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment History -->
        <div class="card-coffee">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-history me-2"></i>Payment History</span>
                <button class="btn btn-sm btn-light no-print" onclick="window.print()">
                    <i class="fas fa-print me-1"></i>Print
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                <table class="table table-coffee mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Order</th>
                            <th>Table</th>
                            <th>Cashier</th>
                            <th>Total</th>
                            <th>Paid At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No payments found</td></tr>
                        <?php else: foreach ($payments as $p): ?>
                        <tr>
                            <td class="ps-3"><?= $p['id'] ?></td>
                            <td>#<?= $p['order_id'] ?></td>
                            <td><?= htmlspecialchars($p['table_name']) ?></td>
                            <td><?= htmlspecialchars($p['cashier_name']) ?></td>
                            <td class="fw-bold text-success">$<?= number_format($p['total'], 2) ?></td>
                            <td class="text-muted small"><?= date('M d Y, H:i', strtotime($p['paid_at'])) ?></td>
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
