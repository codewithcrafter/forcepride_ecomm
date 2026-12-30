<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/integrations.php';

function fp_shiprocket_token(): array
{
    if (!fp_shiprocket_configured()) {
        return [
            'ok'         => false,
            'configured' => false,
            'error'      => 'Shiprocket API credentials are not configured.',
        ];
    }

    if (!function_exists('curl_init')) {
        return ['ok' => false, 'configured' => true, 'error' => 'PHP cURL extension is required.'];
    }

    $cacheFile = sys_get_temp_dir() . '/fp_shiprocket_token.json';
    if (is_file($cacheFile)) {
        $cached = json_decode((string) file_get_contents($cacheFile), true);
        if (is_array($cached) && !empty($cached['token']) && ($cached['expires_at'] ?? 0) > time()) {
            return ['ok' => true, 'configured' => true, 'token' => $cached['token']];
        }
    }

    $cfg = fp_integration_config();
    $ch  = curl_init('https://apiv2.shiprocket.in/v1/external/auth/login');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode([
            'email'    => $cfg['SHIPROCKET_EMAIL'],
            'password' => $cfg['SHIPROCKET_PASSWORD'],
        ]),
        CURLOPT_TIMEOUT => 20,
    ]);

    $raw  = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'configured' => true, 'error' => 'Shiprocket network error: ' . $err];
    }

    $json = json_decode($raw, true);
    if ($code >= 200 && $code < 300 && !empty($json['token'])) {
        @file_put_contents($cacheFile, json_encode([
            'token'      => $json['token'],
            'expires_at' => time() + (7 * 24 * 3600),
        ]));
        return ['ok' => true, 'configured' => true, 'token' => $json['token']];
    }

    return ['ok' => false, 'configured' => true, 'error' => $json['message'] ?? ('Shiprocket auth failed (HTTP ' . $code . ')')];
}

function fp_shiprocket_request(string $method, string $path, array $payload = []): array
{
    $auth = fp_shiprocket_token();
    if (!$auth['ok']) {
        return $auth;
    }

    $ch = curl_init('https://apiv2.shiprocket.in/v1/external' . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => strtoupper($method),
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $auth['token'],
        ],
        CURLOPT_TIMEOUT => 20,
    ]);

    if ($payload && in_array(strtoupper($method), ['POST', 'PUT', 'PATCH'], true)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }

    $raw  = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'configured' => true, 'error' => 'Shiprocket network error: ' . $err];
    }

    $json = json_decode($raw, true);
    if ($code >= 200 && $code < 300 && is_array($json)) {
        return ['ok' => true, 'configured' => true, 'data' => $json];
    }

    return ['ok' => false, 'configured' => true, 'error' => $json['message'] ?? ('Shiprocket API error (HTTP ' . $code . ')')];
}

function fp_shiprocket_serviceability(string $deliveryPincode, float $weightKg = 0.5, bool $isCod = false): array
{
    $cfg   = fp_integration_config();
    $query = http_build_query([
        'pickup_postcode'   => $cfg['SHIPROCKET_PICKUP_PINCODE'],
        'delivery_postcode' => $deliveryPincode,
        'weight'            => $weightKg,
        'cod'               => $isCod ? 1 : 0,
    ]);
    return fp_shiprocket_request('GET', '/courier/serviceability/?' . $query);
}

function fp_shiprocket_create_order(array $order, array $items): array
{
    $cfg        = fp_integration_config();
    $orderItems = [];
    foreach ($items as $it) {
        $orderItems[] = [
            'name'          => $it['product_title'],
            'sku'           => $it['sku'] ?: $it['product_slug'],
            'units'         => (int) $it['quantity'],
            'selling_price' => (float) $it['unit_price'],
        ];
    }

    return fp_shiprocket_request('POST', '/orders/create/adhoc', [
        'order_id'              => $order['order_number'],
        'order_date'            => date('Y-m-d H:i', strtotime($order['created_at'])),
        'pickup_location'       => $cfg['SHIPROCKET_PICKUP_LOCATION'],
        'billing_customer_name' => $order['customer_name'],
        'billing_last_name'     => '',
        'billing_address'       => $order['shipping_address'],
        'billing_city'          => 'India',
        'billing_pincode'       => $order['postal_code'],
        'billing_state'         => 'India',
        'billing_country'       => 'India',
        'billing_email'         => $order['customer_email'],
        'billing_phone'         => $order['customer_phone'] ?: '9999999999',
        'shipping_is_billing'   => true,
        'order_items'           => $orderItems,
        'payment_method'        => strtoupper((string) $order['payment_method']) === 'COD' ? 'COD' : 'Prepaid',
        'sub_total'             => (float) $order['total_amount'],
        'length'                => 20,
        'breadth'               => 15,
        'height'                => 10,
        'weight'                => 0.5,
    ]);
}

function fp_shiprocket_assign_awb(string $shipmentId, ?int $courierId = null): array
{
    $body = ['shipment_id' => $shipmentId];
    if ($courierId !== null && $courierId > 0) {
        $body['courier_id'] = $courierId;
    }
    return fp_shiprocket_request('POST', '/courier/assign/awb', $body);
}

function fp_shiprocket_generate_label(string $shipmentId): array
{
    return fp_shiprocket_request('POST', '/courier/generate/label', ['shipment_id' => [$shipmentId]]);
}

function fp_shiprocket_request_pickup(string $shipmentId): array
{
    return fp_shiprocket_request('POST', '/courier/generate/pickup', ['shipment_id' => [$shipmentId]]);
}

function fp_shiprocket_track_awb(string $awb): array
{
    return fp_shiprocket_request('GET', '/courier/track/awb/' . urlencode($awb));
}

function fp_shiprocket_generate_manifest(array $shipmentIds): array
{
    return fp_shiprocket_request('POST', '/manifests/generate', ['shipment_id' => array_values($shipmentIds)]);
}
