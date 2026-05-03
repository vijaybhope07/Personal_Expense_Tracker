<?php
$content = <<<'PHP'
<?php
if (session_status() === PHP_SESSION_NONE) session_start();

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit;
    }
}

function isActive($page) {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}

function formatMoney($amount) {
    return '$' . number_format($amount, 2);
}

function getCategoryIcon($cat) {
    $icons = [
        'Food'          => 'fa-utensils',
        'Travel'        => 'fa-plane',
        'Shopping'      => 'fa-shopping-bag',
        'Bills'         => 'fa-file-invoice-dollar',
        'Entertainment' => 'fa-film',
        'Health'        => 'fa-heartbeat',
        'Others'        => 'fa-tag',
    ];
    return $icons[$cat] ?? 'fa-tag';
}

function getCategoryClass($cat) {
    $classes = [
        'Food'          => 'cat-food',
        'Travel'        => 'cat-travel',
        'Shopping'      => 'cat-shopping',
        'Bills'         => 'cat-bills',
        'Entertainment' => 'cat-entertainment',
        'Health'        => 'cat-health',
        'Others'        => 'cat-others',
    ];
    return $classes[$cat] ?? 'cat-others';
}
PHP;

file_put_contents(__DIR__ . '/includes/header.php', $content);
echo 'header.php written: ' . filesize(__DIR__ . '/includes/header.php') . ' bytes';
