<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class StaffAccount
{
    // Caller holds a transaction. Never claim an existing account by email.
    public static function sync(int $id): void
    {
        $staff = DB::table('NHANVIEN')->where('id',$id)->lockForUpdate()->first();
        $role = array_search($staff->VaiTro, TravelPermissionPolicy::ROLES, true);
        abort_if($role === false, 422);
        $account = $staff->account_id;
        $taken = DB::table('TAIKHOAN')->when($account, fn ($q)=>$q->where('MaTaiKhoan','<>',$account))
            ->where(function ($q) use ($staff) {
                $q->where('Email',$staff->Email);
                if ($staff->SoDienThoai) $q->orWhere('SoDienThoai',$staff->SoDienThoai);
            })->exists();
        if ($taken) throw ValidationException::withMessages(['email'=>'Email hoặc số điện thoại đã thuộc tài khoản khác.']);
        $values = ['HoTen'=>$staff->HoTen,'Email'=>$staff->Email,'SoDienThoai'=>$staff->SoDienThoai,
            'TrangThai'=>$staff->TrangThai,'VaiTro'=>'Staff'];
        if ($account) {
            $target = DB::table('TAIKHOAN')->where('MaTaiKhoan',$account)->where('VaiTro','Staff');
            abort_unless((clone $target)->lockForUpdate()->first(),409);
            $target->update($values);
        } else {
            $account = DB::table('TAIKHOAN')->insertGetId($values,'MaTaiKhoan');
            DB::table('NHANVIEN')->where('id',$id)->update(['account_id'=>$account]);
        }
        $before = DB::table('travel_staff_roles')->where('account_id',$account)->value('role_code');
        if ($before !== $role) {
            DB::table('travel_staff_roles')->updateOrInsert(['account_id'=>$account],['role_code'=>$role]);
            if ($actor = auth('travel')->id()) {
                DB::table('travel_permission_audit')->insert(['actor_id'=>$actor,'event'=>'staff.assign',
                    'subject'=>(string)$account,'before_data'=>json_encode(['role'=>$before]),'after_data'=>json_encode(['role'=>$role])]);
            }
        }
    }
}
