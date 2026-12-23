<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

final class PassengerExtras
{
    public static function catalog(string $mode): array
    {
        $insurance = ['Bảo hiểm chuyến đi',50000,'Bảo hiểm cơ bản','Gói mô phỏng cho từng hành khách trên lượt đã chọn.'];
        return match ($mode) {
            'Flight'=>['bag'=>['Thêm hành lý',300000,'Hành lý ký gửi 23 kg','Một kiện bổ sung ngoài hành lý đã bao gồm trong vé.'],'insurance'=>$insurance],
            'Train'=>['meal'=>['Thêm suất ăn',70000,'Cơm gà và nước suối','Một phần cơm gà kèm một chai nước suối trên tàu.'],'insurance'=>$insurance],
            default=>[],
        };
    }

    public static function quote(string $mode, array $trips, int $count, array $choices): array
    {
        $catalog = self::catalog($mode);
        $items = [];
        foreach (array_unique($choices, SORT_REGULAR) as $key) {
            if (!is_string($key) || !preg_match('/^([a-z]+):([01]):([0-9]+)$/D',$key,$parts)
                || !isset($catalog[$parts[1]], $trips[$parts[2]]) || (string)(int)$parts[3] !== $parts[3] || (int)$parts[3] >= $count) {
                throw ValidationException::withMessages(['extras'=>'Dịch vụ không phù hợp với chuyến hoặc hành khách.']);
            }
            [, $price, $label] = $catalog[$parts[1]];
            $items[] = ['code'=>$parts[1], 'trip'=>$trips[$parts[2]], 'leg'=>(int)$parts[2],
                'passenger'=>1+(int)$parts[3], 'label'=>$label, 'price'=>$price];
        }
        return $items;
    }

    public static function breakdown(object $order): array
    {
        $prices = ['Phí dịch vụ'=>(int)$order->PhiDichVu, 'Phụ thu ghế'=>(int)$order->PhiBoSung];
        foreach (json_decode($order->DichVuThem ?? '[]', true) as $item) {
            $prices[$item['code']==='bag' ? 'Phụ thu ghế' : 'Phí dịch vụ'] -= $item['price'];
            $key = $item['label'].' · '.($item['leg'] ? 'Lượt về' : 'Lượt đi').' · HK '.$item['passenger'];
            $prices[$key] = $item['price'];
        }
        return $prices;
    }
}
