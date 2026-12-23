<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function index(Request $request)
    {
        $taiKhoan=(array)DB::table('TAIKHOAN')->where('MaTaiKhoan',$request->user()->getKey())
            ->first(['MaTaiKhoan','HoTen','Email','SoDienThoai','NgaySinh','GioiTinh','QuocTich','VaiTro']);
        foreach(['Email','SoDienThoai','NgaySinh','GioiTinh','QuocTich'] as $field)$taiKhoan[$field]??='';
        return view('ho-so-bao-mat',compact('taiKhoan'));
    }

    public function update(Request $request)
    {
        $id=$request->user()->getKey();
        $data=$request->validate(['HoTen'=>'required|string|max:100','NgaySinh'=>'nullable|date_format:Y-m-d|before_or_equal:'.\App\Support\TravelClock::today()->toDateString(),
            'Email'=>['required','email','max:150',Rule::unique('TAIKHOAN','Email')->ignore($id,'MaTaiKhoan')],
            'SoDienThoai'=>['nullable','regex:/^0[0-9]{9}$/D',Rule::unique('TAIKHOAN','SoDienThoai')->ignore($id,'MaTaiKhoan')],
            'GioiTinh'=>'nullable|in:Nam,Nữ,Khác','QuocTich'=>'nullable|string|max:50']);
        DB::table('TAIKHOAN')->where('MaTaiKhoan',$id)->update($data);
        return response()->json(['success'=>true,'data'=>$data]);
    }

    public function password(Request $request)
    {
        $data=$request->validate(['current_password'=>'required|current_password','password'=>\App\Http\Controllers\AccountController::passwordRules()]);
        $request->user()->forceFill(['MatKhauHash'=>Hash::make($data['password']),'remember_token'=>null])->save();
        $request->session()->regenerate();
        return redirect()->route('profile.index')->with('status','Đã đổi mật khẩu.');
    }
}
