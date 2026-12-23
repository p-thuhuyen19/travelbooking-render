<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Services\SmsSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RecoveryController extends Controller
{
    public function request(Request $request)
    {
        return view('auth.recovery.forgot', ['method' => 'email']);
    }

    private function issue(Request $request, string $method, string $contact): void
    {
        $phone = $method === 'phone';
        $account = Account::where('VaiTro','Customer')->where($phone ? 'SoDienThoai' : 'Email', $contact)->where('TrangThai', 'Active')->first();
        $id = null;
        if ($account) {
            $code = (string) random_int(100000, 999999);
            $id = DB::transaction(function () use ($account, $code, $phone) {
                Account::whereKey($account->getKey())->lockForUpdate()->firstOrFail();
                DB::table('DATLAIMATKHAU')->where('MaTaiKhoan', $account->getKey())->whereNull('DaSuDungLuc')
                    ->where('HetHanLuc', '>', now('UTC'))->update(['DaSuDungLuc' => now('UTC')]);
                return DB::table('DATLAIMATKHAU')->insertGetId(['MaTaiKhoan' => $account->getKey(),
                    'KenhXacThuc' => $phone ? 'SMS' : 'Email', 'MaXacThucHash' => Hash::make($code),
                    'NgayTao' => now('UTC'), 'HetHanLuc' => now('UTC')->addMinutes(5)]);
            });
            try {
                if ($phone) {
                    app(SmsSender::class)->sendOtp($account->SoDienThoai, $code);
                } else {
                    Mail::raw("Mã đặt lại mật khẩu TRAVELBOOKING: {$code}. Mã có hiệu lực 5 phút. Không chia sẻ mã này.",
                        fn ($mail) => $mail->to($account->Email)->subject('Mã xác thực TRAVELBOOKING'));
                }
            } catch (\Throwable $e) {
                logger()->warning('Không gửi được OTP.', ['channel'=>$method,'error'=>get_class($e)]);
                DB::table('DATLAIMATKHAU')->where('MaYeuCau', $id)->update(['DaSuDungLuc' => now('UTC')]);
            }
        }
        $masked = $phone ? substr($contact, 0, 3).'****'.substr($contact, -3)
            : mb_substr($contact, 0, 1).'***@'.substr(strrchr($contact, '@'), 1);
        $request->session()->put('recovery', ['method' => $method, 'contact' => $contact,
            'masked' => $masked,
            'id' => $id, 'expires' => time() + 300, 'resend_at' => time() + 60, 'stage' => 'otp']);
    }

    public function send(Request $request)
    {
        $data = $request->validate(['method' => 'required|in:email,phone', 'contact' => 'required|string|max:150']);
        if ($data['method'] === 'phone') {
            $contact = Account::phone($data['contact']);
            if (!preg_match('/^0[0-9]{9}$/D', $contact)) throw ValidationException::withMessages(['contact' => 'Vui lòng nhập số điện thoại Việt Nam hợp lệ.']);
        } else {
            $request->validate(['contact' => 'email']);
            $contact = mb_strtolower(trim($data['contact']));
        }
        $this->issue($request, $data['method'], $contact);
        return redirect()->route('password.otp');
    }

    public function otp(Request $request)
    {
        $state = $request->session()->get('recovery', []);
        if (($state['stage'] ?? '') !== 'otp') return redirect()->route('password.request');
        return view('auth.recovery.otp', compact('state'));
    }

    public function verify(Request $request)
    {
        $request->validate(['digits' => 'required|array|size:6', 'digits.*' => ['required', 'string', 'regex:/^[0-9]$/D']]);
        $state = $request->session()->get('recovery', []);
        $valid = false;
        if (($state['stage'] ?? '') === 'otp' && ($state['expires'] ?? 0) > time() && !empty($state['id'])) {
            $valid = DB::transaction(function () use ($state, $request) {
                $otp = DB::table('DATLAIMATKHAU')->where('MaYeuCau', $state['id'])->lockForUpdate()->first();
                if (!$otp || $otp->DaSuDungLuc || $otp->HetHanLuc <= now('UTC')->toDateTimeString() || $otp->SoLanThu >= 5) return false;
                DB::table('DATLAIMATKHAU')->where('MaYeuCau', $otp->MaYeuCau)->increment('SoLanThu');
                return Hash::check(implode('', array_values($request->input('digits'))), $otp->MaXacThucHash);
            });
        }
        if (!$valid) throw ValidationException::withMessages(['otp' => 'Mã không hợp lệ, đã hết hạn hoặc vượt quá 5 lần thử.']);
        $request->session()->put('recovery.stage', 'reset');
        return redirect()->route('password.reset');
    }

    public function resend(Request $request)
    {
        $state = $request->session()->get('recovery', []);
        if (($state['stage'] ?? '') !== 'otp') return redirect()->route('password.request');
        if (($state['resend_at'] ?? 0) > time()) throw ValidationException::withMessages(['otp' => 'Vui lòng chờ trước khi gửi lại mã.']);
        $this->issue($request, $state['method'], $state['contact']);
        return redirect()->route('password.otp');
    }

    public function reset(Request $request)
    {
        if ($request->session()->get('recovery.stage') !== 'reset' || $request->session()->get('recovery.expires', 0) <= time()) return redirect()->route('password.request');
        return view('auth.recovery.reset');
    }

    public function update(Request $request)
    {
        $request->validate(['password' => array_merge(AccountController::passwordRules(), ['regex:/[A-Z]/','regex:/[a-z]/','regex:/[0-9]/'])]);
        $state = $request->session()->get('recovery', []);
        abort_unless(($state['stage'] ?? '') === 'reset' && ($state['expires'] ?? 0) > time(), 403);
        DB::transaction(function () use ($state, $request) {
            $otp = DB::table('DATLAIMATKHAU')->where('MaYeuCau', $state['id'] ?? 0)->lockForUpdate()->first();
            abort_unless($otp && !$otp->DaSuDungLuc && $otp->HetHanLuc > now('UTC')->toDateTimeString(), 403);
            $account = Account::where('VaiTro','Customer')->whereKey($otp->MaTaiKhoan)->lockForUpdate()->firstOrFail();
            abort_unless($account->TrangThai === 'Active', 403);
            $account->MatKhauHash = Hash::make($request->input('password'));
            $account->remember_token = Str::random(60);
            $account->save();
            DB::table('DATLAIMATKHAU')->where('MaTaiKhoan', $account->getKey())->whereNull('DaSuDungLuc')
                ->where('HetHanLuc', '>', now('UTC'))->update(['DaSuDungLuc' => now('UTC')]);
        });
        $request->session()->regenerate();
        $request->session()->put('recovery', ['stage' => 'done', 'expires' => time() + 300]);
        return redirect()->route('password.success');
    }

    public function success(Request $request)
    {
        if ($request->session()->get('recovery.stage') !== 'done' || $request->session()->get('recovery.expires', 0) <= time()) return redirect()->route('password.request');
        return view('auth.recovery.success');
    }
}
