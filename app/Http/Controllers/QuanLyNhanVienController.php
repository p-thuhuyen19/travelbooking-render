<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class QuanLyNhanVienController extends Controller
{
    private const ROLES = ['Điều hành','Chăm sóc khách hàng','Kế toán'];

    private function rows()
    {
        return DB::table('NHANVIEN')->orderByDesc('id')->get()->map(fn ($row) => [
            'id'=>sprintf('NV-%03d', $row->id), 'name'=>$row->HoTen,
            'email'=>$row->Email, 'phone'=>$row->SoDienThoai ?? '',
            'role'=>$row->VaiTro, 'status'=>$row->TrangThai,
        ]);
    }

    public function index()
    {
        return view('quan-ly-nhan-vien.index', ['rows'=>$this->rows(), 'roles'=>self::ROLES]);
    }

    public function update(Request $request)
    {
        return DB::transaction(fn () => $this->persist($request),3);
    }

    private function persist(Request $request)
    {
        $input = $request->validate([
            'action'=>'required|in:create,edit,toggle',
            'id'=>'required_unless:action,create|nullable|string|regex:/^NV-[0-9]+$/',
        ]);
        $id = null;
        if ($input['action'] !== 'create') {
            $id = (int)substr($input['id'],3);
            abort_unless(DB::table('NHANVIEN')->where('id',$id)->exists(),404);
        }
        if ($input['action'] === 'toggle') {
            DB::table('NHANVIEN')->where('id',$id)->update([
                'TrangThai'=>DB::raw("CASE WHEN TrangThai='Active' THEN 'Suspended' ELSE 'Active' END"),
            ]);
        } else {
            $data = $request->validate([
                'name'=>'required|string|max:100',
                'email'=>['required','email','max:150',Rule::unique('NHANVIEN','Email')->ignore($id)],
                'phone'=>['nullable','regex:/^\+?[0-9]{8,15}$/',Rule::unique('NHANVIEN','SoDienThoai')->ignore($id)],
                'role'=>['required',Rule::in(self::ROLES)],
            ], [
                'email.unique'=>'Email đã được sử dụng.',
                'phone.unique'=>'Số điện thoại đã được sử dụng.',
                'phone.regex'=>'Số điện thoại cần có từ 8 đến 15 chữ số.',
            ]);
            $values = ['HoTen'=>$data['name'], 'Email'=>$data['email'],
                'SoDienThoai'=>$data['phone'] ?? null, 'VaiTro'=>$data['role']];
            if ($id) {
                DB::table('NHANVIEN')->where('id',$id)->update($values);
            } else {
                $id = DB::table('NHANVIEN')->insertGetId($values);
            }
        }
        \App\Support\StaffAccount::sync($id);
        return response()->json(['rows'=>$this->rows()]);
    }
}
