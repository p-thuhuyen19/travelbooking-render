@extends('layouts.public')

@section('title', 'Chuyến đã chọn | TravelBooking')

@section('content')

<div class="summary-page">
    <h1>Chuyến đã chọn</h1>

    @if($error)
        <div class="summary-error">{{ $error }}</div>
        <a href="{{ $back }}" class="btn-search btn-inline">Quay lại chọn chuyến</a>
    @else
        <p class="summary-sub">{{ $khach }} hành khách · {{ $cfg['label'] }}</p>

        @foreach($legs as $leg)
            @php($t = $leg['t'])
            <article class="trip-card summary-card">
                <div class="summary-tag">{{ $leg['nhan'] }}</div>
                <div class="tc-main">
                    <div class="tc-left">
                        <div class="tc-ico"><x-icon :name="$cfg['icon']" :size="22" /></div>
                        <div>
                            <div class="tc-title">{{ $t['ncc'] }}</div>
                            <div class="tc-sub">{{ $t['ma'] }} · {{ $t['kieu'] }}</div>
                        </div>
                    </div>

                    <div class="tc-times">
                        <div class="tc-t"><b>{{ $t['gio_di'] }}</b><small>{{ $t['diem_don'] }}</small></div>
                        <div class="tc-mid"><span>{{ $t['thoi_luong'] }}</span><div class="tc-line"></div></div>
                        <div class="tc-t"><b>{{ $t['gio_den'] }}</b><small>{{ $t['diem_tra'] }}</small></div>
                    </div>

                    <div class="tc-price">
                        <b>{{ number_format($t['gia'], 0, ',', '.') }} đ</b>
                        <small>/ người · {{ \Carbon\Carbon::parse($t['ngay_di'])->format('d/m/Y') }}</small>
                    </div>
                </div>
            </article>
        @endforeach

        <div class="summary-total">
            <span>Tạm tính cho {{ $khach }} hành khách</span>
            <strong>{{ number_format($total, 0, ',', '.') }} đ</strong>
        </div>

        <div class="summary-actions">
            <a href="{{ $back }}" class="btn-light-pub">Đổi chuyến</a>
            <a class="btn-search btn-inline" href="{{ route('chon-ghe.index',['phuongTien'=>request('loai'),'outbound'=>request('di'),'return_trip'=>request('ve'),'passengers'=>$khach,'seat'=>request('hang')]) }}">Tiếp tục chọn ghế</a>
        </div>
    @endif
</div>

@endsection
