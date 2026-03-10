<?php
/**
 * Load .env file if it exists (simple key=value parser).
 * Copy .env.example to .env and fill in your Pesapal credentials.
 */
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') === false) continue;
        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value, " \t\n\r\0\x0B\"'");
        if ($key !== '' && !array_key_exists($key, $_ENV)) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}

define('PESAPAL_MODE', getenv('PESAPAL_MODE') ?: 'live');
define('PESAPAL_CONSUMER_KEY', getenv('PESAPAL_CONSUMER_KEY') ?: '');
define('PESAPAL_CONSUMER_SECRET', getenv('PESAPAL_CONSUMER_SECRET') ?: '');
define('SITE_BASE_URL', rtrim(getenv('SITE_BASE_URL') ?: 'http://localhost/pesapal', '/'));
define('PESAPAL_IPN_ID', getenv('PESAPAL_IPN_ID') ?: '');
