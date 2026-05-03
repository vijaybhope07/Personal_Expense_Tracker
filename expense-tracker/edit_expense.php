<?php
require_once 'includes/header.php';
requireLogin();
require_once 'db.php';

$uid   = $_SESSION['user_id'];
$id    = (int)($_GET['id'] ?? 0);
$error = '';
$categories = ['Food','Travel','Shopping','Bills','Entertainment','Health','Others'];

$stmt = $pdo->prepare('SELECT * FROM expenses WHERE id=? AND user_id=?');
$stmt->execute([$id, $uid]);
$expense = $stmt->fetch();

if (!$expense) {
    header('Location: expenses.php');
    exit;
}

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
        $pdo->prepare('UPDATE expenses SET amount=?, category=?, description=?, date=? WHERE id=? AND user_id=?')
            ->execute([$amount, $category, $description, $date, $id, $uid]);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Expense updated successfully.'];
        header('Location: expenses.php');
        exit;
    }

    // Re-populate from POST on error
    $expense = array_merge($expense, ['amount' => $amount, 'category' => $category, 'description' => $description, 'date' => $date]);
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Expense – ExpenseTracker</title>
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
                <h2>Edit Expense</h2>
                <p>Update transaction details</p>
            </div>
            <div class="topbar-right">
                <button class="dark-toggle" id="darkToggle" onclick="toggleDark()"></button>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </header>

        <main class="page-content">
            <div class="form-card">
                <h2><i class="fas fa-edit"></i> Edit Expense</h2>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Amount ($)</label>
                            <input type="number" name="amount" step="0.01" min="0.01"
                                   value="<?= htmlspecialchars($expense['amount']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Date</label>
                            <input type="date" name="date" value="<?= htmlspecialchars($expense['date']) ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" required>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c ?>" <?= $expense['category'] === $c ? 'selected' : '' ?>><?= $c ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Description <span style="color:var(--text-muted);font-weight:400;">(optional)</span></label>
                        <textarea name="description"><?= htmlspecialchars($expense['description'] ?? '') ?></textarea>
                    </div>
                    <div style="display:flex;gap:12px;">
                        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Update</button>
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
