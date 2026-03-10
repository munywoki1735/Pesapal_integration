<?php
/**
 * Pesapal checkout - Submit order and show payment iframe (Steps 2–3)
 * 1. Get/resolve IPN ID
 * 2. Build order and call SubmitOrderRequest
 * 3. Display Pesapal payment page in iframe (or redirect)
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helper/Pesapal.php';

header('Content-Type: text/html; charset=utf-8');

$callbackUrl = SITE_BASE_URL . '/callback.php';
$ipnUrl      = SITE_BASE_URL . '/ipn.php';

// Validate POST
$first_name  = isset($_POST['first_name']) ? trim($_POST['first_name']) : '';
$last_name   = isset($_POST['last_name']) ? trim($_POST['last_name']) : '';
$email       = isset($_POST['email']) ? trim($_POST['email']) : '';
$phone       = isset($_POST['phone_number']) ? preg_replace('/[^0-9]/', '', trim($_POST['phone_number'])) : '';
$amount      = isset($_POST['amount']) ? (float) str_replace(',', '', $_POST['amount']) : 0;
$currency    = isset($_POST['currency']) ? trim($_POST['currency']) : 'KES';
$description = isset($_POST['description']) ? trim($_POST['description']) : 'Payment';
$reference   = isset($_POST['reference']) ? trim($_POST['reference']) : '';

if (!$first_name || !$last_name || !$email || $amount <= 0) {
    die('Missing required fields. Please go back and fill First name, Last name, Email and Amount.');
}

if (!preg_match('/^[A-Za-z0-9\-_.:]*$/', $reference)) {
    $reference = '';
}
if ($reference === '') {
    $reference = 'ORD-' . date('YmdHis') . '-' . substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 6);
}

$pesapal = new Pesapal(PESAPAL_MODE, PESAPAL_CONSUMER_KEY, PESAPAL_CONSUMER_SECRET);

// Resolve notification_id: use config or register IPN once and cache
$notificationId = PESAPAL_IPN_ID;
if ($notificationId === '') {
    try {
        $ipnResponse = $pesapal->registerIPN($ipnUrl, 'GET');
        $notificationId = $ipnResponse->ipn_id ?? '';
    } catch (Exception $e) {
        die('IPN registration failed. Run setup-ipn.php once and set PESAPAL_IPN_ID in .env. Error: ' . $e->getMessage());
    }
    if ($notificationId === '') {
        die('Could not get IPN ID. Run setup-ipn.php and set PESAPAL_IPN_ID in .env.');
    }
}

$order = [
    'id'              => $reference,
    'currency'        => $currency,
    'amount'          => round($amount, 2),
    'description'     => mb_substr($description, 0, 100),
    'callback_url'    => $callbackUrl,
    'notification_id' => $notificationId,
    'cancellation_url'=> SITE_BASE_URL . '/index.php',
    'redirect_mode'   => 'PARENT_WINDOW', // so iframe return works
    'billing_address' => [
        'email_address' => $email,
        'phone_number'  => $phone,
        'country_code'  => 'KE',
        'first_name'    => $first_name,
        'middle_name'   => '',
        'last_name'     => $last_name,
        'line_1'        => '',
        'line_2'        => '',
        'city'          => '',
        'state'         => '',
        'postal_code'   => '',
        'zip_code'      => '',
    ],
];

try {
    $result = $pesapal->submitOrderRequest($order);
} catch (Exception $e) {
    die('Payment request failed: ' . htmlspecialchars($e->getMessage()));
}

$redirectUrl = $result->redirect_url ?? '';
$orderTrackingId = $result->order_tracking_id ?? '';
$merchantRef = $result->merchant_reference ?? $reference;
$status = $result->status ?? '';

if ($status !== '200' || $redirectUrl === '') {
    $msg = $result->message ?? $result->error->message ?? 'Unknown error';
    die('Pesapal error: ' . htmlspecialchars($msg));
}

// Optional: store order in DB here with status PLACED (order_tracking_id, merchant_reference, amount, etc.)

$iframeSrc = htmlspecialchars($redirectUrl);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete payment - Pesapal</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; padding: 1rem; background: #f5f5f5; }
        .wrap { max-width: 900px; margin: 0 auto; background: #fff; padding: 1rem; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        h1 { font-size: 1.25rem; margin: 0 0 0.5rem 0; }
        .back { margin-bottom: 0.5rem; }
        .back a { color: #0d6efd; text-decoration: none; }
        iframe { width: 100%; height: 650px; border: 1px solid #ddd; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="back"><a href="index.php">← Back to form</a></div>
        <h1>Complete your payment</h1>
        <p>Use the secure form below to pay. After payment you will be returned to this site.</p>
        <iframe src="<?php echo $iframeSrc; ?>" title="Pesapal payment"></iframe>
    </div>
</body>
</html>
