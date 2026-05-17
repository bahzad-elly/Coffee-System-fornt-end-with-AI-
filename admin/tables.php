<?php
require_once '../includes/auth.php';
if ($_SESSION['role'] !== 'admin') { header("Location: ../login.php"); exit; }
require_once '../config.php';

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_table'])) {
    $name = trim($_POST['name']);
    if ($name) {
        $pdo->prepare("INSERT INTO `tables` (name) VALUES (?)")->execute([$name]);
        $msg = '<div class="alert alert-success alert-auto">Table added!</div>';
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Check if table has pending orders
    $chk = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE table_id=? AND status='pending'");
    $chk->execute([$id]);
    if ($chk->fetchColumn() > 0) {
        $msg = '<div class="alert alert-danger alert-auto">Cannot delete: table has pending orders!</div>';
    } else {
        $pdo->prepare("DELETE FROM `tables` WHERE id=?")->execute([$id]);
        $msg = '<div class="alert alert-success alert-auto">Table deleted.</div>';
    }
}

$tables = $pdo->query("SELECT t.*, (SELECT COUNT(*) FROM orders WHERE table_id=t.id AND status='pending') as pending_orders FROM `tables` t ORDER BY t.id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tables - Coffee Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="dashboard">
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main-content">
    <div class="topbar">
        <h4><i class="fas fa-chair me-2 text-muted"></i>Manage Tables</h4>
        <span class="user-info"><i class="fas fa-user-circle me-1"></i><?= htmlspecialchars($_SESSION['name']) ?></span>
    </div>
    <div class="page-content">
        <?= $msg ?>
        <div class="row g-4">

            <!-- Add Table -->
            <div class="col-lg-4">
                <div class="card-coffee">
                    <div class="card-header"><i class="fas fa-plus-circle me-2"></i>Add New Table</div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-muted">TABLE NAME</label>
                                <input type="text" name="name" class="form-control"
                                       placeholder="e.g. Table 7 or VIP Table" required>
                            </div>
                            <button type="submit" name="add_table" class="btn btn-coffee w-100">
                                <i class="fas fa-plus me-2"></i>Add Table
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Legend -->
                <div class="card-coffee mt-3">
                    <div class="card-body py-3">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <span class="badge bg-success px-3 py-2">Available</span>
                            <span class="text-muted small">Table is free</span>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <span class="badge px-3 py-2" style="background:var(--coffee-primary);color:white">Occupied</span>
                            <span class="text-muted small">Table has active order</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tables Grid -->
            <div class="col-lg-8">
                <div class="card-coffee">
                    <div class="card-header">
                        <i class="fas fa-list me-2"></i>All Tables
                        <span class="badge bg-light text-dark ms-2"><?= count($tables) ?></span>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <?php foreach ($tables as $t): ?>
                            <div class="col-sm-4 col-6">
                                <div class="border rounded-3 p-3 text-center position-relative"
                                     style="border-color:<?= $t['status']==='available'?'#28a745':'var(--coffee-primary)' ?>!important; background:<?= $t['status']==='available'?'#f0fff4':'#fff8ef' ?>">
                                    <i class="fas fa-chair fa-2x mb-2"
                                       style="color:<?= $t['status']==='available'?'#28a745':'var(--coffee-primary)' ?>"></i>
                                    <div class="fw-bold"><?= htmlspecialchars($t['name']) ?></div>
                                    <small class="<?= $t['status']==='available'?'text-success':'text-warning' ?>">
                                        <?= ucfirst($t['status']) ?>
                                    </small>
                                    <?php if ($t['pending_orders'] > 0): ?>
                                    <span class="badge-pending ms-1">Order Active</span>
                                    <?php endif; ?>
                                    <div class="mt-2">
                                        <a href="?delete=<?= $t['id'] ?>"
                                           class="btn btn-sm btn-danger confirm-delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php if (empty($tables)): ?>
                            <div class="col-12 text-center py-4 text-muted">
                                <i class="fas fa-chair fa-3x mb-3 d-block"></i>No tables yet. Add one!
                            </div>
                            <?php endif; ?>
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
