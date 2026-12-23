<?php

namespace App\Imports;

use Illuminate\Support\Facades\DB;

class CustomerImport extends Importer
{
    public function noun(): string
    {
        return 'khách hàng';
    }

    protected function columns(): array
    {
        return ['name' => ['Họ tên', true, 'Tối đa 100 ký tự'],
            'email' => ['Email', true, 'Dùng để đăng nhập. Khách tự đặt mật khẩu bằng "Quên mật khẩu"'],
            'phone' => ['Số điện thoại', false, 'Ví dụ 0901234567'],
            'date_birth' => ['Ngày sinh', false, 'ngày/tháng/năm'],
            'gender' => ['Giới tính', false, 'Nam, Nữ hoặc Khác'],
            'nationality' => ['Quốc tịch', false, 'Ví dụ Việt Nam']];
    }

    protected function choices(): array
    {
        return ['gender' => ['Nam', 'Nữ', 'Khác']];
    }

    protected function examples(): array
    {
        return [['name' => 'Nguyễn Văn Mẫu', 'email' => 'khach.mau1@example.com', 'phone' => '0911000001', 'date_birth' => '15/08/1998', 'gender' => 'Nam', 'nationality' => 'Việt Nam'],
            ['name' => 'Trần Thị Mẫu', 'email' => 'khach.mau2@example.com', 'phone' => '0911000002', 'gender' => 'Nữ', 'nationality' => 'Việt Nam']];
    }

    protected function identity(array $row): string
    {
        return (string) $row['email'];
    }

    protected function exists(array $row): bool
    {
        return DB::table('TAIKHOAN')->where('Email', mb_strtolower((string) $row['email']))->exists();
    }

    protected function store(array $row): void
    {
        $phone = $this->phone($row['phone']);
        if ($phone && DB::table('TAIKHOAN')->where('SoDienThoai', $phone)->exists()) throw new RowError("Số điện thoại $phone đã thuộc tài khoản khác.");
        $birth = $row['date_birth'] === '' ? null : $this->date($row['date_birth']);
        if ($birth && $birth >= now()->toDateString()) throw new RowError('Ngày sinh phải trước hôm nay.');
        // Không đặt mật khẩu: tài khoản chưa đăng nhập được cho tới khi khách tự đặt qua email.
        DB::table('TAIKHOAN')->insert(['HoTen' => $this->text($row['name'], 'Họ tên', 100), 'Email' => $this->email($row['email']), 'SoDienThoai' => $phone, 'NgaySinh' => $birth,
            'GioiTinh' => $row['gender'] === '' ? null : ['Nam', 'Nữ', 'Khác'][$this->choice($row['gender'], ['Nam', 'Nữ', 'Khác'], 'Giới tính')], 'QuocTich' => $row['nationality'] === '' ? null : $this->text($row['nationality'], 'Quốc tịch', 50), 'VaiTro' => 'Customer', 'TrangThai' => 'Active']);
    }
}
