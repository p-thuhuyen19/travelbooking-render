<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Quét mã MoMo · TravelBooking</title>
    <style>
        html,body{height:100%;margin:0}
        body{display:flex;flex-direction:column;font:15px/1.4 Arial,sans-serif;color:#142c3b;background:#fff}
        iframe{flex:1;width:100%;border:0}
        p{margin:0;padding:10px 16px;text-align:center;border-top:1px solid #dce6eb}
        a{color:#0b627b;font-weight:700}
    </style>
</head>
<body>
{{-- Trang MoMo nằm trong khung để web còn chạy phía sau: trang của MoMo không tự quay về được. --}}
<iframe id="momo" src="{{ $payment['url'] }}" title="Trang thanh toán MoMo"></iframe>
<p role="status" id="status">Trả tiền xong sẽ tự quay về TravelBooking · <a href="{{ $payment['url'] }}">Không thấy mã?</a> · <a href="{{ route('booking.payment', $order->MaDon) }}">Chọn cách khác</a></p>
<script>
(() => {
    // Điện thoại mở thẳng ứng dụng MoMo, ứng dụng tự đưa khách về web.
    if (/Android|iPhone|iPad/i.test(navigator.userAgent)) { location.replace(@json($payment['url'])); return; }

    let timer, busy = false, again = false, loads = 0;
    const check = async () => {
        if (busy) { again = true; return; }
        busy = true;
        clearTimeout(timer);
        try {
            const r = await fetch(@json(route('momo.status', $order->MaDon)), {headers: {Accept: 'application/json'}});
            const next = r.status === 404 ? @json(route('booking.payment', $order->MaDon)) : r.ok && (await r.json()).next;
            if (next) { document.getElementById('status').textContent = 'Đã có kết quả, đang quay về TravelBooking...'; location.replace(next); return; }
        } catch {}
        busy = false;
        // 8 giây một lần: hỏi dày hơn dễ bị cổng thử của MoMo chặn tạm (403).
        timer = setTimeout(check, again ? 1500 : 8000);
        again = false;
    };
    // Khung chuyển trang nghĩa là MoMo đã có kết quả, hỏi ngay không đợi.
    document.getElementById('momo').addEventListener('load', () => { if (++loads > 1) check(); });
    timer = setTimeout(check, 8000);
})();
</script>
</body>
</html>
