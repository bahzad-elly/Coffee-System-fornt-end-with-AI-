<?php
require_once '../includes/auth.php';
if ($_SESSION['role'] !== 'admin') { header("Location: ../login.php"); exit; }
require_once '../config.php';

$upload_dir = '../uploads/drinks/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_drink'])) {
    $name  = trim($_POST['name']);
    $price = (float)$_POST['price'];
    $image = null;

    if (!empty($_FILES['image']['name'])) {
        $ext      = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed  = ['jpg','jpeg','png','gif','webp'];
        if (in_array($ext, $allowed)) {
            $filename = uniqid('drink_') . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename)) {
                $image = $filename;
            }
        } else {
            $msg = '<div class="alert alert-danger alert-auto">Only JPG, PNG, GIF, WEBP allowed.</div>';
        }
    }

    if (!$msg) {
        $pdo->prepare("INSERT INTO drinks (name, price, image) VALUES (?,?,?)")
            ->execute([$name, $price, $image]);
        $msg = '<div class="alert alert-success alert-auto">Drink added!</div>';
    }
}

if (isset($_GET['delete'])) {
    $id   = (int)$_GET['delete'];
    $row  = $pdo->prepare("SELECT image FROM drinks WHERE id=?");
    $row->execute([$id]);
    $row  = $row->fetch();
    if ($row && $row['image'] && file_exists($upload_dir . $row['image'])) {
        unlink($upload_dir . $row['image']);
    }
    $pdo->prepare("DELETE FROM drinks WHERE id=?")->execute([$id]);
    $msg = '<div class="alert alert-success alert-auto">Drink deleted.</div>';
}

$drinks = $pdo->query("SELECT * FROM drinks ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Drinks - Coffee Shop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="dashboard">
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main-content">
    <div class="topbar">
        <h4><i class="fas fa-mug-hot me-2 text-muted"></i>Manage Drinks</h4>
        <span class="user-info"><i class="fas fa-user-circle me-1"></i><?= htmlspecialchars($_SESSION['name']) ?></span>
    </div>
    <div class="page-content">
        <?= $msg ?>
        <div class="row g-4">

            <!-- Add Drink Form -->
            <div class="col-lg-4">
                <div class="card-coffee">
                    <div class="card-header"><i class="fas fa-plus-circle me-2"></i>Add New Drink</div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-muted">DRINK NAME</label>
                                <input type="text" name="name" class="form-control"
                                       placeholder="e.g. Espresso" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold text-muted">PRICE ($)</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" name="price" class="form-control"
                                           step="0.01" min="0" placeholder="0.00" required>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label small fw-semibold text-muted">IMAGE (optional)</label>
                                <input type="file" name="image" id="drink_image"
                                       class="form-control" accept="image/*">
                                <img id="img_preview" src="#" alt="Preview"
                                     style="display:none;width:100%;height:140px;object-fit:cover;border-radius:10px;margin-top:10px">
                            </div>
                            <button type="submit" name="add_drink" class="btn btn-coffee w-100">
                                <i class="fas fa-plus me-2"></i>Add Drink
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Drinks Grid -->
            <div class="col-lg-8">
                <div class="card-coffee">
                    <div class="card-header">
                        <i class="fas fa-list me-2"></i>All Drinks
                        <span class="badge bg-light text-dark ms-2"><?= count($drinks) ?></span>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <?php foreach ($drinks as $d): ?>
                            <div class="col-sm-4 col-6">
                                <div class="drink-card">
                                    <?php if ($d['image'] && file_exists($upload_dir . $d['image'])): ?>
                                        <img src="../uploads/drinks/<?= htmlspecialchars($d['image']) ?>"
                                             class="drink-img" alt="<?= htmlspecialchars($d['name']) ?>">
                                    <?php else: ?>
                                        <div class="drink-img-placeholder">
                                            <i class="fas fa-mug-hot"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="drink-info">
                                        <div class="drink-name"><?= htmlspecialchars($d['name']) ?></div>
                                        <div class="drink-price">$<?= number_format($d['price'],2) ?></div>
                                        <div class="mt-2">
                                            <a href="?delete=<?= $d['id'] ?>"
                                               class="btn btn-sm btn-danger confirm-delete w-100">
                                                <i class="fas fa-trash me-1"></i>Delete
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php if (empty($drinks)): ?>
                            <div class="col-12 text-center py-4 text-muted">
                                <i class="fas fa-mug-hot fa-3x mb-3 d-block"></i>No drinks yet. Add one!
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
