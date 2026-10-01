<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
$chapters = db()->query('SELECT subject, class_level, chapter FROM textbook_chunks ORDER BY subject, class_level')->fetchAll();
$suggestions = [
    'पौधा आपन खाना कइसे बनावेला?',
    'How does rain happen?',
    'भिन्न क्या होती है?',
    'Which soil is best for crops?',
    'बीज से पौधा कैसे बनता है?',
];
$pageTitle = 'AI Tutor';
require __DIR__ . '/includes/header.php';
?>
<section class="container page tutor-page">
    <div class="tutor-layout">
        <aside class="card tutor-side">
            <h3>🤖 AI Tutor</h3>
            <p class="muted">Ask any doubt from your textbook. Answers come in your dialect with Hindi & English terms and a village-life example.</p>
            <label class="field-label">Answer in
                <select id="dialect">
                    <?php foreach (dialects() as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= (int) $user['dialect_id'] === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['name'] . ' – ' . $d['native_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <h4>Textbook chapters</h4>
            <ul class="chapter-list">
                <?php foreach ($chapters as $c): ?>
                    <li><span class="tag"><?= e($c['subject']) ?></span> <?= e($c['chapter']) ?> <small class="muted"><?= e($c['class_level']) ?></small></li>
                <?php endforeach; ?>
            </ul>
            <p class="muted small">Mode: <b><?= GEMINI_API_KEY ? 'Gemini AI + textbook' : 'Offline textbook tutor' ?></b></p>
        </aside>

        <div class="card chat-card">
            <div id="chat" class="chat">
                <div class="msg bot">
                    <div class="bubble bot">
                        <p>नमस्ते <?= e(explode(' ', $user['name'])[0]) ?>! Ask me anything from your Science or Maths textbook. You can type in your bholi, Hindi or English.</p>
                    </div>
                </div>
            </div>
            <div class="chips" id="chips">
                <?php foreach ($suggestions as $s): ?>
                    <button type="button" class="chip"><?= e($s) ?></button>
                <?php endforeach; ?>
            </div>
            <form id="ask-form" class="ask-form">
                <button type="button" id="mic" class="icon-btn" title="Speak your question" hidden>🎤</button>
                <input id="question" maxlength="500" placeholder="अपना सवाल लिखें… / Type your doubt…" autocomplete="off" value="<?= e($_GET['q'] ?? '') ?>">
                <button class="btn" type="submit">Ask</button>
            </form>
        </div>
    </div>
</section>
<script>window.TUTOR = true;</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
