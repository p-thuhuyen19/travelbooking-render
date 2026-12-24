@extends('layouts.booking')
@section('title','Thông tin hành khách')
@section('body-class','real-booking real-information '.$type)
@section('content')
@php
    $value=fn($key,$default='')=>old($key,data_get($draft,$key,$default));
@endphp
@include('thanh-toan.partials.banner',['step'=>2,'heading'=>'Thông tin hành khách · '.['may-bay'=>'Máy bay','xe-khach'=>'Xe khách','tau-hoa'=>'Tàu hỏa'][$type],'subtitle'=>$flow['count'].' hành khách · Kiểm tra thông tin trước khi tạo đơn','backUrl'=>$flow['seatUrl']])
<main class="tt-container tt-main flow-page">
@include('booking-flow.errors')
<form id="passenger-information" action="{{ route('dien-thong-tin.store',$type) }}" method="post" class="tt-layout" data-passenger-form data-flow="{{ $flow['key'] }}">
    @csrf<input type="hidden" name="flow_key" value="{{ $flow['key'] }}">
    <div class="tt-left">
        @foreach($legs as $leg) @include('booking-flow.trip',['trip'=>$leg['trip']]) @endforeach
        <section class="tt-panel flow-fields"><h2 class="tt-section-title">Thông tin liên hệ</h2><p class="flow-field-hint">Vé và thông tin đặt chỗ sẽ sử dụng thông tin liên hệ này.</p>
            <label>Họ tên<input name="contact_name" value="{{ $value('contact_name',auth()->user()?->HoTen) }}" required maxlength="100" autocomplete="name"></label>
            <label>Email<input name="contact_email" type="email" value="{{ $value('contact_email',auth()->user()?->Email) }}" required maxlength="150" autocomplete="email"></label>
            <label>Số điện thoại<input name="contact_phone" type="tel" value="{{ $value('contact_phone',auth()->user()?->SoDienThoai) }}" required maxlength="16" autocomplete="tel"></label>
        </section>
        @for($i=0;$i<$flow['count'];$i++)
        <section class="tt-panel flow-fields"><h2 class="tt-section-title">Hành khách {{ $i+1 }}</h2>
            <label>Họ tên đúng giấy tờ<input name="passengers[{{ $i }}][name]" value="{{ $value('passengers.'.$i.'.name') }}" autocomplete="name" required maxlength="100"></label>
            <label>Ngày sinh<input name="passengers[{{ $i }}][birth_date]" value="{{ $value('passengers.'.$i.'.birth_date') }}" type="date" max="{{ \App\Support\TravelClock::today()->toDateString() }}" required></label>
            <label>Quốc tịch<input name="passengers[{{ $i }}][nationality]" value="{{ $value('passengers.'.$i.'.nationality','Việt Nam') }}" required maxlength="50"></label>
            <label>Loại giấy tờ<select name="passengers[{{ $i }}][document_type]"><option value="CCCD" @selected($value('passengers.'.$i.'.document_type','CCCD')==='CCCD')>CCCD</option><option value="Passport" @selected($value('passengers.'.$i.'.document_type','CCCD')==='Passport')>Hộ chiếu</option></select></label>
            <label>Số giấy tờ<input name="passengers[{{ $i }}][document]" value="{{ $value('passengers.'.$i.'.document') }}" required minlength="6" maxlength="50" autocomplete="off"></label>
        </section>
        @endfor
        <section class="tt-panel flow-fields"><label>Mã ưu đãi<input name="coupon" value="{{ $value('coupon') }}" maxlength="30" placeholder="Không bắt buộc"></label><p class="tt-form-note">Giấy tờ được mã hóa khi lưu. Ghế được giữ 10 phút kể từ khi chọn ghế đầu tiên.</p></section>
    </div>
    <aside class="tt-panel tt-summary"><h2 class="tt-section-title">Hành trình đã chọn</h2>@include('booking-flow.journey')
        @foreach($legs as $leg)<p>{{ $leg['label'] }}: {{ $leg['seats']->whereIn('MaGhe',$flow['selected'][$leg['field']])->map(fn($s)=>(!empty($s->KhoangToa)?'Toa '.$s->KhoangToa.' · ':'').'Ghế '.$s->KyHieuGhe)->join(', ') }}</p>@endforeach
        @php
            $fare=collect($legs)->sum(fn($l)=>(int)$l['trip']->GiaVe)*$flow['count'];
            $extra=collect($legs)->sum(fn($l)=>$l['seats']->whereIn('MaGhe',$flow['selected'][$l['field']])->sum('PhuThu'));
        @endphp
        <p>Tiền vé · {{ $flow['count'] }} khách <strong>{{ number_format($fare,0,',','.') }} đ</strong></p>
        <p>Phụ thu ghế <strong>{{ number_format($extra,0,',','.') }} đ</strong></p>
        <div class="real-total"><span>Tạm tính</span><strong>{{ number_format($fare+$extra,0,',','.') }} đ</strong></div>
        <p class="tt-form-note">Ưu đãi được kiểm tra khi tạo đơn; tổng tiền cuối cùng hiển thị ở bước thanh toán.</p>
        <button class="tt-pay-button" type="submit">Tạo đơn và tiếp tục thanh toán</button><button class="tt-edit-link real-back-button" type="submit" name="intent" value="edit-seats" formnovalidate>Đổi ghế</button>
    </aside>
</form></main>
@endsection
