<?php

namespace App\Services;

use App\SettingPaymentGateway;

/**
 * DOKU Checkout (v3) client: create a checkout, retrieve its status, and verify the
 * HTTP notification DOKU sends after payment.
 *
 * Keys come from the admin "Payment Gateway" setting (setting_payment_gateway id 5):
 *   param   = Client ID (the DOKU Brand ID)
 *   param_1 = Secret Key   (signs every request / verifies notifications)
 *   param_2 = API Key      (sent as the Authorization header)
 *   param_3 = environment  ("sandbox" or "production")
 *
 * No RSA public key is needed: requests and notifications are protected with an
 * HMAC-SHA256 signature made with the Secret Key.
 */
class DokuService
{
    const API_VERSION = 'arabica.2025-12-01';

    protected $clientId;
    protected $secretKey;
    protected $apiKey;
    protected $environment;

    public function __construct($setting = null)
    {
        $setting = $setting ?: SettingPaymentGateway::get_doku();

        $this->clientId = trim((string) ($setting->param ?? ''));
        $this->secretKey = trim((string) ($setting->param_1 ?? ''));
        $this->apiKey = trim((string) ($setting->param_2 ?? ''));
        $this->environment = (($setting->param_3 ?? 'sandbox') === 'production') ? 'production' : 'sandbox';
    }

    public function isConfigured()
    {
        return $this->clientId !== '' && $this->secretKey !== '' && $this->apiKey !== '';
    }

    public function baseUrl()
    {
        return $this->environment === 'production' ? 'https://api.doku.com' : 'https://api-sandbox.doku.com';
    }

    /**
     * Signature header value.
     * String to sign = Client-Id, Request-Timestamp, Request path (and Digest for POST/PATCH),
     * one per line, no trailing newline. HMAC-SHA256 with the Secret Key, base64, prefixed "HMACSHA256=".
     */
    public function signature($clientId, $timestamp, $path, $body = null)
    {
        $components = [$clientId, $timestamp, $path];

        if ($body !== null) {
            $components[] = base64_encode(hash('sha256', $body, true));
        }

        return 'HMACSHA256=' . base64_encode(hash_hmac('sha256', implode("\n", $components), $this->secretKey, true));
    }

    /**
     * Create a checkout. Returns ['http' => status code, 'data' => decoded response, 'raw' => raw response].
     */
    public function createCheckout(array $payload)
    {
        return $this->request('POST', '/v3/checkouts', $payload);
    }

    public function retrieveCheckout($checkoutId)
    {
        return $this->request('GET', '/v3/checkouts/' . rawurlencode($checkoutId));
    }

    /**
     * Verify the Signature header of a notification DOKU posted to us.
     * $path must be the path of the notification URL as DOKU called it.
     */
    public function verifyNotification($clientId, $timestamp, $signature, $path, $rawBody)
    {
        if ($this->secretKey === '' || $clientId === '' || $timestamp === '' || $signature === '') {
            return false;
        }

        if (!hash_equals($this->clientId, $clientId)) {
            return false;
        }

        return hash_equals($this->signature($clientId, $timestamp, $path, $rawBody), $signature);
    }

    protected function request($method, $path, array $payload = null)
    {
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $body = ($payload !== null) ? json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode($this->apiKey),
            'Client-Id: ' . $this->clientId,
            'Request-Timestamp: ' . $timestamp,
            'API-Version: ' . self::API_VERSION,
            'Signature: ' . $this->signature($this->clientId, $timestamp, $path, $body),
        ];

        $curl = curl_init($this->baseUrl() . $path);
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);

        if ($body !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        }

        $raw = curl_exec($curl);
        $error = curl_error($curl);
        $http = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        return [
            'http' => $http,
            'data' => is_string($raw) ? json_decode($raw, true) : null,
            'raw' => $raw === false ? $error : $raw,
        ];
    }
}
