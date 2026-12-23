<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('travelbooking:expire', function () {
    app(\App\Services\BookingService::class)->expire();
    $this->info('Đã kiểm tra và giải phóng đơn hết hạn.');
})->purpose('Giải phóng ghế hết hạn')->everyMinute()->withoutOverlapping();
