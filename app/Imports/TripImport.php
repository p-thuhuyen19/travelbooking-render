<?php

namespace App\Imports;

use App\Support\TravelClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class TripImport extends Importer
{
    private array $seats = [];

    public function noun(): string
    {
        return 'chuyến';
    }

    protected function columns(): array
    {
        return ['code' => ['Mã chuyến', true, 'Không trùng, tối đa 30 ký tự. Ví dụ TX001-260101'],
            'route' => ['Mã tuyến', true, 'Chọn trong trang "Tuyen"'],
            'plate' => ['Biển số / Số hiệu', true, 'Chọn trong trang "Phuong tien", phải cùng nhà cung cấp với tuyến'],
            'date' => ['Ngày đi', true, 'ngày/tháng/năm, ví dụ 25/12/2026'],
            'time' => ['Giờ đi', true, 'giờ:phút, ví dụ 07:30'],
            'date_end' => ['Ngày đến', false, 'Bỏ trống thì tính theo thời gian dự kiến của tuyến'],
            'time_end' => ['Giờ đến', false, 'Bỏ trống thì tính theo thời gian dự kiến của tuyến'],
            'price' => ['Giá vé', true, 'Số tiền, ví dụ 250000']];
    }

    protected function choices(): array
    {
        return ['route' => ['Tuyen', 'A'], 'plate' => ['Phuong tien', 'A']];
    }

    protected function references(): array
    {
        $routes = DB::table('TUYEN as t')->join('NHACUNGCAP as n', 'n.MaNhaCungCap', '=', 't.MaNhaCungCap')->where('t.HoatDong', 1)->where('n.HoatDong', 1)->orderBy('t.KyHieuTuyen')
            ->get(['t.KyHieuTuyen', 't.TenTuyen', 't.LoaiPhuongTien', 'n.TenNhaCungCap', 't.ThoiGianDuKien']);
        $vehicles = DB::table('PHUONGTIEN as p')->join('NHACUNGCAP as n', 'n.MaNhaCungCap', '=', 'p.MaNhaCungCap')->where('p.HoatDong', 1)->where('n.HoatDong', 1)->orderBy('n.TenNhaCungCap')->orderBy('p.KyHieuPhuongTien')
            ->get(['p.KyHieuPhuongTien', 'p.KieuPhuongTien', 'p.LoaiPhuongTien', 'n.TenNhaCungCap']);

        return ['Tuyen' => [['Mã tuyến', 'Tên tuyến', 'Dịch vụ', 'Nhà cung cấp', 'Thời gian dự kiến (phút)'], ...$routes->map(fn ($r) => [$r->KyHieuTuyen, $r->TenTuyen, self::SERVICES[$r->LoaiPhuongTien], $r->TenNhaCungCap, $r->ThoiGianDuKien])],
            'Phuong tien' => [['Biển số / Số hiệu', 'Loại', 'Dịch vụ', 'Nhà cung cấp'], ...$vehicles->map(fn ($v) => [$v->KyHieuPhuongTien, $v->KieuPhuongTien, self::SERVICES[$v->LoaiPhuongTien], $v->TenNhaCungCap])]];
    }

    protected function examples(): array
    {
        // Dùng tuyến và xe có thật, vào ngày chưa có chuyến nào, để file mẫu nhập thử được ngay.
        $last = DB::table('CHUYEN')->max('ThoiGianDen');
        $day = CarbonImmutable::parse($last ?? 'now', 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->max(TravelClock::today())->addDays(2);

        return DB::table('TUYEN as t')->join('PHUONGTIEN as p', fn ($j) => $j->on('p.MaNhaCungCap', '=', 't.MaNhaCungCap')->on('p.LoaiPhuongTien', '=', 't.LoaiPhuongTien'))
            ->join('NHACUNGCAP as n', 'n.MaNhaCungCap', '=', 't.MaNhaCungCap')->where('t.HoatDong', 1)->where('p.HoatDong', 1)->where('n.HoatDong', 1)->whereNotNull('t.ThoiGianDuKien')
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('GHE as g')->whereColumn('g.MaPhuongTien', 'p.MaPhuongTien'))
            ->orderBy('t.MaTuyen')->limit(3)->get(['t.KyHieuTuyen', 'p.KyHieuPhuongTien'])->values()
            ->map(fn ($r, $i) => ['code' => $r->KyHieuTuyen.'-'.$day->addDays($i * 3)->format('ymd'), 'route' => $r->KyHieuTuyen, 'plate' => $r->KyHieuPhuongTien, 'date' => $day->addDays($i * 3)->format('d/m/Y'), 'time' => '07:30', 'price' => '250000'])->all();
    }

    protected function identity(array $row): string
    {
        return (string) $row['code'];
    }

    protected function exists(array $row): bool
    {
        return DB::table('CHUYEN')->where('KyHieuChuyen', $row['code'])->exists();
    }

    protected function store(array $row): void
    {
        $code = $this->code($row['code'], 'Mã chuyến', 30);
        $route = DB::table('TUYEN')->where('KyHieuTuyen', $row['route'])->first();
        if (!$route) throw new RowError("Không có tuyến \"$row[route]\".");
        if (!$route->HoatDong) throw new RowError("Tuyến $row[route] đang tạm ngưng.");
        $vehicle = DB::table('PHUONGTIEN')->where(['KyHieuPhuongTien' => (string) $row['plate'], 'MaNhaCungCap' => $route->MaNhaCungCap, 'LoaiPhuongTien' => $route->LoaiPhuongTien])->first();
        if (!$vehicle) throw new RowError("Phương tiện \"$row[plate]\" chưa khai báo cho nhà cung cấp của tuyến $row[route].");
        if (!$vehicle->HoatDong) throw new RowError("Phương tiện $row[plate] đang tạm ngưng.");

        $start = CarbonImmutable::parse($this->date($row['date']).' '.$this->time($row['time']), 'Asia/Ho_Chi_Minh');
        if ($start->isPast()) throw new RowError('Giờ khởi hành đã qua.');
        if ($row['time_end'] === '') {
            if ($row['date_end'] !== '') throw new RowError('Có ngày đến nhưng thiếu giờ đến.');
            if (!$route->ThoiGianDuKien) throw new RowError("Tuyến $row[route] chưa có thời gian dự kiến, hãy điền giờ đến.");
            $end = $start->addMinutes($route->ThoiGianDuKien);
        } else {
            $time = $this->time($row['time_end']);
            $end = CarbonImmutable::parse(($row['date_end'] === '' ? $start->toDateString() : $this->date($row['date_end'])).' '.$time, 'Asia/Ho_Chi_Minh');
            // Chuyến đêm: 22:00 đi, 05:00 đến là sáng hôm sau.
            if ($row['date_end'] === '' && $end <= $start) $end = $end->addDay();
        }
        if ($end <= $start) throw new RowError('Giờ đến phải sau giờ đi.');
        if ($end > $start->addDays(5)) throw new RowError('Giờ đến cách giờ đi quá 5 ngày, hãy kiểm tra lại.');

        $trip = DB::table('CHUYEN')->insertGetId(['KyHieuChuyen' => $code, 'MaTuyen' => $route->MaTuyen, 'MaPhuongTien' => $vehicle->MaPhuongTien,
            'ThoiGianKhoiHanh' => $start->utc()->toDateTimeString(), 'ThoiGianDen' => $end->utc()->toDateTimeString(), 'GiaVe' => $this->integer($row['price'], 'Giá vé', 1, 1_000_000_000), 'TrangThai' => 'Scheduled']);
        $seats = $this->seats[$vehicle->MaPhuongTien] ??= $this->seats($vehicle->MaPhuongTien);
        if (!$seats) throw new RowError("Phương tiện $row[plate] chưa có sơ đồ ghế.");
        foreach (array_chunk($seats, 250, true) as $chunk) {
            DB::table('GHETHEOCHUYEN')->insert(array_map(fn ($seat, $extra) => ['MaChuyen' => $trip, 'MaGhe' => $seat, 'PhuThu' => $extra], array_keys($chunk), $chunk));
        }
    }

    /** Ghế của xe kèm phụ thu ở chuyến gần nhất. */
    private function seats(int $vehicle): array
    {
        $last = DB::table('CHUYEN as c')->join('GHETHEOCHUYEN as g', 'g.MaChuyen', '=', 'c.MaChuyen')->where('c.MaPhuongTien', $vehicle)->max('c.MaChuyen');

        return DB::table('GHE as g')->leftJoin('GHETHEOCHUYEN as s', fn ($j) => $j->on('s.MaGhe', '=', 'g.MaGhe')->where('s.MaChuyen', $last))
            ->where('g.MaPhuongTien', $vehicle)->orderBy('g.MaGhe')->pluck('s.PhuThu', 'g.MaGhe')->map(fn ($v) => (int) $v)->all();
    }

    protected function databaseMessage(int $code, string $message): string
    {
        return str_contains($message, 'trung thoi gian') || str_contains($message, 'uq_chuyen_pt_gio')
            ? 'Phương tiện này đã có chuyến khác trùng giờ.' : parent::databaseMessage($code, $message);
    }
}
