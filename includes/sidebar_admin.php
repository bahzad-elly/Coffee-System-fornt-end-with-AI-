<?php $p = basename($_SERVER['PHP_SELF']); ?>
<div class="sidebar">
    <div class="sidebar-brand">
        <i class="fas fa-coffee"></i>
        <h5>Coffee Shop</h5>
        <small>Admin Panel</small>
    </div>
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="<?= $p==='dashboard.php'?'active':'' ?>">
            <i class="fas fa-tachometer-alt"></i><span>Dashboard</span>
        </a>
        <a href="users.php" class="<?= $p==='users.php'?'active':'' ?>">
            <i class="fas fa-users"></i><span>Users</span>
        </a>
        <a href="tables.php" class="<?= $p==='tables.php'?'active':'' ?>">
            <i class="fas fa-chair"></i><span>Tables</span>
        </a>
        <a href="drinks.php" class="<?= $p==='drinks.php'?'active':'' ?>">
            <i class="fas fa-mug-hot"></i><span>Drinks</span>
        </a>
        <a href="reports.php" class="<?= $p==='reports.php'?'active':'' ?>">
            <i class="fas fa-chart-bar"></i><span>Reports</span>
        </a>
    </nav>
    <div class="sidebar-footer">
        <a href="../logout.php">
            <i class="fas fa-sign-out-alt"></i><span>Logout</span>
        </a>
    </div>
</div>
