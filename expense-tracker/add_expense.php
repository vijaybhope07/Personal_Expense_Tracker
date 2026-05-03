<?php
require_once 'includes/header.php';
requireLogin();
require_once 'db.php';

$uid   = $_SESSION['user_id'];
$error = '';
$categories = ['Food','Travel','Shopping','Bills','Entertainment','Health','Others'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount      = $_POST['amount'] ?? '';
    $category    = $_POST['category'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $date        = $_POST['date'] ?? '';

    if (!$amount || !$category || !$date) {
        $error = 'Amount, category, and date are required.';
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $error = 'Amount must be a positive number.';
    } elseif (!in_array($category, $categories)) {
        $error = 'Invalid category.';
    } else {
        $pdo->prepare('INSERT INTO expenses (user_id, amount, category, description, date) VALUES (?,?,?,?,?)')
            ->execute([$uid, $amount, $category, $description, $date]);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Expense added successfully.'];
        header('Location: expenses.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Expense – ExpenseTracker</title>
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
                <h2>Add Expense</h2>
                <p>Record a new transaction</p>
            </div>
            <div class="topbar-right">
                <button class="dark-toggle" id="darkToggle" onclick="toggleDark()"></button>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </header>

        <main class="page-content">
            <div class="form-card">
                <h2><i class="fas fa-plus-circle"></i> New Expense</h2>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Amount ($)</label>
                            <input type="number" name="amount" step="0.01" min="0.01" placeholder="0.00"
                                   value="<?= htmlspecialchars($_POST['amount'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Date</label>
                            <input type="date" name="date" value="<?= htmlspecialchars($_POST['date'] ?? date('Y-m-d')) ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" required>
                            <option value="">Select category…</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c ?>" <?= ($_POST['category'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Description <span style="color:var(--text-muted);font-weight:400;">(optional)</span></label>
                        <textarea name="description" placeholder="What was this for?"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>
                    <div style="display:flex;gap:12px;">
                        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save Expense</button>
                        <a href="expenses.php" class="btn" style="background:var(--bg);border:2px solid var(--border);color:var(--text);">Cancel</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</div>
<script src="js/app.js"></script>
</body>
</html>
