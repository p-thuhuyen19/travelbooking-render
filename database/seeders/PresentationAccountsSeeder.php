<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{Crypt, DB, Hash};
use Illuminate\Support\Str;
use RuntimeException;

final class PresentationAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local') || DB::getDatabaseName() !== 'web_dulich_compact') {
            throw new RuntimeException('Only for the local presentation database.');
        }
        DB::transaction(function () {
            $customer = $this->account('khachhang', 'Customer', 'Nguyễn Minh Thư');
            $this->account('admin', 'Admin', 'Nguyễn Minh Anh');
            foreach (['vanhanh'=>'operations','cskh'=>'support','ketoan'=>'accounting'] as $login=>$role) {
                $this->account($login, 'Staff', '', $role);
            }
            $now = CarbonImmutable::now('UTC');
            foreach (['Bus','Flight','Train'] as $i=>$type) {
                $states = ['Completed', $i===2?'Confirmed':'Completed', 'Confirmed',
                    $i===2?'Expired':'Cancelled', 'PendingConfirmation'];
                foreach ($states as $j=>$state) {
                    $code = 'TB2612'.($i+1).'0'.($j+1);
                    if (DB::table('DONDATVE')->where('MaTaiKhoan',$customer)->where('MaTraCuu',$code)->exists()) {
                        continue;
                    }
                    $this->order($customer,$code,$type,$state,$j,$now);
                }
            }
        });
    }

    private function account(string $login,string $role,string $name,string $staffRole=''): int
    {
        $email = $login.'@gmail.com';
        $password = $login.'123@';
        $row = DB::table('TAIKHOAN')->where('Email',$email)->lockForUpdate()->first();
        if (!$row) {
            $staff = [
                'operations'=>['Tr?n Tu?n Minh','?i?u h?nh','0900000196'],
                'support'=>['L? Th?y An','Ch?m s?c kh?ch h?ng','0900000197'],
                'accounting'=>['V? Ng?c H?','K? to?n','0900000198'],
            ];
            if ($staffRole) {
                [$name,$label,$phone] = $staff[$staffRole];
            }
            $fields = ['Email'=>$email,'HoTen'=>$name,'VaiTro'=>$role,'MatKhauHash'=>Hash::make($password)];
            if ($role==='Customer') {
                $fields['SoDienThoai']='0900000199';
                $fields['NgayTao']=now('UTC')->subDays(30);
            }
            if ($staffRole) $fields['SoDienThoai']=$phone;
            $id=DB::table('TAIKHOAN')->insertGetId($fields);
            if ($staffRole) {
                DB::table('NHANVIEN')->insert(['HoTen'=>$name,'Email'=>$email,'SoDienThoai'=>$phone,
                    'VaiTro'=>$label,'account_id'=>$id]);
                DB::table('travel_staff_roles')->insert(['account_id'=>$id,'role_code'=>$staffRole]);
            }
            return $id;
        }
        if (!$row || $row->VaiTro!==$role || $row->TrangThai!=='Active') {
            throw new RuntimeException("Unexpected account: $login");
        }
        if ($staffRole && !DB::table('NHANVIEN as n')->join('travel_staff_roles as r','r.account_id','=','n.account_id')
            ->where('n.account_id',$row->MaTaiKhoan)->where('n.Email',$email)->where('n.TrangThai','Active')
            ->where('r.role_code',$staffRole)->exists()) {
            throw new RuntimeException("Unexpected staff role: $login");
        }
        if (!Hash::check($password,$row->MatKhauHash)) {
            throw new RuntimeException("Existing account, password left unchanged: $login");
        }
        return $row->MaTaiKhoan;
    }

    private function order(int $owner,string $code,string $type,string $state,int $index,CarbonImmutable $now): void
    {
        $past = $state==='Completed';
        $paid = $past || $state==='Confirmed';
        $count = $index%2+1;
        $time = $past ? $now->subDays(14-$index) : ($index===4 ? $now : $now->subHours(8-$index));
        // Reproduce historical bookings on this connection only. Never change the server clock.
        DB::statement('SET SESSION timestamp = '.$time->timestamp);
        try {
            $query = DB::table('CHUYEN as c')->join('TUYEN as t','t.MaTuyen','=','c.MaTuyen')
                ->where('t.LoaiPhuongTien',$type)->where('t.HoatDong',1)->where('c.TrangThai','Scheduled')
                ->where('c.ThoiGianKhoiHanh','>',$now->addHour())->orderBy('c.ThoiGianKhoiHanh')->orderBy('c.MaChuyen')
                ->select('c.*','t.MaDiemDon','t.MaDiemTra');
            $out = (clone $query)->when($index===2 && $type==='Bus',fn($q)=>$q->where('c.MaTuyen','<>',8))->offset($index)->first() ?? throw new RuntimeException("No trip: $code");
            $legs = [$out];
            if ($index===2) {
                $legs[] = (clone $query)->where('t.MaDiemDon',$out->MaDiemTra)->where('t.MaDiemTra',$out->MaDiemDon)
                    ->where('c.ThoiGianKhoiHanh','>',CarbonImmutable::parse($out->ThoiGianDen,'UTC')->addDay())->first() ?? throw new RuntimeException("No trip: $code");
            }
            if ($past) {
                $start = $time->addDays(2+$index)->setTime(2,0);
                $duration = strtotime($out->ThoiGianDen)-strtotime($out->ThoiGianKhoiHanh);
                $original = $out->MaChuyen;
                $out->MaChuyen = DB::table('CHUYEN')->insertGetId([
                    'KyHieuChuyen'=>'CH-'.substr($code,2),'MaTuyen'=>$out->MaTuyen,'MaPhuongTien'=>$out->MaPhuongTien,
                    'ThoiGianKhoiHanh'=>$start,'ThoiGianDen'=>$start->addSeconds($duration),'GiaVe'=>$out->GiaVe,
                    'HanhLyXachTay'=>$out->HanhLyXachTay,'HanhLyKyGui'=>$out->HanhLyKyGui,'TrangThai'=>'Scheduled']);
                DB::insert('INSERT INTO GHETHEOCHUYEN (MaChuyen,MaGhe,PhuThu,MoBan) SELECT ?,MaGhe,PhuThu,MoBan FROM GHETHEOCHUYEN WHERE MaChuyen=?',[$out->MaChuyen,$original]);
            }
            $fare=$extra=0;
            foreach ($legs as $leg) {
                $leg->seats=DB::table('GHETHEOCHUYEN as g')->where('g.MaChuyen',$leg->MaChuyen)->where('g.MoBan',1)
                    ->whereNotExists(fn($q)=>$q->selectRaw('1')->from('CHITIETDATVE as d')->whereColumn('d.MaGhe','g.MaGhe')
                        ->whereColumn('d.MaChuyen','g.MaChuyen')->whereIn('d.TrangThai',['Held','Confirmed']))
                    ->orderBy('g.PhuThu')->orderBy('g.MaGhe')->limit($count)->lockForUpdate()->get();
                if ($leg->seats->count()!==$count) throw new RuntimeException("No seats: $code");
                $fare+=$count*$leg->GiaVe;
                $extra+=$leg->seats->sum('PhuThu');
            }
            $id=DB::table('DONDATVE')->insertGetId(['MaTraCuu'=>$code,'MaTaiKhoan'=>$owner,'LoaiPhuongTien'=>$type,
                'KieuHanhTrinh'=>count($legs)>1?'RoundTrip':'OneWay','TenLienHe'=>'Nguyễn Minh Thư',
                'EmailLienHe'=>'khachhang@gmail.com','DienThoaiLienHe'=>'0900000199','TienVe'=>$fare,'PhiBoSung'=>$extra]);
            foreach ($legs as $n=>$leg) {
                $leg->journey=DB::table('HANHTRINH')->insertGetId(['MaDon'=>$id,'MaChuyen'=>$leg->MaChuyen,'ChieuDi'=>$n?'Return':'Outbound']);
            }
            $people=[];
            foreach (array_slice(['Nguyễn Minh Thư','Trần Gia Huy'],0,$count) as $n=>$name) {
                $people[]=DB::table('HANHKHACH')->insertGetId(['MaDon'=>$id,'HoTen'=>$name,'NgaySinh'=>$n?'1999-02-14':'2000-06-12',
                    'QuocTich'=>'Việt Nam','LoaiGiayTo'=>'CCCD','GiayToMaHoa'=>Crypt::encryptString('00000000000'.($n+1))]);
            }
            $details=[];
            foreach ($legs as $leg) foreach ($people as $n=>$person) {
                $seat=$leg->seats[$n];
                $details[]=DB::table('CHITIETDATVE')->insertGetId(['MaDon'=>$id,'MaHanhTrinh'=>$leg->journey,
                    'MaHanhKhach'=>$person,'MaChuyen'=>$leg->MaChuyen,'MaGhe'=>$seat->MaGhe,'GiaVeLucDat'=>$leg->GiaVe,'PhuThuGhe'=>$seat->PhuThu]);
            }
            $payment=DB::table('THANHTOAN')->insertGetId(['MaDon'=>$id,'MaLanThu'=>(string)Str::uuid(),'SoTien'=>$fare+$extra,
                'PhuongThuc'=>['Card','BankTransfer','EWallet'][$index%3],'CongThanhToan'=>'LocalDemo']);
            if ($state==='PendingConfirmation') return;
            $changes=['TrangThai'=>$state==='Expired'?'Expired':'Failed'];
            if ($paid) $changes=['TrangThai'=>'Success','DaXacNhanDon'=>1,'NgayThanhToan'=>$time,'MaGiaoDich'=>'GD-'.$code];
            DB::table('THANHTOAN')->where('MaThanhToan',$payment)->update($changes);
            $order=DB::table('DONDATVE')->where('MaDon',$id);
            if (!$paid) {
                $order->update($state==='Expired'?['TrangThai'=>'Expired']:['TrangThai'=>'Cancelled','NgayHuy'=>$time,'LyDoHuy'=>'Thay đổi lịch trình']);
            }
            DB::table('CHITIETDATVE')->where('MaDon',$id)->update(['TrangThai'=>$paid?'Confirmed':'Released']);
            if ($paid) {
                $order->update(['TrangThai'=>'Confirmed']);
                foreach ($details as $n=>$detail) DB::table('VE')->insert(['MaChiTiet'=>$detail,'KyHieuVe'=>'VE-'.$code.'-'.$n]);
            }
            if ($past) {
                DB::statement('SET SESSION timestamp = DEFAULT');
                foreach (['Departed','Completed'] as $status) DB::table('CHUYEN')->where('MaChuyen',$out->MaChuyen)->update(['TrangThai'=>$status]);
                $order->update(['TrangThai'=>'Completed']);
                if ($index===0) DB::table('DANHGIA')->insert(['MaHanhTrinh'=>$out->journey,'SoSao'=>5,
                    'NoiDung'=>['Bus'=>'Xe sạch, đón đúng giờ.','Flight'=>'Làm thủ tục nhanh gọn.','Train'=>'Toa thoáng, nhân viên nhiệt tình.'][$type]]);
            }
        } finally {
            DB::statement('SET SESSION timestamp = DEFAULT');
        }
    }
}
