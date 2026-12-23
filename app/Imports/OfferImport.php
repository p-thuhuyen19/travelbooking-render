<?php

namespace App\Imports;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class OfferImport extends Importer
{
    private const KINDS = ['Percentage' => 'Phần trăm', 'FixedAmount' => 'Số tiền'];

    public function noun(): string
    {
        return 'ưu đãi';
    }

    protected function columns(): array
    {
        return ['code' => ['Mã ưu đãi', true, 'Không trùng, tối đa 30 ký tự'],
            'name' => ['Tên chương trình', true, 'Tối đa 150 ký tự'],
            'service' => ['Dịch vụ', false, 'Xe khách, Máy bay, Tàu hỏa. Bỏ trống là áp dụng cho tất cả'],
            'kind' => ['Loại giảm giá', true, 'Phần trăm hoặc Số tiền'],
            'value' => ['Mức giảm', true, '10 là 10% nếu giảm theo phần trăm; 50000 là 50.000 đ nếu giảm số tiền'],
            'cap' => ['Giảm tối đa', false, 'Chỉ dùng khi giảm theo phần trăm'],
            'minimum' => ['Đơn tối thiểu', false, 'Bỏ trống là 0'],
            'limit' => ['Số lượt dùng', false, 'Bỏ trống là không giới hạn'],
            'per_customer' => ['Lượt mỗi khách', false, 'Bỏ trống là không giới hạn'],
            'date_start' => ['Ngày bắt đầu', true, 'ngày/tháng/năm, tính từ 00:00'],
            'date_end' => ['Ngày kết thúc', true, 'ngày/tháng/năm, tính đến hết ngày']];
    }

    protected function choices(): array
    {
        return ['service' => self::SERVICES, 'kind' => self::KINDS];
    }

    protected function examples(): array
    {
        $dates = ['date_start' => now('Asia/Ho_Chi_Minh')->format('d/m/Y'), 'date_end' => now('Asia/Ho_Chi_Minh')->addMonth()->format('d/m/Y')];

        return [['code' => 'MAU10', 'name' => 'Giảm 10% (dòng mẫu)', 'kind' => 'Phần trăm', 'value' => '10', 'cap' => '100000', 'minimum' => '200000', 'limit' => '100', 'per_customer' => '1'] + $dates,
            ['code' => 'MAU50K', 'name' => 'Giảm 50.000 đ xe khách (dòng mẫu)', 'service' => 'Xe khách', 'kind' => 'Số tiền', 'value' => '50000', 'minimum' => '300000'] + $dates];
    }

    protected function identity(array $row): string
    {
        return (string) $row['code'];
    }

    protected function exists(array $row): bool
    {
        return DB::table('UUDAI')->where('MaApDung', $row['code'])->exists();
    }

    protected function store(array $row): void
    {
        $kind = $this->choice($row['kind'], self::KINDS, 'Loại giảm giá');
        if ($kind === 'Percentage') {
            $value = str_replace([',', '%', ' '], ['.', '', ''], (string) $row['value']);
            if (!preg_match('/^\d+(\.\d{1,2})?$/', $value) || $value <= 0 || $value > 100) throw new RowError("Mức giảm \"$row[value]\" không hợp lệ, phần trăm phải từ trên 0 đến 100.");
        } else $value = $this->integer($row['value'], 'Mức giảm', 1);
        $start = CarbonImmutable::parse($this->date($row['date_start']), 'Asia/Ho_Chi_Minh');
        $end = CarbonImmutable::parse($this->date($row['date_end']), 'Asia/Ho_Chi_Minh')->setTime(23, 59, 59);
        if ($end <= $start) throw new RowError('Ngày kết thúc phải từ ngày bắt đầu trở đi.');
        if ($end->isPast()) throw new RowError('Ưu đãi đã hết hạn.');
        DB::table('UUDAI')->insert(['MaApDung' => $this->code($row['code'], 'Mã ưu đãi', 30), 'TenUuDai' => $this->text($row['name'], 'Tên chương trình', 150),
            'LoaiPhuongTien' => $row['service'] === '' || self::plain((string) $row['service']) === 'tat ca' ? null : $this->choice($row['service'], self::SERVICES, 'Dịch vụ'), 'LoaiGiamGia' => $kind, 'GiaTriGiam' => $value,
            'GiamToiDa' => $kind === 'Percentage' ? $this->integer($row['cap'], 'Giảm tối đa', 1) : null, 'GiaTriDonToiThieu' => $this->integer($row['minimum'], 'Đơn tối thiểu') ?? 0,
            'GioiHanLuotDung' => $this->integer($row['limit'], 'Số lượt dùng', 1, 4294967295), 'GioiHanMoiKhach' => $this->integer($row['per_customer'], 'Lượt mỗi khách', 1, 4294967295),
            'NgayBatDau' => $start->utc()->toDateTimeString(), 'NgayKetThuc' => $end->utc()->toDateTimeString(), 'HoatDong' => 1]);
    }
}
