<?php

namespace App\Http\Controllers;

use App\Support\DatVeDemo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BookingPaymentController extends Controller
{
    private const TTL = 1800;

    private function demo(): void
    {
        if (!app()->environment('testing')) throw new \Illuminate\Http\Exceptions\HttpResponseException(redirect()->route('booking.mine'));
    }

    private function clean(Request $request): void
    {
        $attempts = $request->session()->get('thanh_toan_demo', []);
        foreach ($attempts as $key => $attempt) {
            if (now()->timestamp - ($attempt['created_at'] ?? 0) >= self::TTL) unset($attempts[$key]);
        }
        $request->session()->put('thanh_toan_demo', $attempts);
        $results = $request->session()->get('ket_qua_demo', []);
        $request->session()->put('ket_qua_demo', array_slice($results, -30, null, true));
    }

    private function createAttempt(Request $request, array $ticket, string $type, string $key): string
    {
        $token = Str::random(40);
        $request->session()->put('thanh_toan_demo.'.$token, [
            've' => $ticket, 'dichVu' => $type, 'maLuaChon' => $key,
            'created_at' => now()->timestamp, 'maDatCho' => 'TB'.now('Asia/Ho_Chi_Minh')->format('ymd').strtoupper(Str::random(5)),
        ]);
        return $token;
    }

    public function index(Request $request, string $dichVu)
    {
        $flow=$request->session()->get('database_booking');
        if($flow&&$flow['type']===$dichVu){
            if($id=$request->session()->get('database_booking_orders.'.$flow['key'])) return redirect()->route('booking.payment',$id);
            if(!empty($flow['selected'])) return redirect()->route('dien-thong-tin.index',['phuongTien'=>$dichVu,'flow'=>$flow['key']]);
            return redirect($flow['seatUrl']);
        }
        if (!app()->environment('testing')) return redirect()->route('chon-ghe.index',$dichVu);
        $this->demo();
        $this->clean($request);
        $selection = DatVeDemo::selection($request, $dichVu);
        if (!$selection) return redirect()->route('chon-ghe.index', $dichVu)->with('thong_bao', 'Vui lòng chọn ghế trước khi thanh toán.');
        $key = DatVeDemo::key($selection);
        $information = $request->session()->get('thong_tin_ve', []);
        if (($information['ma'] ?? '') !== $key) return redirect()->route('dien-thong-tin.index', $dichVu);
        $ve = DatVeDemo::ticket($selection, $information['thongTin']);
        $token = null;
        foreach ($request->session()->get('thanh_toan_demo', []) as $existingToken => $attempt) {
            if (($attempt['maLuaChon'] ?? '') === $key && !isset($attempt['result']) && $attempt['ve'] === $ve) {
                $token = $existingToken;
                break;
            }
        }
        $token ??= $this->createAttempt($request, $ve, $dichVu, $key);
        $attempt = $request->session()->get('thanh_toan_demo.'.$token);
        return view('thanh-toan.index', compact('ve', 'dichVu', 'token') + [
            'maDatCho' => $attempt['maDatCho'], 'expiresAt' => $attempt['created_at'] + self::TTL,
        ]);
    }

    public function xuLyThanhToan(Request $request, string $dichVu)
    {
        $this->demo();
        $validated = $request->validate([
            'token' => ['required', 'string', 'size:40', 'alpha_num'],
            'phuong_thuc' => ['required', Rule::in(array_keys(DatVeDemo::METHODS))],
            'vi_demo' => ['required_if:phuong_thuc,wallet', 'nullable', Rule::in(array_keys(DatVeDemo::WALLETS))],
            'dong_y' => ['accepted'],
            'ket_qua_mo_phong' => ['required', Rule::in(['Success', 'Pending', 'Failed'])],
        ], [
            'dong_y.accepted' => 'Vui lòng đồng ý với điều kiện đặt vé.',
            'vi_demo.required_if' => 'Vui lòng chọn ví điện tử.',
        ]);
        $key = 'thanh_toan_demo.'.$validated['token'];
        $attempt = $request->session()->get($key);
        if (!$attempt || $attempt['dichVu'] !== $dichVu || now()->timestamp - $attempt['created_at'] >= self::TTL) {
            return redirect()->route('thanh-toan.index', $dichVu)->with('error', 'Phiên thanh toán đã hết hạn. Vui lòng kiểm tra và thử lại.');
        }
        // Cùng token luôn trả về cùng kết quả, kể cả khi gửi lại từ tab khác.
        if (isset($attempt['result'])) return redirect()->route('thanh-toan.ket-qua', $attempt['result']);

        $selection = DatVeDemo::selection($request, $dichVu);
        if (!$selection || DatVeDemo::key($selection) !== $attempt['maLuaChon']) {
            return redirect()->route('thanh-toan.index', $dichVu)->with('error', 'Lựa chọn ghế đã thay đổi. Vui lòng kiểm tra lại hành trình.');
        }
        $information = $request->session()->get('thong_tin_ve', []);
        if (($information['ma'] ?? '') !== $attempt['maLuaChon'] || ($information['thongTin'] ?? []) !== $attempt['ve']['lienHe']) {
            return redirect()->route('dien-thong-tin.index', $dichVu)->with('error', 'Thông tin hành khách đã thay đổi. Vui lòng kiểm tra lại.');
        }
        if (DatVeDemo::ticket($selection, $information['thongTin']) !== $attempt['ve']) {
            return redirect()->route('thanh-toan.index', $dichVu)->with('error', 'Giá đã thay đổi. Vui lòng kiểm tra lại tổng thanh toán.');
        }
        if ($validated['phuong_thuc'] === 'card') {
            $request->validate(['otp_demo' => ['required', Rule::in(['123456'])]], [
                'otp_demo.required' => 'Vui lòng nhập mã OTP mô phỏng.',
                'otp_demo.in' => 'Mã OTP mô phỏng chưa đúng. Sử dụng 123456.',
            ]);
        }
        $method = $validated['phuong_thuc'];
        $result = [
            've' => $attempt['ve'], 'maDatCho' => $attempt['maDatCho'], 'dichVu' => $dichVu,
            'phuongThuc' => $method === 'wallet' ? DatVeDemo::WALLETS[$validated['vi_demo']] : DatVeDemo::METHODS[$method],
            'maPhuongThuc' => $method, 'viDemo' => $validated['vi_demo'] ?? null,
            'trangThai' => $validated['ket_qua_mo_phong'],
            'thoiGianThanhToan' => now('Asia/Ho_Chi_Minh')->format('d/m/Y H:i'),
            'tongTien' => $attempt['ve']['tongTien'],
        ];
        // Không nhận hoặc lưu số thẻ, CVV, tài khoản ngân hàng; chỉ mô phỏng.
        $request->session()->put('ket_qua_demo.'.$attempt['maDatCho'], $result);
        $request->session()->put($key.'.result', $attempt['maDatCho']);
        return redirect()->route('thanh-toan.ket-qua', $attempt['maDatCho']);
    }

    private function result(Request $request, string $code): array
    {
        $this->demo();
        $result = $request->session()->get('ket_qua_demo.'.$code);
        abort_unless(is_array($result), 404);
        return $result;
    }

    public function ketQua(Request $request, string $maDatCho)
    {
        return view('thanh-toan.ket-qua', $this->result($request, $maDatCho));
    }

    public function chiTiet(Request $request, string $maDatCho)
    {
        return view('thanh-toan.don', $this->result($request, $maDatCho));
    }

    public function traCuu(Request $request)
    {
        $this->demo();
        $input = $request->query('ma', '');
        $code = is_string($input) ? strtoupper(trim($input)) : '';
        $result = preg_match('/^[A-Z0-9]{1,30}$/', $code)
            ? $request->session()->get('ket_qua_demo.'.$code) : null;
        if ($result) return redirect()->route('thanh-toan.don', $code);
        return view('thanh-toan.tra-cuu', ['ma' => $code]);
    }

    public function thuLai(Request $request, string $maDatCho)
    {
        $result = $this->result($request, $maDatCho);
        abort_unless($result['trangThai'] === 'Failed', 409);
        $selection = DatVeDemo::selection($request, $result['dichVu']);
        if (!$selection || DatVeDemo::key($selection) !== ($request->session()->get('thong_tin_ve.ma') ?? '')) {
            return redirect()->route('chon-ghe.index', $result['dichVu'])->with('thong_bao', 'Vui lòng kiểm tra lại hành trình và ghế.');
        }
        // Không thay đổi ảnh chụp dữ liệu của giao dịch cũ.
        $information = $request->session()->get('thong_tin_ve.thongTin', []);
        if (DatVeDemo::ticket($selection, $information) !== $result['ve']) {
            return redirect()->route('thanh-toan.ket-qua', $maDatCho)->with('error', 'Hành trình, ghế, thông tin hoặc giá hiện tại khác đơn này. Vui lòng tiếp tục đơn hiện tại hoặc chọn lại đúng thông tin đơn cũ trước khi thử lại.');
        }
        $this->clean($request);
        $token = $this->createAttempt($request, $result['ve'], $result['dichVu'], DatVeDemo::key($selection));
        foreach ($request->session()->get('thanh_toan_demo', []) as $oldToken => $attempt) {
            if ($oldToken !== $token && !isset($attempt['result']) && $attempt['maLuaChon'] === DatVeDemo::key($selection)) {
                $request->session()->forget('thanh_toan_demo.'.$oldToken);
            }
        }
        return redirect()->route('thanh-toan.index', $result['dichVu'])
            ->withInput(['phuong_thuc' => $result['maPhuongThuc'], 'vi_demo' => $result['viDemo']]);
    }
}
