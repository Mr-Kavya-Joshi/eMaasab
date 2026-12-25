<?php
const LANGUAGES = [
    'en' => 'English',
    'hi' => 'हिन्दी',
    'bho' => 'भोजपुरी',
    'awa' => 'अवधी',
    'mwr' => 'मारवाड़ी',
    'kum' => 'कुमाउनी'
];

function current_lang(): string
{
    $lang = $_SESSION['lang'] ?? $_COOKIE['lang'] ?? 'en';
    return isset(LANGUAGES[$lang]) ? $lang : 'en';
}

function set_lang(string $lang, bool $remember = true): void
{
    if (!isset(LANGUAGES[$lang])) {
        return;
    }
    $_SESSION['lang'] = $lang;
    if ($remember) {
        setcookie('lang', $lang, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
        $_COOKIE['lang'] = $lang;
    }
}

/** Languages to try, most specific first: a dialect falls back to Hindi, then English. */
function lang_chain(string $lang): array
{
    return array_values(array_unique([$lang, $lang === 'en' ? 'en' : 'hi', 'en']));
}

function lang_table(string $kind, string $lang): array
{
    static $cache = [];
    $key = "$kind/$lang";
    if (!isset($cache[$key])) {
        $file = __DIR__ . '/../lang/' . ($kind === 'content' ? 'content/' : '') . $lang . '.php';
        $cache[$key] = is_file($file) ? require $file : [];
    }
    return $cache[$key];
}

/** Translate a UI string. */
function t(string $key, array $params = [], ?string $forLang = null): string
{
    $text = $key;
    foreach (lang_chain($forLang ?? current_lang()) as $lang) {
        $table = lang_table('ui', $lang);
        if (isset($table[$key])) {
            $text = $table[$key];
            break;
        }
    }
    foreach ($params as $k => $v) {
        $text = str_replace('{' . $k . '}', (string) $v, $text);
    }
    return $text;
}

/** Translate a piece of database content; English (the database value) is the fallback. */
function tc(string $key, ?string $default, ?string $lang = null): string
{
    $lang = $lang ?? current_lang();
    if ($lang !== 'en') {
        foreach (lang_chain($lang) as $l) {
            if ($l === 'en') {
                break;
            }
            $table = lang_table('content', $l);
            if (isset($table[$key])) {
                return $table[$key];
            }
        }
    }
    return $default ?? '';
}

function dialect_label(array $d): string
{
    return current_lang() === 'en' ? $d['name'] . ' – ' . $d['native_name'] : $d['native_name'];
}

function js_strings(array $keys): string
{
    $out = [];
    foreach ($keys as $k) {
        $out[$k] = t($k);
    }
    return json_encode($out, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
}
