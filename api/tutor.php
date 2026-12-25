<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ai.php';

header('Content-Type: application/json; charset=utf-8');
$user = current_user();
if (!$user) {
    http_response_code(401);
    exit(json_encode(['error' => t('err.login_again')], JSON_UNESCAPED_UNICODE));
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['error' => 'POST only']));
}
verify_csrf();
$input = json_decode(file_get_contents('php://input'), true) ?: [];
$question = trim((string) ($input['question'] ?? ''));
$dialectId = (int) ($input['dialect_id'] ?? $user['dialect_id'] ?? 4);
if ($question === '' || mb_strlen($question) > 500) {
    http_response_code(422);
    exit(json_encode(['error' => t('err.question')], JSON_UNESCAPED_UNICODE));
}

$result = answer_question($question, $dialectId);
db()->prepare('INSERT INTO tutor_chats (user_id, dialect_id, question, answer) VALUES (?,?,?,?)')
    ->execute([$user['id'], $dialectId, $question, $result['answer']]);
echo json_encode($result, JSON_UNESCAPED_UNICODE);
