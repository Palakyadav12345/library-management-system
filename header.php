<?php
require_once __DIR__ . '/functions.php';
require_login();

$user = current_user();
$flash = flash_take();
$pageTitle = $pageTitle ?? 'Library';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · Library Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body class="app-body">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="/index.php">📚 Library</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav me-auto">
                <?php if ($user['role'] === 'admin'): ?>
                    <li class="nav-item"><a class="nav-link" href="/index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="/books/index.php">Books</a></li>
                    <li class="nav-item"><a class="nav-link" href="/members/index.php">Members</a></li>
                    <li class="nav-item"><a class="nav-link" href="/transactions/index.php">Issue &amp; Return</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="/transactions/my.php">My Books</a></li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item"><span class="navbar-text me-3"><?= e($user['name']) ?> (<?= e($user['role']) ?>)</span></li>
                <li class="nav-item"><a class="nav-link" href="/auth/logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>
<main class="container app-main">
    <?php foreach ($flash as $msg): ?>
        <div class="alert alert-<?= e($msg['type']) ?> alert-dismissible fade show">
            <?= e($msg['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; ?>
