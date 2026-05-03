<?php
require_once 'includes/header.php';
requireLogin();
require_once 'db.php';

$uid  = $_SESSION['user_id'];
$year = (int)($_GET['year'] ?? date('Y'));

// Monthly totals for selected year
$monthlyStmt = $pdo->prepare('SELECT DATE_FORMAT(date,"%Y-%m") as m, SUM(amount) as total FROM expenses WHERE user_id=? AND YEAR(date)=? GROUP BY m ORDER BY m');
$monthlyStmt->execute([$uid, $year]);
$monthly = $monthlyStmt->fetchAll();

// Category totals for selected year
$catStmt = $pdo->prepare('SELECT category, SUM(amount) as total, COUNT(*) as cnt FROM expenses WHERE user_id=? AND YEAR(date)=? GROUP BY category ORDER BY total DESC');
$catStmt->execute([$uid, $year]);
$catData = $catStmt->fetchAll();

// Year total
$yearTotal = array_sum(array_column($monthly, 'total'));

// Available years
$yearsStmt = $pdo->prepare('SELECT DISTINCT YEAR(date) as y FROM expenses WHERE user_id=? ORDER BY y DESC');
$yearsStmt->execute([$uid]);
$years = $yearsStmt->fetchAll(PDO::FETCH_COLUMN);

// Top 5 expenses this year
$topStmt = $pdo->prepare('SELECT * FROM expenses WHERE user_id=? AND YEAR(date)=? ORDER BY amount DESC LIMIT 5');
$topStmt->execute([$uid, $year]);
$topExpenses = $topStmt->fetchAll();

// Build full 12-month labels
$allMonths = [];
for ($m = 1; $m <= 12; $m++) {
    $allMonths[] = $year . '-' . str_pad($m, 2, '0', STR_PAD_LEFT);
}
$monthlyMap = array_column($monthly, 'total', 'm');
$monthlyValues = array_map(fn($m) => (float)($monthlyMap[$m] ?? 0), $allMonths);
$monthLabels   = array_map(fn($m) => date('M', mktime(0,0,0,(int)substr($m,5),1)), $allMonths);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports – ExpenseTracker</title>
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
                <h2>Reports</h2>
                <p>Spending analysis</p>
            </div>
            <div class="topbar-right">
                <button class="dark-toggle" id="darkToggle" onclick="toggleDark()"></button>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </header>

        <main class="page-content">
            <!-- Year selector -->
            <div style="margin-bottom:20px;display:flex;align-items:center;gap:12px;">
                <span style="font-weight:600;color:var(--text);">Year:</span>
                <?php foreach ($years as $y): ?>
                    <a href="?year=<?= $y ?>" class="btn btn-sm <?= $y == $year ? 'btn-primary' : '' ?>"
                       style="<?= $y != $year ? 'background:var(--card-bg);border:2px solid var(--border);color:var(--text);' : '' ?>">
                        <?= $y ?>
                    </a>
                <?php endforeach; ?>
                <?php if (!$years): ?>
                    <span style="color:var(--text-muted);font-size:0.9rem;">No data yet.</span>
                <?php endif; ?>
            </div>

            <!-- Summary stat -->
            <div class="stats-grid" style="margin-bottom:24px;">
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-calendar"></i></div>
                    <div class="stat-info">
                        <div class="label">Year Total (<?= $year ?>)</div>
                        <div class="value"><?= formatMoney($yearTotal) ?></div>
                        <div class="sub"><?= count($monthly) ?> active months</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-chart-line"></i></div>
                    <div class="stat-info">
                        <div class="label">Monthly Average</div>
                        <div class="value"><?= count($monthly) ? formatMoney($yearTotal / count($monthly)) : '$0.00' ?></div>
                        <div class="sub">Per active month</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-arrow-up"></i></div>
                    <div class="stat-info">
                        <div class="label">Highest Month</div>
                        <div class="value"><?= $monthly ? formatMoney(max(array_column($monthly, 'total'))) : '$0.00' ?></div>
                        <div class="sub"><?= $monthly ? $monthly[array_search(max(array_column($monthly,'total')), array_column($monthly,'total'))]['m'] : '—' ?></div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon red"><i class="fas fa-tags"></i></div>
                    <div class="stat-info">
                        <div class="label">Top Category</div>
                        <div class="value"><?= $catData[0]['category'] ?? '—' ?></div>
                        <div class="sub"><?= isset($catData[0]) ? formatMoney($catData[0]['total']) : 'No data' ?></div>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="reports-grid">
                <div class="chart-card">
                    <h3><i class="fas fa-chart-bar"></i> Monthly Breakdown</h3>
                    <div class="chart-container">
                        <canvas id="barChart"></canvas>
                    </div>
                </div>
                <div class="chart-card">
                    <h3><i class="fas fa-chart-pie"></i> Category Split</h3>
                    <div class="chart-container">
                        <canvas id="pieChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Category table -->
            <?php if ($catData): ?>
            <div class="table-card" style="margin-bottom:24px;">
                <div class="table-card-header">
                    <h3><i class="fas fa-tags"></i> Category Breakdown</h3>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>Category</th><th>Transactions</th><th>Total</th><th>% of Year</th></tr></thead>
                        <tbody>
                        <?php foreach ($catData as $c): ?>
                            <tr>
                                <td>
                                    <span class="category-badge <?= getCategoryClass($c['category']) ?>">
                                        <i class="fas <?= getCategoryIcon($c['category']) ?>"></i>
                                        <?= htmlspecialchars($c['category']) ?>
                                    </span>
                                </td>
                                <td><?= $c['cnt'] ?></td>
                                <td class="amount-cell"><?= formatMoney($c['total']) ?></td>
                                <td><?= $yearTotal > 0 ? round(($c['total'] / $yearTotal) * 100, 1) : 0 ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Top expenses -->
            <?php if ($topExpenses): ?>
            <div class="table-card">
                <div class="table-card-header">
                    <h3><i class="fas fa-fire"></i> Top 5 Expenses (<?= $year ?>)</h3>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>Date</th><th>Category</th><th>Amount</th><th>Description</th></tr></thead>
                        <tbody>
                        <?php foreach ($topExpenses as $e): ?>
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
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script src="js/app.js"></script>
<script>
const palette = ['#6c63ff','#48bb78','#ed8936','#fc8181','#63b3ed','#f687b3','#68d391'];
const isDark   = () => document.documentElement.getAttribute('data-theme') === 'dark';
const gridClr  = () => isDark() ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)';
const txtClr   = () => isDark() ? '#cdd6f4' : '#2d3748';

new Chart(document.getElementById('barChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($monthLabels) ?>,
        datasets: [{
            label: 'Spending',
            data: <?= json_encode($monthlyValues) ?>,
            backgroundColor: 'rgba(108,99,255,0.7)',
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { color: gridClr() }, ticks: { color: txtClr() } },
            y: { grid: { color: gridClr() }, ticks: { color: txtClr(), callback: v => '$'+v } }
        }
    }
});

new Chart(document.getElementById('pieChart'), {
    type: 'pie',
    data: {
        labels: <?= json_encode(array_column($catData, 'category')) ?>,
        datasets: [{ data: <?= json_encode(array_map('floatval', array_column($catData, 'total'))) ?>, backgroundColor: palette }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', labels: { color: txtClr(), padding: 12, font: { size: 12 } } } }
    }
});
</script>
</body>
</html>
