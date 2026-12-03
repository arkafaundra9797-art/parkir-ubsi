<?php

return [
    // simulated = gateway simulasi (pengembangan). Ganti saat gateway QRIS sudah dipilih.
    'driver' => env('PAYMENT_GATEWAY', 'simulated'),
    'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET', 'dev-secret-change-me'),
];