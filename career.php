<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$stmt = db()->prepare('SELECT * FROM careers WHERE id = ?');
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$career = $stmt->fetch();
if (!$career) {
    http_response_code(404);
    exit('Career not found. <a href="careers.php">Back</a>');
}
$steps = db()->prepare('SELECT * FROM career_steps WHERE career_id = ? ORDER BY step_no');
$steps->execute([$career['id']]);
$pageTitle = $career['title'];
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <a href="careers.php" class="back">← All careers</a>
    <div class="detail-head">
        <div class="feature-icon big"><?= e($career['icon']) ?></div>
        <div>
            <span class="tag"><?= e($career['category']) ?></span>
            <h1><?= e($career['title']) ?> <small class="hi"><?= e($career['title_hi']) ?></small></h1>
            <p class="lead"><?= e($career['summary']) ?></p>
        </div>
    </div>
    <div class="info-row">
        <div class="info"><span>🎓 Education</span><b><?= e($career['education']) ?></b></div>
        <div class="info"><span>📝 Exams</span><b><?= e($career['exams']) ?></b></div>
        <div class="info"><span>💰 Salary</span><b><?= e($career['salary_range']) ?></b></div>
    </div>
    <h2>Steps to become a <?= e($career['title']) ?></h2>
    <ol class="timeline">
        <?php foreach ($steps as $s): ?>
            <li><span class="dot"><?= (int) $s['step_no'] ?></span><div><h4><?= e($s['title']) ?></h4><p><?= e($s['detail']) ?></p></div></li>
        <?php endforeach; ?>
    </ol>
    <div class="card tip">💡 Have a doubt about a subject needed for this career? <a href="tutor.php">Ask the AI Tutor</a>.</div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
