# Pesapal API 3.0 – Website Integration

This project shows how to integrate **Pesapal** payments into your website using **API 3.0 (JSON)**. It uses PHP with XAMPP and no framework.

## Flow (5 steps)

1. **Collect** – Your site collects customer and payment details (form on `index.php`).
2. **Package** – You build an order and get an access token from Pesapal.
3. **Pay** – You call SubmitOrderRequest and show the returned payment URL in an iframe (or redirect).
4. **Callback** – After payment, Pesapal redirects the customer to your callback URL; you show the result and optionally query GetTransactionStatus.
5. **IPN** – Pesapal calls your IPN URL when status changes; you query GetTransactionStatus and update your database, then respond with JSON.

## Setup

### 1. Copy environment file

```bash
copy .env.example .env
```

Edit `.env` and set:

- **PESAPAL_MODE** – `live` for production, `demo` for sandbox.
- **PESAPAL_CONSUMER_KEY** – From the Pesapal email (integration details).
- **PESAPAL_CONSUMER_SECRET** – From the same email.
- **SITE_BASE_URL** – Your site base URL with no trailing slash, e.g. `http://localhost/pesapal` or `https://yoursite.com`.

### 2. Register IPN and get IPN ID

1. Open in browser: `http://localhost/pesapal/setup-ipn.php` (use your real base URL).
2. Copy the printed **ipn_id** (a GUID).
3. Add to `.env`:  
   `PESAPAL_IPN_ID=your-ipn-id-here`
4. Optionally remove or protect `setup-ipn.php` in production.

If you leave **PESAPAL_IPN_ID** empty, the checkout will try to register the IPN on first payment (using `SITE_BASE_URL/ipn.php`). For production it’s better to run setup once and set the ID.

### 3. Run the site

- **XAMPP:** Put the project in `htdocs/pesapal` and open `http://localhost/pesapal/`.
- Fill the form, click “Proceed to pay”, complete payment in the iframe, then you’ll see the callback page and your IPN will be called.

## Security

- **Never commit `.env`** – It contains your consumer key and secret. `.gitignore` already excludes `.env`.
- **Consumer Key and Secret** – Only share with trusted parties and keep them out of public code.
- **IPN URL** – Must be publicly reachable by Pesapal (no localhost in production). Use HTTPS in production.

## Files

| File | Purpose |
|------|--------|
| `config.php` | Loads `.env` and defines constants. |
| `helper/Pesapal.php` | Pesapal API 3.0 helper (Auth, RegisterIPN, SubmitOrderRequest, GetTransactionStatus). |
| `index.php` | Payment form (Step 1). |
| `checkout.php` | Submits order and shows payment iframe (Steps 2–3). |
| `callback.php` | Callback URL; shows payment result (Step 4). |
| `ipn.php` | IPN endpoint; update your DB and return JSON (Step 5). |
| `setup-ipn.php` | One-time script to register IPN and get `PESAPAL_IPN_ID`. |

## Using in your own site

1. Copy `config.php`, `.env.example`, and the `helper/` folder.
2. In your checkout flow, build an order array like in `checkout.php` (id, currency, amount, description, callback_url, notification_id, billing_address).
3. Instantiate `Pesapal`, call `submitOrderRequest($order)`, then redirect the user to `redirect_url` or load it in an iframe.
4. Set your callback URL to a page that reads `OrderTrackingId` from the query string, calls `getTransactionStatus($orderTrackingId)`, and shows the result.
5. Expose an IPN URL, register it (setup-ipn or RegisterIPN), use the returned id as `notification_id` in SubmitOrderRequest. In the IPN handler, call `getTransactionStatus`, update your orders, and respond with the JSON expected by Pesapal (status 200/500).

## API docs

- [Pesapal Integration overview](https://developer.pesapal.com/integration)
- [API 3.0 Reference](https://developer.pesapal.com/how-to-integrate/e-commerce/api-30-json/api-reference)
- [Authentication](https://developer.pesapal.com/how-to-integrate/e-commerce/api-30-json/authentication)
- [SubmitOrderRequest](https://developer.pesapal.com/how-to-integrate/e-commerce/api-30-json/submitorderrequest)
- [GetTransactionStatus](https://developer.pesapal.com/how-to-integrate/e-commerce/api-30-json/gettransactionstatus)
- [RegisterIPNURL](https://developer.pesapal.com/how-to-integrate/e-commerce/api-30-json/registeripnurl)

## Testing

- **Demo/Sandbox:** Set `PESAPAL_MODE=demo` and use [demo credentials](https://developer.pesapal.com/api3-demo-keys.txt) if you prefer. Your live keys from the email work with `PESAPAL_MODE=live`.
- **Callback:** Must be reachable by the user’s browser. For local testing use a tunnel (e.g. ngrok) if Pesapal cannot reach `localhost`.
- **IPN:** Pesapal must be able to call your IPN URL. On localhost, use a tunnel so the URL is public.
