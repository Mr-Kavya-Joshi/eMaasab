<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
$pdo = db();
$canLesson = can_contribute($user);
$status = can_moderate($user) ? 'approved' : 'pending';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $type = $_POST['type'] ?? '';
    $dialectId = (int) ($_POST['dialect_id'] ?? 0) ?: null;
    $ok = false;
    if ($type === 'lesson' && $canLesson) {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        if ($title !== '' && $content !== '') {
            $pdo->prepare('INSERT INTO lessons (title, subject, class_level, dialect_id, content, village_example, author_id, status) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$title, trim($_POST['subject'] ?? 'General'), trim($_POST['class_level'] ?? ''), $dialectId, $content, trim($_POST['village_example'] ?? ''), $user['id'], $status]);
            $ok = true;
        }
    } elseif ($type === 'vocab') {
        $w = trim($_POST['dialect_word'] ?? '');
        $h = trim($_POST['hindi'] ?? '');
        $en = trim($_POST['english'] ?? '');
        if ($w !== '' && $h !== '' && $en !== '' && $dialectId) {
            $pdo->prepare('INSERT INTO dialect_vocab (dialect_id, dialect_word, hindi, english, contributed_by, status) VALUES (?,?,?,?,?,?)')
                ->execute([$dialectId, $w, $h, $en, $user['id'], $status]);
            $ok = true;
        }
    } elseif ($type === 'example') {
        $topic = trim($_POST['topic_keywords'] ?? '');
        $text = trim($_POST['example_text'] ?? '');
        if ($topic !== '' && $text !== '') {
            $pdo->prepare('INSERT INTO village_examples (topic_keywords, example_text, dialect_id, contributed_by, status) VALUES (?,?,?,?,?)')
                ->execute([$topic, $text, $dialectId, $user['id'], $status]);
            $ok = true;
        }
    }
    flash($ok
        ? ($status === 'approved' ? t('contrib.ok_live') : t('contrib.ok_pending'))
        : t('contrib.err_fields'), $ok ? 'success' : 'error');
    header('Location: contribute.php?tab=' . urlencode($type));
    exit;
}

$mine = $pdo->prepare("
    SELECT 'lesson' AS kind, id, title AS label, status, created_at FROM lessons WHERE author_id = :u
    UNION ALL SELECT 'vocab', id, CONCAT(dialect_word, ' = ', hindi, ' = ', english), status, created_at FROM dialect_vocab WHERE contributed_by = :u
    UNION ALL SELECT 'example', id, example_text, status, created_at FROM village_examples WHERE contributed_by = :u
    ORDER BY created_at DESC LIMIT 20");
$mine->execute(['u' => $user['id']]);
$mine = $mine->fetchAll();
$tab = $_GET['tab'] ?? ($canLesson ? 'lesson' : 'vocab');
$dialectOptions = function () use ($user) {
    $out = '';
    foreach (dialects() as $d) {
        $sel = (int) $user['dialect_id'] === (int) $d['id'] ? ' selected' : '';
        $out .= '<option value="' . $d['id'] . '"' . $sel . '>' . e(dialect_label($d)) . '</option>';
    }
    return $out;
};
$pageTitle = t('nav.contribute');
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <div class="page-head">
        <div>
            <h1>🤝 <?= e(t('nav.contribute')) ?></h1>
            <p class="muted"><?= e(t('contrib.sub')) ?>
                <?= e($status === 'pending' ? t('contrib.reviewed') : t('contrib.live', ['role' => t('role.' . $user['role'])])) ?></p>
        </div>
    </div>
    <div class="tabs" data-tabs>
        <?php if ($canLesson): ?><button class="tab <?= $tab === 'lesson' ? 'active' : '' ?>" data-tab="lesson">📚 <?= e(t('contrib.tab_lesson')) ?></button><?php endif; ?>
        <button class="tab <?= $tab === 'vocab' ? 'active' : '' ?>" data-tab="vocab">🗣️ <?= e(t('contrib.tab_vocab')) ?></button>
        <button class="tab <?= $tab === 'example' ? 'active' : '' ?>" data-tab="example">🏡 <?= e(t('contrib.tab_example')) ?></button>
    </div>

    <div class="card">
        <?php if ($canLesson): ?>
        <form method="post" class="form grid-2 tab-panel <?= $tab === 'lesson' ? 'active' : '' ?>" data-panel="lesson">
            <?= csrf_field() ?><input type="hidden" name="type" value="lesson">
            <label class="span-2"><?= e(t('contrib.lesson_title')) ?> *<input name="title" required maxlength="200"></label>
            <label><?= e(t('contrib.subject')) ?>
                <select name="subject"><?php foreach (['Science', 'Mathematics', 'Hindi', 'English', 'Social Science', 'General'] as $s): ?><option value="<?= $s ?>"><?= e(t('subject.' . $s)) ?></option><?php endforeach; ?></select>
            </label>
            <label><?= e(t('contrib.class')) ?><input name="class_level" placeholder="<?= e(t('contrib.class_ph')) ?>"></label>
            <label class="span-2"><?= e(t('dash.dialect')) ?><select name="dialect_id"><?= $dialectOptions() ?></select></label>
            <label class="span-2"><?= e(t('contrib.content')) ?> *<textarea name="content" rows="6" required></textarea></label>
            <label class="span-2"><?= e(t('contrib.village_example')) ?><textarea name="village_example" rows="3" placeholder="<?= e(t('contrib.village_ph')) ?>"></textarea></label>
            <button class="btn span-2" type="submit"><?= e(t('contrib.submit_lesson')) ?></button>
        </form>
        <?php endif; ?>
        <form method="post" class="form grid-2 tab-panel <?= $tab === 'vocab' ? 'active' : '' ?>" data-panel="vocab">
            <?= csrf_field() ?><input type="hidden" name="type" value="vocab">
            <label class="span-2"><?= e(t('dash.dialect')) ?> *<select name="dialect_id"><?= $dialectOptions() ?></select></label>
            <label><?= e(t('contrib.word_dialect')) ?> *<input name="dialect_word" required placeholder="पतई"></label>
            <label><?= e(t('contrib.word_hindi')) ?> *<input name="hindi" required placeholder="पत्ती"></label>
            <label class="span-2"><?= e(t('contrib.word_english')) ?> *<input name="english" required placeholder="Leaf"></label>
            <p class="muted small span-2"><?= e(t('contrib.vocab_note')) ?></p>
            <button class="btn span-2" type="submit"><?= e(t('contrib.submit_word')) ?></button>
        </form>
        <form method="post" class="form grid-2 tab-panel <?= $tab === 'example' ? 'active' : '' ?>" data-panel="example">
            <?= csrf_field() ?><input type="hidden" name="type" value="example">
            <label><?= e(t('contrib.topic')) ?> *<input name="topic_keywords" required placeholder="<?= e(t('contrib.topic_ph')) ?>"></label>
            <label><?= e(t('dash.dialect')) ?><select name="dialect_id"><option value=""><?= e(t('contrib.any')) ?></option><?= $dialectOptions() ?></select></label>
            <label class="span-2"><?= e(t('contrib.example_text')) ?> *<textarea name="example_text" rows="4" required placeholder="<?= e(t('contrib.example_ph')) ?>"></textarea></label>
            <button class="btn span-2" type="submit"><?= e(t('contrib.submit_example')) ?></button>
        </form>
    </div>

    <div class="card">
        <h3><?= e(t('dash.your_contrib')) ?></h3>
        <?php if (!$mine): ?><p class="muted"><?= e(t('contrib.nothing')) ?></p><?php else: ?>
            <table class="table">
                <thead><tr><th><?= e(t('contrib.col_type')) ?></th><th><?= e(t('contrib.col_content')) ?></th><th><?= e(t('contrib.col_status')) ?></th><th><?= e(t('contrib.col_date')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($mine as $m): ?>
                    <tr><td><?= e(t('contrib.tab_' . $m['kind'])) ?></td><td><?= e(mb_strimwidth($m['kind'] === 'example' ? tc('example.' . $m['id'], $m['label']) : ($m['kind'] === 'lesson' ? tc("lesson.{$m['id']}.title", $m['label']) : $m['label']), 0, 80, '…')) ?></td><td><span class="status status-<?= e($m['status']) ?>"><?= e(t('status.' . $m['status'])) ?></span></td><td><?= e(date('d M Y', strtotime($m['created_at']))) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
