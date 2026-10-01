<?php
// Database settings. Defaults match a fresh XAMPP / WAMP install (user "root", empty password).
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'emaasab');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

// Optional: Google Gemini API key for richer AI tutor answers.
// Get a free key at https://aistudio.google.com/app/apikey
// Leave empty to use the built-in offline tutor (answers from the textbook tables).
define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');
define('GEMINI_MODEL', getenv('GEMINI_MODEL') ?: 'gemini-2.5-flash');

define('APP_NAME', 'eMaasab');
