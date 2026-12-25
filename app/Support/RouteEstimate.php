<?php

namespace App\Support;

/**
 * Gợi ý khoảng cách và thời gian chạy khi thêm tuyến.
 * Cặp địa điểm đã có tuyến: lấy đúng số liệu của tuyến đó.
 * Chưa có: máy bay tính theo đường chim bay; xe, tàu nối qua các tuyến đã có và các tỉnh gần nhau.
 */
class RouteEstimate
{
    /** Tọa độ [vĩ độ, kinh độ]. Địa phương không có ở đây thì chỉ gợi ý được khi đã có tuyến. */
    private const PLACES = [
        'Hà Nội'=>[21.03,105.85],'Thành phố Hồ Chí Minh'=>[10.78,106.70],'Đà Nẵng'=>[16.05,108.20],'Hải Phòng'=>[20.86,106.68],'Quảng Ninh'=>[20.95,107.08],
        'Lào Cai'=>[22.49,103.97],'Ninh Bình'=>[20.25,105.97],'Thanh Hóa'=>[19.81,105.78],'Vinh'=>[18.67,105.69],'Đồng Hới'=>[17.47,106.62],'Huế'=>[16.46,107.59],
        'Quy Nhơn'=>[13.78,109.22],'Tuy Hòa'=>[13.09,109.30],'Nha Trang'=>[12.24,109.19],'Phan Thiết'=>[10.93,108.10],'Đà Lạt'=>[11.94,108.44],'Buôn Ma Thuột'=>[12.67,108.04],
        'Pleiku'=>[13.98,108.00],'Cần Thơ'=>[10.03,105.78],'Vũng Tàu'=>[10.35,107.08],'Tây Ninh'=>[11.31,106.10],'Long Xuyên'=>[10.39,105.44],'Rạch Giá'=>[10.01,105.08],
        'Cà Mau'=>[9.18,105.15],'Phú Quốc'=>[10.22,103.96],'Bạc Liêu'=>[9.29,105.72],'Sóc Trăng'=>[9.60,105.97],'Mỹ Tho'=>[10.36,106.36],'Bến Tre'=>[10.24,106.38],
        'Châu Đốc'=>[10.70,105.12],'Lạng Sơn'=>[21.85,106.76],'Điện Biên Phủ'=>[21.39,103.02],'Yên Bái'=>[21.70,104.87],'Phú Thọ'=>[21.32,105.40],'Nam Định'=>[20.43,106.17],
        'Quảng Ngãi'=>[15.12,108.80],'Vĩnh Phúc'=>[21.31,105.60],'Hà Giang'=>[22.82,104.98],
    ];
    private const ISLANDS = ['Phú Quốc'];
    private const ROAD = 1.3;       // đường bộ, đường sắt dài hơn đường chim bay khoảng 30%
    private const NEAR_KM = 200;    // chỉ nối thẳng hai tỉnh gần nhau, xa hơn thì đi qua tỉnh ở giữa
    private const PACE = ['Bus'=>1.3,'Train'=>1.2]; // phút cho mỗi km

    /**
     * @param array $routes danh sách tuyến (service, origin, destination, distance, duration)
     * @param array $points điểm đón trả (service, city)
     * @return array ['Bus'=>['Hà Nội|Vinh'=>[km, phút, đã có tuyến], ...], ...]; mỗi cặp ghi cả hai chiều
     */
    public static function all(array $routes,array $points): array
    {
        $result=[];
        foreach(['Bus','Train','Flight'] as $mode){
            $cities=collect($points)->where('service',$mode)->pluck('city')->unique()->values()->all();
            $known=[];
            foreach($routes as $r)if($r['service']===$mode)foreach([[$r['origin'],$r['destination']],[$r['destination'],$r['origin']]] as [$a,$b]){
                $old=$known[$a][$b]??[0,0];
                $known[$a][$b]=[$old[0]?:$r['distance'],$old[1]?:$r['duration']];
            }
            $guess=$mode==='Flight'?self::flights($cities):self::roads($cities,$known,$mode);
            foreach($cities as $a)foreach($cities as $b){
                if($a===$b)continue;
                $exact=$known[$a][$b]??null;$near=$guess[$a][$b]??null;
                if($exact)$result[$mode]["$a|$b"]=[$exact[0]?:($near[0]??0),$exact[1],true];
                elseif($near)$result[$mode]["$a|$b"]=[...$near,false];
            }
        }
        return $result;
    }

    private static function straight(string $a,string $b): ?float
    {
        if(!isset(self::PLACES[$a],self::PLACES[$b]))return null;
        [$x1,$y1,$x2,$y2]=array_map('deg2rad',[...self::PLACES[$a],...self::PLACES[$b]]);
        return 6371*2*asin(sqrt(sin(($x2-$x1)/2)**2+cos($x1)*cos($x2)*sin(($y2-$y1)/2)**2));
    }

    private static function flights(array $cities): array
    {
        $out=[];
        // 40 phút lăn bánh, cất và hạ cánh; phần còn lại bay khoảng 800 km/giờ.
        foreach($cities as $a)foreach($cities as $b)if($a!==$b&&($km=self::straight($a,$b))!==null)$out[$a][$b]=[self::round($km),self::round(40+$km*0.075)];
        return $out;
    }

    private static function roads(array $cities,array $known,string $mode): array
    {
        $d=[];
        foreach($cities as $a)foreach($cities as $b){
            if($a===$b)continue;
            if(!empty($known[$a][$b][0]))$d[$a][$b]=$known[$a][$b];
            elseif(!array_intersect([$a,$b],self::ISLANDS)&&($km=self::straight($a,$b))!==null&&$km<=self::NEAR_KM)$d[$a][$b]=[$km*self::ROAD,$km*self::ROAD*self::PACE[$mode]];
        }
        // Đường ngắn nhất giữa mọi cặp (Floyd–Warshall).
        foreach($cities as $k)foreach($cities as $a){
            if($a===$k||!isset($d[$a][$k]))continue;
            foreach($cities as $b){
                if($b===$a||$b===$k||!isset($d[$k][$b]))continue;
                $km=$d[$a][$k][0]+$d[$k][$b][0];
                if(!isset($d[$a][$b])||$km<$d[$a][$b][0])$d[$a][$b]=[$km,$d[$a][$k][1]+$d[$k][$b][1]];
            }
        }
        foreach($d as $a=>$row)foreach($row as $b=>[$km,$minutes])$d[$a][$b]=[self::round($km),self::round($minutes)];
        return $d;
    }

    private static function round(float $value): int { return max(5,(int)(round($value/5)*5)); }
}
