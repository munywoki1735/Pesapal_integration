<?php
/**
 * Pesapal API 3.0 - PHP Helper
 * Handles: Auth, RegisterIPN, SubmitOrderRequest, GetTransactionStatus
 */
class Pesapal
{
    private $baseUrl;
    private $consumerKey;
    private $consumerSecret;

    public function __construct($mode = 'live', $consumerKey = '', $consumerSecret = '')
    {
        $this->consumerKey = $consumerKey;
        $this->consumerSecret = $consumerSecret;
        $this->baseUrl = ($mode === 'live')
            ? 'https://pay.pesapal.com/v3'
            : 'https://cybqa.pesapal.com/pesapalv3';
    }

    /**
     * Get bearer token (valid ~5 minutes). Required before other API calls.
     */
    public function getAccessToken()
    {
        $endPoint = $this->baseUrl . '/api/Auth/RequestToken';
        $postData = [
            'consumer_key'    => $this->consumerKey,
            'consumer_secret' => $this->consumerSecret,
        ];
        $headers = [
            'Accept'       => 'application/json',
            'Content-Type' => 'application/json',
        ];
        $response = $this->request($endPoint, $headers, $postData);
        if (!$response || empty($response->token)) {
            throw new Exception('Failed to get Pesapal access token. Check credentials and mode.');
        }
        return $response->token;
    }

    /**
     * Register IPN URL. Call once (or via setup-ipn.php) and store returned ipn_id.
     * @param string $url Your IPN endpoint URL (e.g. https://yoursite.com/pesapal/ipn.php)
     * @param string $method GET or POST
     * @return object { ipn_id, url, ... }
     */
    public function registerIPN($url, $method = 'GET')
    {
        $token = $this->getAccessToken();
        $endPoint = $this->baseUrl . '/api/URLSetup/RegisterIPN';
        $postData = [
            'url'                   => $url,
            'ipn_notification_type' => strtoupper($method),
        ];
        $headers = [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer ' . $token,
        ];
        $response = $this->request($endPoint, $headers, $postData);
        if (!$response || (isset($response->status) && $response->status !== '200')) {
            throw new Exception('Failed to register IPN: ' . (isset($response->message) ? $response->message : 'Unknown error'));
        }
        return $response;
    }

    /**
     * Submit order and get payment URL for redirect or iframe.
     * @param array $order Must include: id, currency, amount, description, callback_url, notification_id, billing_address
     * @return object { order_tracking_id, merchant_reference, redirect_url, status, ... }
     */
    public function submitOrderRequest(array $order)
    {
        $token = $this->getAccessToken();
        $endPoint = $this->baseUrl . '/api/Transactions/SubmitOrderRequest';

        $payload = [
            'id'               => $order['id'],
            'currency'         => $order['currency'],
            'amount'           => (float) $order['amount'],
            'description'      => $order['description'],
            'callback_url'     => $order['callback_url'],
            'notification_id'  => $order['notification_id'],
            'billing_address'  => [
                'email_address' => $order['billing_address']['email_address'] ?? '',
                'phone_number'  => $order['billing_address']['phone_number'] ?? '',
                'country_code'  => $order['billing_address']['country_code'] ?? 'KE',
                'first_name'    => $order['billing_address']['first_name'] ?? '',
                'middle_name'   => $order['billing_address']['middle_name'] ?? '',
                'last_name'     => $order['billing_address']['last_name'] ?? '',
                'line_1'        => $order['billing_address']['line_1'] ?? '',
                'line_2'        => $order['billing_address']['line_2'] ?? '',
                'city'          => $order['billing_address']['city'] ?? '',
                'state'         => $order['billing_address']['state'] ?? '',
                'postal_code'   => $order['billing_address']['postal_code'] ?? '',
                'zip_code'      => $order['billing_address']['zip_code'] ?? '',
            ],
        ];
        if (!empty($order['cancellation_url'])) {
            $payload['cancellation_url'] = $order['cancellation_url'];
        }
        if (!empty($order['redirect_mode'])) {
            $payload['redirect_mode'] = $order['redirect_mode']; // TOP_WINDOW or PARENT_WINDOW
        }

        $headers = [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer ' . $token,
        ];
        return $this->request($endPoint, $headers, $payload);
    }

    /**
     * Get transaction status (use after callback or when IPN is received).
     * @param string $orderTrackingId From callback/IPN
     * @return object { payment_status_description, amount, confirmation_code, ... }
     */
    public function getTransactionStatus($orderTrackingId)
    {
        $token = $this->getAccessToken();
        $endPoint = $this->baseUrl . '/api/Transactions/GetTransactionStatus?orderTrackingId=' . urlencode($orderTrackingId);
        $headers = [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer ' . $token,
        ];
        return $this->request($endPoint, $headers, null);
    }

    private function request($url, $headers, $postData = null)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $headerLines = [];
        foreach ($headers as $k => $v) {
            $headerLines[] = $k . ': ' . $v;
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headerLines);

        if ($postData !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
        }

        $body = curl_exec($ch);
        $errNo = curl_errno($ch);
        curl_close($ch);

        if ($errNo) {
            throw new Exception('Pesapal request failed: ' . ($body ?: 'cURL error ' . $errNo));
        }
        $decoded = json_decode($body);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Pesapal invalid JSON: ' . $body);
        }
        return $decoded;
    }
}
