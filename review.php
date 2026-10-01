<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
if (!can_moderate($user)) {
    http_response_code(403);
    exit('Only teachers and admins can review contributions. <a href="dashboard.php">Back</a>');
}
$tables = ['lesson' => 'lessons', 'vocab' => 'dialect_vocab', 'example' => 'village_examples'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $table = $tables[$_POST['type'] ?? ''] ?? null;
    $decision = ($_POST['decision'] ?? '') === 'approve' ? 'approved' : 'rejected';
    if ($table) {
        db()->prepare("UPDATE $table SET status = ? WHERE id = ?")->execute([$decision, (int) $_POST['id']]);
        flash('Contribution ' . $decision . '.');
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
        . '<button name="decision" value="approve" class="btn btn-sm">Approve</button> '
        . '<button name="decision" value="reject" class="btn btn-sm btn-danger">Reject</button></form>';
};
$pageTitle = 'Review contributions';
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <h1>✅ Review contributions</h1>
    <p class="muted">Check that each contribution is correct and authentic before it goes live for students.</p>

    <div class="card">
        <h3>📚 Lessons (<?= count($lessons) ?>)</h3>
        <?php if (!$lessons): ?><p class="muted">No pending lessons.</p><?php endif; ?>
        <?php foreach ($lessons as $l): ?>
            <div class="review-item">
                <div>
                    <b><?= e($l['title']) ?></b> <span class="tag"><?= e($l['subject']) ?></span> <span class="tag tag-green"><?= e($l['dialect'] ?? '') ?></span>
                    <p class="pre"><?= e($l['content']) ?></p>
                    <?php if ($l['village_example']): ?><div class="example">🏡 <?= e($l['village_example']) ?></div><?php endif; ?>
                    <small class="muted">by <?= e($l['who'] ?? 'unknown') ?></small>
                </div>
                <?= $actions('lesson', (int) $l['id']) ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <h3>🗣️ Dialect words (<?= count($vocab) ?>)</h3>
        <?php if (!$vocab): ?><p class="muted">No pending words.</p><?php else: ?>
        <table class="table">
            <thead><tr><th>Dialect</th><th>Word</th><th>Hindi</th><th>English</th><th>By</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($vocab as $v): ?>
                <tr><td><?= e($v['dialect']) ?></td><td><b><?= e($v['dialect_word']) ?></b></td><td><?= e($v['hindi']) ?></td><td><?= e($v['english']) ?></td><td><?= e($v['who'] ?? '') ?></td><td><?= $actions('vocab', (int) $v['id']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>🏡 Village examples (<?= count($examples) ?>)</h3>
        <?php if (!$examples): ?><p class="muted">No pending examples.</p><?php endif; ?>
        <?php foreach ($examples as $x): ?>
            <div class="review-item">
                <div>
                    <span class="tag"><?= e($x['topic_keywords']) ?></span>
                    <p><?= e($x['example_text']) ?></p>
                    <small class="muted">by <?= e($x['who'] ?? 'unknown') ?></small>
                </div>
                <?= $actions('example', (int) $x['id']) ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
