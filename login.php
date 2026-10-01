<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) {
    header('Location: dashboard.php');
    exit;
}
$error = '';
$email = '';
$next = $_GET['next'] ?? $_POST['next'] ?? 'dashboard.php';
$parts = parse_url($next);
$next = basename($parts['path'] ?? '') . (isset($parts['query']) ? '?' . $parts['query'] : '');
if (!preg_match('/^[a-z_]+\.php(\?.*)?$/', $next)) {
    $next = 'dashboard.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $row = $stmt->fetch();
    if ($row && password_verify($password, $row['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $row['id'];
        apply_user_lang((int) $row['id']);
        header('Location: ' . $next);
        exit;
    }
    $error = t('auth.wrong');
}
$pageTitle = t('nav.login');
require __DIR__ . '/includes/header.php';
?>
<section class="auth">
    <div class="auth-card">
        <h1><?= e(t('auth.welcome')) ?></h1>
        <p class="muted"><?= e(t('auth.login_sub')) ?></p>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <label><?= e(t('auth.email')) ?><input type="email" name="email" required value="<?= e($email) ?>" autofocus></label>
            <label><?= e(t('auth.password')) ?><input type="password" name="password" required></label>
            <button class="btn btn-block" type="submit"><?= e(t('nav.login')) ?></button>
        </form>
        <p class="muted center"><?= e(t('auth.new_here')) ?> <a href="register.php"><?= e(t('auth.create_account')) ?></a></p>
        <div class="demo-box">
            <strong><?= e(t('auth.demo')) ?></strong>
            <span><?= e(t('role.student')) ?>: student@emaasab.in / password123</span>
            <span><?= e(t('role.teacher')) ?>: teacher@emaasab.in / password123</span>
            <span><?= e(t('role.admin')) ?>: admin@emaasab.in / admin123</span>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
