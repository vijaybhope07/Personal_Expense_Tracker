<?php
require_once 'db.php';

$hash = password_hash('demo123', PASSWORD_DEFAULT);

// Delete existing demo user and re-insert cleanly
$pdo->exec("DELETE FROM expenses WHERE user_id IN (SELECT id FROM users WHERE email='demo@example.com')");
$pdo->exec("DELETE FROM budgets WHERE user_id IN (SELECT id FROM users WHERE email='demo@example.com')");
$pdo->exec("DELETE FROM users WHERE email='demo@example.com'");

$pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)")
    ->execute(['Demo User', 'demo@example.com', $hash]);

$uid = $pdo->lastInsertId();

// Budget
$pdo->prepare("INSERT INTO budgets (user_id, month, amount) VALUES (?, DATE_FORMAT(CURDATE(),'%Y-%m'), 2000.00)")
    ->execute([$uid]);

// Sample expenses
$expenses = [
    [45.50,  'Food',          'Grocery shopping',         2],
    [12.99,  'Food',          'Lunch at cafe',            4],
    [320.00, 'Bills',         'Electricity bill',         5],
    [89.00,  'Shopping',      'New shoes',                7],
    [15.00,  'Entertainment', 'Netflix subscription',     8],
    [60.00,  'Travel',        'Uber rides',               10],
    [35.00,  'Health',        'Pharmacy',                 11],
    [22.50,  'Food',          'Dinner with friends',      13],
    [150.00, 'Shopping',      'Clothes',                  14],
    [9.99,   'Entertainment', 'Spotify',                  15],
    [75.00,  'Bills',         'Internet bill',            16],
    [200.00, 'Travel',        'Weekend trip fuel',        18],
    [18.00,  'Food',          'Coffee & snacks',          20],
    [50.00,  'Health',        'Gym membership',           21],
    [30.00,  'Others',        'Miscellaneous',            22],
];

$stmt = $pdo->prepare("INSERT INTO expenses (user_id, amount, category, description, date) VALUES (?, ?, ?, ?, ?)");
foreach ($expenses as [$amount, $cat, $desc, $day]) {
    $date = date('Y-m-') . str_pad($day, 2, '0', STR_PAD_LEFT);
    $stmt->execute([$uid, $amount, $cat, $desc, $date]);
}

echo "<h2 style='font-family:sans-serif;color:green'>✓ Demo user created!</h2>";
echo "<p style='font-family:sans-serif'>Email: <b>demo@example.com</b><br>Password: <b>demo123</b></p>";
echo "<p style='font-family:sans-serif'><a href='login.php'>Go to Login →</a></p>";
echo "<p style='font-family:sans-serif;color:red;font-size:0.85rem'>Delete this file after use: <code>setup_demo.php</code></p>";
