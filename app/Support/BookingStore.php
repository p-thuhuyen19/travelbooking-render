<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Persists the customer demo using the existing booking schema and triggers. */
class BookingStore
{
    public static function expire(): void
    {
        $ids = DB::table('CHITIETDATVE as d')->join('DONDATVE as o', 'o.MaDon', '=', 'd.MaDon')
            ->where('o.MaTraCuu', 'like', 'TBC%')->where('o.TrangThai', 'PendingConfirmation')
            ->where('d.TrangThai', 'Held')->where('d.HetHanGiuGhe', '<=', now('UTC'))->distinct()->pluck('o.MaDon');
        foreach ($ids as $id) DB::transaction(function () use ($id) {
            $order = DB::table('DONDATVE')->where('MaDon', $id)->lockForUpdate()->first();
            if ($order->TrangThai !== 'PendingConfirmation') return;
            DB::table('THANHTOAN')->where('MaDon', $id)->whereIn('TrangThai', ['Pending', 'Processing'])->update(['TrangThai' => 'Expired']);
            DB::table('DONDATVE')->where('MaDon', $id)->update(['TrangThai' => 'Expired']);
            DB::table('CHITIETDATVE')->where('MaDon', $id)->where('TrangThai', 'Held')->update(['TrangThai' => 'Released']);
        });
    }

    public static function save(array $selection, array $result, string $token): void
    {
        self::expire();
        DB::transaction(function () use ($selection, $result, $token) {
            // Lock trip rows in a stable order to serialize competing seat purchases.
            $tripIds = array_column($selection['luot'], 'tripId');
            DB::table('CHUYEN')->whereIn('MaChuyen', $tripIds)->orderBy('MaChuyen')->lockForUpdate()->get();
            if (DB::table('DONDATVE')->where('MaTraCuu', $result['maDatCho'])->exists()) return;
            $legs = BookingCatalog::selectionData($selection['loai'], $tripIds[0], $tripIds[1] ?? null);
            $seats = [];
            foreach ($legs as $i => $leg) {
                $choice = $selection['chon'][$i];
                $seat = BookingCatalog::seats($leg['tripId'])->first(fn ($s) => BookingCatalog::seatKey($s, $selection['loai']) === $choice['toa'].'|'.$choice['ghe']);
                if (!$seat || (int)$seat->PhuThu !== $choice['phuThu'] || $leg['gia'] !== $selection['luot'][$i]['gia']) {
                    throw ValidationException::withMessages(['token' => 'Ghế hoặc giá đã thay đổi. Vui lòng chọn lại chuyến và ghế.']);
                }
                $seats[] = $seat;
            }
            $contact = $result['ve']['lienHe'];
            $offer = $result['offer'] ?? null;
            if ($offer && BookingOffer::quote($offer['code'], $selection['loai'], $result['ve'], true) !== $offer) {
                throw ValidationException::withMessages(['offer'=>'Ưu đãi đã thay đổi. Vui lòng kiểm tra lại tổng tiền.']);
            }
            $order = DB::table('DONDATVE')->insertGetId([
                'MaUuDai' => $offer['id'] ?? null, 'TienGiam' => $offer['amount'] ?? 0,
                'MaTraCuu' => $result['maDatCho'], 'LoaiPhuongTien' => BookingCatalog::SERVICES[$selection['loai']],
                'KieuHanhTrinh' => count($legs) === 2 ? 'RoundTrip' : 'OneWay', 'TenLienHe' => $contact['ho_ten'],
                'EmailLienHe' => $contact['email'], 'DienThoaiLienHe' => $contact['dien_thoai'],
                'TienVe' => array_sum(array_column($legs, 'gia')), 'PhiBoSung' => array_sum(array_column($selection['chon'], 'phuThu')),
                'TrangThai' => 'PendingConfirmation',
            ], 'MaDon');
            $journeys = [];
            foreach ($legs as $i => $leg) $journeys[] = DB::table('HANHTRINH')->insertGetId([
                'MaDon' => $order, 'MaChuyen' => $leg['tripId'], 'ChieuDi' => $i === 0 ? 'Outbound' : 'Return',
            ], 'MaHanhTrinh');
            $passenger = DB::table('HANHKHACH')->insertGetId(['MaDon' => $order, 'HoTen' => $contact['ho_ten'], 'LoaiHanhKhach' => 'Adult'], 'MaHanhKhach');
            $details = [];
            foreach ($legs as $i => $leg) $details[] = DB::table('CHITIETDATVE')->insertGetId([
                'MaDon' => $order, 'MaHanhTrinh' => $journeys[$i], 'MaHanhKhach' => $passenger,
                'MaChuyen' => $leg['tripId'], 'MaGhe' => $seats[$i]->MaGhe, 'GiaVeLucDat' => $leg['gia'],
                'PhuThuGhe' => $seats[$i]->PhuThu, 'TrangThai' => 'Held',
            ], 'MaChiTiet');
            $payment = DB::table('THANHTOAN')->insertGetId([
                'MaDon' => $order, 'MaLanThu' => 'CUSTOMER-'.$token, 'SoTien' => $result['tongTien'],
                'PhuongThuc' => ['card' => 'Card', 'bank' => 'BankTransfer', 'wallet' => 'EWallet'][$result['maPhuongThuc']],
                'CongThanhToan' => 'CustomerDemo', 'TrangThai' => 'Pending',
            ], 'MaThanhToan');
            if ($result['trangThai'] === 'Success') {
                DB::table('THANHTOAN')->where('MaThanhToan', $payment)->update([
                    'TrangThai' => 'Success', 'DaXacNhanDon' => 1, 'NgayThanhToan' => now('UTC'), 'MaGiaoDich' => 'DEMO-'.$token,
                ]);
                DB::table('CHITIETDATVE')->whereIn('MaChiTiet', $details)->update(['TrangThai' => 'Confirmed']);
                DB::table('DONDATVE')->where('MaDon', $order)->update(['TrangThai' => 'Confirmed']);
                foreach ($details as $i => $detail) DB::table('VE')->insert([
                    'MaChiTiet' => $detail, 'KyHieuVe' => $result['maDatCho'].($i ? 'R' : 'O'), 'TrangThai' => 'Issued',
                ]);
            } elseif ($result['trangThai'] === 'Failed') {
                DB::table('THANHTOAN')->where('MaThanhToan', $payment)->update(['TrangThai' => 'Failed']);
                DB::table('CHITIETDATVE')->whereIn('MaChiTiet', $details)->update(['TrangThai' => 'Released']);
            }
        }, 3);
    }

    public static function result(string $code): ?array
    {
        self::expire();
        $order = DB::table('DONDATVE')->where('MaTraCuu', $code)->where('MaTraCuu', 'like', 'TBC%')->first();
        if (!$order) return null;
        $payment = DB::table('THANHTOAN')->where('MaDon', $order->MaDon)->orderByDesc('MaThanhToan')->first();
        if (!$payment) return null;
        $rows = DB::table('HANHTRINH as h')->join('CHUYEN as c', 'c.MaChuyen', '=', 'h.MaChuyen')
            ->join('TUYEN as t', 't.MaTuyen', '=', 'c.MaTuyen')->join('NHACUNGCAP as n', 'n.MaNhaCungCap', '=', 't.MaNhaCungCap')
            ->join('PHUONGTIEN as v', 'v.MaPhuongTien', '=', 'c.MaPhuongTien')
            ->join('DIEMDONTRA as a', 'a.MaDiem', '=', 't.MaDiemDon')->join('DIEMDONTRA as b', 'b.MaDiem', '=', 't.MaDiemTra')
            ->join('CHITIETDATVE as d', 'd.MaHanhTrinh', '=', 'h.MaHanhTrinh')->join('GHE as g', 'g.MaGhe', '=', 'd.MaGhe')
            ->where('h.MaDon', $order->MaDon)->orderByRaw("CASE h.ChieuDi WHEN 'Outbound' THEN 0 ELSE 1 END")
            ->get(['c.*', 'n.TenNhaCungCap', 'v.KieuPhuongTien', 'a.TenDiem as origin', 'b.TenDiem as destination',
                'd.GiaVeLucDat', 'd.PhuThuGhe', 'g.KyHieuGhe', 'g.KhoangToa']);
        $type = array_search($order->LoaiPhuongTien, BookingCatalog::SERVICES, true);
        $selection = ['loai' => $type, 'luot' => [], 'chon' => []];
        foreach ($rows as $i => $row) {
            $leg = BookingCatalog::leg($row, $i);
            $leg['gia'] = (int)$row->GiaVeLucDat;
            $selection['luot'][] = $leg;
            $selection['chon'][] = ['ghe' => $row->KyHieuGhe, 'toa' => (int)explode('|', BookingCatalog::seatKey($row, $type))[0], 'phuThu' => (int)$row->PhuThuGhe];
        }
        $method = ['Card' => 'card', 'BankTransfer' => 'bank', 'EWallet' => 'wallet'][$payment->PhuongThuc];
        $ticket = DatVeDemo::ticket($selection, ['ho_ten' => $order->TenLienHe, 'email' => $order->EmailLienHe, 'dien_thoai' => $order->DienThoaiLienHe]);
        return ['ve' => BookingOffer::apply($ticket, (int)$order->TienGiam),
            'maDatCho' => $code, 'dichVu' => $type, 'maPhuongThuc' => $method, 'viDemo' => $method === 'wallet' ? 'momo' : null,
            'phuongThuc' => DatVeDemo::METHODS[$method], 'trangThai' => $payment->TrangThai, 'tongTien' => (int)$order->TongTien,
            'thoiGianThanhToan' => CarbonImmutable::parse($payment->NgayThanhToan ?? $payment->NgayTao, 'UTC')->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i'),
            'discount' => (int)$order->TienGiam,
            'offerCode' => $order->MaUuDai ? DB::table('UUDAI')->where('MaUuDai',$order->MaUuDai)->value('MaApDung') : null,
            'database' => true];
    }
}
