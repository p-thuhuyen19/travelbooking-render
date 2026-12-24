<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SocialAccountService;
use App\Support\SignIn;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class SocialLoginController extends Controller
{
    /**
     * Chuyển người dùng sang Google để đăng nhập.
     */
    public function redirectToGoogle(): RedirectResponse
    {
        // Socialite tự tạo và lưu OAuth state trong session.
        return Socialite::driver('google')->redirect();
    }

    /**
     * Nhận kết quả Google và đăng nhập vào website.
     */
    public function handleGoogleCallback(
        Request $request,
        SocialAccountService $socialAccounts
    ): RedirectResponse {
        // Xử lý trường hợp người dùng hủy hoặc từ chối cấp quyền.
        if ($request->has('error')) {
            return redirect()->route('login')->withErrors([
                'identity' => 'Đăng nhập Google đã bị hủy hoặc không được chấp thuận.',
            ]);
        }

        try {
            // Kiểm tra state, trao đổi mã xác thực
            // và lấy thông tin người dùng trực tiếp từ Google.
            $googleUser = Socialite::driver('google')->user();

            // Đọc trạng thái xác minh email từ dữ liệu Google.
            // Nếu thiếu hoặc không hợp lệ thì xem là chưa xác minh.
            $rawUser = $googleUser->getRaw();

            $emailVerified = filter_var(
                $rawUser['email_verified']
                    ?? $rawUser['verified_email']
                    ?? false,
                FILTER_VALIDATE_BOOLEAN
            );

            // Tìm tài khoản đã liên kết hoặc tạo Customer mới.
            // Không tự ghép tài khoản chỉ vì trùng email.
            $account = $socialAccounts->resolveGoogleAccount(
                (string) $googleUser->getId(),
                $googleUser->getName(),
                $googleUser->getEmail(),
                $emailVerified
            );

            // Đăng nhập bằng session Laravel.
            Auth::login($account, SignIn::remember($request));

            // Xóa thông tin đăng ký mạng xã hội tạm nếu có.
            $request->session()->forget('social_registration');

            // Đổi session ID sau khi đăng nhập.
            $request->session()->regenerate();

            // Về trang đã yêu cầu trước đó hoặc trang chủ.
            return redirect()->intended(route('home'));
        } catch (InvalidStateException $exception) {
            // State không khớp với phiên đăng nhập hiện tại.
            return redirect()->route('login')->withErrors([
                'identity' => 'Phiên đăng nhập Google không hợp lệ. Vui lòng thử lại.',
            ]);
        } catch (ValidationException $exception) {
            // Hiển thị lỗi kiểm tra tài khoản từ Service.
            return redirect()->route('login')
                ->withErrors($exception->errors());
        } catch (\Throwable $exception) {
            // Không ghi token, secret hoặc dữ liệu cá nhân vào log.
            Log::warning('Google login failed.', [
                'exception_type' => get_class($exception),
            ]);

            return redirect()->route('login')->withErrors([
                'identity' => 'Chưa thể đăng nhập Google. Vui lòng thử lại sau.',
            ]);
        }
    }

    /**
     * Chuyển người dùng sang Facebook để đăng nhập.
     */
    public function redirectToFacebook(): RedirectResponse
    {
        // Dùng cấu hình facebook trong config/services.php.
        // Yêu cầu quyền email, nhưng Facebook có thể không trả email.
        // Socialite tự tạo và lưu state trong session.
        return Socialite::driver('facebook')
            ->scopes(['email'])
            ->redirect();
    }

    /**
     * Nhận kết quả Facebook và đăng nhập trực tiếp.
     * Không chuyển sang trang bổ sung email.
     */
    public function handleFacebookCallback(
        Request $request,
        SocialAccountService $socialAccounts
    ): RedirectResponse {
        // Xóa dữ liệu tạm còn lại từ luồng bổ sung email trước đó.
        $request->session()->forget('social_registration');

        // Người dùng hủy hoặc từ chối cấp quyền.
        if ($request->has('error')) {
            return redirect()->route('login')->withErrors([
                'identity' => 'Đăng nhập Facebook đã bị hủy hoặc không được chấp thuận.',
            ]);
        }

        try {
            // Socialite kiểm tra OAuth state và lấy thông tin từ Facebook.
            // Giữ kiểm tra state; không dùng stateless().
            $facebookUser = Socialite::driver('facebook')->user();

            // Truyền thêm email Facebook vào Service.
            // Không lấy các thông tin này từ form hoặc query string.
            $account = $socialAccounts->resolveFacebookAccount(
                (string) $facebookUser->getId(),
                $facebookUser->getName(),
                $facebookUser->getEmail()
            );

            // Đăng nhập bằng session Laravel.
            Auth::login($account, SignIn::remember($request));

            // Đổi session ID sau khi đăng nhập.
            $request->session()->regenerate();

            // Về trang được yêu cầu trước đó hoặc trang chủ.
            return redirect()->intended(route('home'));
        } catch (InvalidStateException $exception) {
            return redirect()->route('login')->withErrors([
                'identity' => 'Phiên đăng nhập Facebook không hợp lệ. Vui lòng thử lại.',
            ]);
        } catch (ValidationException $exception) {
            // Hiển thị rõ lỗi thiếu email, email trùng hoặc tài khoản bị khóa.
            return redirect()->route('login')
                ->withErrors($exception->errors());
        } catch (\Throwable $exception) {
            // Không ghi email, token hoặc App Secret vào log.
            Log::warning('Facebook login failed.', [
                'exception_type' => get_class($exception),

                'sql_state' => $exception instanceof QueryException
                    ? ($exception->errorInfo[0] ?? null)
                    : null,

                'db_error_code' => $exception instanceof QueryException
                    ? ($exception->errorInfo[1] ?? null)
                    : null,
            ]);

            return redirect()->route('login')->withErrors([
                'identity' => 'Chưa thể đăng nhập Facebook. Vui lòng thử lại sau.',
            ]);
        }
    }

}