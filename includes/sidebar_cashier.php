<?php $p = basename($_SERVER['PHP_SELF']); ?>
<div class="sidebar">
    <div class="sidebar-brand">
        <i class="fas fa-coffee"></i>
        <h5>Coffee Shop</h5>
        <small>Cashier Panel</small>
    </div>
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="<?= $p==='dashboard.php'?'active':'' ?>">
            <i class="fas fa-cash-register"></i><span>Payments</span>
        </a>
    </nav>
    <div class="sidebar-footer">
        <a href="../logout.php">
            <i class="fas fa-sign-out-alt"></i><span>Logout</span>
        </a>
    </div>
</div>
