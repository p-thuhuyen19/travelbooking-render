<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SharedScheduleSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('local') && DB::connection()->getDatabaseName() === 'web_dulich_compact', 403);
        DB::transaction(function () {
            foreach ([7=>'PT', 9=>'VJ', 10=>'SE'] as $id=>$prefix) {
                $route = DB::table('TUYEN')->where('MaTuyen',$id)->where('HoatDong',1)->lockForUpdate()->first();
                if (!$route) continue;
                $base = DB::table('CHUYEN')->where('MaChuyen',$id)->where('MaTuyen',$id)->sole();
                $reverse = (array)$route;
                unset($reverse['MaTuyen']);
                $reverse['KyHieuTuyen'] = $prefix.'-NT-SG';
                $reverse['TenTuyen'] = 'Nha Trang → TP. Hồ Chí Minh';
                $reverse['MaDiemDon'] = $route->MaDiemTra;
                $reverse['MaDiemTra'] = $route->MaDiemDon;
                $back = DB::table('TUYEN')->where('KyHieuTuyen',$reverse['KyHieuTuyen'])->first();
                $backId = $back ? $back->MaTuyen : DB::table('TUYEN')->insertGetId($reverse);
                foreach ([$id,$backId] as $direction=>$routeId) {
                    if ($direction && $back && !$back->HoatDong) continue;
                    foreach ([6,10,14,18,22] as $slot=>$hour) {
                        $code = $prefix.($direction+1).($slot+1);
                        $vehicle = $this->vehicle($base->MaPhuongTien,$code);
                        $fees = DB::table('GHETHEOCHUYEN')->where('MaChuyen',$id)->orderBy('MaGhe')->pluck('PhuThu');
                        $seats = DB::table('GHE')->where('MaPhuongTien',$vehicle)->orderBy('MaGhe')->pluck('MaGhe');
                        throw_unless($seats->count() && $seats->count()===$fees->count(), new \RuntimeException('Sai sơ đồ ghế'));
                        for ($day=25;$day<=29;$day++) {
                            $key = $code.'-2612'.$day;
                            if (DB::table('CHUYEN')->where('KyHieuChuyen',$key)->exists()) continue;
                            $start = CarbonImmutable::create(2026,12,$day,$hour,0,0,'Asia/Ho_Chi_Minh')->utc();
                            $trip = DB::table('CHUYEN')->insertGetId([
                                'KyHieuChuyen'=>$key,'MaTuyen'=>$routeId,'MaPhuongTien'=>$vehicle,
                                'ThoiGianKhoiHanh'=>$start,'ThoiGianDen'=>$start->addMinutes($route->ThoiGianDuKien),
                                'GiaVe'=>round($base->GiaVe*(0.9+0.05*$slot+0.01*($day-25)),-3),
                                'HanhLyXachTay'=>$base->HanhLyXachTay,'HanhLyKyGui'=>$base->HanhLyKyGui,'TrangThai'=>'Scheduled',
                            ]);
                            DB::table('GHETHEOCHUYEN')->insert($seats->map(fn($seat,$i)=>[
                                'MaChuyen'=>$trip,'MaGhe'=>$seat,'PhuThu'=>$fees[$i],'MoBan'=>1,
                            ])->all());
                        }
                    }
                }
            }
        });
    }

    private function vehicle(int $source,string $code): int
    {
        $existing = DB::table('PHUONGTIEN')->where('KyHieuPhuongTien',$code)->value('MaPhuongTien');
        if ($existing) return $existing;
        $data = (array)DB::table('PHUONGTIEN')->where('MaPhuongTien',$source)->sole();
        unset($data['MaPhuongTien']);
        $data['KyHieuPhuongTien'] = $code;
        $id = DB::table('PHUONGTIEN')->insertGetId($data);
        $rows = DB::table('GHE')->where('MaPhuongTien',$source)->orderBy('MaGhe')->get()->map(function ($seat) use ($id) {
            unset($seat->MaGhe);
            $seat->MaPhuongTien = $id;
            return (array)$seat;
        });
        DB::table('GHE')->insert($rows->all());
        return $id;
    }
}
