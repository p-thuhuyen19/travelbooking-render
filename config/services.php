<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        // Phải khớp mẫu tin đã đăng ký với Brandname. {code} là mã OTP.
        'template' => env('SMS_OTP_TEMPLATE', '{code} la ma xac minh dang ky Baotrixemay cua ban'),
    ],

    'esms' => [
        'api_key' => env('ESMS_API_KEY'),
        'secret_key' => env('ESMS_SECRET_KEY'),
        'brandname' => env('ESMS_BRANDNAME'),
        'sandbox' => env('ESMS_SANDBOX', false),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        // Mã định danh ứng dụng do Google cấp.
        'client_id' => env('GOOGLE_CLIENT_ID'),
    
        // Khóa bí mật do Google cấp. Không đưa giá trị này lên GitHub.
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
    
        // Địa chỉ callback: Google đưa người dùng về đây sau bước xác thực.
        // Phải khớp với địa chỉ đã đăng ký trong Google Cloud.
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],
    
    // Cấu hình đăng nhập Facebook qua Laravel Socialite.
    // Đọc thông tin từ .env, không ghi khóa thật trực tiếp vào code.
    'facebook' => [
        // App ID do Meta cấp cho ứng dụng.
        'client_id' => env('FACEBOOK_CLIENT_ID'),
    
        // App Secret do Meta cấp, cần giữ bí mật.
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
    
        // Địa chỉ Laravel nhận kết quả đăng nhập Facebook.
        'redirect' => env('FACEBOOK_REDIRECT_URI'),
    ],

    // Tự xác nhận chuyển khoản ngân hàng qua SePay.
    'sepay' => [
        'key' => env('SEPAY_API_KEY'),
        'account' => env('SEPAY_ACCOUNT'),
        'bank' => env('SEPAY_BANK'),
    ],

    // Cổng VNPay. Mặc định là môi trường thử nghiệm.
    'vnpay' => [
        'tmn_code' => env('VNPAY_TMN_CODE'),
        'hash_secret' => env('VNPAY_HASH_SECRET'),
        'url' => env('VNPAY_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'),
    ],

    // Cổng MoMo. Mặc định là môi trường thử nghiệm.
    'momo' => [
        'partner_code' => env('MOMO_PARTNER_CODE'),
        'access_key' => env('MOMO_ACCESS_KEY'),
        'secret_key' => env('MOMO_SECRET_KEY'),
        'create_url' => env('MOMO_CREATE_URL', 'https://test-payment.momo.vn/v2/gateway/api/create'),
        'ipn_url' => env('MOMO_IPN_URL'),
    ],
];
