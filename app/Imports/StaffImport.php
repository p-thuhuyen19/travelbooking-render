<?php

namespace App\Imports;

use App\Support\StaffAccount;
use App\Support\TravelPermissionPolicy;
use Illuminate\Support\Facades\DB;

class StaffImport extends Importer
{
    public function noun(): string
    {
        return 'nhân viên';
    }

    protected function columns(): array
    {
        return ['name' => ['Họ tên', true, 'Tối đa 100 ký tự'],
            'email' => ['Email', true, 'Không trùng tài khoản nào khác'],
            'phone' => ['Số điện thoại', false, 'Ví dụ 0901234567'],
            'role' => ['Vai trò', true, implode(', ', $this->roles())]];
    }

    private function roles(): array
    {
        return array_values(TravelPermissionPolicy::ROLES);
    }

    protected function choices(): array
    {
        return ['role' => $this->roles()];
    }

    protected function examples(): array
    {
        return [['name' => 'Lê Văn Mẫu', 'email' => 'nhanvien.mau1@example.com', 'phone' => '0922000001', 'role' => $this->roles()[0]]];
    }

    protected function identity(array $row): string
    {
        return (string) $row['email'];
    }

    protected function exists(array $row): bool
    {
        return DB::table('NHANVIEN')->where('Email', mb_strtolower((string) $row['email']))->exists();
    }

    protected function store(array $row): void
    {
        $id = DB::table('NHANVIEN')->insertGetId(['HoTen' => $this->text($row['name'], 'Họ tên', 100), 'Email' => $this->email($row['email']), 'SoDienThoai' => $this->phone($row['phone']),
            'VaiTro' => $this->roles()[$this->choice($row['role'], $this->roles(), 'Vai trò')]]);
        // Tạo tài khoản và gán quyền giống như thêm bằng tay.
        StaffAccount::sync($id);
    }

    protected function databaseMessage(int $code, string $message): string
    {
        return $code === 1062 ? 'Email hoặc số điện thoại đã thuộc nhân viên khác.' : parent::databaseMessage($code, $message);
    }
}
