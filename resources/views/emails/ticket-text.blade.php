Chào {!! $order->TenLienHe !!},

Bạn đã đặt vé thành công. Mã đặt chỗ: {!! $order->MaTraCuu !!}
@foreach($legs as $leg)

{!! $leg['name'] !!} · {!! $leg['date'] !!} · {!! $leg['carrier'] !!}
{!! $leg['start'] !!} {!! $leg['fromPoint'] !!}, {!! $leg['from'] !!} -> {!! $leg['end'] !!} {!! $leg['toPoint'] !!}, {!! $leg['to'] !!}
@foreach($leg['tickets'] as $ticket)
- {!! $ticket['passenger'] !!} · {!! $ticket['seat'] !!} · Mã vé: {!! $ticket['code'] !!}
@endforeach
@endforeach

Tổng thanh toán: {!! number_format($order->TongTien, 0, ',', '.') !!} đ
Mã QR nằm trong email bản đầy đủ. Xem lại đơn: {!! route('booking.lookup') !!}

Vé thử nghiệm của website TravelBooking, không có giá trị sử dụng với nhà vận chuyển.
