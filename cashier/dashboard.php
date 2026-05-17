<?php
require_once '../includes/auth.php';
if ($_SESSION['role'] !== 'cashier') { header("Location: ../login.php"); exit; }
require_once '../config.php';

$msg = '';

// ── PROCESS PAYMENT ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_order'])) {
    $order_id = (int)$_POST['order_id'];

    // Get order total
    $order = $pdo->prepare("SELECT * FROM orders WHERE id=? AND status='pending'");
    $order->execute([$order_id]);
    $order = $order->fetch();

    if ($order) {
        // Insert payment record
        $pdo->prepare("INSERT INTO payments (order_id, cashier_id, total) VALUES (?,?,?)")
            ->execute([$order_id, $_SESSION['user_id'], $order['total']]);

        // Mark order as paid
        $pdo->prepare("UPDATE orders SET status='paid' WHERE id=?")->execute([$order_id]);

        // Free the table
        $pdo->prepare("UPDATE `tables` SET status='available' WHERE id=?")->execute([$order['table_id']]);

        $msg = '<div class="alert alert-success alert-auto"><i class="fas fa-check-circle me-2"></i>Payment received! Table is now free.</div>';
    }
}

// ── PENDING ORDERS ───────────────────────────────────────────────────────
$pending_orders = $pdo->query("
    SELECT o.*, t.name AS table_name, u.name AS waiter_name
    FROM orders o
    JOIN `tables` t ON o.table_id = t.id
    JOIN users u ON o.waiter_id = u.id
    WHERE o.status = 'pending'
    ORDER BY o.created_at ASC
")->fetchAll();

// Get items for each order
$order_items_map = [];
foreach ($pending_orders as $o) {
    $stmt = $pdo->prepare("
        SELECT oi.*, d.name AS drink_name
        FROM order_items oi
        JOIN drinks d ON oi.drink_id = d.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$o['id']]);
    $order_items_map[$o['id']] = $stmt->fetchAll();
}

// Today's stats
$today_count = $pdo->query("SELECT COUNT(*) FROM payments WHERE DATE(paid_at)=CURDATE()")->fetchColumn();
$today_rev   = $pdo->query("SELECT COALESCE(SUM(total),0) FROM payments WHERE DATE(paid_at)=CURDATE()")->fetchColumn();

// Recent payments
$recent_payments = $pdo->query("
    SELECT p.*, o.id as order_id, t.name as table_name
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    JOIN `tables` t ON o.table_id = t.id
    WHERE DATE(p.paid_at)=CURDATE()
    ORDER BY p.paid_at DESC
    LIMIT 10
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier - Coffee Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="dashboard">
<?php include '../includes/sidebar_cashier.php'; ?>
<div class="main-content">
    <div class="topbar">
        <h4><i class="fas fa-cash-register me-2 text-muted"></i>Cashier — Payments</h4>
        <span class="user-info"><i class="fas fa-user-circle me-1"></i><?= htmlspecialchars($_SESSION['name']) ?></span>
    </div>
    <div class="page-content">

        <?= $msg ?>

        <!-- Today Stats -->
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-6">
                <div class="stat-card" style="border-color:#f59e0b">
                    <div class="icon" style="background:#fffbeb;color:#f59e0b">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3><?= count($pending_orders) ?></h3>
                    <p>Pending Orders</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card" style="border-color:#10b981">
                    <div class="icon" style="background:#d1fae5;color:#10b981">
                        <i class="fas fa-check"></i>
                    </div>
                    <h3><?= $today_count ?></h3>
                    <p>Paid Today</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card" style="border-color:#3b82f6">
                    <div class="icon" style="background:#dbeafe;color:#3b82f6">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <h3>$<?= number_format($today_rev, 2) ?></h3>
                    <p>Today Revenue</p>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="icon"><i class="fas fa-sync-alt"></i></div>
                    <h3 class="fs-6 pt-2">Auto-refresh</h3>
                    <p>Every 30 sec</p>
                </div>
            </div>
        </div>

        <div class="row g-4">

            <!-- Pending Orders -->
            <div class="col-lg-8">
                <div class="card-coffee">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-clock me-2"></i>Pending Orders</span>
                        <?php if (!empty($pending_orders)): ?>
                        <span class="badge bg-warning text-dark"><?= count($pending_orders) ?> waiting</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($pending_orders)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-check-circle fa-3x mb-3 text-success d-block"></i>
                            All caught up! No pending orders.
                        </div>
                        <?php else: foreach ($pending_orders as $o):
                            $items = $order_items_map[$o['id']] ?? [];
                        ?>
                        <div class="p-4 border-bottom">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <h5 class="mb-1 fw-bold" style="color:var(--coffee-dark)">
                                        <i class="fas fa-chair me-2" style="color:var(--coffee-primary)"></i>
                                        <?= htmlspecialchars($o['table_name']) ?>
                                        <span class="text-muted fw-normal small ms-2">#<?= $o['id'] ?></span>
                                    </h5>
                                    <div class="text-muted small">
                                        <i class="fas fa-user me-1"></i><?= htmlspecialchars($o['waiter_name']) ?>
                                        &nbsp;&bull;&nbsp;
                                        <i class="fas fa-clock me-1"></i><?= date('H:i', strtotime($o['created_at'])) ?>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold fs-5" style="color:var(--coffee-primary)">
                                        $<?= number_format($o['total'], 2) ?>
                                    </div>
                                    <span class="badge-pending">Pending</span>
                                </div>
                            </div>

                            <!-- Order Items -->
                            <div class="order-panel mb-3">
                                <?php foreach ($items as $item): ?>
                                <div class="order-item">
                                    <span><?= htmlspecialchars($item['drink_name']) ?>
                                        <span class="text-muted">× <?= $item['quantity'] ?></span>
                                    </span>
                                    <span class="fw-semibold">$<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                                </div>
                                <?php endforeach; ?>
                                <div class="order-total d-flex justify-content-between">
                                    <span>Total</span>
                                    <span>$<?= number_format($o['total'], 2) ?></span>
                                </div>
                            </div>

                            <!-- Pay Button -->
                            <form method="POST">
                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                <button type="submit" name="pay_order"
                                        class="btn btn-coffee px-4"
                                        onclick="return confirm('Confirm payment of $<?= number_format($o['total'],2) ?> for <?= htmlspecialchars($o['table_name']) ?>?')">
                                    <i class="fas fa-dollar-sign me-2"></i>
                                    Collect $<?= number_format($o['total'], 2) ?>
                                </button>
                            </form>
                        </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
            </div>

            <!-- Today's Payment History -->
            <div class="col-lg-4">
                <div class="card-coffee">
                    <div class="card-header"><i class="fas fa-history me-2"></i>Today's Payments</div>
                    <div class="card-body p-0" style="max-height:500px;overflow-y:auto">
                        <?php if (empty($recent_payments)): ?>
                        <div class="text-center py-4 text-muted small">No payments today yet</div>
                        <?php else: foreach ($recent_payments as $p): ?>
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <div>
                                <div class="fw-semibold small"><?= htmlspecialchars($p['table_name']) ?></div>
                                <div class="text-muted" style="font-size:.78rem">
                                    <?= date('H:i', strtotime($p['paid_at'])) ?>
                                </div>
                            </div>
                            <span class="fw-bold" style="color:#10b981">
                                $<?= number_format($p['total'],2) ?>
                            </span>
                        </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>
// Auto-refresh every 30 seconds to pick up new orders
setTimeout(function(){ location.reload(); }, 30000);
</script>
</body>
</html>
