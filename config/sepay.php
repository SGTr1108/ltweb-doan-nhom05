<?php

return [
    'enabled' => env('SEPAY_ENABLED', false),
    'webhook_enabled' => env('SEPAY_WEBHOOK_ENABLED', false),
    'bank' => env('SEPAY_BANK', 'MBBank'),
    'account' => env('SEPAY_ACCOUNT_NUMBER', ''),
    'secret' => env('SEPAY_WEBHOOK_SECRET', ''),
];
