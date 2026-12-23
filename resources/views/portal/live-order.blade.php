@php $labels=['PendingConfirmation'=>'Đang giữ ghế – Chờ thanh toán','Confirmed'=>'Đã xác nhận','Completed'=>'Đã hoàn thành','Cancelled'=>'Đã hủy','Expired'=>'Đã hết hạn']; @endphp
<div class="db-order-state" data-state="{{ $order->TrangThai }}"><strong>{{ $labels[$order->TrangThai] ?? $order->TrangThai }}</strong><span>Mã đơn: {{ $order->MaTraCuu }}</span></div>
<div class="db-order-grid"><div>
@foreach($journeys as $j)
<section class="db-card"><h2>{{ $j->ChieuDi==='Outbound'?'Chiều đi':'Chiều về' }} · {{ $j->trip->TenNhaCungCap }}</h2>
    <p class="order-route">{{ \App\Support\PlaceLabel::display($j->trip->NoiDi) }} → {{ \App\Support\PlaceLabel::display($j->trip->NoiDen) }} · {{ $j->trip->KyHieuChuyen }}</p>
    <p>{{ \Carbon\CarbonImmutable::parse($j->trip->ThoiGianKhoiHanh,'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }} · {{ \App\Support\PlaceLabel::display($j->trip->DiemDi) }} → {{ \App\Support\PlaceLabel::display($j->trip->DiemDen) }}</p>
    @foreach($details->where('MaHanhTrinh',$j->MaHanhTrinh) as $d)
    <p>{{ $d->HoTen }} · {{ !empty($d->KhoangToa)?'Toa '.$d->KhoangToa.' · ':'' }}Ghế {{ $d->KyHieuGhe }} · {{ number_format($d->GiaVeLucDat+$d->PhuThuGhe,0,',','.') }} đ
        @if($d->HetHanGiuGhe && $d->TrangThai==='Held')<br>Giữ đến <time data-expiry="{{ \Carbon\CarbonImmutable::parse($d->HetHanGiuGhe,'UTC')->toIso8601String() }}">{{ \Carbon\CarbonImmutable::parse($d->HetHanGiuGhe,'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y') }}</time>@endif
        @if($d->KyHieuVe)<br>Mã vé: <strong @if($d->VeTrangThai==="Issued" && in_array($order->TrangThai,["Confirmed","Completed"])) data-owner-ticket="{{ $d->KyHieuVe }}" @endif>{{ $d->KyHieuVe }}</strong> · {{ ['Issued'=>'Đã xuất vé','Used'=>'Đã sử dụng','Invalid'=>'Không còn hiệu lực','Cancelled'=>'Đã hủy','Refunded'=>'Đã hoàn tiền'][$d->VeTrangThai] ?? 'Đang cập nhật' }}@endif
    </p>@endforeach
</section>@endforeach
<section class="db-card"><h2>Liên hệ</h2><p>{{ $order->TenLienHe }} · {{ $order->EmailLienHe }} · {{ $order->DienThoaiLienHe }}</p></section>
</div><aside class="db-card"><h2>Chi tiết đơn</h2><dl class="db-total">
    @foreach(['Tiền vé'=>'TienVe','Thuế'=>'Thue','Phụ thu'=>'PhiBoSung','Giảm giá'=>'TienGiam','Tổng tiền'=>'TongTien'] as $name=>$column)
    @if($column==='PhiBoSung')
        @foreach(\App\Support\PassengerExtras::breakdown($order) as $serviceName=>$cost)
        <div><dt>{{ $serviceName }}</dt><dd>{{ number_format($cost,0,',','.') }} đ</dd></div>
        @endforeach
        @continue
    @endif
    <div><dt>{{ $name }}</dt><dd>{{ number_format($order->$column,0,',','.') }} đ</dd></div>@endforeach
</dl>
@if($order->TrangThai==='PendingConfirmation')
    <a class="portal-primary" href="{{ route('booking.payment',$order->MaDon) }}">Tiếp tục thanh toán</a>
    <form action="{{ route('booking.cancel',['id'=>$order->MaDon]) }}" method="post">@csrf<button class="portal-outline" type="submit">Hủy đơn, trả ghế</button></form>
@endif
@if($order->TrangThai==='Confirmed')<p>Giao dịch thử local đã xác nhận. Vé này không có giá trị sử dụng với nhà vận chuyển thật.</p>@endif
</aside></div>
