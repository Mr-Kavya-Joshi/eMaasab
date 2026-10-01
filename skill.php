<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$stmt = db()->prepare('SELECT * FROM skills WHERE id = ?');
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$skill = $stmt->fetch();
if (!$skill) {
    http_response_code(404);
    exit(e(t('skills.not_found')) . ' <a href="skills.php">' . e(t('common.back')) . '</a>');
}
$id = $skill['id'];
$lines = fn(string $field, string $col) => array_filter(array_map('trim', explode("\n", tc("skill.$id.$field", $skill[$col]))));
$title = tc("skill.$id.title", $skill['title']);
$range = t('skills.per_piece', ['min' => $skill['price_min'], 'max' => $skill['price_max']]);
$pageTitle = $title;
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <a href="skills.php" class="back">← <?= e(t('skills.all')) ?></a>
    <div class="detail-head">
        <div class="feature-icon big"><?= e($skill['icon']) ?></div>
        <div>
            <h1><?= e($title) ?> <?php if (current_lang() === 'en'): ?><small class="hi"><?= e($skill['title_hi']) ?></small><?php endif; ?></h1>
            <p class="lead"><?= e(tc("skill.$id.summary", $skill['summary'])) ?></p>
        </div>
    </div>
    <div class="info-row">
        <div class="info"><span>📈 <?= e(t('skills.level')) ?></span><b><?= e(t('level.' . $skill['difficulty'])) ?></b></div>
        <div class="info"><span>⏱ <?= e(t('skills.time')) ?></span><b><?= e(tc("skill.$id.time", $skill['time_to_learn'])) ?></b></div>
        <div class="info"><span>💰 <?= e(t('skills.market_price')) ?></span><b><?= e($range) ?></b></div>
    </div>

    <div class="grid-2 gap">
        <div class="card">
            <h3>🧰 <?= e(t('skills.need')) ?></h3>
            <ul class="bullets"><?php foreach ($lines('materials', 'materials') as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
            <h3>🪜 <?= e(t('skills.steps')) ?></h3>
            <ol class="timeline compact">
                <?php $i = 1; foreach ($lines('steps', 'steps') as $st): ?>
                    <li><span class="dot"><?= $i++ ?></span><div><p><?= e($st) ?></p></div></li>
                <?php endforeach; ?>
            </ol>
        </div>
        <div>
            <div class="card calc" id="price-calc"
                 data-min="<?= (int) $skill['price_min'] ?>" data-max="<?= (int) $skill['price_max'] ?>">
                <h3>🧮 <?= e(t('skills.calc')) ?></h3>
                <p class="muted small"><?= e(t('skills.calc_sub')) ?></p>
                <div class="grid-2">
                    <label><?= e(t('skills.c_material')) ?><input type="number" min="0" id="c-material" value="<?= (int) $skill['material_cost'] ?>"></label>
                    <label><?= e(t('skills.c_hours')) ?><input type="number" min="0" step="0.25" id="c-hours" value="<?= e($skill['hours_per_piece']) ?>"></label>
                    <label><?= e(t('skills.c_rate')) ?><input type="number" min="0" id="c-rate" value="60"></label>
                    <label><?= e(t('skills.c_margin')) ?><input type="number" min="0" id="c-margin" value="25"></label>
                </div>
                <div class="calc-result">
                    <div><span><?= e(t('skills.r_cost')) ?></span><b id="r-cost">–</b></div>
                    <div><span><?= e(t('skills.r_price')) ?></span><b id="r-price">–</b></div>
                    <div><span><?= e(t('skills.r_profit')) ?></span><b id="r-profit">–</b></div>
                </div>
                <p id="r-hint" class="small"></p>
            </div>
            <div class="card">
                <h3>🏷️ <?= e(t('skills.pricing')) ?></h3>
                <ul class="bullets"><?php foreach ($lines('pricing', 'pricing_tips') as $tip): ?><li><?= e($tip) ?></li><?php endforeach; ?></ul>
                <h3>🛒 <?= e(t('skills.selling')) ?></h3>
                <ul class="bullets"><?php foreach ($lines('selling', 'selling_tips') as $tip): ?><li><?= e($tip) ?></li><?php endforeach; ?></ul>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
