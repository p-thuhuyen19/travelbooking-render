<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Khách (guard web) và nhân viên (guard travel) dùng chung một phiên trình duyệt. */
class SignIn
{
    public static function remember(Request $request): bool
    {
        return $request->boolean('remember') || config('auth.keep_login');
    }

    /** Đăng xuất một bên mà không kéo theo bên còn lại. */
    public static function out(Request $request, string $guard): void
    {
        Auth::guard($guard)->logout();
        $session = $request->session();
        $other = $guard === 'web' ? 'travel' : 'web';
        if (!Auth::guard($other)->check()) {
            $session->invalidate();
            $session->regenerateToken();

            return;
        }
        // Khách đăng xuất thì xóa dữ liệu đặt vé của khách, chỉ giữ phần đăng nhập của nhân viên.
        if ($guard === 'web') {
            $keep = array_filter($session->all(), fn ($key) => str_starts_with($key, 'login_travel_') || in_array($key, ['password_hash_travel', '_token'], true), ARRAY_FILTER_USE_KEY);
            $session->flush();
            $session->put($keep);
        }
        $session->regenerate();
    }
}
