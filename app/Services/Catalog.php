<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class Catalog
{
    public const SERVICES = ['flight' => 'Máy bay', 'bus' => 'Xe khách', 'train' => 'Tàu hỏa'];
    public const TYPES = ['flight' => 'Flight', 'bus' => 'Bus', 'train' => 'Train'];
    public const ICONS = ['flight'=>'5b9e8ccb74e643c1.svg','bus'=>'39dcfbb1abd2cceb.svg','train'=>'dc18d01ce5c90f92.svg','all'=>'6e60bf24e0ecd868.svg'];

    public function data(): array
    {
        $photos = ['Đà Nẵng'=>'31e2ecc7665c2514.png', 'Hà Nội'=>'da91b7df668bd9ca.png'];
        $destinations = DB::table('DIAPHUONG')->orderBy('MaDiaPhuong')->get()->map(fn ($row) => [
            $row->TenDiaPhuong, 'Khám phá '.$row->TenDiaPhuong,
            $photos[$row->TenDiaPhuong] ?? '31e2ecc7665c2514.png',
            $photos[$row->TenDiaPhuong] ?? '31e2ecc7665c2514.png', 'culture food',
        ])->all();
        $pairs = $this->tripQuery()->where('c.TrangThai','Scheduled')
            ->where('c.ThoiGianKhoiHanh','>',\App\Support\TravelClock::nowUtc())
            ->where('t.HoatDong',1)->where('v.HoatDong',1)->where('n.HoatDong',1)
            ->select('t.LoaiPhuongTien','da.TenDiaPhuong as origin','db.TenDiaPhuong as destination')
            ->distinct()->get()->groupBy(fn($row)=>array_search($row->LoaiPhuongTien,self::TYPES,true));
        $cities = [];
        foreach (self::TYPES as $key => $type) {
            $cities[$key] = DB::table('DIAPHUONG as d')->join('DIEMDONTRA as p', 'p.MaDiaPhuong', '=', 'd.MaDiaPhuong')
                ->where('p.LoaiPhuongTien', $type)->distinct()->orderBy('d.TenDiaPhuong')->pluck('d.TenDiaPhuong')->all();
        }
        $offers = DB::table('UUDAI')->where('HoatDong', 1)->where('NgayBatDau', '<=', now('UTC'))
            ->where('NgayKetThuc', '>', \App\Support\TravelClock::nowUtc())->orderBy('MaUuDai')->get();
        $coupons = $offers->map(function ($o) {
            $discount = $o->LoaiGiamGia === 'Percentage' ? (float)$o->GiaTriGiam.'%' : number_format($o->GiaTriGiam, 0, ',', '.').' đ';
            return [$o->MaApDung, array_search($o->LoaiPhuongTien, self::TYPES, true) ?: 'all',
                'Giảm '.$discount, $o->GiaTriDonToiThieu > 0 ? 'Đơn từ '.number_format($o->GiaTriDonToiThieu, 0, ',', '.').' đ' : 'Áp dụng cho mọi đơn',
                $o->TenUuDai, CarbonImmutable::parse($o->NgayKetThuc, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i'),
                $o->GiamToiDa ? 'Tối đa '.number_format($o->GiamToiDa, 0, ',', '.').' đ' : '',
                $o->GioiHanMoiKhach ? 'Tối đa '.$o->GioiHanMoiKhach.' lượt/tài khoản' : ''];
        })->all();
        return ['services' => self::SERVICES, 'icons' => self::ICONS, 'destinations' => $destinations,
            'pairs' => $pairs, 'cities' => $cities, 'coupons' => $coupons];
    }

    public function tripQuery()
    {
        return DB::table('CHUYEN as c')->join('TUYEN as t', 't.MaTuyen', '=', 'c.MaTuyen')
            ->join('PHUONGTIEN as v', 'v.MaPhuongTien', '=', 'c.MaPhuongTien')
            ->join('NHACUNGCAP as n', 'n.MaNhaCungCap', '=', 't.MaNhaCungCap')
            ->join('DIEMDONTRA as a', 'a.MaDiem', '=', 't.MaDiemDon')->join('DIAPHUONG as da', 'da.MaDiaPhuong', '=', 'a.MaDiaPhuong')
            ->join('DIEMDONTRA as b', 'b.MaDiem', '=', 't.MaDiemTra')->join('DIAPHUONG as db', 'db.MaDiaPhuong', '=', 'b.MaDiaPhuong')
            ->select('c.*', 't.LoaiPhuongTien', 't.MaDiemDon', 't.MaDiemTra', 't.HoatDong as TuyenHoatDong',
                'v.HoatDong as XeHoatDong', 'n.HoatDong as NccHoatDong', 'n.TenNhaCungCap', 'a.TenDiem as DiemDi',
                'b.TenDiem as DiemDen', 'da.TenDiaPhuong as NoiDi', 'db.TenDiaPhuong as NoiDen');
    }

    /** $key: phiên đang chọn ghế; ghế do chính phiên này giữ không bị coi là hết chỗ. */
    public function seats(int $trip, ?string $key = null)
    {
        $seats = DB::table('GHETHEOCHUYEN as s')->join('GHE as g', 'g.MaGhe', '=', 's.MaGhe')
            ->where('s.MaChuyen', $trip)->select('s.*', 'g.KyHieuGhe', 'g.LoaiGhe', 'g.KhoangToa', 'g.SoHang', 'g.KyHieuCot')
            ->selectRaw("EXISTS (SELECT 1 FROM CHITIETDATVE ct WHERE ct.MaChuyen=s.MaChuyen AND ct.MaGhe=s.MaGhe AND (ct.TrangThai='Confirmed' OR (ct.TrangThai='Held' AND ct.HetHanGiuGhe>UTC_TIMESTAMP()))) as occupied")
            ->orderBy('g.MaGhe')->get();
        if (!SeatHold::ready()) return $seats;
        $held = DB::table('GHETHEOCHUYEN as s')->where('s.MaChuyen', $trip)->whereExists(fn($q) => SeatHold::others($q, 's.MaChuyen', 's.MaGhe', $key))->pluck('s.MaGhe')->flip();
        foreach ($seats as $seat) if ($held->has($seat->MaGhe)) $seat->occupied = 1;
        return $seats;
    }

    public function search(array $query)
    {
        $day = CarbonImmutable::parse($query['depart'], 'Asia/Ho_Chi_Minh');
        $q = $this->tripQuery()->where('t.LoaiPhuongTien', self::TYPES[$query['service']])
            ->where('da.TenDiaPhuong', $query['from'])->where('db.TenDiaPhuong', $query['to'])
            ->where('c.TrangThai', 'Scheduled')->where('c.ThoiGianKhoiHanh', '>', \App\Support\TravelClock::nowUtc())
            ->where('t.HoatDong', 1)->where('v.HoatDong', 1)->where('n.HoatDong', 1)
            ->whereBetween('c.ThoiGianKhoiHanh', [$day->utc(), $day->addDay()->utc()->subSecond()]);
        $seatTypes = ['Phổ thông'=>'Economy', 'Phổ thông đặc biệt'=>'PremiumEconomy', 'Thương gia'=>'Business',
            'Ghế ngồi'=>'Standard', 'Giường nằm'=>'Sleeper', 'Limousine'=>'Limousine', 'Ghế mềm'=>'SoftSeat',
            'Giường nằm khoang 4'=>'Sleeper4', 'Giường nằm khoang 6'=>'Sleeper6'];
        return $q->orderBy('c.ThoiGianKhoiHanh')->limit(100)->get()->map(function ($trip) use ($query, $seatTypes) {
            $seats = $this->seats($trip->MaChuyen);
            $trip->available = $seats->filter(fn($s) => $s->MoBan && !$s->occupied && $s->LoaiGhe === ($seatTypes[$query['seat']] ?? ''))->count();
            return $trip;
        })->filter(fn($t) => $t->available >= (int)$query['passengers'])->values();
    }
}
