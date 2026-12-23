<?php

return [
    // Applies only when APP_ENV=local. Set TRAVEL_DEMO_ENABLED=false to return to the real date.
    'enabled' => (bool) env('TRAVEL_DEMO_ENABLED', true),
    'date' => env('TRAVEL_DEMO_DATE', '2026-12-25'),
];
