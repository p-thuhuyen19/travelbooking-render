<?php

return [
    // Mốc đồ án; nếu ngày này đã qua, tự bắt đầu từ ngày mai (giờ Việt Nam).
    'start_date' => env('SHARED_DEMO_START_DATE', '2026-12-25'),
    'days' => (int) env('SHARED_DEMO_DAYS', 7),
    'departures' => 6,
    'customers' => 40,
    'history_days' => 14,
    // Giới hạn dành cho kiểm thử, null = toàn bộ tuyến trong danh mục.
    'pairs_per_service' => null,
];
