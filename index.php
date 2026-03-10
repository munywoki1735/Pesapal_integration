<?php
/**
 * Pesapal integration - Payment form (Step 1)
 * Collect customer and payment details, then post to checkout.
 */
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay with Pesapal</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, sans-serif; max-width: 480px; margin: 2rem auto; padding: 0 1rem; }
        h1 { font-size: 1.5rem; margin-bottom: 1rem; }
        label { display: block; margin-top: 0.75rem; font-weight: 500; }
        input, select { width: 100%; padding: 0.5rem; margin-top: 0.25rem; border: 1px solid #ccc; border-radius: 4px; }
        button { margin-top: 1.25rem; padding: 0.6rem 1.2rem; background: #0d6efd; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-size: 1rem; }
        button:hover { background: #0b5ed7; }
        .hint { font-size: 0.85rem; color: #666; margin-top: 0.25rem; }
    </style>
</head>
<body>
    <h1>Pay with Pesapal</h1>
    <p>Fill in the form and click <strong>Proceed to pay</strong>. You will see Pesapal payment options in the next page.</p>

    <form action="checkout.php" method="POST">
        <label for="first_name">First name</label>
        <input type="text" id="first_name" name="first_name" required placeholder="John">

        <label for="last_name">Last name</label>
        <input type="text" id="last_name" name="last_name" required placeholder="Doe">

        <label for="email">Email address</label>
        <input type="email" id="email" name="email" required placeholder="john@example.com">

        <label for="phone_number">Phone number</label>
        <input type="text" id="phone_number" name="phone_number" placeholder="0712345678">
        <span class="hint">Optional if email is provided</span>

        <label for="amount">Amount</label>
        <input type="number" id="amount" name="amount" step="0.01" min="1" required placeholder="100.00">

        <label for="currency">Currency</label>
        <select id="currency" name="currency" required>
            <option value="KES">KES - Kenya Shillings</option>
            <option value="UGX">UGX - Uganda Shillings</option>
            <option value="TZS">TZS - Tanzanian Shillings</option>
            <option value="USD">USD - US Dollars</option>
        </select>

        <label for="description">Description</label>
        <input type="text" id="description" name="description" required placeholder="Payment for order #123" maxlength="100">

        <label for="reference">Reference (optional)</label>
        <input type="text" id="reference" name="reference" placeholder="ORD-123" pattern="[A-Za-z0-9\-_.:]+" maxlength="50">
        <span class="hint">Alphanumeric, dashes, underscores, dots, colons only. Leave blank to auto-generate.</span>

        <button type="submit">Proceed to pay</button>
    </form>
</body>
</html>
