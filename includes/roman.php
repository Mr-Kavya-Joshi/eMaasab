<?php
/**
 * Roman-script (Hinglish / romanised dialect) support for the tutor:
 * - deva_to_latin(): readable Latin transliteration of Devanagari text
 * - roman_key(): loose phonetic key so "paudha", "podha" and "पौधा" compare equal
 * - romanised_to_devanagari(): maps Roman words in a question to known Devanagari words
 */

const DEVA_CONSONANTS = [
    'क' => 'k', 'ख' => 'kh', 'ग' => 'g', 'घ' => 'gh', 'ङ' => 'n',
    'च' => 'ch', 'छ' => 'chh', 'ज' => 'j', 'झ' => 'jh', 'ञ' => 'n',
    'ट' => 't', 'ठ' => 'th', 'ड' => 'd', 'ढ' => 'dh', 'ण' => 'n',
    'त' => 't', 'थ' => 'th', 'द' => 'd', 'ध' => 'dh', 'न' => 'n',
    'प' => 'p', 'फ' => 'ph', 'ब' => 'b', 'भ' => 'bh', 'म' => 'm',
    'य' => 'y', 'र' => 'r', 'ल' => 'l', 'ळ' => 'l', 'व' => 'v',
    'श' => 'sh', 'ष' => 'sh', 'स' => 's', 'ह' => 'h',
];
const DEVA_NUKTA = ['ड' => 'r', 'ढ' => 'rh', 'क' => 'q', 'ख' => 'kh', 'ग' => 'g', 'ज' => 'z', 'फ' => 'f'];
const DEVA_VOWELS = [
    'अ' => 'a', 'आ' => 'aa', 'इ' => 'i', 'ई' => 'ee', 'उ' => 'u', 'ऊ' => 'oo', 'ऋ' => 'ri',
    'ए' => 'e', 'ऐ' => 'ai', 'ओ' => 'o', 'औ' => 'au', 'ऑ' => 'o',
];
const DEVA_MATRAS = [
    'ा' => 'aa', 'ि' => 'i', 'ी' => 'ee', 'ु' => 'u', 'ू' => 'oo', 'ृ' => 'ri',
    'े' => 'e', 'ै' => 'ai', 'ो' => 'o', 'ौ' => 'au', 'ॉ' => 'o',
];
const DEVA_DIGITS = ['०' => '0', '१' => '1', '२' => '2', '३' => '3', '४' => '4', '५' => '5', '६' => '6', '७' => '7', '८' => '8', '९' => '9'];

/** Common question/grammar words that should not be looked up as topic words. */
const ROMAN_STOPWORDS = [
    'kya', 'kyaa', 'kaise', 'kaisan', 'kaisa', 'kaisi', 'kese', 'kyon', 'kyun', 'kyu', 'kahe', 'kaahe', 'kab', 'kahan', 'kaha',
    'hai', 'hain', 'hota', 'hoti', 'hote', 'hola', 'hoila', 'hoye', 'hove', 'hokhela', 'hovai', 'hai', 'ahai', 'ba', 'bate', 'baa', 'bhai',
    'karta', 'karti', 'karte', 'kare', 'karela', 'kar', 'aur', 'au', 'ar', 'the', 'and', 'what', 'how', 'why', 'is', 'are',
    'ka', 'ki', 'ke', 'ko', 'se', 'me', 'mein', 'mai', 'ma', 'mein', 'par', 'pe', 'ye', 'yeh', 'wo', 'woh', 'ee', 'oo', 'u',
    'kaun', 'kon', 'koun', 'kitna', 'ketna', 'kitta', 'matlab', 'batao', 'bataiye', 'batai', 'samjhao', 'samjhaiye',
];

function is_roman_text(string $text): bool
{
    $latin = preg_match_all('/[A-Za-z]/', $text);
    $deva = preg_match_all('/[\x{0900}-\x{097F}]/u', $text);
    return $latin > 0 && $latin > $deva;
}

/** Readable Latin transliteration (schwa dropped at word ends). */
function deva_to_latin(string $text): string
{
    $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
    $out = '';
    $n = count($chars);
    for ($i = 0; $i < $n; $i++) {
        $c = $chars[$i];
        if (isset(DEVA_CONSONANTS[$c])) {
            $latin = DEVA_CONSONANTS[$c];
            if (($chars[$i + 1] ?? '') === '़') {
                $latin = DEVA_NUKTA[$c] ?? $latin;
                $i++;
            }
            $next = $chars[$i + 1] ?? '';
            if (isset(DEVA_MATRAS[$next])) {
                $latin .= DEVA_MATRAS[$next];
                $i++;
            } elseif ($next === '्') {
                $i++;
            } elseif (preg_match('/[\x{0900}-\x{097F}]/u', $next) && $next !== '।') {
                $latin .= 'a';
            }
            $out .= $latin;
        } elseif (isset(DEVA_VOWELS[$c])) {
            $out .= DEVA_VOWELS[$c];
        } elseif (isset(DEVA_MATRAS[$c])) {
            $out .= DEVA_MATRAS[$c];
        } elseif ($c === 'ं' || $c === 'ँ') {
            $out .= 'n';
        } elseif ($c === 'ः') {
            $out .= 'h';
        } elseif (isset(DEVA_DIGITS[$c])) {
            $out .= DEVA_DIGITS[$c];
        } elseif ($c === '।') {
            $out .= '.';
        } elseif ($c !== '्' && $c !== '़') {
            $out .= $c;
        }
    }
    return $out;
}

/** Loose phonetic key: tolerant to the many ways people spell Hindi words in English letters. */
function roman_key(string $word): string
{
    $w = mb_strtolower(trim($word));
    if (preg_match('/[\x{0900}-\x{097F}]/u', $w)) {
        $w = deva_to_latin($w);
    }
    $w = preg_replace('/[^a-z]/', '', $w);
    $w = strtr($w, ['ee' => 'i', 'ii' => 'i', 'oo' => 'u', 'uu' => 'u', 'au' => 'o', 'ou' => 'o', 'ai' => 'e', 'ay' => 'e', 'ei' => 'e',
        'w' => 'v', 'sh' => 's', 'ph' => 'f', 'z' => 'j', 'q' => 'k', 'ck' => 'k', 'x' => 'ks', 'c' => 'ch', 'chh' => 'ch', 'y' => 'i']);
    $w = preg_replace('/([bcdfgjklmnpqrstvxz])h/', '$1', $w);
    $w = preg_replace('/(.)\1+/', '$1', $w);
    return $w === '' ? '' : $w[0] . str_replace('a', '', substr($w, 1));
}

/** Devanagari words the tutor already knows: dialect vocabulary, textbook keywords and textbook text. */
function known_devanagari_words(array $vocab): array
{
    static $index = null;
    if ($index !== null) {
        return $index;
    }
    $words = [];
    foreach ($vocab as $v) {
        $words[] = $v['dialect_word'];
        $words[] = $v['hindi'];
    }
    foreach (db()->query('SELECT keywords, content_hi FROM textbook_chunks')->fetchAll() as $c) {
        foreach (explode(',', $c['keywords']) as $kw) {
            $words[] = trim($kw);
        }
        foreach (preg_split('/[^\p{L}\p{M}]+/u', $c['content_hi'], -1, PREG_SPLIT_NO_EMPTY) as $w) {
            $words[] = $w;
        }
    }
    foreach (db()->query("SELECT topic_keywords FROM village_examples WHERE status='approved'")->fetchAll() as $e) {
        foreach (explode(',', $e['topic_keywords']) as $kw) {
            $words[] = trim($kw);
        }
    }
    $index = [];
    foreach (array_unique($words) as $w) {
        if (!preg_match('/[\x{0900}-\x{097F}]/u', $w) || mb_strlen($w) < 3) {
            continue;
        }
        foreach (preg_split('/\s+/u', $w) as $part) {
            $key = roman_key($part);
            if (strlen($key) >= 2) {
                $index[$key][$w] = true;
            }
        }
    }
    return $index;
}

/** Devanagari words matching the Roman-script words of a question (e.g. "barkha kaise hola" → "बरखा"). */
function romanised_to_devanagari(string $question, array $vocab): array
{
    $index = known_devanagari_words($vocab);
    $found = [];
    preg_match_all('/[A-Za-z]{3,}/', $question, $m);
    foreach ($m[0] as $token) {
        $token = strtolower($token);
        if (in_array($token, ROMAN_STOPWORDS, true)) {
            continue;
        }
        $key = roman_key($token);
        if (strlen($key) < 2) {
            continue;
        }
        foreach ($index[$key] ?? [] as $w => $_) {
            $found[$w] = true;
        }
    }
    return array_keys($found);
}
