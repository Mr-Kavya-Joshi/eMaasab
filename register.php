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
        $errors[] = 'Please enter your name.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if (!in_array($form['role'], ['student', 'volunteer', 'teacher'], true)) {
        $errors[] = 'Choose a valid role.';
    }
    $stmt = db()->prepare('SELECT 1 FROM users WHERE email = ?');
    $stmt->execute([$form['email']]);
    if ($stmt->fetch()) {
        $errors[] = 'An account with this email already exists.';
    }
    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO users (name, email, password_hash, role, village, dialect_id) VALUES (?,?,?,?,?,?)');
        $stmt->execute([
            $form['name'], $form['email'], password_hash($password, PASSWORD_DEFAULT),
            $form['role'], $form['village'] ?: null, (int) $form['dialect_id'] ?: null,
        ]);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) db()->lastInsertId();
        flash('Welcome to eMaasab, ' . $form['name'] . '!');
        header('Location: dashboard.php');
        exit;
    }
}
$pageTitle = 'Create account';
require __DIR__ . '/includes/header.php';
?>
<section class="auth">
    <div class="auth-card wide">
        <h1>Join eMaasab</h1>
        <p class="muted">Free for every learner, volunteer and teacher.</p>
        <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
        <form method="post" class="form grid-2">
            <?= csrf_field() ?>
            <label>Full name<input name="name" required value="<?= e($form['name']) ?>"></label>
            <label>Email<input type="email" name="email" required value="<?= e($form['email']) ?>"></label>
            <label>Password<input type="password" name="password" required minlength="6"></label>
            <label>Village / Town<input name="village" value="<?= e($form['village']) ?>"></label>
            <label>I am a
                <select name="role">
                    <?php foreach (['student' => 'Student', 'volunteer' => 'Local volunteer', 'teacher' => 'Teacher'] as $v => $l): ?>
                        <option value="<?= $v ?>" <?= $form['role'] === $v ? 'selected' : '' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>My dialect
                <select name="dialect_id">
                    <?php foreach (dialects() as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= (string) $form['dialect_id'] === (string) $d['id'] ? 'selected' : '' ?>><?= e($d['name'] . ' – ' . $d['native_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn btn-block span-2" type="submit">Create account</button>
        </form>
        <p class="muted center">Already registered? <a href="login.php">Login</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
