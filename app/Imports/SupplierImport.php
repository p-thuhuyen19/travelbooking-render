<?php

namespace App\Imports;

use Illuminate\Support\Facades\DB;

class SupplierImport extends Importer
{
    public function noun(): string
    {
        return 'nhà cung cấp';
    }

    protected function columns(): array
    {
        return ['name' => ['Tên nhà cung cấp', true, 'Không trùng, tối đa 150 ký tự. Mã NCC tự tạo'],
            'phone' => ['Số điện thoại', true, 'Ví dụ 0901234567 hoặc 19001234'],
            'location' => ['Tỉnh / Thành phố', true, 'Chọn trong trang "Tinh thanh"'],
            'services' => ['Dịch vụ', true, 'Xe khách, Máy bay, Tàu hỏa. Nhiều dịch vụ thì cách nhau bằng dấu phẩy']];
    }

    protected function choices(): array
    {
        return ['location' => ['Tinh thanh', 'A']];
    }

    protected function references(): array
    {
        return ['Tinh thanh' => [['Tỉnh / Thành phố'], ...DB::table('DIAPHUONG')->orderBy('TenDiaPhuong')->pluck('TenDiaPhuong')->map(fn ($name) => [$name])]];
    }

    protected function examples(): array
    {
        $city = DB::table('DIAPHUONG')->orderBy('MaDiaPhuong')->value('TenDiaPhuong');

        return [['name' => 'Nhà xe Mẫu Một', 'phone' => '0901234567', 'location' => $city, 'services' => 'Xe khách'], ['name' => 'Vận tải Mẫu Hai', 'phone' => '19001234', 'location' => $city, 'services' => 'Xe khách, Tàu hỏa']];
    }

    protected function identity(array $row): string
    {
        return (string) $row['name'];
    }

    protected function exists(array $row): bool
    {
        return DB::table('NHACUNGCAP')->where('TenNhaCungCap', $row['name'])->exists();
    }

    protected function store(array $row): void
    {
        $city = DB::table('DIAPHUONG')->where('TenDiaPhuong', $row['location'])->value('MaDiaPhuong');
        if (!$city) throw new RowError("Không có tỉnh/thành phố \"$row[location]\" trong hệ thống.");
        $services = array_unique(array_map(fn ($s) => $this->choice(trim($s), self::SERVICES, 'Dịch vụ'), preg_split('/[,;]/', $row['services'], -1, PREG_SPLIT_NO_EMPTY)));
        $code = 'NCC-'.str_pad((string) (DB::table('NHACUNGCAP')->max('MaNhaCungCap') + 1), 3, '0', STR_PAD_LEFT);
        $id = DB::table('NHACUNGCAP')->insertGetId(['KyHieuNhaCungCap' => $code, 'TenNhaCungCap' => $this->text($row['name'], 'Tên nhà cung cấp', 150), 'SoDienThoai' => $this->phone($row['phone']), 'MaDiaPhuong' => $city, 'HoatDong' => 1]);
        foreach ($services as $service) DB::table('DICHVUNHACUNGCAP')->insert(['MaNhaCungCap' => $id, 'LoaiPhuongTien' => $service]);
    }
}
