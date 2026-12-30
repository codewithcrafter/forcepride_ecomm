<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/integrations.php';

function fp_razorpay_request(string $method, string $path, array $payload = []): array
{
    if (!fp_razorpay_configured()) {
        return [
            'ok'         => false,
            'configured' => false,
            'error'      => 'Razorpay API credentials are not configured.',
        ];
    }

    if (!function_exists('curl_init')) {
        return ['ok' => false, 'configured' => true, 'error' => 'PHP cURL extension is required.'];
    }

    $cfg = fp_integration_config();
    $ch  = curl_init('https://api.razorpay.com/v1' . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => strtoupper($method),
        CURLOPT_USERPWD        => $cfg['RAZORPAY_KEY_ID'] . ':' . $cfg['RAZORPAY_KEY_SECRET'],
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 20,
    ]);

    if ($payload && in_array(strtoupper($method), ['POST', 'PUT', 'PATCH'], true)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }

    $raw  = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'configured' => true, 'error' => 'Razorpay network error: ' . $err];
    }

    $json = json_decode($raw, true);
    if ($code >= 200 && $code < 300 && is_array($json)) {
        return ['ok' => true, 'configured' => true, 'data' => $json];
    }

    $msg = $json['error']['description'] ?? ('Razorpay API error (HTTP ' . $code . ')');
    return ['ok' => false, 'configured' => true, 'error' => $msg, 'status' => $code];
}

function fp_razorpay_verify_signature(string $razorpayOrderId, string $razorpayPaymentId, string $signature): bool
{
    if (!fp_razorpay_configured() || $razorpayOrderId === '' || $razorpayPaymentId === '' || $signature === '') {
        return false;
    }
    $secret   = fp_integration_config()['RAZORPAY_KEY_SECRET'];
    $expected = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $secret);
    return hash_equals($expected, $signature);
}

function fp_razorpay_verify_webhook(string $rawBody, string $signatureHeader): bool
{
    $secret = fp_integration_config()['RAZORPAY_WEBHOOK_SECRET'];
    if ($secret === '' || $signatureHeader === '') {
        return false;
    }
    $expected = hash_hmac('sha256', $rawBody, $secret);
    return hash_equals($expected, $signatureHeader);
}

function fp_razorpay_fetch_payment(string $paymentId): array
{
    if ($paymentId === '') {
        return ['ok' => false, 'configured' => fp_razorpay_configured(), 'error' => 'Payment ID is required.'];
    }
    return fp_razorpay_request('GET', '/payments/' . urlencode($paymentId));
}

function fp_razorpay_create_refund(string $paymentId, ?int $amountPaise = null, array $notes = []): array
{
    if (!fp_razorpay_configured()) {
        return [
            'ok'         => false,
            'configured' => false,
            'error'      => 'Razorpay refunds are disabled until credentials and RAZORPAY_ENABLED=true are configured.',
        ];
    }
    if ($paymentId === '') {
        return ['ok' => false, 'configured' => true, 'error' => 'Payment ID is required for refund.'];
    }
    $payload = [];
    if ($amountPaise !== null && $amountPaise > 0) {
        $payload['amount'] = $amountPaise;
    }
    if ($notes) {
        $payload['notes'] = $notes;
    }
    return fp_razorpay_request('POST', '/payments/' . urlencode($paymentId) . '/refund', $payload);
}
