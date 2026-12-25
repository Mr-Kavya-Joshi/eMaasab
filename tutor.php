<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
$chapters = db()->query('SELECT id, subject, class_level, chapter FROM textbook_chunks ORDER BY subject, class_level')->fetchAll();
$selectedDialect = lang_dialect_id($user);
$suggestions = [t('tutor.sug1'), t('tutor.sug2'), t('tutor.sug3'), t('tutor.sug4'), t('tutor.sug5')];
$pageTitle = t('nav.tutor');
require __DIR__ . '/includes/header.php';
?>
<section class="container page tutor-page">
    <div class="tutor-layout">
        <aside class="card tutor-side">
            <h3>🤖 <?= e(t('nav.tutor')) ?></h3>
            <p class="muted"><?= e(t('tutor.intro')) ?></p>
            <label class="field-label"><?= e(t('tutor.answer_in')) ?>
                <select id="dialect">
                    <?php foreach (dialects() as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= $selectedDialect === (int) $d['id'] ? 'selected' : '' ?>><?= e(dialect_label($d)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <h4><?= e(t('tutor.chapters')) ?></h4>
            <ul class="chapter-list">
                <?php foreach ($chapters as $c): ?>
                    <li><span class="tag"><?= e(t('subject.' . $c['subject'])) ?></span> <?= e(tc('chapter.' . $c['id'], $c['chapter'])) ?> <small class="muted"><?= e(t('common.class', ['n' => preg_replace('/\D/', '', $c['class_level'])])) ?></small></li>
                <?php endforeach; ?>
            </ul>
            <p class="muted small"><?= e(t('tutor.mode')) ?>: <b><?= e(GEMINI_API_KEY ? t('tutor.mode_ai') : t('tutor.mode_offline')) ?></b></p>
        </aside>

        <div class="card chat-card">
            <div id="chat" class="chat">
                <div class="msg bot">
                    <div class="bubble bot">
                        <p><?= e(t('tutor.welcome', ['name' => explode(' ', $user['name'])[0]])) ?></p>
                    </div>
                </div>
            </div>
            <div class="chips" id="chips">
                <?php foreach ($suggestions as $s): ?>
                    <button type="button" class="chip"><?= e($s) ?></button>
                <?php endforeach; ?>
            </div>
            <form id="ask-form" class="ask-form">
                <button type="button" id="mic" class="icon-btn" title="<?= e(t('tutor.speak')) ?>" hidden>🎤</button>
                <input id="question" maxlength="500" placeholder="<?= e(t('tutor.placeholder')) ?>" autocomplete="off" value="<?= e($_GET['q'] ?? '') ?>">
                <button class="btn" type="submit"><?= e(t('tutor.ask')) ?></button>
            </form>
            <p class="muted roman-hint">⌨️ <?= e(t('tutor.roman_hint')) ?></p>
        </div>
    </div>
</section>
<script>window.TUTOR = true;</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
