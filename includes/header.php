<?php
require_once __DIR__ . '/auth.php';
$user = current_user();
$page = basename($_SERVER['SCRIPT_NAME'], '.php');
$navItems = [
    'dashboard' => 'Dashboard',
    'tutor' => 'AI Tutor',
    'careers' => 'Careers',
    'skills' => 'Skills',
    'lessons' => 'Lessons',
    'contribute' => 'Contribute',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(($pageTitle ?? '') ? $pageTitle . ' · ' : '') ?>eMaasab</title>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= $user ? 'app' : 'public' ?>">
<header class="topbar">
    <div class="container topbar-inner">
        <a href="<?= $user ? 'dashboard.php' : 'index.php' ?>" class="brand"><span class="brand-mark">ई</span>eMaasab</a>
        <button class="nav-toggle" aria-label="Menu" onclick="document.body.classList.toggle('nav-open')">☰</button>
        <nav class="nav">
            <?php if ($user): ?>
                <?php foreach ($navItems as $key => $label): ?>
                    <a href="<?= $key ?>.php" class="<?= $page === $key || ($page === 'career' && $key === 'careers') || ($page === 'skill' && $key === 'skills') ? 'active' : '' ?>"><?= $label ?></a>
                <?php endforeach; ?>
                <?php if (can_moderate($user)): ?>
                    <a href="review.php" class="<?= $page === 'review' ? 'active' : '' ?>">Review</a>
                <?php endif; ?>
                <span class="nav-user"><?= e($user['name']) ?> <small><?= e($user['role']) ?></small></span>
                <a href="logout.php" class="btn btn-sm btn-outline">Logout</a>
            <?php else: ?>
                <a href="index.php#features">Features</a>
                <a href="index.php#how">How it works</a>
                <a href="login.php" class="<?= $page === 'login' ? 'active' : '' ?>">Login</a>
                <a href="register.php" class="btn btn-sm">Join free</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main>
<?php if ($f = flash()): ?>
    <div class="container"><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div></div>
<?php endif; ?>
