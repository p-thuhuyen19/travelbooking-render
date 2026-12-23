<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Soát vé · TravelBooking</title>
    <link rel="stylesheet" href="{{ asset('css/soat-ve.css') }}?v={{ filemtime(public_path('css/soat-ve.css')) }}">
</head>
<body>
<header>
    <a href="{{ route('admin.ve.index') }}">← Quản lý vé</a>
    <h1>Soát vé</h1>
    <span>{{ auth('travel')->user()->HoTen }}</span>
</header>
<main data-url="{{ route('admin.ve.check', [], false) }}">
    @unless($ready)
    <p class="setup" role="alert">Chưa tạo bảng lưu lượt soát vé. Chạy lệnh: <code>docker compose exec app php artisan migrate --path=database/migrations/2026_12_23_223000_create_ticket_scans.php --force</code></p>
    @endunless
    <section class="scanner">
        <div class="view" id="view">
            <video id="video" playsinline muted hidden></video>
            <div class="frame" id="frame" hidden></div>
            <button type="button" id="start" @disabled(!$ready)>Bật camera quét vé</button>
        </div>
        <p id="hint">Đưa mã QR trên vé của khách vào giữa khung.</p>
        <form id="manual">
            <label for="code">Máy quét cầm tay hoặc nhập mã vé</label>
            <div><input id="code" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="80" placeholder="VD: TB-ABC123..." @disabled(!$ready)><button @disabled(!$ready)>Kiểm tra</button></div>
        </form>
    </section>
    <section>
        <div class="result" id="result" role="status" aria-live="assertive" data-status="idle">
            <strong id="title">Sẵn sàng</strong><p id="message">Chưa có vé nào được quét.</p>
            <dl id="ticket" hidden>
                @foreach(['passenger'=>'Hành khách','seat'=>'Chỗ','trip'=>'Hành trình','time'=>'Khởi hành','carrier'=>'Chuyến','code'=>'Mã vé'] as $key => $label)
                <div><dt>{{ $label }}</dt><dd data-field="{{ $key }}"></dd></div>
                @endforeach
            </dl>
            <div class="confirm" id="confirm" hidden><button type="button" id="allow">Cho qua</button><button type="button" id="deny">Từ chối</button></div>
        </div>
        <h2>Vừa soát</h2>
        <ul id="recent">
            @foreach($recent as $r)
            <li><time>{{ \Carbon\CarbonImmutable::parse($r->ThoiGianSoat,'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('H:i:s') }}</time><span>{{ $r->HoTen }} · Ghế {{ $r->KyHieuGhe }}</span></li>
            @endforeach
        </ul>
    </section>
</main>
<script src="{{ asset('js/jsqr.js') }}"></script>
<script src="{{ asset('js/soat-ve.js') }}?v={{ filemtime(public_path('js/soat-ve.js')) }}"></script>
</body>
</html>
