<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingOffer
{
    public static function quote(string $code, string $type, array $ticket, bool $lock = false): array
    {
        $query = DB::table('UUDAI')->where('MaApDung', $code);
        $offer = ($lock ? $query->lockForUpdate() : $query)->first();
        $now = now('UTC')->toDateTimeString();
        if (!$offer || !$offer->HoatDong || $offer->NgayBatDau > $now || $offer->NgayKetThuc < $now
            || ($offer->LoaiPhuongTien && $offer->LoaiPhuongTien !== BookingCatalog::SERVICES[$type])) {
            throw ValidationException::withMessages(['offer'=>'Mã không hợp lệ, hết hiệu lực hoặc không áp dụng cho dịch vụ này.']);
        }
        $total = $ticket['tongTien'];
        if ($total < $offer->GiaTriDonToiThieu) {
            throw ValidationException::withMessages(['offer'=>'Giá trị đơn tối thiểu là '.number_format($offer->GiaTriDonToiThieu,0,',','.').' đ.']);
        }
        $usage = DB::table('DONDATVE')->where('MaUuDai',$offer->MaUuDai)
            ->whereNotIn('TrangThai',['Expired','Cancelled'])
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('THANHTOAN')
                ->whereColumn('THANHTOAN.MaDon','DONDATVE.MaDon')->where('TrangThai','Failed'));
        if ($offer->GioiHanLuotDung && (clone $usage)->count() >= $offer->GioiHanLuotDung) {
            throw ValidationException::withMessages(['offer'=>'Mã ưu đãi đã hết lượt sử dụng.']);
        }
        if ($offer->GioiHanMoiKhach && $usage->where('DienThoaiLienHe',$ticket['lienHe']['dien_thoai'])->count() >= $offer->GioiHanMoiKhach) {
            throw ValidationException::withMessages(['offer'=>'Số điện thoại này đã dùng hết lượt ưu đãi.']);
        }
        $discount = $offer->LoaiGiamGia === 'Percentage'
            ? min((int)round($total * $offer->GiaTriGiam / 100), $offer->GiamToiDa ?? $total)
            : (int)$offer->GiaTriGiam;
        return ['id'=>$offer->MaUuDai,'code'=>$offer->MaApDung,'amount'=>min($total,$discount)];
    }

    public static function apply(array $ticket, int $amount): array
    {
        if ($amount > 0) {
            $ticket['chiTietGia']['Ưu đãi'] = -$amount;
            $ticket['tongTien'] -= $amount;
        }
        return $ticket;
    }
}
