<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$skills = db()->query('SELECT * FROM skills ORDER BY id')->fetchAll();
$pageTitle = t('nav.skills');
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <div class="page-head">
        <div>
            <h1>🧵 <?= e(t('skills.title')) ?></h1>
            <p class="muted"><?= e(t('skills.sub')) ?></p>
        </div>
    </div>
    <div class="card-grid">
        <?php foreach ($skills as $s): $id = $s['id']; ?>
            <a class="tile" href="skill.php?id=<?= $id ?>">
                <div class="feature-icon"><?= e($s['icon']) ?></div>
                <h3><?= e(tc("skill.$id.title", $s['title'])) ?> <?php if (current_lang() === 'en'): ?><small class="hi"><?= e($s['title_hi']) ?></small><?php endif; ?></h3>
                <p><?= e(tc("skill.$id.summary", $s['summary'])) ?></p>
                <p class="meta">⏱ <?= e(tc("skill.$id.time", $s['time_to_learn'])) ?> · 📈 <?= e(t('level.' . $s['difficulty'])) ?> · 💰 <?= e(t('skills.per_piece', ['min' => $s['price_min'], 'max' => $s['price_max']])) ?></p>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
