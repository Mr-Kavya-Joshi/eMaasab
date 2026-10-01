<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$stmt = db()->prepare('SELECT * FROM skills WHERE id = ?');
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$skill = $stmt->fetch();
if (!$skill) {
    http_response_code(404);
    exit('Skill not found. <a href="skills.php">Back</a>');
}
$lines = fn(string $t) => array_filter(array_map('trim', explode("\n", $t)));
$pageTitle = $skill['title'];
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <a href="skills.php" class="back">← All skills</a>
    <div class="detail-head">
        <div class="feature-icon big"><?= e($skill['icon']) ?></div>
        <div>
            <h1><?= e($skill['title']) ?> <small class="hi"><?= e($skill['title_hi']) ?></small></h1>
            <p class="lead"><?= e($skill['summary']) ?></p>
        </div>
    </div>
    <div class="info-row">
        <div class="info"><span>📈 Level</span><b><?= e($skill['difficulty']) ?></b></div>
        <div class="info"><span>⏱ Time to learn</span><b><?= e($skill['time_to_learn']) ?></b></div>
        <div class="info"><span>💰 Market price</span><b>₹<?= (int) $skill['price_min'] ?> – ₹<?= (int) $skill['price_max'] ?> per piece</b></div>
    </div>

    <div class="grid-2 gap">
        <div class="card">
            <h3>🧰 What you need</h3>
            <ul class="bullets"><?php foreach ($lines($skill['materials']) as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
            <h3>🪜 Step-by-step</h3>
            <ol class="timeline compact">
                <?php $i = 1; foreach ($lines($skill['steps']) as $st): ?>
                    <li><span class="dot"><?= $i++ ?></span><div><p><?= e($st) ?></p></div></li>
                <?php endforeach; ?>
            </ol>
        </div>
        <div>
            <div class="card calc" id="price-calc"
                 data-min="<?= (int) $skill['price_min'] ?>" data-max="<?= (int) $skill['price_max'] ?>">
                <h3>🧮 Pricing calculator</h3>
                <p class="muted small">Fill in your own costs to find a fair selling price.</p>
                <div class="grid-2">
                    <label>Material cost per piece (₹)<input type="number" min="0" id="c-material" value="<?= (int) $skill['material_cost'] ?>"></label>
                    <label>Hours per piece<input type="number" min="0" step="0.25" id="c-hours" value="<?= e($skill['hours_per_piece']) ?>"></label>
                    <label>Your labour rate (₹/hour)<input type="number" min="0" id="c-rate" value="60"></label>
                    <label>Profit margin (%)<input type="number" min="0" id="c-margin" value="25"></label>
                </div>
                <div class="calc-result">
                    <div><span>Cost price</span><b id="r-cost">–</b></div>
                    <div><span>Suggested price</span><b id="r-price">–</b></div>
                    <div><span>Profit / piece</span><b id="r-profit">–</b></div>
                </div>
                <p id="r-hint" class="small"></p>
            </div>
            <div class="card">
                <h3>🏷️ Pricing guidance</h3>
                <ul class="bullets"><?php foreach ($lines($skill['pricing_tips']) as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul>
                <h3>🛒 Where & how to sell</h3>
                <ul class="bullets"><?php foreach ($lines($skill['selling_tips']) as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
