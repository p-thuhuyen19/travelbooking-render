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

Artisan::command('travelbooking:send-tickets', function () {
    $this->info('Đã gửi vé của '.\App\Services\TicketMailer::sendPending().' đơn.');
})->purpose('Gửi vé điện tử của đơn vừa thanh toán')->everyTenSeconds()->withoutOverlapping(5);

Artisan::command('travelbooking:test-mail {email}', function (string $email) {
    if (!\App\Services\TicketMailer::configured()) {
        $this->error('Chưa cấu hình email: đặt MAIL_MAILER=smtp, MAIL_USERNAME và MAIL_PASSWORD trong file .env.');
        return 1;
    }
    try {
        \Illuminate\Support\Facades\Mail::raw('TravelBooking đã gửi được email.', fn ($m) => $m->to($email)->subject('Thử gửi email TravelBooking'));
    } catch (\Throwable $e) {
        $this->error('Gửi thất bại: '.$e->getMessage());
        return 1;
    }
    $this->info("Đã gửi tới $email. Không thấy thì xem mục Spam.");
})->purpose('Gửi thử một email để kiểm tra cấu hình');
