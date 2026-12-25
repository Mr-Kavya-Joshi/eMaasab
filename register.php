<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) {
    header('Location: dashboard.php');
    exit;
}
$errors = [];
$form = ['name' => '', 'email' => '', 'role' => 'student', 'village' => '', 'dialect_id' => '1'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($form as $k => $_) {
        $form[$k] = trim($_POST[$k] ?? '');
    }
    $password = $_POST['password'] ?? '';
    if (mb_strlen($form['name']) < 2) {
        $errors[] = t('auth.err_name');
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = t('auth.err_email');
    }
    if (strlen($password) < 6) {
        $errors[] = t('auth.err_password');
    }
    if (!in_array($form['role'], ['student', 'volunteer', 'teacher'], true)) {
        $errors[] = t('auth.err_role');
    }
    $stmt = db()->prepare('SELECT 1 FROM users WHERE email = ?');
    $stmt->execute([$form['email']]);
    if ($stmt->fetch()) {
        $errors[] = t('auth.err_exists');
    }
    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO users (name, email, password_hash, role, village, dialect_id) VALUES (?,?,?,?,?,?)');
        $stmt->execute([
            $form['name'], $form['email'], password_hash($password, PASSWORD_DEFAULT),
            $form['role'], $form['village'] ?: null, (int) $form['dialect_id'] ?: null,
        ]);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) db()->lastInsertId();
        apply_user_lang((int) $_SESSION['user_id']);
        flash(t('auth.welcome_new', ['name' => $form['name']]));
        header('Location: dashboard.php');
        exit;
    }
}
$pageTitle = t('auth.create_account');
require __DIR__ . '/includes/header.php';
?>
<section class="auth">
    <div class="auth-card wide">
        <h1><?= e(t('auth.join_title')) ?></h1>
        <p class="muted"><?= e(t('auth.join_sub')) ?></p>
        <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
        <form method="post" class="form grid-2">
            <?= csrf_field() ?>
            <label><?= e(t('auth.name')) ?><input name="name" required value="<?= e($form['name']) ?>"></label>
            <label><?= e(t('auth.email')) ?><input type="email" name="email" required value="<?= e($form['email']) ?>"></label>
            <label><?= e(t('auth.password')) ?><input type="password" name="password" required minlength="6"></label>
            <label><?= e(t('auth.village')) ?><input name="village" value="<?= e($form['village']) ?>"></label>
            <label><?= e(t('auth.i_am')) ?>
                <select name="role">
                    <?php foreach (['student' => t('role.student'), 'volunteer' => t('role.volunteer_long'), 'teacher' => t('role.teacher')] as $v => $l): ?>
                        <option value="<?= $v ?>" <?= $form['role'] === $v ? 'selected' : '' ?>><?= e($l) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label><?= e(t('auth.my_dialect')) ?>
                <select name="dialect_id">
                    <?php foreach (dialects() as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= (string) $form['dialect_id'] === (string) $d['id'] ? 'selected' : '' ?>><?= e(dialect_label($d)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn btn-block span-2" type="submit"><?= e(t('auth.create_account')) ?></button>
        </form>
        <p class="muted center"><?= e(t('auth.already')) ?> <a href="login.php"><?= e(t('nav.login')) ?></a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
