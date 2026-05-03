<?php
$userName  = $_SESSION['user_name']  ?? 'User';
$userEmail = $_SESSION['user_email'] ?? '';
$initials  = strtoupper(substr($userName, 0, 1));
?>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <i class="fas fa-wallet"></i>
        <div>
            <span>ExpenseTracker</span>
            <small>Personal Finance</small>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-title">Main</div>
        <a href="dashboard.php" class="nav-item <?= isActive('dashboard.php') ?>">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="expenses.php" class="nav-item <?= isActive('expenses.php') ?>">
            <i class="fas fa-list"></i> Expenses
        </a>
        <a href="add_expense.php" class="nav-item <?= isActive('add_expense.php') ?>">
            <i class="fas fa-plus-circle"></i> Add Expense
        </a>

        <div class="nav-section-title">Finance</div>
        <a href="budget.php" class="nav-item <?= isActive('budget.php') ?>">
            <i class="fas fa-piggy-bank"></i> Budget
        </a>
        <a href="reports.php" class="nav-item <?= isActive('reports.php') ?>">
            <i class="fas fa-chart-bar"></i> Reports
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><?= htmlspecialchars($initials) ?></div>
            <div class="user-details">
                <div class="name"><?= htmlspecialchars($userName) ?></div>
                <div class="email"><?= htmlspecialchars($userEmail) ?></div>
            </div>
        </div>
    </div>
</aside>
