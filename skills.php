<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$skills = db()->query('SELECT * FROM skills ORDER BY id')->fetchAll();
$pageTitle = 'Skills';
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <div class="page-head">
        <div>
            <h1>🧵 Skills that earn</h1>
            <p class="muted">Learn a market-valued skill step by step, then use the pricing guide to sell your work for a fair profit.</p>
        </div>
    </div>
    <div class="card-grid">
        <?php foreach ($skills as $s): ?>
            <a class="tile" href="skill.php?id=<?= $s['id'] ?>">
                <div class="feature-icon"><?= e($s['icon']) ?></div>
                <h3><?= e($s['title']) ?> <small class="hi"><?= e($s['title_hi']) ?></small></h3>
                <p><?= e($s['summary']) ?></p>
                <p class="meta">⏱ <?= e($s['time_to_learn']) ?> · 📈 <?= e($s['difficulty']) ?> · 💰 ₹<?= (int) $s['price_min'] ?>–<?= (int) $s['price_max'] ?>/piece</p>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
