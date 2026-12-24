<?php

namespace App\Http\Controllers;

use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Cổng MoMo captureWallet, chuyển từ MomoGatewayClient và MomoLocalPaymentServer của dự án Java. */
class MomoController extends Controller
{
    /** Tạo giao dịch rồi mở trang mã MoMo. Nơi gọi phải kiểm tra quyền sở hữu đơn trước. */
    public static function start(int $id, BookingService $bookings)
    {
        $bookings->expire();
        $order = DB::table('DONDATVE')->where('MaDon', $id)->first();
        if (!$order || $order->TrangThai !== 'PendingConfirmation') return redirect()->route('booking.result', $id);

        // Mã cũ còn hạn thì dùng tiếp để không trả hai lần.
        if ((session("momo.$id.until") ?? 0) > time()) return redirect()->route('momo.qr', $id);
        if (!$until = BookingService::codeUntil($id)) return redirect()->route('booking.payment', $id)->with('error', BookingService::TOO_LATE);
        $minutes = max(1, (int) round(($until->getTimestamp() - time()) / 60));

        $momo = config('services.momo');
        $sign = [
            'accessKey' => $momo['access_key'],
            'amount' => (int) $order->TongTien,
            'extraData' => '',
            'ipnUrl' => $momo['ipn_url'] ?: url('/api/momo/ipn'),
            // MoMo không cho trùng orderId, nên thêm đuôi ngẫu nhiên cho mỗi lần thử.
            'orderId' => $order->MaTraCuu.'-'.Str::random(8),
            'orderInfo' => 'Thanh toan ve '.$order->MaTraCuu,
            'partnerCode' => $momo['partner_code'],
            'redirectUrl' => route('momo.return'),
            'requestId' => (string) Str::uuid(),
            'requestType' => 'captureWallet',
        ];
        $body = $sign + ['partnerName' => 'TravelBooking', 'storeId' => 'TravelBooking', 'lang' => 'vi', 'autoCapture' => true, 'orderExpireTime' => $minutes,
            'signature' => self::hmac($sign)];
        unset($body['accessKey']);

        try {
            $response = Http::timeout(30)->connectTimeout(10)
                // Cổng thử thỉnh thoảng trả 403 rồi lại chạy bình thường.
                ->retry(3, 1000, fn ($e) => $e instanceof \Illuminate\Http\Client\RequestException && $e->response->status() === 403, throw: false)
                ->post($momo['create_url'], $body);
            if ($response->successful() && $response->json('resultCode') === 0 && $response->json('payUrl')) {
                // Chỉ cộng giờ giữ ghế khi MoMo đã mở được mã.
                if (!BookingService::extendHold($id)) return redirect()->route('booking.payment', $id)->with('error', BookingService::TOO_LATE);
                session(["momo.$id" => ['order' => $sign['orderId'], 'url' => $response->json('payUrl'), 'until' => time() + $minutes * 60 - 30]]);

                return redirect()->route('momo.qr', $id);
            }
            Log::warning('MoMo từ chối tạo giao dịch', ['http' => $response->status(), 'resultCode' => $response->json('resultCode'), 'message' => $response->json('message') ?? Str::limit(strip_tags($response->body()), 200)]);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::warning('Không gọi được MoMo: '.$e->getMessage());
        }

        return redirect()->route('booking.payment', $id)->with('error', 'Chưa tạo được giao dịch MoMo. Vui lòng thử lại hoặc chọn cách khác.');
    }

    /** Trang mã MoMo toàn màn hình. Mã giao dịch nằm trong phiên nên chỉ người đặt mở được. */
    public function qr(Request $request, int $id)
    {
        $payment = $request->session()->get("momo.$id");
        $order = DB::table('DONDATVE')->where('MaDon', $id)->first();
        if (!$payment || !$order) return redirect()->route('booking.payment', $id);
        if ($order->TrangThai !== 'PendingConfirmation') return redirect()->route('booking.result', $id);

        return view('thanh-toan.momo-qr', ['order' => $order, 'payment' => $payment]);
    }

    /** Trang mã MoMo gọi định kỳ. Web tự hỏi MoMo nên không phụ thuộc IPN hay ngrok. */
    public function status(Request $request, int $id, BookingService $bookings)
    {
        $payment = $request->session()->get("momo.$id");
        abort_unless($payment, 404);
        $state = DB::table('DONDATVE')->where('MaDon', $id)->value('TrangThai');
        $next = $state === 'PendingConfirmation' ? null : route('booking.result', $id);

        // Đơn vừa hết hạn vẫn hỏi một lần, để tiền trả sát giờ được ghi vào danh sách chờ hoàn.
        if (in_array($state, ['PendingConfirmation', 'Expired'], true)) {
            $result = $this->query($payment['order']);
            $code = $result['resultCode'] ?? null;
            if ($code === 0 && !empty($result['transId'])) {
                Log::info('MoMo '.$result['transId'].': '.$bookings->payBank(Str::beforeLast($payment['order'], '-'), (int) $result['amount'], (string) $result['transId'], 'MoMo', 'EWallet'));
                $next = route('booking.result', $id);
            } elseif (!$next && $code > 1000 && $code < 2000) {
                // 1001-1999: khách hủy, hết hạn, không đủ tiền... 1000 là đang chờ.
                $request->session()->forget("momo.$id");
                $request->session()->flash('error', 'Thanh toán MoMo chưa thành công. Bạn có thể thử lại.');
                $next = route('booking.payment', $id);
            }
        }

        return response()->json(['next' => $next])->header('Cache-Control', 'no-store');
    }

    private function query(string $orderId): array
    {
        $momo = config('services.momo');
        $sign = ['accessKey' => $momo['access_key'], 'orderId' => $orderId, 'partnerCode' => $momo['partner_code'], 'requestId' => (string) Str::uuid()];
        try {
            $response = Http::timeout(30)->connectTimeout(10)->post(dirname($momo['create_url']).'/query',
                array_diff_key($sign, ['accessKey' => 1]) + ['lang' => 'vi', 'signature' => self::hmac($sign)]);

            return $response->json() ?? [];
        } catch (\Illuminate\Http\Client\ConnectionException) {
            return [];
        }
    }

    /** MoMo gọi thẳng vào server. */
    public function ipn(Request $request, BookingService $bookings)
    {
        abort_unless($this->valid($request), 400);
        $this->record($request, $bookings);

        return response()->noContent();
    }

    /** Trình duyệt khách quay về. Cũng ghi nhận ở đây phòng khi IPN chưa tới; gọi trùng không phát hành vé hai lần. */
    public function return(Request $request, BookingService $bookings)
    {
        abort_unless($this->valid($request), 400);
        $this->record($request, $bookings);
        $id = DB::table('DONDATVE')->where('MaTraCuu', $this->code($request))->value('MaDon');
        abort_unless($id, 404);
        $request->session()->forget("momo.$id");

        return (string) $request->input('resultCode') === '0'
            ? redirect()->route('booking.result', $id)
            : redirect()->route('booking.payment', $id)->with('error', 'Thanh toán MoMo chưa thành công. Bạn có thể thử lại.');
    }

    private function record(Request $request, BookingService $bookings): void
    {
        if ((string) $request->input('resultCode') !== '0') return;
        Log::info('MoMo '.$request->input('transId').': '.$bookings->payBank(
            $this->code($request), (int) $request->input('amount'), (string) $request->input('transId'), 'MoMo', 'EWallet'));
    }

    private function code(Request $request): string
    {
        return Str::beforeLast((string) $request->input('orderId'), '-');
    }

    private function valid(Request $request): bool
    {
        if (!config('services.momo.secret_key') || $request->input('partnerCode') !== config('services.momo.partner_code')) return false;
        $sign = ['accessKey' => config('services.momo.access_key')];
        foreach (['amount', 'extraData', 'message', 'orderId', 'orderInfo', 'orderType', 'partnerCode', 'payType', 'requestId', 'responseTime', 'resultCode', 'transId'] as $field) {
            $value = $request->input($field);
            if (is_array($value)) return false;
            $sign[$field] = (string) $value;
        }

        return is_string($request->input('signature')) && hash_equals(self::hmac($sign), $request->input('signature'));
    }

    /** Ghép key=value theo đúng thứ tự MoMo quy định rồi ký HMAC-SHA256. */
    private static function hmac(array $data): string
    {
        return hash_hmac('sha256', implode('&', array_map(fn ($k, $v) => "$k=$v", array_keys($data), $data)), (string) config('services.momo.secret_key'));
    }
}
