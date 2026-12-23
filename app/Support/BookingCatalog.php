<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingCatalog
{
    public const SERVICES = ['xe-khach' => 'Bus', 'tau-hoa' => 'Train', 'may-bay' => 'Flight'];
    public const LABELS = ['xe-khach' => 'Xe khách', 'tau-hoa' => 'Tàu hỏa', 'may-bay' => 'Máy bay'];

    public static function query()
    {
        return DB::table('CHUYEN as c')->join('TUYEN as t', 't.MaTuyen', '=', 'c.MaTuyen')
            ->join('PHUONGTIEN as v', 'v.MaPhuongTien', '=', 'c.MaPhuongTien')
            ->join('NHACUNGCAP as n', 'n.MaNhaCungCap', '=', 't.MaNhaCungCap')
            ->join('DIEMDONTRA as a', 'a.MaDiem', '=', 't.MaDiemDon')
            ->join('DIEMDONTRA as b', 'b.MaDiem', '=', 't.MaDiemTra')
            ->where('c.TrangThai', 'Scheduled')->where('c.ThoiGianKhoiHanh', '>', now('UTC'))
            ->where('t.HoatDong', 1)->where('v.HoatDong', 1)->where('n.HoatDong', 1)
            ->select('c.*', 't.LoaiPhuongTien', 't.MaDiemDon', 't.MaDiemTra', 'n.TenNhaCungCap',
                'v.KieuPhuongTien', 'a.TenDiem as origin', 'b.TenDiem as destination');
    }

    public static function trip(int $id, string $type): object
    {
        $trip = self::query()->where('c.MaChuyen', $id)->where('t.LoaiPhuongTien', self::SERVICES[$type])->first();
        if (!$trip) throw ValidationException::withMessages(['chuyen' => 'Chuyến đã ngừng bán hoặc khởi hành. Vui lòng tìm chuyến khác.']);
        return $trip;
    }

    public static function seats(int $tripId)
    {
        return DB::table('GHETHEOCHUYEN as s')->join('GHE as g', 'g.MaGhe', '=', 's.MaGhe')
            ->where('s.MaChuyen', $tripId)->where('s.MoBan', 1)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('CHITIETDATVE as d')
                ->whereColumn('d.MaChuyen', 's.MaChuyen')->whereColumn('d.MaGhe', 's.MaGhe')
                ->whereIn('d.TrangThai', ['Held', 'Confirmed']))
            ->get(['s.MaGhe', 's.PhuThu', 'g.KyHieuGhe', 'g.KhoangToa', 'g.LoaiGhe']);
    }

    public static function seatKey(object $seat, string $type): string
    {
        return ($type === 'tau-hoa' ? (int) preg_replace('/\D/', '', $seat->KhoangToa) : 0).'|'.$seat->KyHieuGhe;
    }

    public static function leg(object $trip, int $index): array
    {
        $start = CarbonImmutable::parse($trip->ThoiGianKhoiHanh, 'UTC')->timezone('Asia/Ho_Chi_Minh');
        $end = CarbonImmutable::parse($trip->ThoiGianDen, 'UTC')->timezone('Asia/Ho_Chi_Minh');
        $minutes = (int) $start->diffInMinutes($end);
        return ['tripId' => (int) $trip->MaChuyen, 'ten' => $trip->TenNhaCungCap, 'soHieu' => $trip->KyHieuChuyen,
            'hang' => $trip->KieuPhuongTien, 'gia' => (int) $trip->GiaVe, 'thue' => 0, 'phi' => 0,
            'gioDi' => $start->format('H:i'), 'gioDen' => $end->format('H:i'), 'ngay' => $start->format('Y-m-d'),
            'thoiLuong' => intdiv($minutes, 60).' giờ '.($minutes % 60).' phút',
            'tu' => $trip->origin, 'den' => $trip->destination, 'diemDi' => $trip->origin, 'diemDen' => $trip->destination,
            'nhan' => $index === 0 ? 'Lượt đi' : 'Lượt về'];
    }

    public static function selectionData(string $type, int $outbound, ?int $return): array
    {
        $trips = [self::trip($outbound, $type)];
        if ($return) {
            $back = self::trip($return, $type);
            if ($back->MaDiemDon !== $trips[0]->MaDiemTra || $back->MaDiemTra !== $trips[0]->MaDiemDon
                || $back->ThoiGianKhoiHanh <= $trips[0]->ThoiGianDen) {
                throw ValidationException::withMessages(['chuyen_ve' => 'Chuyến về phải ngược tuyến và khởi hành sau khi chuyến đi đến nơi.']);
            }
            $trips[] = $back;
        }
        return array_map(fn ($trip, $i) => self::leg($trip, $i), $trips, array_keys($trips));
    }
}
