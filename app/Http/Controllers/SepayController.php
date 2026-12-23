<?php

namespace App\Http\Controllers;

use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SepayController extends Controller
{
    /** Chỉ chủ đơn (tài khoản hoặc phiên khách đã đặt) được xem. */
    private function order(Request $request, int $id): object
    {
        $order = DB::table('DONDATVE')->where('MaDon', $id)->first();
        abort_unless($order && ($order->MaTaiKhoan
            ? $request->user() && (int) $order->MaTaiKhoan === (int) $request->user()->getKey()
            : in_array($id, $request->session()->get('guest_orders', []), true)), 404);

        return $order;
    }

    public function qr(Request $request, int $id, BookingService $bookings)
    {
        $bookings->expire();
        $order = $this->order($request, $id);
        if ($order->TrangThai !== 'PendingConfirmation') return redirect()->route('booking.result', $id);
        $hold = DB::table('CHITIETDATVE')->where(['MaDon' => $id, 'TrangThai' => 'Held'])->min('HetHanGiuGhe');
        $bank = config('services.sepay');
        // Số tiền và nội dung lấy từ database, khách quét là điền sẵn.
        $qr = 'https://qr.sepay.vn/img?'.http_build_query(['acc' => $bank['account'], 'bank' => $bank['bank'],
            'amount' => (int) $order->TongTien, 'des' => $order->MaTraCuu]);

        return view('thanh-toan.sepay', ['order' => $order, 'bank' => $bank, 'qr' => $qr,
            'conLai' => max(0, CarbonImmutable::parse($hold, 'UTC')->timestamp - time())]);
    }

    public function trangThai(Request $request, int $id, BookingService $bookings)
    {
        $bookings->expire();

        return response()->json(['xong' => $this->order($request, $id)->TrangThai !== 'PendingConfirmation'])->header('Cache-Control', 'no-store');
    }

    /** SePay gọi khi có tiền vào. Chỉ tin khi đúng API Key. */
    public function webhook(Request $request, BookingService $bookings)
    {
        $key = (string) config('services.sepay.key');
        abort_unless($key !== '' && hash_equals('Apikey '.$key, (string) $request->header('Authorization')), 401);
        $data = $request->validate(['id' => 'required|integer', 'transferType' => 'required|string',
            'transferAmount' => 'required|integer|min:0', 'content' => 'nullable|string', 'accountNumber' => 'required|string']);

        if ($data['transferType'] === 'in' && $data['accountNumber'] === (string) config('services.sepay.account')
            && preg_match('/TB[A-Z0-9]{20}/', strtoupper($data['content'] ?? ''), $m)) {
            Log::info('SePay '.$data['id'].': '.$bookings->payBank($m[0], $data['transferAmount'], (string) $data['id']));
        }

        // SePay cần đúng nội dung này, kể cả khi giao dịch không thuộc đơn nào.
        return response()->json(['success' => true]);
    }
}
