<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
$pdo = db();
$chats = $pdo->prepare('SELECT question, created_at FROM tutor_chats WHERE user_id = ? ORDER BY id DESC LIMIT 5');
$chats->execute([$user['id']]);
$recent = $chats->fetchAll();
$myContrib = $pdo->prepare("SELECT
    (SELECT COUNT(*) FROM lessons WHERE author_id = :u) +
    (SELECT COUNT(*) FROM dialect_vocab WHERE contributed_by = :u) +
    (SELECT COUNT(*) FROM village_examples WHERE contributed_by = :u)");
$myContrib->execute(['u' => $user['id']]);
$pending = (int) $pdo->query("SELECT
    (SELECT COUNT(*) FROM lessons WHERE status='pending') +
    (SELECT COUNT(*) FROM dialect_vocab WHERE status='pending') +
    (SELECT COUNT(*) FROM village_examples WHERE status='pending')")->fetchColumn();
$dialectName = current_lang() === 'en' ? ($user['dialect_name'] ?? 'Hindi') : ($user['dialect_native'] ?? 'हिन्दी');
$pageTitle = t('nav.dashboard');
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <div class="welcome">
        <div>
            <h1><?= e(t('dash.hello', ['name' => explode(' ', $user['name'])[0]])) ?> 👋</h1>
            <p class="muted"><?= e(t('dash.dialect')) ?>: <b><?= e($dialectName) ?></b><?= $user['village'] ? ' · ' . e(t('dash.village')) . ': <b>' . e($user['village']) . '</b>' : '' ?></p>
        </div>
        <a href="tutor.php" class="btn"><?= e(t('dash.ask')) ?></a>
    </div>

    <div class="card-grid">
        <a class="tile" href="tutor.php"><div class="feature-icon">🤖</div><h3><?= e(t('nav.tutor')) ?></h3><p><?= e(t('dash.tile_tutor')) ?></p></a>
        <a class="tile" href="careers.php"><div class="feature-icon">🧭</div><h3><?= e(t('careers.title')) ?></h3><p><?= e(t('dash.tile_careers')) ?></p></a>
        <a class="tile" href="skills.php"><div class="feature-icon">🧵</div><h3><?= e(t('nav.skills')) ?></h3><p><?= e(t('dash.tile_skills')) ?></p></a>
        <a class="tile" href="lessons.php"><div class="feature-icon">📚</div><h3><?= e(t('lessons.title')) ?></h3><p><?= e(t('dash.tile_lessons')) ?></p></a>
        <a class="tile" href="contribute.php"><div class="feature-icon">🤝</div><h3><?= e(t('nav.contribute')) ?></h3><p><?= e(t('dash.tile_contribute')) ?></p></a>
        <?php if (can_moderate($user)): ?>
            <a class="tile highlight" href="review.php"><div class="feature-icon">✅</div><h3><?= e(t('dash.review_queue')) ?></h3><p><?= e(t('dash.pending', ['n' => $pending])) ?></p></a>
        <?php endif; ?>
    </div>

    <div class="grid-2 gap">
        <div class="card">
            <h3><?= e(t('dash.recent')) ?></h3>
            <?php if (!$recent): ?>
                <p class="muted"><?= e(t('dash.no_doubts')) ?> <a href="tutor.php"><?= e(t('dash.first_question')) ?> →</a></p>
            <?php else: ?>
                <ul class="list">
                    <?php foreach ($recent as $c): ?>
                        <li><a href="tutor.php?q=<?= urlencode($c['question']) ?>"><?= e($c['question']) ?></a><small class="muted"><?= e(date('d M, H:i', strtotime($c['created_at']))) ?></small></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <div class="card">
            <h3><?= e(t('dash.your_contrib')) ?></h3>
            <p class="big-num"><?= (int) $myContrib->fetchColumn() ?></p>
            <p class="muted"><?= e(can_contribute($user) ? t('dash.contrib_volunteer') : t('dash.contrib_student')) ?></p>
            <a href="contribute.php" class="btn btn-outline btn-sm"><?= e(t('dash.contribute_now')) ?></a>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
