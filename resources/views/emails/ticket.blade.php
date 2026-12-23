<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Vé điện tử</title></head>
<body style="margin:0;padding:0;background:#edf4f8;font-family:Arial,Helvetica,sans-serif;color:#142c3b">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#edf4f8"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:12px">
    <tr><td style="padding:20px 24px;background:#0b627b;border-radius:12px 12px 0 0;color:#ffffff;font-size:20px;font-weight:bold">TRAVELBOOKING</td></tr>
    <tr><td style="padding:24px 24px 8px;font-size:15px;line-height:1.55">
        Chào {{ $order->TenLienHe }},<br>
        Bạn đã đặt vé thành công. Mã đặt chỗ của bạn là <strong>{{ $order->MaTraCuu }}</strong>.<br>
        Khi lên xe, tàu hoặc máy bay, bạn đưa mã QR bên dưới cho nhân viên quét. Mỗi mã chỉ dùng được một lần.
    </td></tr>
    @foreach($legs as $leg)
    <tr><td style="padding:16px 24px 0">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#e7f6f8;border-radius:10px"><tr><td style="padding:16px;font-size:14px;line-height:1.5">
            <strong style="font-size:15px">{{ $leg['carrier'] }}</strong><br>
            {{ $leg['name'] }} · {{ $leg['date'] }}
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:10px;font-size:14px"><tr>
                <td width="50%" valign="top"><strong style="font-size:22px">{{ $leg['start'] }}</strong><br><strong>{{ $leg['from'] }}</strong><br>{{ $leg['fromPoint'] }}</td>
                <td width="50%" valign="top" align="right"><strong style="font-size:22px">{{ $leg['end'] }}</strong><br><strong>{{ $leg['to'] }}</strong><br>{{ $leg['toPoint'] }}</td>
            </tr></table>
        </td></tr></table>
    </td></tr>
    @foreach($leg['tickets'] as $ticket)
    <tr><td align="center" style="padding:20px 24px;border-bottom:1px solid #dce6eb;font-size:14px;line-height:1.5">
        <strong style="font-size:17px">{{ $ticket['passenger'] }}</strong><br>{{ $ticket['seat'] }}<br>
        <img src="{{ $message->embedData($ticket['png'], $ticket['code'].'.png', 'image/png') }}" width="210" height="210" alt="Mã QR vé {{ $ticket['code'] }}" style="display:block;margin:10px auto 6px">
        Mã vé: {{ $ticket['code'] }}
    </td></tr>
    @endforeach
    @endforeach
    <tr><td style="padding:20px 24px;font-size:14px;line-height:1.55">
        <strong>Tổng thanh toán: {{ number_format($order->TongTien, 0, ',', '.') }} đ</strong><br>
        Vui lòng có mặt trước giờ khởi hành ít nhất 30 phút. Không gửi mã QR cho người khác.<br>
        Xem lại đơn tại <a href="{{ route('booking.lookup') }}" style="color:#0b627b">trang tra cứu đơn</a>, nhập mã đặt chỗ và email này.
    </td></tr>
    <tr><td style="padding:14px 24px 20px;color:#5d728b;font-size:12px;line-height:1.5">Vé thử nghiệm của website TravelBooking, không có giá trị sử dụng với nhà vận chuyển.</td></tr>
</table>
</td></tr></table>
</body>
</html>
