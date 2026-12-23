<?php

namespace App\Support;

use Illuminate\Http\Request;

class DatVeDemo
{
    public const SERVICES = ['may-bay', 'xe-khach', 'tau-hoa'];
    public const METHODS = ['card' => 'Thẻ ngân hàng', 'wallet' => 'Ví điện tử', 'bank' => 'Chuyển khoản'];
    public const WALLETS = ['momo' => 'Ví MoMo', 'zalopay' => 'ZaloPay', 'vnpay' => 'VNPay'];

    public static function selection(Request $request, string $type): ?array
    {
        $selection = $request->session()->get('chon_ghe');
        if (!is_array($selection) || ($selection['loai'] ?? null) !== $type) return null;
        $legs = $selection['luot'] ?? [];
        $choices = $selection['chon'] ?? [];
        if (!in_array(count($legs), [1, 2], true) || count($legs) !== count($choices)) return null;
        foreach ($legs as $index => $leg) {
            $choice = $choices[$index] ?? [];
            $coach = $choice['toa'] ?? -1;
            $seat = $choice['ghe'] ?? '';
            $map = config("chon_ghe.{$type}");
            if (!is_int($coach) || !is_string($seat) || !isset($map['toa'][$coach]) || in_array($seat, $map['toa'][$coach], true)) return null;
            $valid = $type === 'may-bay'
                ? preg_match('/^(?:[1-9]|1[0-2])[A-F]$/', $seat)
                : preg_match('/^\d{2}$/', $seat) && (int) $seat >= 1 && (int) $seat <= $map['soGhe'];
            if (!$valid) return null;
        }
        return $selection;
    }

    public static function key(array $selection): string
    {
        return hash('sha256', json_encode($selection, JSON_UNESCAPED_UNICODE));
    }

    public static function ticket(array $selection, array $information): array
    {
        $type = $selection['loai'];
        [$name, $policy, $icon] = match ($type) {
            'may-bay' => ['Máy bay', 'Chính sách hãng bay', 'plane'],
            'xe-khach' => ['Xe khách', 'Chính sách nhà xe', 'bus'],
            'tau-hoa' => ['Tàu hỏa', 'Chính sách vé tàu', 'train'],
        };
        $legs = [];
        $prices = [];
        foreach ($selection['luot'] as $index => $leg) {
            $choice = $selection['chon'][$index];
            $seatType = $type === 'may-bay' ? self::seatPrice($choice['ghe']) : null;
            $seatLabel = $type === 'tau-hoa' ? 'Toa '.$choice['toa'].' · Ghế '.$choice['ghe'] : 'Ghế '.$choice['ghe'];
            $legs[] = $leg + [
                'ngayHienThi' => date('d/m/Y', strtotime($leg['ngay'])),
                'soGhe' => $choice['ghe'], 'toa' => $choice['toa'], 'thongTinGhe' => $seatLabel,
                'loaiGhe' => $seatType['ten'] ?? $leg['hang'], 'phiChonGhe' => $seatType['gia'] ?? 0,
            ];
            $prices[count($selection['luot']) > 1 ? 'Giá vé · '.mb_strtolower($leg['nhan']) : ($type === 'may-bay' ? 'Giá vé' : $leg['hang'])] = $leg['gia'];
            if ($seatType) $prices['Phí chọn ghế '.$choice['ghe'].(count($selection['luot']) > 1 ? ' · '.mb_strtolower($leg['nhan']) : '')] = $seatType['gia'];
        }
        $tax = array_sum(array_column($legs, 'thue'));
        if ($tax > 0) $prices['Thuế và phí'] = $tax;
        $prices['Phí dịch vụ'] = array_sum(array_column($legs, 'phi'));
        $first = $legs[0];
        return [
            'tenDichVu' => $name, 'tieuDe' => 'Thanh toán vé '.mb_strtolower($name),
            'chinhSach' => $policy, 'icon' => $icon, 'luot' => $legs,
            'tenChuyen' => $first['ten'].($type === 'may-bay' ? ' · '.$first['soHieu'] : ''),
            'maChuyen' => $first['soHieu'], 'nhaCungCap' => $first['ten'],
            'diemDi' => $first['tu'], 'diemDen' => $first['den'], 'ngayDi' => $first['ngayHienThi'],
            'gioDi' => $first['gioDi'], 'gioDen' => $first['gioDen'], 'thoiLuong' => $first['thoiLuong'],
            'soGhe' => $first['soGhe'], 'thongTinGhe' => $first['thongTinGhe'],
            'hanhKhach' => $information['ho_ten'], 'lienHe' => $information,
            'chiTietGia' => $prices, 'tongTien' => array_sum($prices),
            'chonUrl' => route('chon-ghe.index', [
                'phuongTien' => $type, 'khu_hoi' => count($legs) === 2 ? '1' : '0',
                'ngay_di' => $first['ngay'], 'ngay_ve' => $legs[1]['ngay'] ?? null,
            ]),
        ];
    }

    public static function seatPrice(string $seat): array
    {
        foreach (config('chon_ghe.may-bay.phiChonGhe') as $key => $price) {
            if ((int) $seat <= $price['denHang']) return $price + ['ma' => $key];
        }
        throw new \InvalidArgumentException('Ghế máy bay không hợp lệ.');
    }
}
