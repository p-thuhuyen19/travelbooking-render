<?php

namespace App\Imports;

use Illuminate\Support\Facades\DB;

class RouteImport extends Importer
{
    public function noun(): string
    {
        return 'tuyến';
    }

    protected function columns(): array
    {
        return ['code' => ['Mã tuyến', true, 'Không trùng, tối đa 20 ký tự'],
            'name' => ['Tên tuyến', false, 'Bỏ trống thì lấy "Nơi đi → Nơi đến"'],
            'service' => ['Dịch vụ', true, 'Xe khách, Máy bay hoặc Tàu hỏa'],
            'supplier' => ['Nhà cung cấp', true, 'Tên hoặc mã, xem trang "Nha cung cap"'],
            'pickup' => ['Điểm đón', true, 'Tên bến, ga hoặc sân bay, xem trang "Diem don tra"'],
            'dropoff' => ['Điểm trả', true, 'Tên bến, ga hoặc sân bay, xem trang "Diem don tra"'],
            'distance' => ['Khoảng cách (km)', false, 'Số km'],
            'duration' => ['Thời gian dự kiến (phút)', true, 'Số phút, ví dụ 420'],
            'note' => ['Ghi chú', false, '']];
    }

    protected function choices(): array
    {
        return ['service' => self::SERVICES, 'supplier' => ['Nha cung cap', 'B'], 'pickup' => ['Diem don tra', 'A'], 'dropoff' => ['Diem don tra', 'A']];
    }

    protected function references(): array
    {
        $suppliers = DB::table('NHACUNGCAP as n')->join('DICHVUNHACUNGCAP as d', 'd.MaNhaCungCap', '=', 'n.MaNhaCungCap')->where('n.HoatDong', 1)->orderBy('n.TenNhaCungCap')->get(['n.KyHieuNhaCungCap', 'n.TenNhaCungCap', 'd.LoaiPhuongTien']);
        $points = DB::table('DIEMDONTRA as d')->join('DIAPHUONG as p', 'p.MaDiaPhuong', '=', 'd.MaDiaPhuong')->orderBy('d.LoaiPhuongTien')->orderBy('p.TenDiaPhuong')->orderBy('d.TenDiem')->get(['d.TenDiem', 'p.TenDiaPhuong', 'd.LoaiPhuongTien']);

        return ['Nha cung cap' => [['Mã', 'Tên', 'Dịch vụ'], ...$suppliers->map(fn ($s) => [$s->KyHieuNhaCungCap, $s->TenNhaCungCap, self::SERVICES[$s->LoaiPhuongTien]])],
            'Diem don tra' => [['Tên điểm', 'Tỉnh / Thành phố', 'Dịch vụ'], ...$points->map(fn ($p) => [$p->TenDiem, $p->TenDiaPhuong, self::SERVICES[$p->LoaiPhuongTien]])]];
    }

    protected function examples(): array
    {
        $supplier = DB::table('NHACUNGCAP as n')->join('DICHVUNHACUNGCAP as d', 'd.MaNhaCungCap', '=', 'n.MaNhaCungCap')->where('n.HoatDong', 1)->where('d.LoaiPhuongTien', 'Bus')->orderBy('n.MaNhaCungCap')->first(['n.MaNhaCungCap', 'n.TenNhaCungCap']);
        $pair = $supplier ? DB::table('DIEMDONTRA as a')->crossJoin('DIEMDONTRA as b')->whereColumn('a.MaDiaPhuong', '<>', 'b.MaDiaPhuong')->where('a.LoaiPhuongTien', 'Bus')->where('b.LoaiPhuongTien', 'Bus')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('TUYEN as t')->where('t.MaNhaCungCap', $supplier->MaNhaCungCap)->whereColumn('t.MaDiemDon', 'a.MaDiem')->whereColumn('t.MaDiemTra', 'b.MaDiem'))
            ->orderBy('a.MaDiem')->orderBy('b.MaDiem')->first(['a.TenDiem as pickup', 'b.TenDiem as dropoff']) : null;

        return $pair ? [['code' => 'TX-MAU-01', 'service' => 'Xe khách', 'supplier' => $supplier->TenNhaCungCap, 'pickup' => $pair->pickup, 'dropoff' => $pair->dropoff, 'distance' => '300', 'duration' => '420', 'note' => 'Dòng mẫu']] : [];
    }

    protected function identity(array $row): string
    {
        return (string) $row['code'];
    }

    protected function exists(array $row): bool
    {
        return DB::table('TUYEN')->where('KyHieuTuyen', $row['code'])->exists();
    }

    protected function store(array $row): void
    {
        $service = $this->choice($row['service'], self::SERVICES, 'Dịch vụ');
        [$from, $to] = [$this->point($row['pickup'], $service), $this->point($row['dropoff'], $service)];
        if ($from->MaDiem === $to->MaDiem) throw new RowError('Điểm đón và điểm trả phải khác nhau.');
        DB::table('TUYEN')->insert(['KyHieuTuyen' => $this->code($row['code'], 'Mã tuyến', 20), 'TenTuyen' => $this->text($row['name'] === '' ? $from->TenDiaPhuong.' → '.$to->TenDiaPhuong : $row['name'], 'Tên tuyến', 150),
            'MaNhaCungCap' => $this->supplier($row['supplier'], $service)->MaNhaCungCap, 'LoaiPhuongTien' => $service, 'MaDiemDon' => $from->MaDiem, 'MaDiemTra' => $to->MaDiem,
            'KhoangCachKm' => $this->integer($row['distance'], 'Khoảng cách', 1, 100000), 'ThoiGianDuKien' => $this->integer($row['duration'], 'Thời gian dự kiến', 1, 100000), 'HoatDong' => 1, 'GhiChu' => $this->text($row['note'], 'Ghi chú', 1000)]);
    }

    private function point(mixed $name, string $service): object
    {
        $points = DB::table('DIEMDONTRA as d')->join('DIAPHUONG as p', 'p.MaDiaPhuong', '=', 'd.MaDiaPhuong')->where('d.TenDiem', $name)->where('d.LoaiPhuongTien', $service)->get(['d.MaDiem', 'p.TenDiaPhuong']);
        if ($points->isEmpty()) throw new RowError("Không có điểm \"$name\" cho dịch vụ ".self::SERVICES[$service].'.');
        if ($points->count() > 1) throw new RowError("Có nhiều điểm tên \"$name\", hãy thêm tuyến này bằng tay.");

        return $points[0];
    }

    protected function databaseMessage(int $code, string $message): string
    {
        return str_contains($message, 'uq_tuyen_dv_diem') ? 'Nhà cung cấp này đã có tuyến cùng điểm đón và điểm trả.' : parent::databaseMessage($code, $message);
    }
}
