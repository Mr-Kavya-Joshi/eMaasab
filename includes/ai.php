<?php
require_once __DIR__ . '/db.php';

function tokenize(string $text): array
{
    $words = preg_split('/[^\p{L}\p{M}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY);
    return array_values(array_filter($words, fn($w) => mb_strlen($w) > 2));
}

function contains_word(string $haystack, string $needle): bool
{
    $pattern = '/(?<![\p{L}\p{M}])' . preg_quote(mb_strtolower($needle), '/') . '(?![\p{L}\p{M}])/u';
    return (bool) preg_match($pattern, mb_strtolower($haystack));
}

function approved_vocab(int $dialectId): array
{
    $stmt = db()->prepare("SELECT dialect_word, hindi, english, dialect_id FROM dialect_vocab WHERE status='approved' AND dialect_id IN (?, 4) ORDER BY dialect_id = 4, id");
    $stmt->execute([$dialectId]);
    return $stmt->fetchAll();
}

/** Adds Hindi + English equivalents of any dialect words used in the question, to improve retrieval. */
function expand_query(string $question, array $vocab): string
{
    $extra = [];
    foreach ($vocab as $v) {
        if (contains_word($question, $v['dialect_word']) || contains_word($question, $v['english'])) {
            $extra[] = $v['hindi'] . ' ' . $v['english'] . ' ' . $v['dialect_word'];
        }
    }
    return $question . ' ' . implode(' ', $extra);
}

function score_text(string $query, array $tokens, string $keywords, string $body): int
{
    $score = 0;
    foreach (array_filter(array_map('trim', explode(',', $keywords))) as $kw) {
        if (mb_stripos($query, $kw) !== false) {
            $score += 3;
        }
    }
    $bodyLower = mb_strtolower($body);
    foreach ($tokens as $t) {
        if (mb_strpos($bodyLower, $t) !== false) {
            $score += 1;
        }
    }
    return $score;
}

function find_textbook_chunk(string $query): ?array
{
    $tokens = tokenize($query);
    $best = null;
    $bestScore = 0;
    foreach (db()->query('SELECT * FROM textbook_chunks')->fetchAll() as $chunk) {
        $s = score_text($query, $tokens, $chunk['keywords'], $chunk['chapter'] . ' ' . $chunk['content_en'] . ' ' . $chunk['content_hi']);
        if ($s > $bestScore) {
            $bestScore = $s;
            $best = $chunk;
        }
    }
    return $bestScore >= 3 ? $best : null;
}

function find_lesson(string $query): ?array
{
    $tokens = tokenize($query);
    $best = null;
    $bestScore = 0;
    foreach (db()->query("SELECT l.*, u.name AS author FROM lessons l LEFT JOIN users u ON u.id = l.author_id WHERE l.status='approved'")->fetchAll() as $l) {
        $s = score_text($query, $tokens, '', $l['title'] . ' ' . $l['content']);
        if ($s > $bestScore) {
            $bestScore = $s;
            $best = $l;
        }
    }
    return $bestScore >= 2 ? $best : null;
}

function find_example(string $query, int $dialectId): ?string
{
    $tokens = tokenize($query);
    $best = null;
    $bestScore = 0;
    foreach (db()->query("SELECT * FROM village_examples WHERE status='approved'")->fetchAll() as $ex) {
        $s = score_text($query, $tokens, $ex['topic_keywords'], $ex['example_text']);
        if ((int) $ex['dialect_id'] === $dialectId) {
            $s += 1;
        }
        if ($s > $bestScore) {
            $bestScore = $s;
            $best = $ex['example_text'];
        }
    }
    return $bestScore >= 3 ? $best : null;
}

/** Replace standard Hindi words with the dialect's own words. */
function dialectize(string $hindiText, array $vocab, int $dialectId): string
{
    foreach ($vocab as $v) {
        if ((int) $v['dialect_id'] !== $dialectId || $v['hindi'] === $v['dialect_word']) {
            continue;
        }
        $pattern = '/(?<![\p{L}\p{M}])' . preg_quote($v['hindi'], '/') . '(?![\p{L}\p{M}])/u';
        $hindiText = preg_replace($pattern, $v['dialect_word'], $hindiText);
    }
    return $hindiText;
}

function matching_terms(string $text, array $vocab): array
{
    $terms = [];
    foreach ($vocab as $v) {
        $key = mb_strtolower($v['english']);
        if (isset($terms[$key])) {
            continue;
        }
        if (contains_word($text, $v['hindi']) || contains_word($text, $v['dialect_word']) || contains_word($text, $v['english'])) {
            $terms[$key] = ['dialect' => $v['dialect_word'], 'hindi' => $v['hindi'], 'english' => $v['english']];
        }
    }
    return array_values(array_slice($terms, 0, 8));
}

function ask_gemini(string $question, array $dialect, ?array $chunk, ?array $lesson, ?string $example, array $vocab): ?array
{
    if (GEMINI_API_KEY === '' || !function_exists('curl_init')) {
        return null;
    }
    $glossary = implode("\n", array_map(fn($v) => "- {$v['dialect_word']} = {$v['hindi']} = {$v['english']}", $vocab));
    $context = $chunk ? "TEXTBOOK ({$chunk['subject']}, {$chunk['class_level']}, {$chunk['chapter']}):\n{$chunk['content_en']}\n{$chunk['content_hi']}" : 'No matching textbook passage was found.';
    if ($lesson) {
        $context .= "\n\nCOMMUNITY LESSON \"{$lesson['title']}\":\n{$lesson['content']}";
    }
    $exampleText = $example ?: 'none – create a short, realistic example from Indian village life (farming, chulha, haat, cattle, well, festivals).';
    $prompt = <<<PROMPT
You are eMaasab, a friendly tutor for rural Indian school students.
Answer the student's doubt in the {$dialect['name']} dialect ({$dialect['native_name']}), written in Devanagari, using simple words a child understands.
Base the answer on the textbook context below. If the context does not cover the question, answer briefly from standard school-level knowledge and say it is not from the textbook.
Prefer these dialect words where they fit:
{$glossary}

{$context}

VILLAGE EXAMPLE TO USE: {$exampleText}

STUDENT QUESTION: {$question}

Reply ONLY with JSON of this shape:
{"answer": "4-6 sentence answer in {$dialect['name']}", "answer_en": "the same answer in simple English", "terms": [{"dialect": "...", "hindi": "...", "english": "..."}], "example": "one village-life example in {$dialect['name']}"}
Include 3-6 key terms from the answer in "terms".
PROMPT;

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode(GEMINI_MODEL) . ':generateContent';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . GEMINI_API_KEY],
        CURLOPT_POSTFIELDS => json_encode([
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0.4],
        ]),
    ]);
    $raw = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false || $status !== 200) {
        return null;
    }
    $text = json_decode($raw, true)['candidates'][0]['content']['parts'][0]['text'] ?? '';
    $data = json_decode($text, true);
    if (!is_array($data) || empty($data['answer'])) {
        return null;
    }
    return [
        'answer' => (string) $data['answer'],
        'answer_en' => (string) ($data['answer_en'] ?? ''),
        'terms' => array_values(array_filter($data['terms'] ?? [], fn($t) => is_array($t) && isset($t['hindi'], $t['english']))),
        'example' => (string) ($data['example'] ?? $example ?? ''),
    ];
}

function answer_question(string $question, int $dialectId): array
{
    $stmt = db()->prepare('SELECT * FROM dialects WHERE id = ?');
    $stmt->execute([$dialectId]);
    $dialect = $stmt->fetch() ?: db()->query('SELECT * FROM dialects WHERE id = 4')->fetch();
    $dialectId = (int) $dialect['id'];

    $vocab = approved_vocab($dialectId);
    $query = expand_query($question, $vocab);
    $chunk = find_textbook_chunk($query);
    $lesson = find_lesson($query);
    $example = find_example($query . ' ' . ($chunk['keywords'] ?? ''), $dialectId);
    $source = $chunk ? "{$chunk['subject']} · {$chunk['class_level']} · {$chunk['chapter']}" : null;
    $lessonRef = $lesson ? ['title' => $lesson['title'], 'author' => $lesson['author']] : null;

    $ai = ask_gemini($question, $dialect, $chunk, $lesson, $example, $vocab);
    if ($ai) {
        return $ai + ['mode' => 'ai', 'source' => $source, 'lesson' => $lessonRef, 'dialect' => $dialect['name']];
    }

    if (!$chunk && !$lesson) {
        $topics = implode(', ', db()->query('SELECT chapter FROM textbook_chunks')->fetchAll(PDO::FETCH_COLUMN));
        return [
            'mode' => 'offline',
            'answer' => $dialect['greeting'] . ' (यह विषय अभी किताब में नहीं है।) This topic is not in the textbook library yet. '
                . 'Try asking about: ' . $topics . '. You can also ask your teacher to add a lesson on eMaasab.',
            'answer_en' => '',
            'terms' => matching_terms($question, $vocab),
            'example' => $example ?? '',
            'source' => null,
            'lesson' => null,
            'dialect' => $dialect['name'],
        ];
    }

    $body = $chunk ? dialectize($chunk['content_hi'], $vocab, $dialectId) : $lesson['content'];
    $answer = $dialect['greeting'] . "\n\n" . $body;
    if ($lesson && $chunk) {
        $answer .= "\n\n📚 " . $lesson['content'];
    }
    $answer .= "\n\n" . $dialect['closing'];
    $termsText = $question . ' ' . ($chunk['content_hi'] ?? '') . ' ' . ($chunk['content_en'] ?? '') . ' ' . $body;

    return [
        'mode' => 'offline',
        'answer' => $answer,
        'answer_en' => $chunk['content_en'] ?? '',
        'terms' => matching_terms($termsText, $vocab),
        'example' => $example ?? ($lesson['village_example'] ?? ''),
        'source' => $source,
        'lesson' => $lessonRef,
        'dialect' => $dialect['name'],
    ];
}
