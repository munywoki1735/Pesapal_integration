<?php
/**
 * One-time setup: Register your IPN URL with Pesapal and get the IPN ID.
 * Run this once (e.g. in browser: http://localhost/pesapal/setup-ipn.php).
 * Copy the "ipn_id" into your .env as PESAPAL_IPN_ID=...
 * Then delete or protect this file (e.g. move outside web root or add auth).
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helper/Pesapal.php';

$ipnUrl = SITE_BASE_URL . '/ipn.php';
$method = 'GET'; // or 'POST' - must match what you want Pesapal to use

header('Content-Type: text/html; charset=utf-8');

if (!PESAPAL_CONSUMER_KEY || !PESAPAL_CONSUMER_SECRET) {
    echo '<p>Set PESAPAL_CONSUMER_KEY and PESAPAL_CONSUMER_SECRET in .env first.</p>';
    exit;
}

try {
    $pesapal = new Pesapal(PESAPAL_MODE, PESAPAL_CONSUMER_KEY, PESAPAL_CONSUMER_SECRET);
    $result = $pesapal->registerIPN($ipnUrl, $method);
} catch (Exception $e) {
    echo '<p>Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
    exit;
}

$ipnId = $result->ipn_id ?? '';
$url   = $result->url ?? $ipnUrl;

echo '<h1>IPN registered</h1>';
echo '<p><strong>IPN URL:</strong> ' . htmlspecialchars($url) . '</p>';
echo '<p><strong>ipn_id:</strong> <code>' . htmlspecialchars($ipnId) . '</code></p>';
echo '<p>Add this to your <code>.env</code> file:</p>';
echo '<pre>PESAPAL_IPN_ID=' . htmlspecialchars($ipnId) . '</pre>';
echo '<p>Then you can remove or protect this file (setup-ipn.php).</p>';
