<?php
require_once 'includes/header.php';
requireLogin();
require_once 'db.php';

$uid     = $_SESSION['user_id'];
$month   = $_GET['month'] ?? date('Y-m');
$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = $_POST['amount'] ?? '';
    $m      = $_POST['month'] ?? $month;

    if (!$amount || !is_numeric($amount) || $amount <= 0) {
        $error = 'Please enter a valid budget amount.';
    } else {
        $pdo->prepare('INSERT INTO budgets (user_id, month, amount) VALUES (?,?,?) ON DUPLICATE KEY UPDATE amount=?')
            ->execute([$uid, $m, $amount, $amount]);
        $success = 'Budget saved for ' . $m . '.';
        $month = $m;
    }
}

// Load budget for selected month
$budgetStmt = $pdo->prepare('SELECT amount FROM budgets WHERE user_id=? AND month=?');
$budgetStmt->execute([$uid, $month]);
$budget = $budgetStmt->fetchColumn();

// Spending for selected month
$spentStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE user_id=? AND DATE_FORMAT(date,"%Y-%m")=?');
$spentStmt->execute([$uid, $month]);
$spent = $spentStmt->fetchColumn();

// All budgets history
$histStmt = $pdo->prepare('SELECT b.month, b.amount, COALESCE(SUM(e.amount),0) as spent FROM budgets b LEFT JOIN expenses e ON e.user_id=b.user_id AND DATE_FORMAT(e.date,"%Y-%m")=b.month WHERE b.user_id=? GROUP BY b.month, b.amount ORDER BY b.month DESC');
$histStmt->execute([$uid]);
$history = $histStmt->fetchAll();

$pct   = $budget > 0 ? min(($spent / $budget) * 100, 100) : 0;
$cls   = $pct >= 100 ? 'over' : ($pct >= 80 ? 'warn' : 'safe');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budget – ExpenseTracker</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="app-layout">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        <header class="topbar">
            <div class="topbar-left">
                <button class="sidebar-toggle" id="sidebarToggle"><i class="fas fa-bars"></i></button>
                <h2>Budget</h2>
                <p>Set and track monthly budgets</p>
            </div>
            <div class="topbar-right">
                <button class="dark-toggle" id="darkToggle" onclick="toggleDark()"></button>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </header>

        <main class="page-content">
            <?php if ($error): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;" class="budget-top">
                <!-- Set Budget -->
                <div class="form-card" style="max-width:none;">
                    <h2><i class="fas fa-piggy-bank"></i> Set Monthly Budget</h2>
                    <form method="POST">
                        <div class="form-group">
                            <label>Month</label>
                            <input type="month" name="month" value="<?= htmlspecialchars($month) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Budget Amount ($)</label>
                            <input type="number" name="amount" step="0.01" min="1" placeholder="e.g. 1500.00"
                                   value="<?= htmlspecialchars($budget ?: '') ?>" required>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Budget</button>
                    </form>
                </div>

                <!-- Current Status -->
                <div class="form-card" style="max-width:none;">
                    <h2><i class="fas fa-chart-bar"></i> <?= $month ?> Status</h2>
                    <?php if ($budget): ?>
                        <div style="margin-bottom:16px;">
                            <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                                <span style="font-size:0.9rem;color:var(--text-muted);">Spent</span>
                                <span style="font-weight:700;"><?= formatMoney($spent) ?> / <?= formatMoney($budget) ?></span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill <?= $cls ?>" style="width:<?= $pct ?>%"></div>
                            </div>
                            <div style="margin-top:8px;font-size:0.85rem;color:var(--text-muted);"><?= round($pct) ?>% used</div>
                        </div>
                        <?php if ($pct >= 100): ?>
                            <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> Over budget by <?= formatMoney($spent - $budget) ?>!</div>
                        <?php elseif ($pct >= 80): ?>
                            <div class="alert alert-warning"><i class="fas fa-exclamation-circle"></i> Approaching limit — <?= formatMoney($budget - $spent) ?> remaining.</div>
                        <?php else: ?>
                            <div class="alert alert-success"><i class="fas fa-check-circle"></i> On track — <?= formatMoney($budget - $spent) ?> remaining.</div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="empty-state"><i class="fas fa-piggy-bank"></i><p>No budget set for this month.</p></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- History -->
            <?php if ($history): ?>
            <div class="table-card">
                <div class="table-card-header">
                    <h3><i class="fas fa-history"></i> Budget History</h3>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr><th>Month</th><th>Budget</th><th>Spent</th><th>Remaining</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($history as $h):
                            $rem  = $h['amount'] - $h['spent'];
                            $hp   = $h['amount'] > 0 ? ($h['spent'] / $h['amount']) * 100 : 0;
                            $hcls = $hp >= 100 ? 'alert-danger' : ($hp >= 80 ? 'alert-warning' : 'alert-success');
                            $hlbl = $hp >= 100 ? 'Over' : ($hp >= 80 ? 'Warning' : 'OK');
                        ?>
                            <tr>
                                <td><?= htmlspecialchars($h['month']) ?></td>
                                <td><?= formatMoney($h['amount']) ?></td>
                                <td><?= formatMoney($h['spent']) ?></td>
                                <td><?= formatMoney(max($rem, 0)) ?></td>
                                <td><span class="alert <?= $hcls ?>" style="padding:4px 10px;margin:0;font-size:0.78rem;"><?= $hlbl ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>
<style>
@media(max-width:768px){.budget-top{grid-template-columns:1fr!important;}}
</style>
<script src="js/app.js"></script>
</body>
</html>
