<?php
require_once __DIR__ . '/auth.php';
$user = current_user();
$page = basename($_SERVER['SCRIPT_NAME'], '.php');
$navItems = [
    'dashboard' => t('nav.dashboard'),
    'tutor' => t('nav.tutor'),
    'careers' => t('nav.careers'),
    'skills' => t('nav.skills'),
    'lessons' => t('nav.lessons'),
    'contribute' => t('nav.contribute'),
];
$lang = current_lang();
?>
<!DOCTYPE html>
<html lang="<?= $lang === 'en' ? 'en' : 'hi' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(($pageTitle ?? '') ? $pageTitle . ' · ' : '') ?>eMaasab</title>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= $user ? 'app' : 'public' ?> lang-<?= $lang ?>">
<header class="topbar">
    <div class="container topbar-inner">
        <a href="<?= $user ? 'dashboard.php' : 'index.php' ?>" class="brand"><span class="brand-mark">ई</span>eMaasab</a>
        <button class="nav-toggle" aria-label="<?= e(t('nav.menu')) ?>" onclick="document.body.classList.toggle('nav-open')">☰</button>
        <nav class="nav">
            <?php if ($user): ?>
                <?php foreach ($navItems as $key => $label): ?>
                    <a href="<?= $key ?>.php" class="<?= $page === $key || ($page === 'career' && $key === 'careers') || ($page === 'skill' && $key === 'skills') ? 'active' : '' ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
                <?php if (can_moderate($user)): ?>
                    <a href="review.php" class="<?= $page === 'review' ? 'active' : '' ?>"><?= e(t('nav.review')) ?></a>
                <?php endif; ?>
            <?php else: ?>
                <a href="index.php#features"><?= e(t('nav.features')) ?></a>
                <a href="index.php#how"><?= e(t('nav.how')) ?></a>
                <a href="login.php" class="<?= $page === 'login' ? 'active' : '' ?>"><?= e(t('nav.login')) ?></a>
            <?php endif; ?>
            <label class="lang-switch" title="<?= e(t('nav.language')) ?>">
                <span aria-hidden="true">🌐</span>
                <select id="lang-select" aria-label="<?= e(t('nav.language')) ?>">
                    <?php foreach (LANGUAGES as $code => $label): ?>
                        <option value="<?= $code ?>" <?= $code === $lang ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php if ($user): ?>
                <span class="nav-user"><?= e($user['name']) ?> <small><?= e(t('role.' . $user['role'])) ?></small></span>
                <a href="logout.php" class="btn btn-sm btn-outline"><?= e(t('nav.logout')) ?></a>
            <?php else: ?>
                <a href="register.php" class="btn btn-sm"><?= e(t('nav.join')) ?></a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main>
<?php if ($f = flash()): ?>
    <div class="container"><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div></div>
<?php endif; ?>
