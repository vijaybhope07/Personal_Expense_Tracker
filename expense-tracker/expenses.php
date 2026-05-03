<?php
require_once 'includes/header.php';
requireLogin();
require_once 'db.php';

$uid = $_SESSION['user_id'];

// Filters
$where  = ['e.user_id = ?'];
$params = [$uid];

$filterCat   = $_GET['category'] ?? '';
$filterMonth = $_GET['month'] ?? '';
$filterDate  = $_GET['date'] ?? '';
$search      = $_GET['search'] ?? '';

if ($filterCat)   { $where[] = 'e.category = ?';                    $params[] = $filterCat; }
if ($filterMonth) { $where[] = 'DATE_FORMAT(e.date,"%Y-%m") = ?';   $params[] = $filterMonth; }
if ($filterDate)  { $where[] = 'e.date = ?';                        $params[] = $filterDate; }
if ($search)      { $where[] = '(e.category LIKE ? OR e.description LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }

$sql = 'SELECT e.* FROM expenses e WHERE ' . implode(' AND ', $where) . ' ORDER BY e.date DESC, e.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$expenses = $stmt->fetchAll();

$totalFiltered = array_sum(array_column($expenses, 'amount'));

$categories = ['Food','Travel','Shopping','Bills','Entertainment','Health','Others'];

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expenses – ExpenseTracker</title>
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
                <h2>Expenses</h2>
                <p>Manage your spending</p>
            </div>
            <div class="topbar-right">
                <button class="dark-toggle" id="darkToggle" onclick="toggleDark()"></button>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </header>

        <main class="page-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($flash['msg']) ?></div>
            <?php endif; ?>

            <div class="table-card">
                <div class="table-card-header">
                    <h3><i class="fas fa-list"></i> All Expenses
                        <small style="font-weight:400;color:var(--text-muted);font-size:0.8rem;margin-left:8px;">
                            <?= count($expenses) ?> records · <?= formatMoney($totalFiltered) ?>
                        </small>
                    </h3>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                        <button class="export-btn" onclick="exportCSV()"><i class="fas fa-download"></i> Export CSV</button>
                        <a href="add_expense.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Add</a>
                    </div>
                </div>

                <!-- Filters -->
                <div style="padding:16px 24px;border-bottom:1px solid var(--border);">
                    <form method="GET" class="table-filters">
                        <input type="text" name="search" id="searchInput" placeholder="Search…" value="<?= htmlspecialchars($search) ?>" oninput="filterTable()">
                        <select name="category" id="filterCategory" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c ?>" <?= $filterCat === $c ? 'selected' : '' ?>><?= $c ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="month" name="month" id="filterMonth" value="<?= htmlspecialchars($filterMonth) ?>" onchange="this.form.submit()">
                        <input type="date" name="date" id="filterDate" value="<?= htmlspecialchars($filterDate) ?>" onchange="this.form.submit()">
                        <?php if ($filterCat || $filterMonth || $filterDate || $search): ?>
                            <a href="expenses.php" class="btn btn-sm" style="background:var(--bg);border:2px solid var(--border);color:var(--text);">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="table-responsive">
                    <table id="expenseTable">
                        <thead>
                            <tr>
                                <th>Date</th><th>Category</th><th>Amount</th><th>Description</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($expenses): foreach ($expenses as $e): ?>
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
                                <td class="actions-cell">
                                    <a href="edit_expense.php?id=<?= $e['id'] ?>" class="btn btn-warning"><i class="fas fa-edit"></i></a>
                                    <button class="btn btn-danger" onclick="confirmDelete(<?= $e['id'] ?>)"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="5">
                                <div class="empty-state">
                                    <i class="fas fa-receipt"></i>
                                    <p>No expenses found. <a href="add_expense.php">Add your first one!</a></p>
                                </div>
                            </td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>
<script src="js/app.js"></script>
</body>
</html>
