<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$stmt = db()->prepare('SELECT * FROM careers WHERE id = ?');
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$career = $stmt->fetch();
if (!$career) {
    http_response_code(404);
    exit(e(t('careers.not_found')) . ' <a href="careers.php">' . e(t('common.back')) . '</a>');
}
$steps = db()->prepare('SELECT * FROM career_steps WHERE career_id = ? ORDER BY step_no');
$steps->execute([$career['id']]);
$id = $career['id'];
$title = tc("career.$id.title", $career['title']);
$pageTitle = $title;
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <a href="careers.php" class="back">← <?= e(t('careers.all')) ?></a>
    <div class="detail-head">
        <div class="feature-icon big"><?= e($career['icon']) ?></div>
        <div>
            <span class="tag"><?= e(t('cat.' . $career['category'])) ?></span>
            <h1><?= e($title) ?> <?php if (current_lang() === 'en'): ?><small class="hi"><?= e($career['title_hi']) ?></small><?php endif; ?></h1>
            <p class="lead"><?= e(tc("career.$id.summary", $career['summary'])) ?></p>
        </div>
    </div>
    <div class="info-row">
        <div class="info"><span>🎓 <?= e(t('careers.education')) ?></span><b><?= e(tc("career.$id.education", $career['education'])) ?></b></div>
        <div class="info"><span>📝 <?= e(t('careers.exams')) ?></span><b><?= e(tc("career.$id.exams", $career['exams'])) ?></b></div>
        <div class="info"><span>💰 <?= e(t('careers.salary')) ?></span><b><?= e(tc("career.$id.salary", $career['salary_range'])) ?></b></div>
    </div>
    <h2><?= e(t('careers.steps_to', ['career' => $title])) ?></h2>
    <ol class="timeline">
        <?php foreach ($steps as $s): ?>
            <li><span class="dot"><?= (int) $s['step_no'] ?></span><div><h4><?= e(tc("step.$id.{$s['step_no']}.title", $s['title'])) ?></h4><p><?= e(tc("step.$id.{$s['step_no']}.detail", $s['detail'])) ?></p></div></li>
        <?php endforeach; ?>
    </ol>
    <div class="card tip">💡 <?= e(t('careers.tip')) ?> <a href="tutor.php"><?= e(t('careers.tip_link')) ?></a></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
