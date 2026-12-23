{{-- Chi tiết ưu đãi theo bốn frame Figma đang có nút Xem chi tiết trên web. --}}
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/offer-popup.css') }}?v={{ filemtime(public_path('css/offer-popup.css')) }}">
@endpush

@php
    $offerDetailCards = [
        'BAYMOI' => [
            'label' => 'ƯU ĐÃI VÉ MÁY BAY',
            'title' => 'Bay vui, giá tốt',
            'discount' => 'Giảm 200.000 đ',
            'minimum' => 'Đơn từ 2.000.000 đ',
            'image' => 'offer-popup/146aeaf0e5e69e21.jpg',
            'alt' => 'Cung đường Hà Giang',
            'conditions' => [
                'Áp dụng cho máy bay trên TravelBooking.',
                'Giảm 200.000 đ. Đơn từ 2.000.000 đ.',
                'Khách đặt chuyến bay lần đầu.',
                'Mỗi tài khoản được sử dụng mã 1 lần.',
            ],
            'guide' => 'Chép mã ưu đãi và nhập mã tại bước thanh toán khi đặt vé máy bay.',
        ],
        'BAYKHUHOI' => [
            'label' => 'ƯU ĐÃI VÉ MÁY BAY',
            'title' => 'Khứ hồi tiết kiệm',
            'discount' => 'Giảm 10%',
            'minimum' => 'Vé khứ hồi từ 3.000.000 đ',
            'image' => 'offer-popup/146aeaf0e5e69e21.jpg',
            'alt' => 'Cung đường Hà Giang',
            'conditions' => [
                'Áp dụng cho máy bay trên TravelBooking.',
                'Giảm 10%. Vé khứ hồi từ 3.000.000 đ.',
                'Tối đa 350.000 đ.',
                'Mỗi tài khoản được sử dụng mã 1 lần.',
            ],
            'guide' => 'Chép mã ưu đãi và nhập mã tại bước thanh toán khi đặt vé máy bay.',
        ],
        'XEMOI' => [
            'label' => 'ƯU ĐÃI XE KHÁCH',
            'title' => 'Chuyến xe tiết kiệm',
            'discount' => 'Giảm 15%',
            'minimum' => 'Vé xe từ 500.000 đ',
            'image' => 'offer-popup/146aeaf0e5e69e21.jpg',
            'alt' => 'Cung đường Hà Giang',
            'conditions' => [
                'Áp dụng cho xe khách trên TravelBooking.',
                'Giảm 15%. Vé xe từ 500.000 đ.',
                'Tối đa 150.000 đ.',
                'Mỗi tài khoản được sử dụng mã 1 lần.',
            ],
            'guide' => 'Chép mã và nhập tại bước thanh toán khi đặt xe khách.',
            'service' => 'bus',
            'cta' => 'Tìm xe khách',
        ],
        'THOAIMAI' => [
            'label' => 'ƯU ĐÃI TÀU HỎA',
            'title' => 'Không ngại đường xa',
            'discount' => 'Giảm 15%',
            'minimum' => 'Vé giường nằm từ 800.000 đ',
            'image' => 'offer-popup/31e2ecc7665c2514.png',
            'alt' => 'Cầu Vàng Đà Nẵng',
            'conditions' => [
                'Áp dụng cho tàu hỏa trên TravelBooking.',
                'Giảm 15%. Vé giường nằm từ 800.000 đ.',
                'Tối đa 300.000 đ.',
                'Mỗi tài khoản được sử dụng mã 1 lần.',
            ],
            'guide' => 'Chép mã và nhập tại bước thanh toán khi đặt tàu hỏa.',
            'service' => 'train',
            'cta' => 'Tìm tàu hỏa',
        ],
    ];
@endphp

@foreach($offerDetailCards as $code => $detail)
    <dialog class="offer-detail-dialog" id="offer-popup-{{ $code }}" aria-labelledby="offer-popup-title-{{ $code }}" data-offer-code="{{ $code }}">
        <div class="offer-popup-header">
            <h2 id="offer-popup-title-{{ $code }}">Chi tiết ưu đãi</h2>
            <form method="dialog">
                <button type="submit" class="offer-popup-close" aria-label="Đóng popup" autofocus>
                    @include('portal.icon', ['icon' => 'offer-popup/02bb7edf8d354b38.svg'])
                </button>
            </form>
        </div>

        <div class="offer-popup-banner">
            @include('portal.image', ['image' => $detail['image'], 'alt' => $detail['alt']])
        </div>

        <div class="offer-popup-summary">
            <span class="offer-popup-badge">{{ $detail['label'] }}</span>
            <h3>{{ $detail['title'] }}</h3>
            <strong class="offer-popup-discount">{{ $detail['discount'] }}</strong>
            <p>{{ $detail['minimum'] }}</p>
        </div>

        <div class="offer-popup-code-box">
            <div class="offer-popup-code">
                <span>Mã ưu đãi</span>
                <strong>{{ $code }}</strong>
            </div>
            <div class="offer-popup-copy-area">
                <button type="button" class="portal-primary offer-popup-copy" data-copy="{{ $code }}">Chép mã</button>
            </div>
        </div>
        <p class="offer-popup-status" role="status" aria-live="polite"></p>

        <div class="offer-popup-info-grid">
            <section class="offer-popup-info offer-popup-conditions">
                <h3>Điều kiện áp dụng</h3>
                <ul>
                    @foreach($detail['conditions'] as $condition)
                        <li>{{ $condition }}</li>
                    @endforeach
                </ul>
            </section>
            <div class="offer-popup-info-column">
                <section class="offer-popup-info offer-popup-expiry">
                    <h3>Hạn sử dụng</h3>
                    <time datetime="2026-11-30">30/11/2026</time>
                    <span class="offer-popup-demo">Đã hết hạn · Mã minh họa</span>
                </section>
                <section class="offer-popup-info offer-popup-guide">
                    <h3>Hướng dẫn sử dụng</h3>
                    <p>{{ $detail['guide'] }}</p>
                </section>
            </div>
        </div>
        @if(isset($detail['cta']))
            <a class="portal-primary offer-popup-cta" href="{{ route('home', ['service' => $detail['service']]) }}#portal-booking">
                {{ $detail['cta'] }} <span aria-hidden="true">→</span>
            </a>
        @endif
    </dialog>
@endforeach
