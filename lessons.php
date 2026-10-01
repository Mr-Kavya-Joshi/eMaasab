<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$subject = $_GET['subject'] ?? '';
$dialectId = (int) ($_GET['dialect'] ?? 0);
$sql = "SELECT l.*, u.name AS author, u.village, d.name AS dialect FROM lessons l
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
$pageTitle = 'Community Lessons';
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <div class="page-head">
        <div>
            <h1>📚 Community Lessons</h1>
            <p class="muted">Lessons written by local teachers and volunteers, reviewed for accuracy.</p>
        </div>
        <a href="contribute.php" class="btn">+ Add a lesson</a>
    </div>
    <form class="filters" method="get">
        <select name="subject" onchange="this.form.submit()">
            <option value="">All subjects</option>
            <?php foreach ($subjects as $s): ?><option <?= $subject === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
        </select>
        <select name="dialect" onchange="this.form.submit()">
            <option value="0">All dialects</option>
            <?php foreach (dialects() as $d): ?><option value="<?= $d['id'] ?>" <?= $dialectId === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
        </select>
    </form>
    <?php if (!$lessons): ?>
        <div class="card"><p class="muted">No lessons found. Be the first to <a href="contribute.php">contribute one</a>!</p></div>
    <?php endif; ?>
    <div class="lesson-list">
        <?php foreach ($lessons as $l): ?>
            <article class="card lesson">
                <div class="lesson-meta">
                    <span class="tag"><?= e($l['subject']) ?></span>
                    <span class="tag tag-alt"><?= e($l['class_level']) ?></span>
                    <?php if ($l['dialect']): ?><span class="tag tag-green"><?= e($l['dialect']) ?></span><?php endif; ?>
                </div>
                <h3><?= e($l['title']) ?></h3>
                <p class="pre"><?= e($l['content']) ?></p>
                <?php if ($l['village_example']): ?>
                    <div class="example">🏡 <b>Village example:</b> <?= e($l['village_example']) ?></div>
                <?php endif; ?>
                <p class="muted small">By <?= e($l['author'] ?? 'Community') ?><?= $l['village'] ? ', ' . e($l['village']) : '' ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
