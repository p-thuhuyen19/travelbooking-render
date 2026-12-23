<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public static function passwordRules(): array
    {
        return ['required', 'string', 'min:8', 'max:72', 'confirmed', function ($attribute, $value, $fail) {
            if (strlen($value) > 72) $fail('Mật khẩu không được vượt quá 72 byte.');
        }];
    }

    public function register(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email'))),
            'phone' => Account::phone((string) $request->input('phone'))]);
        $data = $request->validate([
            'full_name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', Rule::unique('TAIKHOAN', 'Email')],
            'phone' => ['required', 'regex:/^0[0-9]{9}$/D', Rule::unique('TAIKHOAN', 'SoDienThoai')],
            'password' => self::passwordRules(), 'terms' => 'accepted',
        ], ['email.unique' => 'Email này đã được đăng ký.', 'phone.unique' => 'Số điện thoại này đã được đăng ký.',
            'password.confirmed' => 'Mật khẩu xác nhận chưa trùng khớp.', 'terms.accepted' => 'Vui lòng đồng ý điều khoản sử dụng.',
            'full_name.required' => 'Vui lòng nhập họ và tên.', 'email.required' => 'Vui lòng nhập email.',
            'phone.required' => 'Vui lòng nhập số điện thoại.', 'password.required' => 'Vui lòng nhập mật khẩu.']);
        try {
            $account = Account::create(['HoTen' => $data['full_name'], 'Email' => $data['email'],
                'SoDienThoai' => $data['phone'], 'MatKhauHash' => Hash::make($data['password'])]);
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) !== 1062) throw $e;
            throw ValidationException::withMessages(['email' => 'Email hoặc số điện thoại đã được đăng ký.']);
        }
        Auth::login($account);
        $request->session()->regenerate();
        return redirect()->route('home')->with('status', 'Tạo tài khoản thành công. Chào mừng bạn!');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['identity' => 'required|string|max:150', 'password' => 'required|string|max:1024']);
        $identity = trim($data['identity']);
        $column = filter_var($identity, FILTER_VALIDATE_EMAIL) ? 'Email' : 'SoDienThoai';
        $identity = $column === 'Email' ? mb_strtolower($identity) : Account::phone($identity);
        if (Auth::guard('travel')->attempt([
            'VaiTro' => ['Admin', 'Staff'],
            'TrangThai' => 'Active',
            $column => $identity,
            'password' => $data['password'],
            fn ($query) => $query->whereNotNull('MatKhauHash'),
        ], $request->boolean('remember'))) {
            $request->session()->regenerate();
            $request->session()->forget('url.intended');
            return redirect()->route('dashboard');
        }
        if (!Auth::attempt(['VaiTro'=>'Customer', $column => $identity, 'password' => $data['password'], 'TrangThai' => 'Active'], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['identity' => 'Thông tin đăng nhập không đúng hoặc tài khoản đã bị khóa.']);
        }
        $request->session()->regenerate();
        return redirect()->intended(route('home'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
