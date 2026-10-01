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
        ? ($status === 'approved' ? 'Thank you! Your contribution is live.' : 'Thank you! A teacher will review your contribution soon.')
        : 'Please fill in all required fields.', $ok ? 'success' : 'error');
    header('Location: contribute.php?tab=' . urlencode($type));
    exit;
}

$mine = $pdo->prepare("
    SELECT 'Lesson' AS kind, title AS label, status, created_at FROM lessons WHERE author_id = :u
    UNION ALL SELECT 'Word', CONCAT(dialect_word, ' = ', hindi, ' = ', english), status, created_at FROM dialect_vocab WHERE contributed_by = :u
    UNION ALL SELECT 'Example', LEFT(example_text, 80), status, created_at FROM village_examples WHERE contributed_by = :u
    ORDER BY created_at DESC LIMIT 20");
$mine->execute(['u' => $user['id']]);
$mine = $mine->fetchAll();
$tab = $_GET['tab'] ?? ($canLesson ? 'lesson' : 'vocab');
$dialectOptions = function () use ($user) {
    $out = '';
    foreach (dialects() as $d) {
        $sel = (int) $user['dialect_id'] === (int) $d['id'] ? ' selected' : '';
        $out .= '<option value="' . $d['id'] . '"' . $sel . '>' . e($d['name'] . ' – ' . $d['native_name']) . '</option>';
    }
    return $out;
};
$pageTitle = 'Contribute';
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <div class="page-head">
        <div>
            <h1>🤝 Contribute</h1>
            <p class="muted">Help keep eMaasab authentic – share lessons, words from your bholi and examples from village life.
                <?= $status === 'pending' ? 'Teachers review every contribution before it goes live.' : 'As a ' . e($user['role']) . ', your contributions go live immediately.' ?></p>
        </div>
    </div>
    <div class="tabs" data-tabs>
        <?php if ($canLesson): ?><button class="tab <?= $tab === 'lesson' ? 'active' : '' ?>" data-tab="lesson">📚 Lesson</button><?php endif; ?>
        <button class="tab <?= $tab === 'vocab' ? 'active' : '' ?>" data-tab="vocab">🗣️ Dialect word</button>
        <button class="tab <?= $tab === 'example' ? 'active' : '' ?>" data-tab="example">🏡 Village example</button>
    </div>

    <div class="card">
        <?php if ($canLesson): ?>
        <form method="post" class="form grid-2 tab-panel <?= $tab === 'lesson' ? 'active' : '' ?>" data-panel="lesson">
            <?= csrf_field() ?><input type="hidden" name="type" value="lesson">
            <label class="span-2">Lesson title *<input name="title" required maxlength="200"></label>
            <label>Subject
                <select name="subject"><?php foreach (['Science', 'Mathematics', 'Hindi', 'English', 'Social Science', 'General'] as $s): ?><option><?= $s ?></option><?php endforeach; ?></select>
            </label>
            <label>Class<input name="class_level" placeholder="e.g. Class 6"></label>
            <label class="span-2">Dialect<select name="dialect_id"><?= $dialectOptions() ?></select></label>
            <label class="span-2">Lesson content *<textarea name="content" rows="6" required></textarea></label>
            <label class="span-2">Village-life example<textarea name="village_example" rows="3" placeholder="Explain using the khet, chulha, haat, cattle…"></textarea></label>
            <button class="btn span-2" type="submit">Submit lesson</button>
        </form>
        <?php endif; ?>
        <form method="post" class="form grid-2 tab-panel <?= $tab === 'vocab' ? 'active' : '' ?>" data-panel="vocab">
            <?= csrf_field() ?><input type="hidden" name="type" value="vocab">
            <label class="span-2">Dialect *<select name="dialect_id"><?= $dialectOptions() ?></select></label>
            <label>Word in dialect *<input name="dialect_word" required placeholder="e.g. पतई"></label>
            <label>Hindi word *<input name="hindi" required placeholder="e.g. पत्ती"></label>
            <label class="span-2">English word *<input name="english" required placeholder="e.g. Leaf"></label>
            <p class="muted small span-2">Approved words are used by the AI Tutor straight away when it answers in this dialect.</p>
            <button class="btn span-2" type="submit">Submit word</button>
        </form>
        <form method="post" class="form grid-2 tab-panel <?= $tab === 'example' ? 'active' : '' ?>" data-panel="example">
            <?= csrf_field() ?><input type="hidden" name="type" value="example">
            <label>Topic keywords *<input name="topic_keywords" required placeholder="e.g. friction, घर्षण, force"></label>
            <label>Dialect<select name="dialect_id"><option value="">Any</option><?= $dialectOptions() ?></select></label>
            <label class="span-2">Example from village life *<textarea name="example_text" rows="4" required placeholder="e.g. A bullock cart wheel needs grease so it turns easily – grease reduces friction."></textarea></label>
            <button class="btn span-2" type="submit">Submit example</button>
        </form>
    </div>

    <div class="card">
        <h3>Your contributions</h3>
        <?php if (!$mine): ?><p class="muted">Nothing yet.</p><?php else: ?>
            <table class="table">
                <thead><tr><th>Type</th><th>Content</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                <?php foreach ($mine as $m): ?>
                    <tr><td><?= e($m['kind']) ?></td><td><?= e($m['label']) ?></td><td><span class="status status-<?= e($m['status']) ?>"><?= e($m['status']) ?></span></td><td><?= e(date('d M Y', strtotime($m['created_at']))) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
