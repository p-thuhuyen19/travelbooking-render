<?php

namespace App\Http\Controllers;

use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Cổng VNPay 2.1.0. Mặc định là môi trường thử nghiệm. */
class VnpayController extends Controller
{
    /** Chuyển khách sang trang VNPay. Nơi gọi phải kiểm tra quyền sở hữu đơn trước. */
    public static function start(Request $request, int $id, BookingService $bookings, ?string $bankCode = null)
    {
        $bookings->expire();
        $order = DB::table('DONDATVE')->where('MaDon', $id)->first();
        if (!$order || $order->TrangThai !== 'PendingConfirmation') return redirect()->route('booking.result', $id);
        if (!($until = BookingService::codeUntil($id)) || !BookingService::extendHold($id)) return redirect()->route('booking.payment', $id)->with('error', BookingService::TOO_LATE);

        $data = array_filter([
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => config('services.vnpay.tmn_code'),
            'vnp_Amount' => (int) $order->TongTien * 100,
            'vnp_BankCode' => $bankCode,
            'vnp_CreateDate' => now('Asia/Ho_Chi_Minh')->format('YmdHis'),
            'vnp_CurrCode' => 'VND',
            // Hết hạn trước khi nhả ghế để không nhận tiền muộn.
            'vnp_ExpireDate' => $until->setTimezone('Asia/Ho_Chi_Minh')->format('YmdHis'),
            'vnp_IpAddr' => $request->ip(),
            'vnp_Locale' => 'vn',
            'vnp_OrderInfo' => 'Thanh toan ve '.$order->MaTraCuu,
            'vnp_OrderType' => 'other',
            'vnp_ReturnUrl' => route('vnpay.return'),
            // Mã đơn cộng 8 ký tự ngẫu nhiên, vì VNPay không cho trùng mã trong ngày.
            'vnp_TxnRef' => $order->MaTraCuu.Str::random(8),
        ], fn ($value) => $value !== null);

        // Mã còn hạn thì chưa cho sửa đơn, tránh khách trả tiền vào đơn đã đóng.
        session(["gateway.$id" => $until->getTimestamp()]);

        return redirect()->away(config('services.vnpay.url').'?'.self::query($data).'&vnp_SecureHash='.self::hash($data));
    }

    /** VNPay gọi thẳng vào server và chờ mã RspCode. */
    public function ipn(Request $request, BookingService $bookings)
    {
        if (!$this->valid($request)) return response()->json(['RspCode' => '97', 'Message' => 'Invalid signature']);

        return response()->json(match ($this->record($request, $bookings)) {
            'không tìm thấy đơn' => ['RspCode' => '01', 'Message' => 'Order not found'],
            'đã xử lý trước đó' => ['RspCode' => '02', 'Message' => 'Order already confirmed'],
            default => ['RspCode' => '00', 'Message' => 'Confirm Success'],
        });
    }

    /** Trình duyệt khách quay về. Cũng ghi nhận ở đây vì IPN không gọi được localhost; gọi trùng không phát hành vé hai lần. */
    public function return(Request $request, BookingService $bookings)
    {
        abort_unless($this->valid($request), 400);
        $this->record($request, $bookings);
        $id = DB::table('DONDATVE')->where('MaTraCuu', $this->code($request))->value('MaDon');
        abort_unless($id, 404);
        $request->session()->forget("gateway.$id");

        return $this->paid($request)
            ? redirect()->route('booking.result', $id)
            : redirect()->route('booking.payment', $id)->with('error', 'Thanh toán VNPay chưa thành công. Bạn có thể thử lại.');
    }

    private function record(Request $request, BookingService $bookings): string
    {
        if (!$this->paid($request)) {
            return DB::table('DONDATVE')->where('MaTraCuu', $this->code($request))->exists() ? 'chưa trả tiền' : 'không tìm thấy đơn';
        }
        $transaction = (string) $request->query('vnp_TransactionNo');
        $result = $bookings->payBank($this->code($request), intdiv((int) $request->query('vnp_Amount'), 100), $transaction,
            'VNPay', $request->query('vnp_CardType') === 'QRCODE' ? 'EWallet' : 'Card');
        Log::info("VNPay $transaction: $result");

        return $result;
    }

    private function paid(Request $request): bool
    {
        return $request->query('vnp_ResponseCode') === '00' && $request->query('vnp_TransactionStatus') === '00';
    }

    private function code(Request $request): string
    {
        return substr((string) $request->query('vnp_TxnRef'), 0, -8);
    }

    private function valid(Request $request): bool
    {
        $data = array_filter($request->query(), fn ($key) => str_starts_with((string) $key, 'vnp_'), ARRAY_FILTER_USE_KEY);
        $hash = $data['vnp_SecureHash'] ?? null;
        unset($data['vnp_SecureHash'], $data['vnp_SecureHashType']);
        if (!config('services.vnpay.hash_secret') || !is_string($hash) || array_filter($data, 'is_array')) return false;

        return ($data['vnp_TmnCode'] ?? '') === config('services.vnpay.tmn_code') && hash_equals(self::hash($data), strtolower($hash));
    }

    /** VNPay yêu cầu sắp tên tham số theo bảng chữ cái trước khi ký. */
    private static function query(array $data): string
    {
        ksort($data);

        return http_build_query(array_map(fn ($value) => (string) $value, $data));
    }

    private static function hash(array $data): string
    {
        return hash_hmac('sha512', self::query($data), (string) config('services.vnpay.hash_secret'));
    }
}
