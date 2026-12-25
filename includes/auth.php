<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/i18n.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['lang'])) {
    set_lang((string) $_GET['lang']);
    $params = $_GET;
    unset($params['lang']);
    $path = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    header('Location: ' . $path . ($params ? '?' . http_build_query($params) : ''));
    exit;
}

/** After login/registration: use the user's dialect as the site language unless they picked one explicitly. */
function apply_user_lang(int $userId): void
{
    if (isset($_COOKIE['lang'])) {
        return;
    }
    $stmt = db()->prepare('SELECT d.code FROM users u JOIN dialects d ON d.id = u.dialect_id WHERE u.id = ?');
    $stmt->execute([$userId]);
    $code = $stmt->fetchColumn();
    if ($code) {
        set_lang($code, false);
    }
}

/** Dialect id that matches the current site language (used as the tutor default). */
function lang_dialect_id(?array $user): int
{
    $stmt = db()->prepare('SELECT id FROM dialects WHERE code = ?');
    $stmt->execute([current_lang()]);
    $id = $stmt->fetchColumn();
    return (int) ($id ?: ($user['dialect_id'] ?? 4));
}

function e(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $stmt = db()->prepare('SELECT u.*, d.name AS dialect_name, d.native_name AS dialect_native FROM users u LEFT JOIN dialects d ON d.id = u.dialect_id WHERE u.id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch() ?: null;
        }
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? 'dashboard.php'));
        exit;
    }
    return $user;
}

function can_contribute(array $user): bool
{
    return in_array($user['role'], ['volunteer', 'teacher', 'admin'], true);
}

function can_moderate(array $user): bool
{
    return in_array($user['role'], ['teacher', 'admin'], true);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrf_token(), $token)) {
        http_response_code(400);
        exit(t('err.csrf'));
    }
}

function flash(?string $msg = null, string $type = 'success'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function dialects(): array
{
    return db()->query('SELECT * FROM dialects ORDER BY id')->fetchAll();
}
