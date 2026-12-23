<?php

namespace App\Http\Middleware;

use App\Support\TravelPermissionPolicy as Policy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class TravelPermission
{
    // Không tin role gửi từ frontend, session demo hoặc ID tài khoản trong request.
    public static function account(Request $request, bool $lock = false): object
    {
        $user = $request->user('travel');
        abort_unless($user, 401);

        // Không cho model users của Laravel trùng ID với TAIKHOAN giả làm Admin.
        abort_unless(method_exists($user, 'getTable')
            && strcasecmp($user->getTable(), 'TAIKHOAN') === 0
            && $user->getAuthIdentifierName() === 'MaTaiKhoan', 403,
            'Cần đăng nhập bằng tài khoản TravelBooking.');

        $query = DB::table('TAIKHOAN')
            ->where('MaTaiKhoan', $user->getAuthIdentifier());

        if ($lock) {
            $query->lockForUpdate();
        }

        $account = $query->first();

        abort_unless(
            $account && $account->TrangThai === 'Active',
            403,
            'Tài khoản không hoạt động.'
        );

        return $account;
    }

    public function handle(
        Request $request,
        Closure $next,
        string $module,
        string $action
    ): Response
    {
        if (!$request->user('travel')) {
            abort_if($request->user('web'), 403);
            abort_if($request->expectsJson(), 401);

            return redirect()->route('login');
        }

        abort_unless(Policy::validTarget($module, $action), 403);

        $account = self::account($request);

        if ($account->VaiTro === 'Admin') {
            return $next($request);
        }

        abort_unless(
            $account->VaiTro === 'Staff'
            && !in_array($module, Policy::RESERVED, true),
            403
        );

        $role = DB::table('travel_staff_roles')
            ->where('account_id', $account->MaTaiKhoan)
            ->value('role_code');

        abort_unless(
            is_string($role) && isset(Policy::ROLES[$role]),
            403
        );

        $grants = DB::table('travel_role_permissions')
            ->where('role_code', $role)
            ->where('module', $module)
            ->pluck('action')
            ->all();

        abort_unless(
            in_array('view', $grants, true)
            && in_array($action, $grants, true),
            403,
            'Bạn không có quyền thực hiện thao tác này.'
        );

        return $next($request);
    }
}
