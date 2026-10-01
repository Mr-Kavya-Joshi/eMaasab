<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
$pdo = db();
$chats = $pdo->prepare('SELECT question, created_at FROM tutor_chats WHERE user_id = ? ORDER BY id DESC LIMIT 5');
$chats->execute([$user['id']]);
$recent = $chats->fetchAll();
$myContrib = $pdo->prepare("SELECT
    (SELECT COUNT(*) FROM lessons WHERE author_id = :u) +
    (SELECT COUNT(*) FROM dialect_vocab WHERE contributed_by = :u) +
    (SELECT COUNT(*) FROM village_examples WHERE contributed_by = :u)");
$myContrib->execute(['u' => $user['id']]);
$pending = (int) $pdo->query("SELECT
    (SELECT COUNT(*) FROM lessons WHERE status='pending') +
    (SELECT COUNT(*) FROM dialect_vocab WHERE status='pending') +
    (SELECT COUNT(*) FROM village_examples WHERE status='pending')")->fetchColumn();
$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <div class="welcome">
        <div>
            <h1>नमस्ते, <?= e(explode(' ', $user['name'])[0]) ?> 👋</h1>
            <p class="muted">Dialect: <b><?= e($user['dialect_name'] ?? 'Hindi') ?></b><?= $user['village'] ? ' · Village: <b>' . e($user['village']) . '</b>' : '' ?></p>
        </div>
        <a href="tutor.php" class="btn">Ask a doubt</a>
    </div>

    <div class="card-grid">
        <a class="tile" href="tutor.php"><div class="feature-icon">🤖</div><h3>AI Tutor</h3><p>Ask textbook doubts in your dialect with Hindi & English terms.</p></a>
        <a class="tile" href="careers.php"><div class="feature-icon">🧭</div><h3>Career Explorer</h3><p>Step-by-step paths to become a teacher, nurse, officer and more.</p></a>
        <a class="tile" href="skills.php"><div class="feature-icon">🧵</div><h3>Skills</h3><p>Learn stitching, toy making and more – with pricing & selling guide.</p></a>
        <a class="tile" href="lessons.php"><div class="feature-icon">📚</div><h3>Community Lessons</h3><p>Lessons written by local teachers and volunteers.</p></a>
        <a class="tile" href="contribute.php"><div class="feature-icon">🤝</div><h3>Contribute</h3><p>Share lessons, dialect words and village examples.</p></a>
        <?php if (can_moderate($user)): ?>
            <a class="tile highlight" href="review.php"><div class="feature-icon">✅</div><h3>Review queue</h3><p><b><?= $pending ?></b> contribution(s) waiting for review.</p></a>
        <?php endif; ?>
    </div>

    <div class="grid-2 gap">
        <div class="card">
            <h3>Your recent doubts</h3>
            <?php if (!$recent): ?>
                <p class="muted">No doubts asked yet. <a href="tutor.php">Ask your first question →</a></p>
            <?php else: ?>
                <ul class="list">
                    <?php foreach ($recent as $c): ?>
                        <li><a href="tutor.php?q=<?= urlencode($c['question']) ?>"><?= e($c['question']) ?></a><small class="muted"><?= e(date('d M, H:i', strtotime($c['created_at']))) ?></small></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <div class="card">
            <h3>Your contributions</h3>
            <p class="big-num"><?= (int) $myContrib->fetchColumn() ?></p>
            <p class="muted"><?= can_contribute($user) ? 'Lessons, words and examples you have shared.' : 'Students can add dialect words and village examples. Volunteers and teachers can also add lessons.' ?></p>
            <a href="contribute.php" class="btn btn-outline btn-sm">Contribute now</a>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
