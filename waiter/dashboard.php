<?php
require_once '../includes/auth.php';
if ($_SESSION['role'] !== 'waiter') { header("Location: ../login.php"); exit; }
require_once '../config.php';

$msg = '';
$selected_table_id = isset($_GET['table']) ? (int)$_GET['table'] : null;

// ── ADD ITEM ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    $table_id = (int)$_POST['table_id'];
    $drink_id = (int)$_POST['drink_id'];
    $qty      = max(1, (int)$_POST['quantity']);

    // Get or create pending order for this table
    $stmt = $pdo->prepare("SELECT id FROM orders WHERE table_id=? AND status='pending' LIMIT 1");
    $stmt->execute([$table_id]);
    $order = $stmt->fetch();

    if (!$order) {
        $pdo->prepare("INSERT INTO orders (table_id, waiter_id, status, total) VALUES (?,?,'pending',0)")
            ->execute([$table_id, $_SESSION['user_id']]);
        $order_id = $pdo->lastInsertId();
        $pdo->prepare("UPDATE `tables` SET status='occupied' WHERE id=?")->execute([$table_id]);
    } else {
        $order_id = $order['id'];
    }

    // Get drink price
    $drink = $pdo->prepare("SELECT price FROM drinks WHERE id=?");
    $drink->execute([$drink_id]);
    $drink = $drink->fetch();

    // Check if drink already in order — if yes, increment qty
    $existing = $pdo->prepare("SELECT id FROM order_items WHERE order_id=? AND drink_id=?");
    $existing->execute([$order_id, $drink_id]);
    $existing = $existing->fetch();

    if ($existing) {
        $pdo->prepare("UPDATE order_items SET quantity = quantity + ? WHERE id=?")
            ->execute([$qty, $existing['id']]);
    } else {
        $pdo->prepare("INSERT INTO order_items (order_id, drink_id, quantity, price) VALUES (?,?,?,?)")
            ->execute([$order_id, $drink_id, $qty, $drink['price']]);
    }

    // Recalculate total
    $total = $pdo->prepare("SELECT COALESCE(SUM(price*quantity),0) FROM order_items WHERE order_id=?");
    $total->execute([$order_id]);
    $pdo->prepare("UPDATE orders SET total=? WHERE id=?")->execute([$total->fetchColumn(), $order_id]);

    header("Location: dashboard.php?table=$table_id&added=1");
    exit;
}

// ── REMOVE ITEM ─────────────────────────────────────────────────────────
if (isset($_GET['remove']) && $selected_table_id) {
    $item_id = (int)$_GET['remove'];

    // Find order
    $row = $pdo->prepare("SELECT order_id FROM order_items WHERE id=?");
    $row->execute([$item_id]);
    $row = $row->fetch();

    if ($row) {
        $pdo->prepare("DELETE FROM order_items WHERE id=?")->execute([$item_id]);

        // Recalculate total
        $total = $pdo->prepare("SELECT COALESCE(SUM(price*quantity),0) FROM order_items WHERE order_id=?");
        $total->execute([$row['order_id']]);
        $pdo->prepare("UPDATE orders SET total=? WHERE id=?")->execute([$total->fetchColumn(), $row['order_id']]);

        // If order is empty, remove it and free table
        $cnt = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE order_id=?");
        $cnt->execute([$row['order_id']]);
        if ($cnt->fetchColumn() == 0) {
            $pdo->prepare("DELETE FROM orders WHERE id=?")->execute([$row['order_id']]);
            $pdo->prepare("UPDATE `tables` SET status='available' WHERE id=?")->execute([$selected_table_id]);
        }
    }

    header("Location: dashboard.php?table=$selected_table_id");
    exit;
}

// ── DATA ────────────────────────────────────────────────────────────────
$tables = $pdo->query("SELECT * FROM `tables` ORDER BY id")->fetchAll();
$drinks = $pdo->query("SELECT * FROM drinks ORDER BY name")->fetchAll();

$current_order = null;
$order_items   = [];
$selected_table_data = null;

if ($selected_table_id) {
    $st = $pdo->prepare("SELECT * FROM `tables` WHERE id=?");
    $st->execute([$selected_table_id]);
    $selected_table_data = $st->fetch();

    $stmt = $pdo->prepare("SELECT * FROM orders WHERE table_id=? AND status='pending' LIMIT 1");
    $stmt->execute([$selected_table_id]);
    $current_order = $stmt->fetch();

    if ($current_order) {
        $stmt = $pdo->prepare("
            SELECT oi.*, d.name AS drink_name, d.image
            FROM order_items oi
            JOIN drinks d ON oi.drink_id = d.id
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$current_order['id']]);
        $order_items = $stmt->fetchAll();
    }
}

$added = isset($_GET['added']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waiter - Coffee Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="dashboard">
<?php include '../includes/sidebar_waiter.php'; ?>
<div class="main-content">
    <div class="topbar">
        <h4><i class="fas fa-clipboard-list me-2 text-muted"></i>Take Order</h4>
        <span class="user-info"><i class="fas fa-user-circle me-1"></i><?= htmlspecialchars($_SESSION['name']) ?></span>
    </div>
    <div class="page-content">

        <?php if ($added): ?>
        <div class="alert alert-success alert-auto">
            <i class="fas fa-check-circle me-2"></i>Item added to order!
        </div>
        <?php endif; ?>

        <div class="row g-4">

            <!-- LEFT: Tables -->
            <div class="col-lg-3">
                <div class="card-coffee">
                    <div class="card-header"><i class="fas fa-chair me-2"></i>Select Table</div>
                    <div class="card-body">
                        <div class="row g-2">
                            <?php foreach ($tables as $t): ?>
                            <div class="col-6">
                                <a href="dashboard.php?table=<?= $t['id'] ?>"
                                   class="table-btn <?= $t['status'] ?> <?= ($selected_table_id == $t['id']) ? 'active-table' : '' ?>">
                                    <i class="fas fa-chair"></i>
                                    <span><?= htmlspecialchars($t['name']) ?></span>
                                    <small style="font-size:.72rem;font-weight:400">
                                        <?= $t['status'] === 'occupied' ? 'Has Order' : 'Free' ?>
                                    </small>
                                </a>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MIDDLE: Drinks Menu -->
            <div class="col-lg-5">
                <?php if ($selected_table_id && $selected_table_data): ?>
                <div class="card-coffee">
                    <div class="card-header">
                        <i class="fas fa-mug-hot me-2"></i>Menu — <?= htmlspecialchars($selected_table_data['name']) ?>
                    </div>
                    <div class="card-body" style="max-height:70vh;overflow-y:auto">
                        <div class="row g-3">
                            <?php foreach ($drinks as $d): ?>
                            <div class="col-sm-6 col-6">
                                <form method="POST">
                                    <input type="hidden" name="table_id" value="<?= $selected_table_id ?>">
                                    <input type="hidden" name="drink_id" value="<?= $d['id'] ?>">
                                    <div class="drink-card" onclick="this.closest('form').requestSubmit()">
                                        <?php if ($d['image'] && file_exists('../uploads/drinks/'.$d['image'])): ?>
                                            <img src="../uploads/drinks/<?= htmlspecialchars($d['image']) ?>"
                                                 class="drink-img" alt="">
                                        <?php else: ?>
                                            <div class="drink-img-placeholder"><i class="fas fa-mug-hot"></i></div>
                                        <?php endif; ?>
                                        <div class="drink-info">
                                            <div class="drink-name"><?= htmlspecialchars($d['name']) ?></div>
                                            <div class="drink-price">$<?= number_format($d['price'],2) ?></div>
                                            <div class="d-flex align-items-center gap-1 mt-2">
                                                <button type="button" class="btn btn-sm btn-outline-secondary qty-btn"
                                                        data-action="dec" data-target="qty_<?= $d['id'] ?>">−</button>
                                                <input type="number" name="quantity" id="qty_<?= $d['id'] ?>"
                                                       class="form-control form-control-sm text-center"
                                                       value="1" min="1" max="20"
                                                       style="width:50px" onclick="event.stopPropagation()">
                                                <button type="button" class="btn btn-sm btn-outline-secondary qty-btn"
                                                        data-action="inc" data-target="qty_<?= $d['id'] ?>">+</button>
                                            </div>
                                        </div>
                                        <button type="submit" name="add_item"
                                                class="btn btn-coffee w-100 rounded-0"
                                                onclick="event.stopPropagation()">
                                            <i class="fas fa-plus me-1"></i>Add
                                        </button>
                                    </div>
                                </form>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="card-coffee h-100">
                    <div class="card-body d-flex flex-column align-items-center justify-content-center py-5">
                        <i class="fas fa-chair fa-4x mb-3" style="color:var(--coffee-light)"></i>
                        <h5 class="text-muted">Select a table to start an order</h5>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- RIGHT: Current Order -->
            <div class="col-lg-4">
                <div class="card-coffee">
                    <div class="card-header">
                        <i class="fas fa-receipt me-2"></i>
                        <?php if ($selected_table_data): ?>
                            Order — <?= htmlspecialchars($selected_table_data['name']) ?>
                        <?php else: ?>
                            Current Order
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if ($current_order && !empty($order_items)): ?>
                        <div class="order-panel">
                            <?php $total = 0; foreach ($order_items as $item):
                                $subtotal = $item['price'] * $item['quantity'];
                                $total += $subtotal;
                            ?>
                            <div class="order-item">
                                <div>
                                    <div class="fw-semibold small"><?= htmlspecialchars($item['drink_name']) ?></div>
                                    <div class="text-muted" style="font-size:.8rem">
                                        <?= $item['quantity'] ?> × $<?= number_format($item['price'],2) ?>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold" style="color:var(--coffee-primary)">
                                        $<?= number_format($subtotal,2) ?>
                                    </span>
                                    <a href="?table=<?= $selected_table_id ?>&remove=<?= $item['id'] ?>"
                                       class="btn btn-sm btn-outline-danger py-0 px-1"
                                       onclick="return confirm('Remove item?')">
                                        <i class="fas fa-times" style="font-size:.75rem"></i>
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <div class="order-total d-flex justify-content-between">
                                <span>Total</span>
                                <span>$<?= number_format($total,2) ?></span>
                            </div>
                        </div>
                        <div class="mt-3 text-center">
                            <div class="badge bg-success px-3 py-2">
                                <i class="fas fa-check me-1"></i>Order sent to Cashier
                            </div>
                            <p class="text-muted small mt-2 mb-0">
                                Cashier will handle payment
                            </p>
                        </div>
                        <?php elseif ($selected_table_id): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-shopping-cart fa-3x mb-3" style="color:var(--coffee-light)"></i>
                            <p class="text-muted">No items yet.<br>Click drinks to add them.</p>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-arrow-left fa-2x mb-3" style="color:var(--coffee-light)"></i>
                            <p class="text-muted">Select a table first</p>
                        </div>
                        <?php endif; ?>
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
