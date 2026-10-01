<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
if (!can_moderate($user)) {
    http_response_code(403);
    exit(e(t('review.forbidden')) . ' <a href="dashboard.php">' . e(t('common.back')) . '</a>');
}
$tables = ['lesson' => 'lessons', 'vocab' => 'dialect_vocab', 'example' => 'village_examples'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $table = $tables[$_POST['type'] ?? ''] ?? null;
    $decision = ($_POST['decision'] ?? '') === 'approve' ? 'approved' : 'rejected';
    if ($table) {
        db()->prepare("UPDATE $table SET status = ? WHERE id = ?")->execute([$decision, (int) $_POST['id']]);
        flash(t($decision === 'approved' ? 'review.approved' : 'review.rejected'));
    }
    header('Location: review.php');
    exit;
}
$pdo = db();
$lessons = $pdo->query("SELECT l.*, u.name AS who, d.name AS dialect FROM lessons l LEFT JOIN users u ON u.id=l.author_id LEFT JOIN dialects d ON d.id=l.dialect_id WHERE l.status='pending' ORDER BY l.id")->fetchAll();
$vocab = $pdo->query("SELECT v.*, u.name AS who, d.name AS dialect FROM dialect_vocab v LEFT JOIN users u ON u.id=v.contributed_by LEFT JOIN dialects d ON d.id=v.dialect_id WHERE v.status='pending' ORDER BY v.id")->fetchAll();
$examples = $pdo->query("SELECT x.*, u.name AS who, d.name AS dialect FROM village_examples x LEFT JOIN users u ON u.id=x.contributed_by LEFT JOIN dialects d ON d.id=x.dialect_id WHERE x.status='pending' ORDER BY x.id")->fetchAll();
$actions = function (string $type, int $id): string {
    return '<form method="post" class="inline">' . csrf_field()
        . '<input type="hidden" name="type" value="' . $type . '"><input type="hidden" name="id" value="' . $id . '">'
        . '<button name="decision" value="approve" class="btn btn-sm">' . e(t('review.approve')) . '</button> '
        . '<button name="decision" value="reject" class="btn btn-sm btn-danger">' . e(t('review.reject')) . '</button></form>';
};
$pageTitle = t('review.title');
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <h1>✅ <?= e(t('review.title')) ?></h1>
    <p class="muted"><?= e(t('review.sub')) ?></p>

    <div class="card">
        <h3>📚 <?= e(t('review.lessons')) ?> (<?= count($lessons) ?>)</h3>
        <?php if (!$lessons): ?><p class="muted"><?= e(t('review.none')) ?></p><?php endif; ?>
        <?php foreach ($lessons as $l): ?>
            <div class="review-item">
                <div>
                    <b><?= e($l['title']) ?></b> <span class="tag"><?= e(t('subject.' . $l['subject'])) ?></span> <span class="tag tag-green"><?= e($l['dialect'] ?? '') ?></span>
                    <p class="pre"><?= e($l['content']) ?></p>
                    <?php if ($l['village_example']): ?><div class="example">🏡 <?= e($l['village_example']) ?></div><?php endif; ?>
                    <small class="muted"><?= e(t('lessons.by')) ?> <?= e($l['who'] ?? '') ?></small>
                </div>
                <?= $actions('lesson', (int) $l['id']) ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <h3>🗣️ <?= e(t('review.words')) ?> (<?= count($vocab) ?>)</h3>
        <?php if (!$vocab): ?><p class="muted"><?= e(t('review.none')) ?></p><?php else: ?>
        <table class="table">
            <thead><tr><th><?= e(t('dash.dialect')) ?></th><th><?= e(t('contrib.word_dialect')) ?></th><th><?= e(t('js.hindi')) ?></th><th><?= e(t('js.english')) ?></th><th><?= e(t('lessons.by')) ?></th><th></th></tr></thead>
            <tbody>
            <?php foreach ($vocab as $v): ?>
                <tr><td><?= e($v['dialect']) ?></td><td><b><?= e($v['dialect_word']) ?></b></td><td><?= e($v['hindi']) ?></td><td><?= e($v['english']) ?></td><td><?= e($v['who'] ?? '') ?></td><td><?= $actions('vocab', (int) $v['id']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>🏡 <?= e(t('review.examples')) ?> (<?= count($examples) ?>)</h3>
        <?php if (!$examples): ?><p class="muted"><?= e(t('review.none')) ?></p><?php endif; ?>
        <?php foreach ($examples as $x): ?>
            <div class="review-item">
                <div>
                    <span class="tag"><?= e($x['topic_keywords']) ?></span>
                    <p><?= e($x['example_text']) ?></p>
                    <small class="muted"><?= e(t('lessons.by')) ?> <?= e($x['who'] ?? '') ?></small>
                </div>
                <?= $actions('example', (int) $x['id']) ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
