<?php

namespace App\Http\Controllers;

use App\Models\TravelAccount;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AdminProfileController extends Controller
{
    public function index(Request $request)
    {
        $taiKhoan = $request->user('travel')->only(['MaTaiKhoan','HoTen','Email','SoDienThoai','NgayTao','VaiTro']);
        return response()->view('ho-so-bao-mat.index', compact('taiKhoan'))->header('Cache-Control','private, no-store');
    }

    public function update(Request $request)
    {
        $request->validate([
            'action'=>'required|in:HoTen,Email,SoDienThoai,newPassword',
            'currentPassword'=>'required|string|max:255',
        ], ['currentPassword.required'=>'Vui lòng nhập mật khẩu hiện tại.']);
        $key = $request->input('action');
        $rules = [
            'HoTen'=>['required','string','max:100', "regex:/^\\p{L}[\\p{L}\\p{M} ’'-]*$/u"],
            'Email'=>['required','string','email','max:150'],
            'SoDienThoai'=>['required','string','regex:/^0[0-9]{9}$/D'],
            'newPassword'=>['required','string','confirmed','different:currentPassword','min:8','max:16',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9])\S+$/D'],
        ];
        $value = $request->validate([$key=>$rules[$key]], [
            $key.'.regex'=>'Thông tin chưa đúng định dạng.',
            'newPassword.confirmed'=>'Mật khẩu xác nhận chưa khớp.',
        ])[$key];
        if ($key === 'Email') $value = mb_strtolower($value);
        try {
            DB::transaction(function () use ($request,$key,$value) {
                $account = TravelAccount::whereKey($request->user('travel')->getKey())
                    ->where('TrangThai','Active')->lockForUpdate()->firstOrFail();
                if (!$account->MatKhauHash || !Hash::check($request->input('currentPassword'),$account->MatKhauHash)) {
                    throw ValidationException::withMessages(['currentPassword'=>'Mật khẩu hiện tại chưa đúng.']);
                }
                if ($key === 'newPassword') {
                    $account->MatKhauHash = Hash::make($value);
                } else {
                    $account->{$key} = $value;
                    if ($account->VaiTro === 'Staff') {
                        DB::table('NHANVIEN')->where('account_id',$account->getKey())->update([$key=>$value]);
                    }
                }
                $account->save();
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) !== 1062) throw $e;
            throw ValidationException::withMessages([$key=>'Thông tin này đã được sử dụng.']);
        }
        return response()->json(['success'=>true,'data'=>$key === 'newPassword' ? [] : [$key=>$value]]);
    }
}
