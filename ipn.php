<?php
/**
 * Pesapal IPN (Instant Payment Notification) - Step 5
 * Pesapal calls this URL when payment status changes (GET or POST).
 * We must: 1) Get OrderTrackingId, 2) Query GetTransactionStatus, 3) Update our DB, 4) Respond with JSON.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helper/Pesapal.php';

// IPN can be GET or POST (depends on how you registered the IPN)
$params = array_merge($_GET, $_POST);
$orderTrackingId    = isset($params['OrderTrackingId']) ? trim($params['OrderTrackingId']) : '';
$orderMerchantRef   = isset($params['OrderMerchantReference']) ? trim($params['OrderMerchantReference']) : '';
$orderNotification  = isset($params['OrderNotificationType']) ? trim($params['OrderNotificationType']) : '';

if ($orderTrackingId === '' || $orderNotification !== 'IPNCHANGE') {
    header('Content-Type: application/json');
    echo json_encode([
        'orderNotificationType' => $orderNotification,
        'orderTrackingId'      => $orderTrackingId,
        'orderMerchantReference' => $orderMerchantRef,
        'status'               => 500,
    ]);
    exit;
}

try {
    $pesapal = new Pesapal(PESAPAL_MODE, PESAPAL_CONSUMER_KEY, PESAPAL_CONSUMER_SECRET);
    $status = $pesapal->getTransactionStatus($orderTrackingId);
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'orderNotificationType'   => 'IPNCHANGE',
        'orderTrackingId'         => $orderTrackingId,
        'orderMerchantReference'  => $orderMerchantRef,
        'status'                  => 500,
    ]);
    exit;
}

$paymentStatus = $status->payment_status_description ?? '';
$statusCode    = $status->status_code ?? -1;

// Update your database here: find order by OrderMerchantReference (or order_tracking_id)
// and set status to COMPLETED/FAILED/REVERSED, save confirmation_code, amount, etc.
// Example (pseudo):
// update_order_status($orderMerchantRef, $paymentStatus, $status->confirmation_code, $status->amount);

// Pesapal expects JSON response with status 200 (processed) or 500 (issue)
header('Content-Type: application/json');
echo json_encode([
    'orderNotificationType'   => 'IPNCHANGE',
    'orderTrackingId'         => $orderTrackingId,
    'orderMerchantReference'  => $orderMerchantRef,
    'status'                  => 200,
]);
