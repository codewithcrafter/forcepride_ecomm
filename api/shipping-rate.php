<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/shiprocket.php';

$pincode = trim((string) ($_GET['postal_code'] ?? $_POST['postal_code'] ?? ''));
$isCod   = !empty($_GET['cod']) || !empty($_POST['cod']);

if (!preg_match('/^[0-9]{6}$/', $pincode)) {
    fp_json_response(['ok' => false, 'error' => 'Please enter a valid 6-digit PIN code.'], 422);
}

if (!fp_shiprocket_configured()) {
    fp_json_response([
        'ok'         => false,
        'configured' => false,
        'error'      => 'Shiprocket API credentials are not configured. Standard shipping rates apply.',
    ], 503);
}

$res = fp_shiprocket_serviceability($pincode, 0.5, $isCod);
if (!$res['ok']) {
    fp_json_response(['ok' => false, 'error' => $res['error'] ?? 'PIN code check failed.'], 502);
}

$couriers = $res['data']['data']['available_courier_companies'] ?? [];
if (!$couriers) {
    fp_json_response(['ok' => false, 'serviceable' => false, 'error' => 'Delivery is not available to PIN code ' . $pincode], 200);
}

$best = $couriers[0];
fp_json_response([
    'ok'          => true,
    'serviceable' => true,
    'courier'     => $best['courier_name'] ?? 'Standard Courier',
    'rate'        => (float) ($best['rate'] ?? 59),
    'etd'         => $best['etd'] ?? '',
    'couriers'    => array_slice(array_map(static fn ($c) => [
        'id'   => (int) ($c['courier_company_id'] ?? 0),
        'name' => $c['courier_name'] ?? '',
        'rate' => (float) ($c['rate'] ?? 0),
        'etd'  => $c['etd'] ?? '',
    ], $couriers), 0, 5),
]);
