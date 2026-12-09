<?php

return [
    'connection' => env('JETINNO_CONNECTION'),
    'enabled' => (bool) env('JETINNO_ENABLED', false),
    'username' => env('JETINNO_USERNAME'),
    'api_key' => env('JETINNO_API_KEY'),
    'timezone' => env('JETINNO_TIMEZONE', 'Asia/Manila'),
    'qr_pay_type' => env('JETINNO_QR_PAY_TYPE', '1001'),
    'max_qr_content_length' => (int) env('JETINNO_MAX_QR_CONTENT_LENGTH', 128),
    'environment' => env('JETINNO_ENVIRONMENT', 'test'),
    'timestamp_tolerance_seconds' => (int) env('JETINNO_TIMESTAMP_TOLERANCE_SECONDS', 300),
    'allowed_notify_hosts' => array_filter(explode(',', (string) env('JETINNO_ALLOWED_NOTIFY_HOSTS', ''))),
    'authorization_status_field' => env('JETINNO_AUTHORIZATION_STATUS_FIELD', 'status'),
    'authorization_success_value' => env('JETINNO_AUTHORIZATION_SUCCESS_VALUE', 'PAYSUCCESS'),
    'callback_connect_timeout_seconds' => (int) env('JETINNO_CALLBACK_CONNECT_TIMEOUT_SECONDS', 2),
    'callback_timeout_seconds' => (int) env('JETINNO_CALLBACK_TIMEOUT_SECONDS', 5),
];
