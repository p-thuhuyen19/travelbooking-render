<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SmsSender
{
    public function sendOtp(string $phone, string $code): void
    {
        $content = str_replace('{code}', $code, (string) config('services.sms.template'));
        $driver = config('services.sms.driver');

        // Chế độ log ghi mã OTP ra file nên chỉ cho phép khi phát triển.
        if ($driver === 'log' && app()->environment('local', 'testing')) {
            Log::info('SMS thử nghiệm tới ***'.substr($phone,-3).': '.$content);

            return;
        }
        if ($driver !== 'esms') {
            throw new RuntimeException('SMS_DRIVER chưa được cấu hình.');
        }

        $config = config('services.esms');
        $response = Http::asJson()->acceptJson()->timeout(10)
            ->post('https://rest.esms.vn/MainService.svc/json/SendMultipleMessage_V4_post_json/', [
                'ApiKey' => $config['api_key'],
                'SecretKey' => $config['secret_key'],
                'Brandname' => $config['brandname'],
                'Phone' => $phone,
                'Content' => $content,
                'SmsType' => '2',
                'IsUnicode' => '0',
                'Sandbox' => $config['sandbox'] ? '1' : '0',
            ])->throw();

        // eSMS trả HTTP 200 cả khi lỗi; chỉ CodeResult 100 là đã nhận tin.
        if ((string) $response->json('CodeResult') !== '100') {
            throw new RuntimeException('eSMS từ chối tin nhắn, CodeResult='.$response->json('CodeResult'));
        }
    }
}
