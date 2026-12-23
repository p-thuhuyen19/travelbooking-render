@extends('portal.layout')
@section('title','Đặt vé – TRAVELBOOKING')
@section('portal-content')
@php
    $token = (string) \Illuminate\Support\Str::uuid();
    session(['booking_tokens'=>array_slice(array_merge(session('booking_tokens',[]),[$token]),-20)]);
@endphp
<div class="portal-wrap portal-inner db-booking">
    <h1>Thông tin đặt vé</h1><p>{{ \App\Support\PlaceLabel::display($outbound->NoiDi) }} → {{ \App\Support\PlaceLabel::display($outbound->NoiDen) }} · {{ $count }} hành khách</p>
    <p>Giữ ghế tối đa 15 phút kể từ khi gửi đơn. Giá và thời hạn được kiểm tra lại tại server.</p>
    @if($errors->any())<div class="db-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <form action="{{ route('booking.create') }}" method="post" class="db-form">
        @csrf<input type="hidden" name="booking_token" value="{{ $token }}"><input type="hidden" name="outbound" value="{{ $outbound->MaChuyen }}">
        @if($back)<input type="hidden" name="return_trip" value="{{ $back->MaChuyen }}">@endif
        <fieldset><legend>Thông tin liên hệ</legend><div class="db-fields">
            <label>Họ tên<input name="contact_name" value="{{ old('contact_name',auth()->user()?->HoTen) }}" required maxlength="100"></label>
            <label>Email<input name="contact_email" type="email" value="{{ old('contact_email',auth()->user()?->Email) }}" required maxlength="150"></label>
            <label>Số điện thoại<input name="contact_phone" type="tel" value="{{ old('contact_phone',auth()->user()?->SoDienThoai) }}" required maxlength="16"></label>
        </div></fieldset>
        @for($i=0;$i<$count;$i++)
        <fieldset><legend>Hành khách {{ $i+1 }}</legend><div class="db-fields">
            <label>Họ tên<input name="passengers[{{ $i }}][name]" value="{{ old("passengers.$i.name") }}" required maxlength="100"></label>
            <label>Ngày sinh<input type="date" name="passengers[{{ $i }}][birth_date]" value="{{ old("passengers.$i.birth_date") }}" max="{{ \App\Support\TravelClock::today()->toDateString() }}" required></label>
            <label>Quốc tịch<input name="passengers[{{ $i }}][nationality]" value="{{ old("passengers.$i.nationality",'Việt Nam') }}" required maxlength="50"></label>
            <label>Loại giấy tờ<select name="passengers[{{ $i }}][document_type]"><option value="CCCD" @selected(old("passengers.$i.document_type")==='CCCD')>CCCD</option><option value="Passport" @selected(old("passengers.$i.document_type")==='Passport')>Hộ chiếu</option></select></label>
            <label>Số giấy tờ<input name="passengers[{{ $i }}][document]" autocomplete="off" required minlength="6" maxlength="50"><small>Được mã hóa khi lưu. Không tự điền lại sau lỗi.</small></label>
            @foreach(['seats'=>[$outbound,$seats], 'return_seats'=>[$back,$returnSeats]] as $field=>[$t,$list])
            @if($t)<label>Ghế {{ $field==='seats'?'chiều đi':'chiều về' }}<select name="{{ $field }}[]" data-trip-seats="{{ $t->MaChuyen }}" required><option value="">Chọn ghế</option>@foreach($list as $seat)<option value="{{ $seat->MaGhe }}" @disabled(!$seat->MoBan||$seat->occupied) @selected(old("$field.$i")==$seat->MaGhe)>{{ $seat->KhoangToa }} {{ $seat->KyHieuGhe }} · {{ $seat->LoaiGhe }} +{{ number_format($seat->PhuThu,0,',','.') }} đ{{ $seat->occupied?' (đã giữ/đặt)':'' }}</option>@endforeach</select></label>@endif
            @endforeach
        </div></fieldset>
        @endfor
        <label>Mã ưu đãi<input name="coupon" value="{{ old('coupon') }}" maxlength="30" placeholder="Không bắt buộc"></label>
        <button class="portal-primary" type="submit">Tạo đơn và giữ ghế</button>
    </form><p class="db-live-status" data-seat-status role="status">Tự cập nhật tình trạng ghế mỗi 5 giây.</p>
</div>
@endsection
