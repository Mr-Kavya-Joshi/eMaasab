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
$pageTitle = 'Learn in your own language';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-inner">
        <div class="hero-text">
            <span class="pill">गाँव की बोली में पढ़ाई · Learning in your dialect</span>
            <h1>Your village. Your language. <span class="hl">Your future.</span></h1>
            <p class="lead">eMaasab is a learning companion for rural students. Ask doubts in Bhojpuri, Awadhi, Marwari or Hindi, explore careers step by step, learn lessons from local teachers, and pick up skills that earn money.</p>
            <div class="hero-cta">
                <a href="register.php" class="btn btn-lg">Start learning – it's free</a>
                <a href="login.php" class="btn btn-lg btn-outline">I already have an account</a>
            </div>
            <div class="stats">
                <div><strong><?= $stats['dialects'] ?></strong><span>Dialects</span></div>
                <div><strong><?= $stats['words'] ?>+</strong><span>Dialect words</span></div>
                <div><strong><?= $stats['careers'] ?></strong><span>Career paths</span></div>
                <div><strong><?= $stats['skills'] ?></strong><span>Earning skills</span></div>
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
                    <p class="example-mini">🏡 Like mother cooks roti on the chulha, the leaf "cooks" food with sunlight.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="features" class="section">
    <div class="container">
        <h2 class="section-title">Everything a village learner needs</h2>
        <p class="section-sub">Four tools, one platform – built around how students in rural India actually learn.</p>
        <div class="feature-grid">
            <div class="feature">
                <div class="feature-icon">🤖</div>
                <h3>AI Tutor in your dialect</h3>
                <p>Ask any textbook doubt. The tutor answers from textbook content in your own bholi, shows the matching <b>Hindi</b> and <b>English</b> terms, and explains with examples from village life – the chulha, the khet, the haat.</p>
            </div>
            <div class="feature">
                <div class="feature-icon">🧭</div>
                <h3>Career Explorer</h3>
                <p>Teacher, nurse, agriculture officer, police, software developer, banker – see clear step-by-step paths, the exams to clear, education needed and expected salary.</p>
            </div>
            <div class="feature">
                <div class="feature-icon">🤝</div>
                <h3>Community contributions</h3>
                <p>Local volunteers and teachers add lessons, dialect vocabulary and real village examples. Teachers review every contribution so content stays authentic and correct.</p>
            </div>
            <div class="feature">
                <div class="feature-icon">🧵</div>
                <h3>Skills that earn</h3>
                <p>Learn market-valued skills like stitching, toy making, candle making and bamboo weaving – with a pricing calculator and practical tips on where and how to sell.</p>
            </div>
        </div>
    </div>
</section>

<section id="how" class="section section-alt">
    <div class="container">
        <h2 class="section-title">How it works</h2>
        <div class="steps">
            <div class="step"><span>1</span><h4>Sign up</h4><p>Create a free account as a student, volunteer or teacher and choose your dialect.</p></div>
            <div class="step"><span>2</span><h4>Ask & explore</h4><p>Ask the AI tutor, browse careers, lessons and skills – all in simple language.</p></div>
            <div class="step"><span>3</span><h4>Contribute</h4><p>Volunteers and teachers share lessons, words and examples from their village.</p></div>
            <div class="step"><span>4</span><h4>Grow</h4><p>Learn better at school, plan your career and earn with new skills.</p></div>
        </div>
    </div>
</section>

<section class="section cta-band">
    <div class="container cta-inner">
        <div>
            <h2>चलीं, पढ़ाई शुरू करीं!</h2>
            <p>Join eMaasab today and learn the way you speak.</p>
        </div>
        <a href="register.php" class="btn btn-lg btn-light">Create free account</a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
