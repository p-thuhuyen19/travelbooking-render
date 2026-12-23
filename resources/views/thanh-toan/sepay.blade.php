@extends('layouts.booking')
@section('title', 'Chuyển khoản ngân hàng')
@section('body-class', 'tt-result-page')
@section('content')
<main class="tt-result-main">
    <h1 class="tt-result-title">Quét mã để chuyển khoản</h1>
    <section class="tt-panel" style="padding:24px;text-align:center">
        <img src="{{ $qr }}" alt="Mã VietQR" width="280" height="280" style="max-width:100%;height:auto">
        <p>{{ $bank['bank'] }} · <strong>{{ $bank['account'] }}</strong></p>
        <p>Số tiền: <strong>{{ number_format($order->TongTien, 0, ',', '.') }} đ</strong></p>
        <p>Nội dung: <strong>{{ $order->MaTraCuu }}</strong></p>
        <p>Giữ nguyên số tiền và nội dung để hệ thống tự xác nhận.</p>
        <p id="sepay-status" role="status">Đang chờ thanh toán · còn <strong id="sepay-timer"></strong></p>
        <a href="{{ route('booking.payment', $order->MaDon) }}">Chọn cách thanh toán khác</a>
    </section>
</main>
<script>
(() => {
    const end = Date.now() + {{ $conLai }} * 1000, timer = document.getElementById('sepay-timer');
    setInterval(() => {
        const s = Math.max(0, Math.ceil((end - Date.now()) / 1000));
        timer.textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
    }, 1000);
    const check = async () => {
        try {
            const r = await fetch(@json(route('sepay.trang-thai', $order->MaDon)), {headers: {Accept: 'application/json'}});
            if (r.ok && (await r.json()).xong) { location.replace(@json(route('booking.result', $order->MaDon))); return; }
        } catch {}
        setTimeout(check, 4000);
    };
    setTimeout(check, 4000);
})();
</script>
@endsection
