<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Phiên làm việc đã hết hạn · TravelBooking</title>
<link rel="stylesheet" href="{{ asset('css/customer-navigation.css') }}?v={{ filemtime(public_path('css/customer-navigation.css')) }}">
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;background:#fffcf7;color:#142c3b;font:16px/1.6 Arimo,Arial,sans-serif}
main{width:min(460px,calc(100% - 32px));box-sizing:border-box;padding:32px 28px;border:1.5px solid #7f9aa8;border-radius:16px;background:#fff;text-align:center}
h1{margin:0 0 10px;font-size:24px;line-height:1.3}p{margin:0 0 22px;color:#405e6e}
a{display:block;padding:12px;border:1.5px solid #0b627b;border-radius:9px;color:#0b627b;font-weight:700;text-decoration:none}a+a{margin-top:10px}
a.main{background:#0b627b;color:#fff}
</style>
</head>
<body>
<main>
<h1>Phiên làm việc đã hết hạn</h1>
<p>{{ $exception->getMessage() && $exception->getMessage() !== 'CSRF token mismatch.' ? $exception->getMessage() : 'Trang đã mở quá lâu hoặc web vừa được cập nhật. Bạn tải lại trang rồi thao tác lại nhé.' }}</p>
@if(($back = url()->previous()) !== url()->current())<a class="main" href="{{ $back }}">Tải lại trang trước</a>@endif
<a href="{{ route('home') }}">Về trang chủ</a>
</main>
</body>
</html>
