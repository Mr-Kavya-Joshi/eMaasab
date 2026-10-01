<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$category = $_GET['category'] ?? '';
$all = db()->query('SELECT * FROM careers ORDER BY title')->fetchAll();
$categories = array_values(array_unique(array_column($all, 'category')));
sort($categories);
$careers = $category ? array_filter($all, fn($c) => $c['category'] === $category) : $all;
$pageTitle = 'Career Explorer';
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <div class="page-head">
        <div>
            <h1>🧭 Career Explorer</h1>
            <p class="muted">Pick a career to see the exact steps to reach it – education, exams and expected salary.</p>
        </div>
    </div>
    <div class="filters">
        <a href="careers.php" class="chip <?= $category === '' ? 'active' : '' ?>">All</a>
        <?php foreach ($categories as $c): ?>
            <a href="careers.php?category=<?= urlencode($c) ?>" class="chip <?= $category === $c ? 'active' : '' ?>"><?= e($c) ?></a>
        <?php endforeach; ?>
    </div>
    <div class="card-grid">
        <?php foreach ($careers as $c): ?>
            <a class="tile" href="career.php?id=<?= $c['id'] ?>">
                <div class="feature-icon"><?= e($c['icon']) ?></div>
                <span class="tag"><?= e($c['category']) ?></span>
                <h3><?= e($c['title']) ?> <small class="hi"><?= e($c['title_hi']) ?></small></h3>
                <p><?= e($c['summary']) ?></p>
                <p class="meta">💰 <?= e($c['salary_range']) ?></p>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
