<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$category = $_GET['category'] ?? '';
$all = db()->query('SELECT * FROM careers ORDER BY id')->fetchAll();
$categories = array_values(array_unique(array_column($all, 'category')));
$careers = $category ? array_filter($all, fn($c) => $c['category'] === $category) : $all;
$pageTitle = t('careers.title');
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <div class="page-head">
        <div>
            <h1>🧭 <?= e(t('careers.title')) ?></h1>
            <p class="muted"><?= e(t('careers.sub')) ?></p>
        </div>
    </div>
    <div class="filters">
        <a href="careers.php" class="chip <?= $category === '' ? 'active' : '' ?>"><?= e(t('common.all')) ?></a>
        <?php foreach ($categories as $c): ?>
            <a href="careers.php?category=<?= urlencode($c) ?>" class="chip <?= $category === $c ? 'active' : '' ?>"><?= e(t('cat.' . $c)) ?></a>
        <?php endforeach; ?>
    </div>
    <div class="card-grid">
        <?php foreach ($careers as $c): ?>
            <a class="tile" href="career.php?id=<?= $c['id'] ?>">
                <div class="feature-icon"><?= e($c['icon']) ?></div>
                <span class="tag"><?= e(t('cat.' . $c['category'])) ?></span>
                <h3><?= e(tc("career.{$c['id']}.title", $c['title'])) ?> <?php if (current_lang() === 'en'): ?><small class="hi"><?= e($c['title_hi']) ?></small><?php endif; ?></h3>
                <p><?= e(tc("career.{$c['id']}.summary", $c['summary'])) ?></p>
                <p class="meta">💰 <?= e(tc("career.{$c['id']}.salary", $c['salary_range'])) ?></p>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
