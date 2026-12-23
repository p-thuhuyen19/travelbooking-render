@php
    // Khung giao diện theo Figma (portal/booking-detail), dữ liệu lấy từ đơn thật.
    $service = ['Flight'=>'flight','Bus'=>'bus','Train'=>'train'][$order->LoaiPhuongTien];
    $sample = (require resource_path('views/portal/booking-detail-data.php'))[$service];
    $assetDir = 'assets/portal/booking-detail/';
    $labels = ['PendingConfirmation'=>'Đang giữ ghế – Chờ thanh toán','Confirmed'=>'Đã xác nhận','Completed'=>'Đã hoàn thành','Cancelled'=>'Đã hủy','Expired'=>'Đã hết hạn'];
    $money = fn($value) => number_format($value,0,',','.').' đ';
    $local = fn($time) => \Carbon\CarbonImmutable::parse($time,'UTC')->setTimezone('Asia/Ho_Chi_Minh');
    $place = fn($name) => \App\Support\PlaceLabel::display($name);
    $valid = in_array($order->TrangThai,['Confirmed','Completed'],true);
    $tickets = $valid ? $details->filter(fn($d) => $d->KyHieuVe && in_array($d->VeTrangThai,['Issued','Used'],true)) : collect();
    $legName = $journeys->count() > 1 ? $journeys->mapWithKeys(fn($j) => [$j->MaHanhTrinh => ' · '.($j->ChieuDi === 'Outbound' ? 'Lượt đi' : 'Lượt về')]) : collect();
    $expiry = $details->where('TrangThai','Held')->min('HetHanGiuGhe');
@endphp
<section class="bd-hero" aria-labelledby="bd-title">
    <a href="{{ auth()->check() ? route('booking.mine') : route('booking.lookup') }}" class="bd-back" data-bd-back><img src="{{ asset($assetDir.'1e642b84197a4c16.svg') }}" alt="">Quay lại</a>
    <div class="bd-wrap bd-title-row">
        <h1 id="bd-title">Chi tiết đơn đặt {{ $sample['name'] }}</h1>
        <span class="bd-confirmed" data-state="{{ $order->TrangThai }}">@if($valid)<img src="{{ asset($assetDir.'07bf2d1c59d112ef.svg') }}" alt="">@endif{{ $labels[$order->TrangThai] ?? $order->TrangThai }}</span>
    </div>
</section>
<div class="bd-wrap bd-grid">
    <div class="bd-column">
        @foreach($journeys as $j)
        @php
            $trip = $j->trip;
            $start = $local($trip->ThoiGianKhoiHanh);
            $end = $local($trip->ThoiGianDen);
            $minutes = (int) $start->diffInMinutes($end);
            $seats = $details->where('MaHanhTrinh',$j->MaHanhTrinh);
            $list = fn($values) => $values->filter()->unique()->join(', ') ?: '—';
            $numbers = $seats->pluck('KyHieuGhe')->join(', ');
            $class = $list($seats->pluck('LoaiGhe')->map(fn($kind) => \App\Support\SeatClassLabels::label($kind)));
            $specs = match($service) {
                'flight' => ['Ghế ngồi'=>$numbers,'Vị trí'=>$list($seats->map(fn($d) => ['A'=>'Cửa sổ','F'=>'Cửa sổ','B'=>'Ghế giữa','E'=>'Ghế giữa','C'=>'Lối đi','D'=>'Lối đi'][substr($d->KyHieuGhe,-1)] ?? null)),'Hạng vé'=>$class],
                'train' => ['Loại chỗ'=>$class,'Số toa'=>$list($seats->map(fn($d) => $d->KhoangToa ? 'Toa '.$d->KhoangToa : null)),'Số ghế'=>$numbers],
                default => ['Loại xe'=>$class,'Số ghế'=>$numbers] + ($j->lower === null ? ['Mã chuyến'=>$trip->KyHieuChuyen]
                    : ['Tầng'=>$list($seats->map(fn($d) => in_array($d->MaGhe,$j->lower) ? 'Tầng dưới' : 'Tầng trên'))]),
            };
            $icon = $service === 'flight' && !str_contains($trip->TenNhaCungCap,'Vietnam Airlines') ? null : $sample['carrier_icon'];
        @endphp
        <section class="bd-card bd-itinerary">
            <div class="bd-card-heading">
                <h2>{{ $sample['trip_title'] }}{{ $journeys->count() > 1 ? ($j->ChieuDi === 'Outbound' ? ' · Lượt đi' : ' · Lượt về') : '' }}</h2>
                <time datetime="{{ $start->toDateString() }}">{{ $start->format('d/m/Y') }}</time>
            </div>
            <div class="bd-carrier">
                @if($icon)<img src="{{ asset($assetDir.$icon) }}" alt="">@endif
                <strong>{{ $trip->TenNhaCungCap }} <small>· {{ $trip->KyHieuChuyen }}</small></strong>
            </div>
            <div class="bd-route">
                @foreach([[$start,$trip->NoiDi,$trip->DiemDi],[$end,$trip->NoiDen,$trip->DiemDen]] as $index => [$time,$city,$point])
                @if($index)
                <div class="bd-route-middle">
                    <strong>{{ intdiv($minutes,60) }} giờ{{ $minutes%60 ? ' '.($minutes%60).' phút' : '' }}</strong>
                    <img src="{{ asset($assetDir.$sample['route_icon']) }}" alt="">
                    @if($service !== 'flight')<span>Thời gian dự kiến</span>@endif
                </div>
                @endif
                <div class="bd-stop {{ $index ? 'bd-stop-end' : '' }}">
                    <time class="bd-time" datetime="{{ $time->toIso8601String() }}">{{ $time->format('H:i') }}</time>
                    <strong>{{ $place($city) }}</strong>
                    <span>{{ $place($point) }}{{ $index && !$start->isSameDay($end) ? ' · '.$end->format('d/m') : '' }}</span>
                    @if($service === 'bus')<a class="bd-map" href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($point.', '.$city.', Việt Nam') }}" target="_blank" rel="noopener noreferrer">Xem bản đồ</a>@endif
                </div>
                @endforeach
            </div>
            <dl class="bd-specs">@foreach($specs as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>
        </section>
        @endforeach

        <section class="bd-card bd-passenger" aria-labelledby="bd-passenger-title">
            <h2 id="bd-passenger-title">Thông tin hành khách</h2>
            @foreach($details->unique(fn($d) => $d->NgaySinh ? $d->MaHanhKhach : $d->HoTen) as $p)
            <dl class="bd-passenger-grid">
                <div><dt>Họ và tên</dt><dd>{{ $p->HoTen }}</dd></div>
                @if($p->NgaySinh)<div><dt>Ngày sinh</dt><dd>{{ $p->NgaySinh ? \Carbon\CarbonImmutable::parse($p->NgaySinh)->format('d/m/Y') : '—' }}</dd></div>
                <div><dt>Giới tính</dt><dd>{{ $p->GioiTinh ?: '—' }}</dd></div>
                <div><dt>Quốc tịch</dt><dd>{{ $p->QuocTich ?: '—' }}</dd></div>@endif
            </dl>
            @endforeach
            <p class="bd-contact">Liên hệ: {{ $order->TenLienHe }} · {{ $order->EmailLienHe }} · {{ $order->DienThoaiLienHe }}</p>
        </section>

        <section class="bd-card bd-notes" aria-labelledby="bd-notes-title">
            @php
                $trip = $journeys->first()->trip;
                $highlights = $service !== 'flight' ? $sample['notes_highlight'] : [
                    'Hành lý xách tay: '.(isset($trip->HanhLyXachTay) ? (float) $trip->HanhLyXachTay.' kg' : 'theo hạng vé'),
                    'Ký gửi: '.(isset($trip->HanhLyKyGui) ? (float) $trip->HanhLyKyGui.' kg' : 'theo hạng vé')];
            @endphp
            <h2 id="bd-notes-title">{{ $sample['notes_title'] }}</h2>
            <div class="bd-note-highlights {{ $service === 'flight' ? 'bd-note-pair' : '' }}">@foreach($highlights as $highlight)<p>{{ $highlight }}</p>@endforeach</div>
            <div class="bd-note-copy {{ $service === 'flight' ? 'bd-note-flight' : '' }}">
                @if($service === 'flight')<img src="{{ asset($assetDir.'ef28b78bf5045c8f.svg') }}" alt="">@endif
                <div>@foreach($sample['notes'] as $note)<p>{{ $note }}</p>@endforeach</div>
            </div>
        </section>
    </div>

    <aside class="bd-column bd-sidebar" aria-label="Mã đặt vé và thanh toán">
        <section class="bd-card bd-qr-card" aria-labelledby="bd-qr-title">
            <h2 id="bd-qr-title">{{ $sample['ticket_title'] }}</h2>
            @if($tickets->isNotEmpty())
            <div class="bd-tickets" @if($tickets->count() > 1) data-many @endif>
                @foreach($tickets as $d)
                <div class="bd-ticket">
                    <button class="bd-qr-button" type="button" data-bd-qr data-owner-ticket="{{ \App\Services\TicketGate::token($d->KyHieuVe) }}" data-code="{{ $d->KyHieuVe }}" @if($d->VeTrangThai === 'Used') data-used @endif data-name="{{ $d->HoTen }} · Ghế {{ $d->KyHieuGhe }}{{ $legName[$d->MaHanhTrinh] ?? '' }}" aria-label="Phóng to mã vé của {{ $d->HoTen }}"></button>
                    @if($tickets->count() > 1)<strong>{{ $d->HoTen }} · Ghế {{ $d->KyHieuGhe }}{{ $legName[$d->MaHanhTrinh] ?? '' }}</strong><br>@endif
                    Mã vé: {{ $d->KyHieuVe }}@if($d->VeTrangThai === 'Used')<br><strong class="bd-used">Đã soát vé lúc {{ $local($d->ThoiGianSoat)->format('H:i d/m/Y') }}</strong>@endif
                </div>
                @endforeach
            </div>
            @else
            <p class="bd-wait">{{ $order->TrangThai === 'PendingConfirmation' ? 'Vé sẽ hiển thị khi đơn được xác nhận.' : 'Đơn này không có vé còn hiệu lực.' }}</p>
            @endif
            <div class="bd-code-row"><strong>{{ $order->MaTraCuu }}</strong><button type="button" class="bd-copy" data-bd-copy aria-label="Sao chép mã đơn" title="Sao chép mã đơn"><img src="{{ asset($assetDir.'4bee1b9197f94466.svg') }}" alt=""></button></div>
            @if($tickets->isNotEmpty())<p class="bd-qr-hint">Nhấn vào mã QR để phóng to</p>@endif
        </section>

        <section class="bd-card bd-payment" aria-labelledby="bd-payment-title">
            <h2 id="bd-payment-title">Chi tiết thanh toán</h2>
            <dl class="bd-price-list">
                <div><dt>Giá vé</dt><dd>{{ $money($order->TienVe) }}</dd></div>
                @foreach(['Thuế'=>(int)$order->Thue] + \App\Support\PassengerExtras::breakdown($order) as $name => $cost)
                @if($cost)<div><dt>{{ $name }}</dt><dd>{{ $money($cost) }}</dd></div>@endif
                @endforeach
                <div><dt>Ưu đãi</dt><dd>{{ $order->TienGiam > 0 ? '-' : '' }}{{ $money($order->TienGiam) }}</dd></div>
                <div><dt>Phương thức</dt><dd>{{ \App\Support\PaymentLabels::method($transaction) }}</dd></div>
                <div class="bd-total"><dt>Tổng tiền</dt><dd>{{ $money($order->TongTien) }}</dd></div>
            </dl>
            @if($valid)
            <p class="bd-paid" data-paid>✓&nbsp; Đã thanh toán</p>
            @elseif(($transaction->TrangThai ?? '') === 'RefundPending')
            <p class="bd-paid">Đã nhận tiền · Chờ hoàn lại</p>
            @else
            <p class="bd-paid">Chưa thanh toán</p>
            @endif
            @if($order->TrangThai === 'PendingConfirmation')
            @if($expiry)<p class="bd-fineprint">Giữ ghế đến {{ $local($expiry)->format('H:i d/m/Y') }}</p>@endif
            <a class="bd-primary" href="{{ route('booking.payment',$order->MaDon) }}">Tiếp tục thanh toán</a>
            <form action="{{ route('booking.cancel',['id'=>$order->MaDon]) }}" method="post">@csrf<button class="portal-outline" type="submit">Hủy đơn, trả ghế</button></form>
            @endif
        </section>

        <section class="bd-card bd-support"><h2>Cần hỗ trợ?</h2><a class="bd-primary" href="{{ route('support.index') }}">Liên hệ hỗ trợ</a></section>
    </aside>
</div>
