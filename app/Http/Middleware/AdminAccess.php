<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminAccess
{
    private const MODULES = [
        'transport-routes'=>'routes','transport-trips'=>'trips','nha-cung-cap'=>'suppliers',
        'khach-hang'=>'customers','orders'=>'bookings','payments'=>'payments',
        'reviews'=>'reviews','offers'=>'offers','ve'=>'tickets','staff'=>'staff','permissions'=>'permissions',
    ];

    /** Trang đang mở thuộc chức năng nào trong bảng phân quyền. */
    public static function module(string $route): ?string
    {
        return self::MODULES[explode('.',preg_replace('/^admin\./','',$route))[0]] ?? null;
    }

    public static function canOpen(string $route, array $grants): bool
    {
        return isset($grants[self::module($route) ?? '']['view']);
    }

    public static function checkChange(string $action): void
    {
        if (request()->user('travel')?->VaiTro === 'Staff') {
            abort_unless(isset(request()->attributes->get('moduleGrants',[])[$action]),403);
        }
    }

    public function handle(Request $request, Closure $next)
    {
        if (!$request->user('travel')) {
            abort_if($request->user('web'), 403);
            abort_if($request->expectsJson(),401);
            return redirect()->route('login');
        }
        $account = TravelPermission::account($request);
        if ($account->VaiTro === 'Admin') return $next($request);
        abort_unless($account->VaiTro === 'Staff',403);
        $staff = DB::table('NHANVIEN')->where('account_id',$account->MaTaiKhoan)->where('TrangThai','Active')->first();
        abort_unless($staff,403);
        $request->attributes->set('staffLabel',$staff->VaiTro);
        $rows = DB::table('travel_staff_roles as s')
            ->join('travel_role_permissions as p','p.role_code','=','s.role_code')
            ->join('NHANVIEN as n','n.account_id','=','s.account_id')
            ->where('n.TrangThai','Active')->where('s.account_id',$account->MaTaiKhoan)
            ->get(['p.module','p.action']);
        $grants = [];
        foreach ($rows as $row) $grants[$row->module][$row->action] = true;
        $request->attributes->set('adminGrants',$grants);
        $route = $request->route()->getName();
        if ($request->routeIs('admin.profile.*')) return $next($request);
        if ($route === 'dashboard') {
            foreach (self::MODULES as $prefix=>$module) {
                if (isset($grants[$module]['view'])) {
                    return redirect()->route((str_starts_with($prefix,'transport-') ? '' : 'admin.').$prefix.'.index');
                }
            }
            auth('travel')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['identity'=>'Chưa được cấp quyền xem trang quản lý.']);
        }
        abort_unless(self::canOpen($route,$grants),403);
        $module = self::module($route);
        $request->attributes->set('moduleGrants',$grants[$module]);
        // Soát vé là việc hằng ngày của nhân viên: chỉ cần quyền Xem trang vé, đã kiểm tra ở trên.
        if ($route === 'admin.ve.check') return $next($request);
        if (!$request->isMethodSafe() && !in_array($module,['routes','trips'],true)) {
            $action = match (true) {
                $request->isMethod('DELETE'), $module==='reviews' && $request->input('action')==='delete',
                // Vé: hủy = Xóa, phát hành = Thêm, gửi lại email = Sửa.
                $route==='admin.ve.cancel',
                // Đặt dịch vụ: hủy đơn = Xóa, xác nhận đơn = Sửa.
                $module==='bookings' && $request->input('action')==='cancel',
                // Nhân viên: khóa hoặc mở khóa tài khoản = Xóa.
                $module==='staff' && $request->input('action')==='toggle'=>'delete',
                str_ends_with($route,'.store'), $route==='admin.ve.issue', $module==='offers' && !$request->route('id'), $module==='staff' && $request->input('action')==='create'=>'create',
                default=>'edit',
            };
            self::checkChange($action);
        }
        return $next($request);
    }
}
