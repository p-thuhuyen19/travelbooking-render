<?php

namespace Tests\Concerns;

use App\Models\Account;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

trait TravelFixture
{
    protected function accountFixture(): Account
    {
        return Account::create(['HoTen'=>'Khách kiểm thử','Email'=>Str::uuid().'@example.test',
            'SoDienThoai'=>'09'.random_int(10000000,99999999),'MatKhauHash'=>Hash::make('Example123!')]);
    }

    protected function travelFixture(): array
    {
        $key = strtoupper(Str::random(10));
        $a = DB::table('DIAPHUONG')->insertGetId(['TenDiaPhuong'=>'Điểm A '.$key]);
        $b = DB::table('DIAPHUONG')->insertGetId(['TenDiaPhuong'=>'Điểm B '.$key]);
        $points = [];
        foreach ([$a,$b] as $i=>$city) $points[] = DB::table('DIEMDONTRA')->insertGetId(['KyHieuDiem'=>$key.$i,'TenDiem'=>'Bến '.$i,'MaDiaPhuong'=>$city,'LoaiPhuongTien'=>'Bus']);
        $provider = DB::table('NHACUNGCAP')->insertGetId(['KyHieuNhaCungCap'=>$key,'TenNhaCungCap'=>'Nhà xe kiểm thử']);
        DB::table('DICHVUNHACUNGCAP')->insert(['MaNhaCungCap'=>$provider,'LoaiPhuongTien'=>'Bus']);
        $vehicle = DB::table('PHUONGTIEN')->insertGetId(['KyHieuPhuongTien'=>$key,'MaNhaCungCap'=>$provider,'LoaiPhuongTien'=>'Bus','KieuPhuongTien'=>'Ghế ngồi']);
        $seats = [];
        foreach (['1A','1B'] as $label) $seats[] = DB::table('GHE')->insertGetId(['MaPhuongTien'=>$vehicle,'KyHieuGhe'=>$label,'LoaiGhe'=>'Standard']);
        $trips = [];
        foreach ([$points,array_reverse($points)] as $i=>$ends) {
            $route = DB::table('TUYEN')->insertGetId(['KyHieuTuyen'=>$key.$i,'TenTuyen'=>'Tuyến kiểm thử','MaNhaCungCap'=>$provider,
                'LoaiPhuongTien'=>'Bus','MaDiemDon'=>$ends[0],'MaDiemTra'=>$ends[1],'ThoiGianDuKien'=>120]);
            $time = now('UTC')->addDays(7+$i*2)->startOfDay()->addHours(3);
            $id = DB::table('CHUYEN')->insertGetId(['KyHieuChuyen'=>$key.$i,'MaTuyen'=>$route,'MaPhuongTien'=>$vehicle,
                'ThoiGianKhoiHanh'=>$time,'ThoiGianDen'=>$time->copy()->addHours(2),'GiaVe'=>500000]);
            foreach ($seats as $seat) DB::table('GHETHEOCHUYEN')->insert(['MaChuyen'=>$id,'MaGhe'=>$seat,'PhuThu'=>20000]);
            $trips[]=$id;
        }
        return compact('trips','seats','key');
    }

    protected function bookingData(array $fixture): array
    {
        return ['outbound'=>$fixture['trips'][0], 'contact_name'=>'Khách thử','contact_email'=>'contact@example.test','contact_phone'=>'0901234567',
            'passengers'=>[['name'=>'Khách thử','birth_date'=>'2000-01-01','nationality'=>'Việt Nam','document_type'=>'Passport','document'=>'TESTONLY123']],
            'seats'=>[$fixture['seats'][0]]];
    }
}
