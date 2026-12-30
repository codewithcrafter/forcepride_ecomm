<?php
declare(strict_types=1);

/**
 * FORCEPRIDE Payment & Shipping Integration Configuration (EXAMPLE)
 * Copy this file to config/integrations.php and fill in your credentials,
 * or set the corresponding environment variables.
 * NEVER commit config/integrations.php with real secrets to Git.
 */

return [
    'RAZORPAY_ENABLED'        => filter_var(getenv('RAZORPAY_ENABLED') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    'RAZORPAY_KEY_ID'         => getenv('RAZORPAY_KEY_ID') ?: '',
    'RAZORPAY_KEY_SECRET'     => getenv('RAZORPAY_KEY_SECRET') ?: '',
    'RAZORPAY_WEBHOOK_SECRET' => getenv('RAZORPAY_WEBHOOK_SECRET') ?: '',

    'SHIPROCKET_ENABLED'         => filter_var(getenv('SHIPROCKET_ENABLED') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    'SHIPROCKET_EMAIL'           => getenv('SHIPROCKET_EMAIL') ?: '',
    'SHIPROCKET_PASSWORD'        => getenv('SHIPROCKET_PASSWORD') ?: '',
    'SHIPROCKET_WEBHOOK_TOKEN'   => getenv('SHIPROCKET_WEBHOOK_TOKEN') ?: '',
    'SHIPROCKET_PICKUP_LOCATION' => getenv('SHIPROCKET_PICKUP_LOCATION') ?: 'Primary',
    'SHIPROCKET_PICKUP_PINCODE'  => getenv('SHIPROCKET_PICKUP_PINCODE') ?: '110001',
];
