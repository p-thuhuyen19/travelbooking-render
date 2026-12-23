<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chọn ghế · TravelBooking</title>
    <link rel="stylesheet" href="{{ asset('css/chon-ghe.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('css/booking-ui.css') }}?v={{ filemtime(public_path('css/booking-ui.css')) }}">
@include('partials.site-selects')
    <link rel="stylesheet" href="{{ asset('css/customer-navigation.css') }}?v={{ filemtime(public_path('css/customer-navigation.css')) }}">
</head>
<body class="cg-page {{ $phuongTien }} {{ $khuHoi ? 'khu-hoi' : 'mot-chieu' }}">
<div class="tt-alert" role="status">Đây là giao diện mẫu độc lập. <a href="{{ route('tim-chuyen', $phuongTien ?? $dichVu ?? 'may-bay') }}">Chọn chuyến thật để đặt vé</a>.</div>
@php
    $anh = asset('images/chon-ghe');
    $tien = fn($so) => number_format($so, 0, ',', '.').' đ';
    $tong = array_sum(array_map(fn($l) => $l['gia'] + $l['thue'] + $l['phi'], $luot));
    $tenTrang = match ($phuongTien) {
        'xe-khach' => $khuHoi ? 'Chọn ghế xe khách' : 'Chọn ghế',
        'tau-hoa' => 'Chọn ghế',
        'may-bay' => 'Chọn ghế máy bay',
    };
    $tenChinhSach = match ($phuongTien) {
        'xe-khach' => 'Chính sách nhà xe',
        'tau-hoa' => 'Chính sách vé tàu',
        'may-bay' => 'Chính sách hãng bay',
    };
    $params = [
        'phuongTien' => $phuongTien,
        'khu_hoi' => $khuHoi ? 1 : 0,
        'ngay_di' => $luot[0]['ngay'],
        'ngay_ve' => $luot[1]['ngay'] ?? $luot[0]['ngay'],
    ];
@endphp

@include('components.booking-header', ['seatPage' => true])

<section class="cg-hero">
    @include('components.booking-back', ['backUrl' => url('/'), 'backClass' => 'cg-back cg-button', 'backId' => 'cg-back'])
    <div class="cg-hero-inner">
        <ol class="cg-progress">
            <li class="active" aria-current="step"><b>1</b>Chọn ghế</li>
            <li><b>2</b>Điền thông tin</li>
            <li><b>3</b>Thanh toán</li>
        </ol>
        <h1>{{ $tenTrang }}</h1>
        <p>
            @if($phuongTien === 'may-bay')
                Ghế cửa sổ hay lối đi? Chọn chỗ trước khi nhập thông tin hành khách.
            @else
            {{ $luot[0]['tu'] }} → {{ $luot[0]['den'] }}
            · {{ date('d/m/Y', strtotime($luot[0]['ngay'])) }}
            @if($khuHoi)
                · Khứ hồi {{ date('d/m/Y', strtotime($luot[1]['ngay'])) }}
            @endif
            @endif
        </p>
    </div>
</section>

<main class="cg-layout">
    <div class="cg-main">
        @if(session('thong_bao'))
            <p class="cg-success" role="status">{{ session('thong_bao') }}</p>
        @endif
        @if($errors->any())
            <div class="cg-error" role="alert">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="cg-legs">
            @foreach($luot as $i => $l)
                <section class="cg-leg" data-leg="{{ $i }}">
                    <article class="cg-trip cg-panel">
                        <div class="cg-card-heading">
                            <h2>
                                @if($phuongTien === 'may-bay' && !$khuHoi)
                                    Chuyến bay đã chọn <span class="cg-tag">Một chiều</span>
                                @else
                                @if($khuHoi)
                                    <span class="cg-tag">{{ $l['nhan'] }}</span>
                                @endif
                                {{ $l['ten'] }}
                                {{ $phuongTien === 'may-bay' ? ' · '.$l['soHieu'] : ' · '.$l['hang'] }}
                                @endif
                            </h2>
                            @if($phuongTien === 'may-bay' && $khuHoi)
                                <span class="cg-fare-tag"><img src="{{ $anh }}/hang-ghe.svg" alt="">{{ $l['hang'] }}</span>
                            @endif
                            <button class="cg-policy-link" type="button" data-open-policy>
                                {{ $tenChinhSach }}
                            </button>
                        </div>

                        @if($phuongTien === 'may-bay')
                            <div class="cg-airline"><img src="{{ $anh }}/may-bay.svg" alt=""><div><strong>{{ $l['ten'] }} · {{ $l['soHieu'] }}</strong><p>{{ date('d/m/Y', strtotime($l['ngay'])) }}</p></div></div>
                        @endif

                        <div class="cg-timeline">
                            <div>
                                <strong>{{ $l['gioDi'] }}</strong>
                                <span>{{ $phuongTien === 'may-bay' ? $l['tu'] : $l['diemDi'] }}</span>
                            </div>
                            <div class="cg-duration">
                                <span>{{ $l['thoiLuong'] }}</span>
                                <img src="{{ $anh }}/duong-noi-{{ $phuongTien }}.svg" alt="">
                            </div>
                            <div>
                                <strong>{{ $l['gioDen'] }}</strong>
                                <span>{{ $phuongTien === 'may-bay' ? $l['den'] : $l['diemDen'] }}</span>
                            </div>
                        </div>
                        @if($phuongTien === 'may-bay' && !$khuHoi)
                            <div class="cg-amenities"><span><img src="{{ $anh }}/hang-ghe.svg" alt="">{{ $l['hang'] }}</span><span><img src="{{ $anh }}/hanh-ly.svg" alt="">Hành lý xách tay 10 kg</span><span><img src="{{ $anh }}/hanh-ly.svg" alt="">23 kg ký gửi</span></div>
                        @endif
                    </article>

                    <article class="cg-map-panel cg-panel">
                        <div class="cg-card-heading">
                            <h2>
                                {{ $phuongTien === 'tau-hoa' ? 'Chọn toa' : ($phuongTien === 'may-bay' ? 'Sơ đồ ghế' : 'Sơ đồ ghế ngồi') }}
                            </h2>
                            @if($phuongTien === 'may-bay')
                                <span class="cg-muted cg-cabin-label">Khoang Phổ thông · Hàng 1–12</span>
                            @endif
                            @if($khuHoi && $phuongTien !== 'may-bay')
                                <span class="cg-tag cg-map-marker">{{ $l['nhan'] }}</span>
                            @else
                                <span class="cg-muted">Sơ đồ minh họa</span>
                            @endif
                        </div>

                        @if($phuongTien === 'xe-khach')
                            <p class="cg-muted cg-map-intro">
                                Chọn 1 ghế cho {{ $khuHoi ? mb_strtolower($l['nhan']) : '1 hành khách' }}.
                            </p>
                        @elseif($phuongTien === 'tau-hoa')
                            <div class="cg-carriage-scroll">
                                <div class="cg-carriages" data-carriages="{{ $i }}"></div>
                            </div>
                            <p class="cg-carriage-note">
                                <span><i></i>Còn chỗ</span><span><i></i>Đang xem</span><span><i></i>Hết chỗ</span>
                            </p>
                            <div class="cg-card-heading cg-coach-heading">
                                <h3>Sơ đồ khoang <span data-coach-label="{{ $i }}"></span></h3>
                                <span class="cg-muted">Hướng di chuyển →</span>
                            </div>
                            <div class="cg-coach-selection" aria-live="polite"><span data-viewing-coach="{{ $i }}"></span><strong data-selected-coach="{{ $i }}"></strong></div>
                        @endif

                        <div class="cg-map-body">
                            <div class="cg-map-viewport" data-map-viewport="{{ $i }}">
                                <div class="cg-map-stage" data-map-stage="{{ $i }}"></div>
                            </div>

                            @if($phuongTien === 'xe-khach' && !$khuHoi)
                                <div class="cg-legend cg-bus-legend">
                                    <strong>Chú giải</strong>
                                    @foreach(['trong' => 'Ghế trống', 'da-dat' => 'Đã đặt', 'dang-chon' => 'Đang chọn'] as $state => $label)
                                        <span>
                                            <img src="{{ $anh }}/ghe-xe-{{ $state }}.svg" alt="">
                                            {{ $label }}@if(isset($cauHinh['soDo']['phiChonGhe'][$state])) · +{{ $tien($cauHinh['soDo']['phiChonGhe'][$state]['gia']) }}@endif
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        @if($phuongTien === 'tau-hoa' && !$khuHoi)
                            <div class="cg-legend">
                                @foreach(['trong' => 'Ghế trống', 'da-dat' => 'Đã đặt', 'dang-chon' => 'Đang chọn'] as $state => $label)
                                    <span>
                                        <img src="{{ $anh }}/ghe-tau-{{ $state }}.svg" alt="">
                                        {{ $label }}@if(isset($cauHinh['soDo']['phiChonGhe'][$state])) · +{{ $tien($cauHinh['soDo']['phiChonGhe'][$state]['gia']) }}@endif
                                    </span>
                                @endforeach
                            </div>
                        @elseif($phuongTien === 'may-bay' && !$khuHoi)
                            <div class="cg-legend cg-air-legend">
                                @foreach([
                                    'dac-biet' => 'Ghế đặc biệt',
                                    'phia-truoc' => 'Ghế phía trước',
                                    'rong-chan' => 'Ghế rộng chân',
                                    'tieu-chuan' => 'Ghế tiêu chuẩn',
                                    'da-dat' => 'Đã đặt',
                                    'dang-chon' => 'Đang chọn',
                                ] as $state => $label)
                                    <span>
                                        <img src="{{ $anh }}/ghe-bay-{{ $state }}.svg" alt="">
                                        {{ $label }}@if(isset($cauHinh['soDo']['phiChonGhe'][$state])) · +{{ $tien($cauHinh['soDo']['phiChonGhe'][$state]['gia']) }}@endif
                                    </span>
                                @endforeach
                            </div>
                            <p class="cg-seat-caption" data-seat-caption="{{ $i }}">Chưa chọn ghế</p>
                            <p class="cg-muted">Bấm vào ghế trống trên sơ đồ để chọn chỗ.</p>
                        @endif
                    </article>
                </section>
                @if($khuHoi && $i === 0 && $phuongTien !== 'xe-khach')
                    @include('chon-ghe.partials.legend', ['loai' => $phuongTien])
                @endif
            @endforeach
        </div>

        @if($phuongTien === 'xe-khach' && $khuHoi)
            <div class="cg-panel cg-legend cg-shared-legend">
                @foreach(['trong' => 'Ghế trống', 'da-dat' => 'Đã đặt', 'dang-chon' => 'Đang chọn'] as $state => $label)
                    <span>
                        <img src="{{ $anh }}/ghe-xe-{{ $state }}.svg" alt="">
                        {{ $label }}@if(isset($cauHinh['soDo']['phiChonGhe'][$state])) · +{{ $tien($cauHinh['soDo']['phiChonGhe'][$state]['gia']) }}@endif
                    </span>
                @endforeach
            </div>
        @endif

        @if($phuongTien === 'may-bay' && !$khuHoi)
            <p class="cg-booking-note">Chọn ghế trống để tiếp tục. Hành lý và điều kiện vé theo chuyến đã chọn.</p>
        @endif

        <noscript>
            <p class="cg-error">Vui lòng bật JavaScript để chọn ghế.</p>
        </noscript>
    </div>

    <aside class="cg-sidebar">
        <section class="cg-summary cg-panel">
            <h2>{{ $phuongTien === 'may-bay' && !$khuHoi ? 'HÀNH TRÌNH MỘT CHIỀU' : 'HÀNH TRÌNH CỦA BẠN' }}</h2>

            @foreach($luot as $i => $l)
                <div class="cg-summary-leg">
                    <h3>
                        {{ $l['ten'] }}
                        {{ $phuongTien === 'may-bay' ? ' · '.$l['soHieu'] : '' }}
                    </h3>
                    <p>
                        {{ $khuHoi ? $l['nhan'].' · ' : '' }}
                        {{ date('d/m/Y', strtotime($l['ngay'])) }}
                    </p>
                    <div class="cg-stop">
                        <img src="{{ $anh }}/vi-tri.svg" alt="">
                        <div>
                            <strong>{{ $l['gioDi'] }} · {{ $l['diemDi'] }}</strong>
                            <b>{{ $l['tu'] }}</b>
                            <small>{{ $l['thoiLuong'] }}</small>
                        </div>
                    </div>
                    <div class="cg-stop">
                        <img src="{{ $anh }}/vi-tri.svg" alt="">
                        <div>
                            <strong>{{ $l['gioDen'] }} · {{ $l['diemDen'] }}</strong>
                            <b>{{ $l['den'] }}</b>
                        </div>
                    </div>
                    <p class="cg-choice" data-choice="{{ $i }}">Chưa chọn ghế</p>
                </div>
            @endforeach

            <div class="cg-prices">
                @foreach($luot as $i => $l)
                    <p>
                        <span>
                            {{ $phuongTien === 'may-bay' || $khuHoi ? 'Giá vé' : ($phuongTien === 'xe-khach' ? 'Vé xe khách · 1 khách' : $l['hang']) }}
                            {{ $khuHoi ? ' · '.mb_strtolower($l['nhan']) : '' }}
                        </span>
                        <strong>{{ $tien($l['gia']) }}</strong>
                    </p>
                @endforeach

                @if($phuongTien === 'may-bay')
                    <p>
                        <span>Thuế và phí</span>
                        <strong>{{ $tien(array_sum(array_column($luot, 'thue'))) }}</strong>
                    </p>
                @endif

                <p>
                    <span>
                        Phí dịch vụ
                        <span class="cg-fee-wrap">
                            <button class="cg-fee-button" type="button" id="cg-fee-button"
                                aria-label="Xem thông tin phí dịch vụ"
                                aria-describedby="cg-fee-tip" aria-expanded="false">ⓘ</button>
                            <span class="cg-fee-tip" id="cg-fee-tip" role="tooltip" hidden>
                                <b>Phí dịch vụ</b>
                                <span>• Xử lý và xác nhận đặt chỗ</span>
                                <span>• Xuất và gửi vé điện tử qua email</span>
                            </span>
                        </span>
                    </span>
                    <strong>{{ $tien(array_sum(array_column($luot, 'phi'))) }}</strong>
                </p>
            </div>

            @if($phuongTien === 'may-bay')
                <div class="cg-seat-fees">
                    @foreach($luot as $i => $l)<p data-seat-fee="{{ $i }}"><span>Phí chọn ghế{{ $khuHoi ? ' · '.mb_strtolower($l['nhan']) : '' }}</span><strong>Chưa chọn</strong></p>@endforeach
                </div>
                <p class="cg-muted cg-fee-demo">Phí chọn chỗ demo/khách/lượt, không phải biểu phí của hãng.</p>
            @endif
            <div class="cg-total">
                <strong>Tổng thanh toán</strong>
                <b>{{ $tien($tong) }}</b>
            </div>

            <form id="cg-continue-form" method="POST" action="{{ route('chon-ghe.tiep-tuc', $params) }}">
                @csrf
                @foreach($luot as $i => $l)
                    <input type="hidden" name="chon[{{ $i }}][ghe]" data-input-seat="{{ $i }}">
                    <input type="hidden" name="chon[{{ $i }}][toa]" data-input-coach="{{ $i }}" value="0">
                @endforeach
                <button class="cg-button cg-primary cg-continue" type="submit" id="cg-continue" disabled>
                    Tiếp tục
                </button>
            </form>

            <p class="cg-muted cg-reminder">
                {{ $phuongTien === 'xe-khach' ? 'Có mặt tại điểm đón trước 30 phút.' : ($phuongTien === 'tau-hoa' ? 'Mang giấy tờ trùng với thông tin trên vé.' : 'Hành lý ký gửi 23 kg theo vé đã chọn.') }}
            </p>
        </section>

        <section class="cg-help">
            <h3>Bạn cần hỗ trợ?</h3>
            <button class="cg-text-button" type="button" data-open-chat>
                Xem điều kiện vé hoặc liên hệ hỗ trợ
            </button>
        </section>
    </aside>
</main>

<footer class="cg-footer">
    <span>© 2026 TRAVELBOOKING · Đi muôn nơi, đặt thật dễ</span>
    <div><span>Điều khoản sử dụng</span><span>Chính sách bảo mật</span><button class="cg-text-button" type="button" data-open-chat>Hỗ trợ 24/7</button></div>
</footer>

<dialog class="cg-dialog" id="cg-policy" aria-labelledby="cg-policy-title">
    <header>
        <h2 id="cg-policy-title">{{ $chinhSach['tieuDe'] }}</h2>
        <button class="cg-close" type="button" data-close aria-label="Đóng">×</button>
    </header>
    <p class="cg-policy-intro">{{ $chinhSach['moTa'] }}</p>
    @foreach($chinhSach['muc'] as $muc)
        <article class="cg-policy-row">
            <img src="{{ $anh }}/{{ $muc[0] }}" alt="">
            <div>
                <h3>
                    {{ $muc[1] }}
                    @if(isset($muc[3]))
                        <span>{{ $muc[3] }}</span>
                    @endif
                </h3>
                <p>{{ $muc[2] }}</p>
            </div>
        </article>
    @endforeach
</dialog>

<dialog class="cg-dialog cg-chat" id="cg-chat" aria-labelledby="cg-chat-title">
    <header>
        <div>
            <h2 id="cg-chat-title">Hỗ trợ TRAVELBOOKING</h2>
            <p>Bản mô phỏng hỗ trợ</p>
        </div>
        <button class="cg-close" type="button" data-close aria-label="Đóng">×</button>
    </header>
    <div class="cg-chat-body" id="cg-chat-body" role="log" aria-live="polite">
        <p class="cg-message">Xin chào! Mình có thể hỗ trợ gì cho bạn hôm nay?</p>
        <div class="cg-chat-topics">
            @foreach(['Tra cứu đơn đặt', 'Đổi hoặc hủy vé', 'Vấn đề thanh toán', 'Hỗ trợ khác'] as $chuDe)
                <button class="cg-button" type="button" data-chat-topic>{{ $chuDe }}</button>
            @endforeach
        </div>
    </div>
    <form class="cg-chat-form" id="cg-chat-form">
        <label class="cg-sr" for="cg-chat-input">Tin nhắn</label>
        <input id="cg-chat-input" placeholder="Nhập tin nhắn…" maxlength="1000" autocomplete="off" required>
        <button class="cg-button cg-primary" type="submit">Gửi</button>
    </form>
</dialog>

<div class="cg-toast" id="cg-toast" role="status" hidden></div>
<script type="application/json" id="cg-config">@json($cauHinh)</script>
<script src="{{ asset('js/chon-ghe.js') }}?v={{ filemtime(public_path('js/chon-ghe.js')) }}" defer></script>
</body>
</html>
