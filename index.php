<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) {
    header('Location: dashboard.php');
    exit;
}
$stats = [
    'dialects' => (int) db()->query('SELECT COUNT(*) FROM dialects')->fetchColumn(),
    'words' => (int) db()->query("SELECT COUNT(*) FROM dialect_vocab WHERE status='approved'")->fetchColumn(),
    'careers' => (int) db()->query('SELECT COUNT(*) FROM careers')->fetchColumn(),
    'skills' => (int) db()->query('SELECT COUNT(*) FROM skills')->fetchColumn(),
];
$pageTitle = t('landing.title');
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-inner">
        <div class="hero-text">
            <span class="pill"><?= e(t('landing.pill')) ?></span>
            <h1><?= e(t('landing.h1a')) ?> <span class="hl"><?= e(t('landing.h1b')) ?></span></h1>
            <p class="lead"><?= e(t('landing.lead')) ?></p>
            <img src="villageimg.png" alt="madhubani" width="500" height="200">
            <div class="hero-cta">
                <a href="register.php" class="btn btn-lg"><?= e(t('landing.cta_start')) ?></a>
                <a href="login.php" class="btn btn-lg btn-outline"><?= e(t('landing.cta_login')) ?></a>
            </div>
            <div class="stats">
                <div><strong><?= $stats['dialects'] ?></strong><span><?= e(t('landing.stat_dialects')) ?></span></div>
                <div><strong><?= $stats['words'] ?>+</strong><span><?= e(t('landing.stat_words')) ?></span></div>
                <div><strong><?= $stats['careers'] ?></strong><span><?= e(t('landing.stat_careers')) ?></span></div>
                <div><strong><?= $stats['skills'] ?></strong><span><?= e(t('landing.stat_skills')) ?></span></div>
            </div>
        </div>
        <div class="hero-card">
            <div class="chat-preview">
                <div class="bubble user">पौधा आपन खाना कइसे बनावेला?</div>
                <div class="bubble bot">
                    <p>देखीं, हरियर <b>पतई</b> <b>सुरुज</b> के रोशनी से खाना बनावेले – एकरा के प्रकाश संश्लेषण कहल जाला...</p>
                    <div class="terms-mini">
                        <span>पतई · पत्ती · Leaf</span>
                        <span>सुरुज · सूरज · Sun</span>
                    </div>
                    <p class="example-mini">🏡 <?= e(t('landing.preview_example')) ?></p>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="features" class="section">
    <div class="container">
        <h2 class="section-title"><?= e(t('landing.features_title')) ?></h2>
        <p class="section-sub"><?= e(t('landing.features_sub')) ?></p>
        <div style="display: flex; justify-content: center; gap: 20px; flex-wrap: wrap;">
            <video style="border: 4px solid #333333; border-radius: 10px; max-width: 100%;" width="640" height="360" controls poster="thumbnail_kumaoni.png">
                <source src="kumaoni_dr.mp4" type="video/mp4">
                Your browser does not support the video tag.
            </video>
            <video style="border: 4px solid #333333; border-radius: 10px; max-width: 100%;" width="640" height="360" controls poster="thumbnail_marwari.png">
                <source src="Rajasthani_iit.mp4" type="video/mp4">
                Your browser does not support the video tag.
            </video>
        </div>

        <div class="feature-grid">
            <div class="feature">
                <div class="feature-icon">🤖</div>
                <h3><?= e(t('landing.f1_title')) ?></h3>
                <p><?= e(t('landing.f1_text')) ?></p>
            </div>
            <div class="feature">
                <div class="feature-icon">🧭</div>
                <h3><?= e(t('landing.f2_title')) ?></h3>
                <p><?= e(t('landing.f2_text')) ?></p>
            </div>
            <div class="feature">
                <div class="feature-icon">🤝</div>
                <h3><?= e(t('landing.f3_title')) ?></h3>
                <p><?= e(t('landing.f3_text')) ?></p>
            </div>
            <div class="feature">
                <div class="feature-icon">🧵</div>
                <h3><?= e(t('landing.f4_title')) ?></h3>
                <p><?= e(t('landing.f4_text')) ?></p>
            </div>
        </div>
    </div>
</section>

<section id="how" class="section section-alt">
    <div class="container">
        <h2 class="section-title"><?= e(t('landing.how_title')) ?></h2>
        <div class="steps">
            <?php for ($i = 1; $i <= 4; $i++): ?>
                <div class="step"><span><?= $i ?></span><h4><?= e(t("landing.s{$i}_title")) ?></h4><p><?= e(t("landing.s{$i}_text")) ?></p></div>
            <?php endfor; ?>
        </div>
    </div>
</section>

<section class="section cta-band">
    <div class="container cta-inner">
        <div>
            <h2><?= e(t('landing.band_title')) ?></h2>
            <p><?= e(t('landing.band_text')) ?></p>
        </div>
        <a href="register.php" class="btn btn-lg btn-light"><?= e(t('landing.band_cta')) ?></a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
