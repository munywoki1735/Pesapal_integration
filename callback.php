<?php
/**
 * Pesapal callback - Where the customer is redirected after payment (Step 4)
 * Pesapal appends: OrderTrackingId, OrderMerchantReference, OrderNotificationType=CALLBACKURL
 * We query GetTransactionStatus and show the result.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helper/Pesapal.php';

header('Content-Type: text/html; charset=utf-8');

$orderTrackingId = isset($_GET['OrderTrackingId']) ? trim($_GET['OrderTrackingId']) : '';
$merchantRef     = isset($_GET['OrderMerchantReference']) ? trim($_GET['OrderMerchantReference']) : '';

if ($orderTrackingId === '') {
    echo '<p>No order tracking ID received. You may have arrived here without completing a payment.</p>';
    echo '<p><a href="index.php">Start a new payment</a></p>';
    exit;
}

try {
    $pesapal = new Pesapal(PESAPAL_MODE, PESAPAL_CONSUMER_KEY, PESAPAL_CONSUMER_SECRET);
    $status = $pesapal->getTransactionStatus($orderTrackingId);
} catch (Exception $e) {
    echo '<p>Could not fetch payment status: ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p><a href="index.php">Back to payment form</a></p>';
    exit;
}

$paymentStatus = $status->payment_status_description ?? 'Unknown';
$amount        = $status->amount ?? 0;
$currency      = $status->currency ?? '';
$method        = $status->payment_method ?? '';
$confirmation  = $status->confirmation_code ?? '';
$description   = $status->description ?? '';

// status_code: 0=INVALID, 1=COMPLETED, 2=FAILED, 3=REVERSED
$statusCode = $status->status_code ?? -1;
$isSuccess  = ($paymentStatus === 'Completed' || $statusCode === 1);

// Here you would update your database: set order status to COMPLETED/FAILED, save confirmation_code, etc.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment result - Pesapal</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 480px; margin: 2rem auto; padding: 0 1rem; }
        .box { background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 1.5rem; }
        .success { border-color: #198754; background: #f0f9f4; }
        .failed { border-color: #dc3545; background: #fdf2f2; }
        h1 { font-size: 1.25rem; margin: 0 0 1rem 0; }
        dl { margin: 0; }
        dt { font-weight: 600; margin-top: 0.5rem; }
        dd { margin: 0 0 0 0.5rem; }
        a { color: #0d6efd; }
    </style>
</head>
<body>
    <div class="box <?php echo $isSuccess ? 'success' : 'failed'; ?>">
        <h1><?php echo $isSuccess ? 'Payment received' : 'Payment not completed'; ?></h1>
        <p><strong>Status:</strong> <?php echo htmlspecialchars($paymentStatus); ?></p>
        <dl>
            <dt>Order reference</dt>
            <dd><?php echo htmlspecialchars($merchantRef); ?></dd>
            <dt>Tracking ID</dt>
            <dd><?php echo htmlspecialchars($orderTrackingId); ?></dd>
            <dt>Amount</dt>
            <dd><?php echo htmlspecialchars($currency . ' ' . number_format((float)$amount, 2)); ?></dd>
            <?php if ($method) { ?>
            <dt>Payment method</dt>
            <dd><?php echo htmlspecialchars($method); ?></dd>
            <?php } ?>
            <?php if ($confirmation) { ?>
            <dt>Confirmation code</dt>
            <dd><?php echo htmlspecialchars($confirmation); ?></dd>
            <?php } ?>
            <?php if ($description) { ?>
            <dt>Details</dt>
            <dd><?php echo htmlspecialchars($description); ?></dd>
            <?php } ?>
        </dl>
    </div>
    <p><a href="index.php">Make another payment</a></p>
</body>
</html>
