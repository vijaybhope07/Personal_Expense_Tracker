<?php
require_once 'includes/header.php';
requireLogin();
require_once 'db.php';

$uid = $_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('DELETE FROM expenses WHERE id=? AND user_id=?');
$stmt->execute([$id, $uid]);

$_SESSION['flash'] = ['type' => 'success', 'msg' => 'Expense deleted.'];
header('Location: expenses.php');
exit;
