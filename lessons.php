<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$subject = $_GET['subject'] ?? '';
$dialectId = (int) ($_GET['dialect'] ?? 0);
$sql = "SELECT l.*, u.name AS author, u.village, d.name AS dialect, d.native_name AS dialect_native FROM lessons l
        LEFT JOIN users u ON u.id = l.author_id LEFT JOIN dialects d ON d.id = l.dialect_id
        WHERE l.status = 'approved'";
$params = [];
if ($subject !== '') {
    $sql .= ' AND l.subject = ?';
    $params[] = $subject;
}
if ($dialectId) {
    $sql .= ' AND l.dialect_id = ?';
    $params[] = $dialectId;
}
$stmt = db()->prepare($sql . ' ORDER BY l.created_at DESC');
$stmt->execute($params);
$lessons = $stmt->fetchAll();
$subjects = db()->query("SELECT DISTINCT subject FROM lessons WHERE status='approved' ORDER BY subject")->fetchAll(PDO::FETCH_COLUMN);
$pageTitle = t('lessons.title');
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <div class="page-head">
        <div>
            <h1>📚 <?= e(t('lessons.title')) ?></h1>
            <p class="muted"><?= e(t('lessons.sub')) ?></p>
        </div>
        <a href="contribute.php" class="btn">+ <?= e(t('lessons.add')) ?></a>
    </div>
    <form class="filters" method="get">
        <select name="subject" onchange="this.form.submit()">
            <option value=""><?= e(t('lessons.all_subjects')) ?></option>
            <?php foreach ($subjects as $s): ?><option value="<?= e($s) ?>" <?= $subject === $s ? 'selected' : '' ?>><?= e(t('subject.' . $s)) ?></option><?php endforeach; ?>
        </select>
        <select name="dialect" onchange="this.form.submit()">
            <option value="0"><?= e(t('lessons.all_dialects')) ?></option>
            <?php foreach (dialects() as $d): ?><option value="<?= $d['id'] ?>" <?= $dialectId === (int) $d['id'] ? 'selected' : '' ?>><?= e(dialect_label($d)) ?></option><?php endforeach; ?>
        </select>
    </form>
    <?php if (!$lessons): ?>
        <div class="card"><p class="muted"><?= e(t('lessons.none')) ?> <a href="contribute.php"><?= e(t('lessons.contribute_one')) ?></a></p></div>
    <?php endif; ?>
    <div class="lesson-list">
        <?php foreach ($lessons as $l): ?>
            <article class="card lesson">
                <div class="lesson-meta">
                    <span class="tag"><?= e(t('subject.' . $l['subject'])) ?></span>
                    <span class="tag tag-alt"><?= e(t('common.class', ['n' => preg_replace('/\D/', '', $l['class_level'])])) ?></span>
                    <?php if ($l['dialect']): ?><span class="tag tag-green"><?= e(current_lang() === 'en' ? $l['dialect'] : $l['dialect_native']) ?></span><?php endif; ?>
                </div>
                <h3><?= e(tc("lesson.{$l['id']}.title", $l['title'])) ?></h3>
                <p class="pre"><?= e(tc("lesson.{$l['id']}.content", $l['content'])) ?></p>
                <?php if ($l['village_example']): ?>
                    <div class="example">🏡 <b><?= e(t('js.village_example')) ?>:</b> <?= e(tc("lesson.{$l['id']}.example", $l['village_example'])) ?></div>
                <?php endif; ?>
                <p class="muted small"><?= e(t('lessons.by')) ?> <?= e($l['author'] ?? t('lessons.community')) ?><?= $l['village'] ? ', ' . e($l['village']) : '' ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
