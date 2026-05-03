<?php
require_once 'includes/header.php';
require_once 'db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login – ExpenseTracker</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="logo">
            <i class="fas fa-wallet"></i>
            <h1>ExpenseTracker</h1>
            <p>Sign in to your account</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-sign-in-alt"></i> Sign In</button>
        </form>

        <div class="auth-link">
            Don't have an account? <a href="register.php">Create one</a>
        </div>

        <div class="demo-box">
            <div class="demo-title"><i class="fas fa-flask"></i> Demo Credentials</div>
            <div class="demo-row">
                <span class="demo-label">Email</span>
                <span class="demo-value" onclick="fillDemo('email', 'demo@example.com')">demo@example.com</span>
            </div>
            <div class="demo-row">
                <span class="demo-label">Password</span>
                <span class="demo-value" onclick="fillDemo('password', 'demo123')">demo123</span>
            </div>
            <button type="button" class="demo-fill-btn" onclick="fillDemoAll()">
                <i class="fas fa-bolt"></i> Fill & Sign In
            </button>
        </div>
    </div>
</div>
<script src="js/app.js"></script>
<script>
function fillDemo(field, value) {
    document.querySelector(`input[name="${field}"]`).value = value;
}
function fillDemoAll() {
    fillDemo('email', 'demo@example.com');
    fillDemo('password', 'demo123');
    document.querySelector('form').submit();
}
</script>
</body>
</html>
