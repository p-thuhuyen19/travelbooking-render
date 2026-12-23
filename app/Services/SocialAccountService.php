<?php

namespace App\Services;

use App\Models\Account;
use App\Models\SocialAccount;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;


class SocialAccountService
{
    /**
     * Các giá trị truyền vào phải lấy từ kết quả Google trả về,
     * không lấy trực tiếp từ form hoặc query string của trình duyệt.
     */
    public function resolveGoogleAccount(
        string $googleId,
        ?string $name,
        ?string $email,
        bool $emailVerified
    ): Account {
        // Không chấp nhận ID rỗng, quá dài hoặc ngoài bộ ký tự ASCII.
        // Bảng liên kết đang dùng VARCHAR(191) với charset ASCII.
        if (
            $googleId === '' ||
            strlen($googleId) > 191 ||
            preg_match('/[^\x20-\x7E]/', $googleId)
        ) {
            $this->fail('Không nhận được ID Google hợp lệ.');
        }

        try {
            // Tạo tài khoản và liên kết trong cùng một transaction.
            // Nếu một bước lỗi, toàn bộ phần tạo mới được hoàn tác.
            return DB::transaction(function () use (
                $googleId,
                $name,
                $email,
                $emailVerified
            ) {
                $link = SocialAccount::where('Provider', 'google')
                    ->where('ProviderUserId', $googleId)
                    ->first();

                // Đã liên kết: dùng ID Google để tìm đúng tài khoản.
                if ($link) {
                    $account = $link->account;

                    if (!$account || $account->TrangThai !== 'Active') {
                        $this->fail('Tài khoản không tồn tại hoặc đã bị khóa.');
                    }

                    return $account;
                }

                // Với tài khoản mới, yêu cầu email do Google xác minh.
                $normalizedEmail = mb_strtolower(trim($email ?? ''));

                if (
                    !$emailVerified ||
                    !filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL) ||
                    strlen($normalizedEmail) > 150
                ) {
                    $this->fail('Cần email hợp lệ đã được Google xác minh.');
                }

                // Không tự liên kết chỉ vì trùng email.
                // Người dùng phải đăng nhập tài khoản cũ trước;
                // chức năng liên kết chủ động sẽ được bổ sung riêng.
                if (Account::where('Email', $normalizedEmail)->exists()) {
                    $this->fail(
                        'Email này đã có tài khoản. Vui lòng dùng cách đăng nhập hiện có.'
                    );
                }

                // Model Account hiện có mặc định Customer và Active.
                // Không nhận quyền Admin hoặc trạng thái từ phía trình duyệt.
                $account = Account::create([
                    'HoTen' => mb_substr(
                        trim($name ?? '') ?: 'Người dùng Google',
                        0,
                        100
                    ),
                    'Email' => $normalizedEmail,

                    // Không lưu mật khẩu Google.
                    // Tài khoản mới này chưa có mật khẩu đăng nhập nội bộ.
                    'MatKhauHash' => null,
                ]);

                // Lưu ID Google gắn với tài khoản vừa tạo.
                SocialAccount::create([
                    'MaTaiKhoan' => $account->MaTaiKhoan,
                    'Provider' => 'google',
                    'ProviderUserId' => $googleId,
                ]);

                return $account;
            }, 3);
        } catch (QueryException $exception) {
            // Hai yêu cầu có thể cùng tạo một email hoặc liên kết.
            // Ràng buộc UNIQUE trong MySQL ngăn tạo trùng.
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $this->fail(
                    'Thông tin tài khoản vừa được cập nhật. Vui lòng thử đăng nhập lại.'
                );
            }

            // Các lỗi database khác được Laravel xử lý bình thường.
            throw $exception;
        }
    }

    /**
     * Đăng nhập tài khoản đã liên kết hoặc tạo tài khoản Facebook mới.
     * Các giá trị phải lấy trực tiếp từ Facebook thông qua Socialite.
     */
    public function resolveFacebookAccount(
        string $facebookId,
        ?string $name,
        ?string $email
    ): Account {
        // Kiểm tra ID phù hợp với cột ProviderUserId.
        if (
            $facebookId === '' ||
            strlen($facebookId) > 191 ||
            preg_match('/[^\x20-\x7E]/', $facebookId)
        ) {
            $this->fail('Không nhận được ID Facebook hợp lệ.');
        }

        try {
            // Tạo tài khoản và liên kết cùng nhau.
            // Nếu một bước lỗi, toàn bộ phần tạo mới được hoàn tác.
            return DB::transaction(function () use (
                $facebookId,
                $name,
                $email
            ) {
                $link = SocialAccount::with('account')
                    ->where('Provider', 'facebook')
                    ->where('ProviderUserId', $facebookId)
                    ->first();

                // Đã liên kết: nhận diện bằng ID Facebook,
                // không phụ thuộc email Facebook hiện tại.
                if ($link) {
                    $account = $link->account;

                    if (!$account || $account->TrangThai !== 'Active') {
                        $this->fail('Tài khoản không tồn tại hoặc đã bị khóa.');
                    }

                    return $account;
                }

                // Tài khoản mới cần email để đáp ứng quy tắc database.
                $normalizedEmail = mb_strtolower(trim($email ?? ''));

                if (
                    !filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL) ||
                    strlen($normalizedEmail) > 150
                ) {
                    $this->fail(
                        'Facebook chưa cung cấp email hợp lệ. '
                        . 'Vui lòng dùng Google hoặc đăng ký bằng email.'
                    );
                }

                // Không tự ghép vào tài khoản khác chỉ vì trùng email.
                if (Account::where('Email', $normalizedEmail)->exists()) {
                    $this->fail(
                        'Email Facebook này đã có tài khoản trên website. '
                        . 'Vui lòng dùng phương thức đăng nhập trước đây.'
                    );
                }

                // Account hiện có mặc định Customer và Active.
                // Lưu email do Facebook trả về, không lưu mật khẩu Facebook.
                $account = Account::create([
                    'HoTen' => mb_substr(
                        trim($name ?? '') ?: 'Người dùng Facebook',
                        0,
                        100
                    ),
                    'Email' => $normalizedEmail,
                    'MatKhauHash' => null,
                ]);

                // Từ lần sau, dùng liên kết này để đăng nhập.
                SocialAccount::create([
                    'MaTaiKhoan' => $account->MaTaiKhoan,
                    'Provider' => 'facebook',
                    'ProviderUserId' => $facebookId,
                ]);

                return $account;
            }, 3);
        } catch (QueryException $exception) {
            // MySQL ngăn tạo trùng email hoặc danh tính mạng xã hội.
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $this->fail(
                    'Thông tin tài khoản vừa được cập nhật. '
                    . 'Vui lòng thử đăng nhập lại.'
                );
            }

            throw $exception;
        }
    }
    /** Báo lỗi tài khoản về trường identity của form đăng nhập. */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'identity' => $message,
        ]);
    }
}
