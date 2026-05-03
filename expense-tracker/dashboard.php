<?php
require_once 'includes/header.php';
requireLogin();
require_once 'db.php';

$uid   = $_SESSION['user_id'];
$month = date('Y-m');

// Stats
$totalStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE user_id=? AND DATE_FORMAT(date,"%Y-%m")=?');
$totalStmt->execute([$uid, $month]);
$monthTotal = $totalStmt->fetchColumn();

$allStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE user_id=?');
$allStmt->execute([$uid]);
$allTotal = $allStmt->fetchColumn();

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM expenses WHERE user_id=? AND DATE_FORMAT(date,"%Y-%m")=?');
$countStmt->execute([$uid, $month]);
$monthCount = $countStmt->fetchColumn();

// Budget
$budgetStmt = $pdo->prepare('SELECT amount FROM budgets WHERE user_id=? AND month=?');
$budgetStmt->execute([$uid, $month]);
$budget = $budgetStmt->fetchColumn();

// Category breakdown this month
$catStmt = $pdo->prepare('SELECT category, SUM(amount) as total FROM expenses WHERE user_id=? AND DATE_FORMAT(date,"%Y-%m")=? GROUP BY category ORDER BY total DESC');
$catStmt->execute([$uid, $month]);
$categories = $catStmt->fetchAll();

// Monthly trend (last 6 months)
$trendStmt = $pdo->prepare('SELECT DATE_FORMAT(date,"%Y-%m") as m, SUM(amount) as total FROM expenses WHERE user_id=? AND date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY m ORDER BY m');
$trendStmt->execute([$uid]);
$trend = $trendStmt->fetchAll();

// Recent 5 expenses
$recentStmt = $pdo->prepare('SELECT * FROM expenses WHERE user_id=? ORDER BY date DESC, id DESC LIMIT 5');
$recentStmt->execute([$uid]);
$recent = $recentStmt->fetchAll();

$budgetPct   = $budget > 0 ? min(($monthTotal / $budget) * 100, 100) : 0;
$budgetClass = $budgetPct >= 100 ? 'over' : ($budgetPct >= 80 ? 'warn' : 'safe');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – ExpenseTracker</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="app-layout">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        <header class="topbar">
            <div class="topbar-left">
                <button class="sidebar-toggle" id="sidebarToggle"><i class="fas fa-bars"></i></button>
                <h2>Dashboard</h2>
                <p><?= date('F Y') ?></p>
            </div>
            <div class="topbar-right">
                <button class="dark-toggle" id="darkToggle" onclick="toggleDark()"></button>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </header>

        <main class="page-content">
            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-calendar-alt"></i></div>
                    <div class="stat-info">
                        <div class="label">This Month</div>
                        <div class="value"><?= formatMoney($monthTotal) ?></div>
                        <div class="sub"><?= $monthCount ?> transactions</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-wallet"></i></div>
                    <div class="stat-info">
                        <div class="label">All Time</div>
                        <div class="value"><?= formatMoney($allTotal) ?></div>
                        <div class="sub">Total spent</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-piggy-bank"></i></div>
                    <div class="stat-info">
                        <div class="label">Monthly Budget</div>
                        <div class="value"><?= $budget ? formatMoney($budget) : 'Not set' ?></div>
                        <div class="sub"><?= $budget ? formatMoney(max($budget - $monthTotal, 0)) . ' remaining' : '<a href="budget.php">Set budget</a>' ?></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon red"><i class="fas fa-chart-pie"></i></div>
                    <div class="stat-info">
                        <div class="label">Top Category</div>
                        <div class="value"><?= $categories[0]['category'] ?? '—' ?></div>
                        <div class="sub"><?= isset($categories[0]) ? formatMoney($categories[0]['total']) : 'No data' ?></div>
                    </div>
                </div>
            </div>

            <!-- Budget bar -->
            <?php if ($budget > 0): ?>
            <div class="budget-bar-wrap">
                <div class="bw-header">
                    <span><i class="fas fa-piggy-bank"></i> Budget Usage – <?= date('F Y') ?></span>
                    <span><?= formatMoney($monthTotal) ?> / <?= formatMoney($budget) ?> (<?= round($budgetPct) ?>%)</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill <?= $budgetClass ?>" style="width:<?= $budgetPct ?>%"></div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Charts -->
            <div class="charts-grid">
                <div class="chart-card">
                    <h3><i class="fas fa-chart-line"></i> Monthly Trend</h3>
                    <div class="chart-container">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
                <div class="chart-card">
                    <h3><i class="fas fa-chart-pie"></i> By Category</h3>
                    <div class="chart-container">
                        <canvas id="catChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Recent Expenses -->
            <div class="table-card">
                <div class="table-card-header">
                    <h3><i class="fas fa-clock"></i> Recent Expenses</h3>
                    <a href="expenses.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th><th>Category</th><th>Amount</th><th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($recent): foreach ($recent as $e): ?>
                            <tr>
                                <td><?= htmlspecialchars($e['date']) ?></td>
                                <td>
                                    <span class="category-badge <?= getCategoryClass($e['category']) ?>">
                                        <i class="fas <?= getCategoryIcon($e['category']) ?>"></i>
                                        <?= htmlspecialchars($e['category']) ?>
                                    </span>
                                </td>
                                <td class="amount-cell"><?= formatMoney($e['amount']) ?></td>
                                <td><?= htmlspecialchars($e['description'] ?? '—') ?></td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="4"><div class="empty-state"><i class="fas fa-receipt"></i><p>No expenses yet. <a href="add_expense.php">Add one!</a></p></div></td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="js/app.js"></script>
<script>
const trendLabels = <?= json_encode(array_column($trend, 'm')) ?>;
const trendData   = <?= json_encode(array_map('floatval', array_column($trend, 'total'))) ?>;
const catLabels   = <?= json_encode(array_column($categories, 'category')) ?>;
const catData     = <?= json_encode(array_map('floatval', array_column($categories, 'total'))) ?>;

const palette = ['#6c63ff','#48bb78','#ed8936','#fc8181','#63b3ed','#f687b3','#68d391'];

const isDark = () => document.documentElement.getAttribute('data-theme') === 'dark';
const gridColor = () => isDark() ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)';
const textColor = () => isDark() ? '#cdd6f4' : '#2d3748';

new Chart(document.getElementById('trendChart'), {
    type: 'line',
    data: {
        labels: trendLabels,
        datasets: [{
            label: 'Spending',
            data: trendData,
            borderColor: '#6c63ff',
            backgroundColor: 'rgba(108,99,255,0.12)',
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#6c63ff',
            pointRadius: 5,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { color: gridColor() }, ticks: { color: textColor() } },
            y: { grid: { color: gridColor() }, ticks: { color: textColor(), callback: v => '$'+v } }
        }
    }
});

new Chart(document.getElementById('catChart'), {
    type: 'doughnut',
    data: {
        labels: catLabels,
        datasets: [{ data: catData, backgroundColor: palette, borderWidth: 2 }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom', labels: { color: textColor(), padding: 12, font: { size: 12 } } }
        }
    }
});
</script>
</body>
</html>
