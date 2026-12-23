<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Báo cáo Dashboard – TravelBooking</title>
    <style>
        @font-face {
            font-family: Inter;
            src: url("{{ asset('fonts/Inter.woff2') }}") format("woff2");
            font-weight: 100 900;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px;
            background: #edf4f8;
            color: #172d45;
            font: 14px/1.45 Inter, Arial, sans-serif;
        }

        main {
            max-width: 1150px;
            margin: auto;
            padding: 28px;
            border: 1px solid #d6e3eb;
            border-radius: 14px;
            background: #fff;
        }

        header { display: flex; align-items: flex-start; justify-content: space-between; gap: 15px; }
        h1, h2, p { margin: 0; }
        h1 { color: #086d78; font-size: 25px; }
        h2 { margin: 22px 0 8px; font-size: 17px; }
        p { margin-top: 7px; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { padding: 8px 7px; border: 1px solid #d6e3eb; text-align: left; }
        th { background: #e5eff4; }
        td.num { text-align: right; white-space: nowrap; }
        tr { break-inside: avoid; }
        thead { display: table-header-group; }

        button {
            flex-shrink: 0;
            padding: 10px 18px;
            border: 0;
            border-radius: 8px;
            background: #086d78;
            color: #fff;
            font: inherit;
            cursor: pointer;
        }

        @page { size: A4 landscape; margin: 12mm; }

        @media print {
            body { padding: 0; background: #fff; }
            main { max-width: none; padding: 0; border: 0; }
            button, .print-help { display: none; }
            h2 { break-after: avoid; }
            th { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>
@php
    $statuses = [
        'PendingConfirmation' => 'Chờ xác nhận', 'PendingPayment' => 'Chờ thanh toán',
        'Confirmed' => 'Đã xác nhận', 'Completed' => 'Hoàn thành',
        'Cancelled' => 'Đã hủy', 'Expired' => 'Hết hạn',
    ];
@endphp

<main>
    <header>
        <div>
            <h1>TRAVELBOOKING · Báo cáo Dashboard</h1>
            <p>Kỳ hiện tại · {{ $currentRange }}</p>
            <p>{{ $hasComparison ? $comparisonLabel . ' · ' . $comparisonRange : 'Không so sánh' }}</p>
            <p>Dịch vụ · {{ $serviceNames[$filters['service']] ?? 'Tất cả dịch vụ' }}</p>
        </div>
        <button type="button" onclick="window.print()">In / Lưu PDF</button>
    </header>

    <p class="print-help">Chọn “Lưu dưới dạng PDF” trong hộp thoại in để tải báo cáo.</p>

    <h2>Chỉ số kinh doanh</h2>
    <table>
        <thead>
            <tr>
                <th>Chỉ số</th><th>Kỳ hiện tại</th>
                @if($hasComparison)<th>{{ $comparisonLabel }}</th>@endif
            </tr>
        </thead>
        <tbody>
            @foreach($stats as $stat)
                <tr>
                    <td>{{ $stat['label'] }}</td>
                    <td class="num">{{ $stat['value'] }}</td>
                    @if($hasComparison)<td class="num">{{ $stat['previous'] }}</td>@endif
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Cơ cấu đơn đặt dịch vụ</h2>
    <table>
        <thead><tr><th>Dịch vụ</th><th>Số đơn</th><th>Tỷ lệ</th></tr></thead>
        <tbody>
            @foreach($serviceBreakdown as $item)
                <tr>
                    <td>{{ $item['name'] }}</td>
                    <td class="num">{{ $item['count'] }}</td>
                    <td class="num">{{ number_format($item['percentage'], 1, ',', '.') }}%</td>
                </tr>
            @endforeach
            <tr>
                <th>Tổng cộng</th>
                <td class="num">{{ collect($serviceBreakdown)->sum('count') }}</td>
                <td class="num">{{ collect($serviceBreakdown)->sum('count') > 0 ? '100%' : '0%' }}</td>
            </tr>
        </tbody>
    </table>

    <h2>Xu hướng · {{ $filters['metric'] === 'payments' ? 'Tiền thanh toán (đ)' : 'Số đơn' }}</h2>
    <table>
        <thead>
            <tr>
                <th>Ngày</th><th>Kỳ hiện tại</th>
                @if($hasComparison)<th>{{ $comparisonLabel }}</th>@endif
            </tr>
        </thead>
        <tbody>
            @foreach($chartDays as $day)
                <tr>
                    <td>{{ $day['label'] }}</td>
                    <td class="num">{{ number_format($day['current'], 0, ',', '.') }}</td>
                    @if($hasComparison)<td class="num">{{ number_format($day['previous'], 0, ',', '.') }}</td>@endif
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Đơn đặt dịch vụ gần đây</h2>
    <table>
        <thead>
            <tr>
                <th>Mã đơn</th><th>Dịch vụ</th><th>Khách hàng</th>
                <th>Hành trình</th><th>Tổng tiền</th><th>Trạng thái</th>
            </tr>
        </thead>
        <tbody>
            @forelse($recentOrders as $order)
                <tr>
                    <td>{{ $order->MaTraCuu }}</td>
                    <td>{{ $serviceNames[$order->LoaiPhuongTien] ?? $order->LoaiPhuongTien }}</td>
                    <td>{{ $order->TenLienHe }}</td>
                    <td>{{ $order->diem_di_display ?? '—' }} → {{ $order->diem_den_display ?? '—' }}</td>
                    <td class="num">{{ number_format($order->TongTien, 0, ',', '.') }} đ</td>
                    <td>{{ $statuses[$order->TrangThai] ?? $order->TrangThai }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Không có đơn trong kỳ.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Cần xử lý</h2>
    <table>
        <tbody>
            <tr><td>Đơn chờ xác nhận</td><td class="num">{{ $actions['pendingConfirmation'] }}</td></tr>
            <tr><td>Đơn chờ thanh toán</td><td class="num">{{ $actions['pendingPayment'] }}</td></tr>
            <tr><td>Lịch chuyến trong 24 giờ</td><td class="num">{{ $actions['nextDayTrips'] ?? '—' }}</td></tr>
        </tbody>
    </table>
</main>
</body>
</html>