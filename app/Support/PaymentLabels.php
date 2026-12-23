<?php

namespace App\Support;

/** Tên phương thức hiển thị cho khách, lấy từ dòng THANHTOAN. */
final class PaymentLabels
{
    public static function method(?object $payment): string
    {
        return match (true) {
            !$payment => 'Chưa thanh toán',
            $payment->CongThanhToan === 'MoMo' => 'Ví MoMo',
            $payment->CongThanhToan === 'VNPay' => $payment->PhuongThuc === 'Card' ? 'Thẻ qua VNPay' : 'VNPay',
            $payment->PhuongThuc === 'Card' => 'Thẻ ngân hàng',
            $payment->PhuongThuc === 'EWallet' => 'Ví điện tử',
            default => 'Chuyển khoản',
        };
    }

    /** Giao dịch quyết định trạng thái đơn, hoặc giao dịch mới nhất. */
    public static function latest(int $order): ?object
    {
        return \Illuminate\Support\Facades\DB::table('THANHTOAN')->where('MaDon', $order)
            ->orderByDesc('DaXacNhanDon')->orderByDesc('MaThanhToan')->first(['CongThanhToan', 'PhuongThuc', 'TrangThai']);
    }
}
