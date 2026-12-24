<?php

return [
    // Applies only when APP_ENV=local. Set TRAVEL_DEMO_ENABLED=false to return to the real date.
    // Bản deploy chạy APP_ENV=production nhưng vẫn dùng ngày trình bày như trên máy.
    'on_server' => (bool) env('TRAVEL_DEMO_ON_SERVER', false),
    'enabled' => (bool) env('TRAVEL_DEMO_ENABLED', true),
    'date' => env('TRAVEL_DEMO_DATE', '2026-12-25'),
];
