<?php

namespace App\Services;

use App\Support\DemoCatalogDefinition as Definition;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class DemoCatalogSeeder
{
    public function plan(int $days=30, ?array $only=null): array
    {
        if($days<1||$days>60)throw new InvalidArgumentException('Số ngày phải từ 1 đến 60.');
        $pairs=collect(Definition::pairs())->when($only!==null,fn($q)=>$q->whereIn('key',$only))->values()->all();
        $counts=[];foreach(['Flight','Bus','Train'] as $mode){$n=count(array_filter($pairs,fn($p)=>$p['mode']===$mode));$counts[$mode]=['pairs'=>$n,'routes'=>$n*2,'trips'=>$n*2*$days];}
        return ['days'=>$days,'places'=>count(Definition::places()),'pairs'=>$pairs,'counts'=>$counts,'trips'=>array_sum(array_column($counts,'trips'))];
    }

    public function seed(int $days=30, ?string $date=null, ?array $only=null, string $prefix='SMP', ?callable $progress=null): array
    {
        if(!app()->environment('local','testing'))throw new RuntimeException('Chỉ nạp dữ liệu mẫu trong môi trường local/testing.');
        if(!preg_match('/^[A-Z0-9]{2,8}$/',$prefix))throw new InvalidArgumentException('Tiền tố mẫu không hợp lệ.');
        $plan=$this->plan($days,$only);
        $start=$date?CarbonImmutable::createFromFormat('!Y-m-d',$date,'Asia/Ho_Chi_Minh'):\App\Support\TravelClock::today();
        if(!$start||($date&&$start->format('Y-m-d')!==$date)||$start->lt(\App\Support\TravelClock::today()))throw new InvalidArgumentException('Ngày bắt đầu phải hợp lệ và không trước hôm nay.');
        $lock=DB::selectOne('SELECT GET_LOCK(?,0) AS acquired',['travelbooking.catalog.'.$prefix]);
        if((int)$lock->acquired!==1)throw new RuntimeException('Một tiến trình nạp cùng bộ mẫu đang chạy.');
        $counts=array_fill_keys(['DIAPHUONG','DIEMDONTRA','NHACUNGCAP','DICHVUNHACUNGCAP','TUYEN','PHUONGTIEN','GHE','CHUYEN','GHETHEOCHUYEN'],0);
        try{return DB::transaction(function()use($plan,$start,$days,$prefix,$progress,&$counts){
            $places=[];$points=[];$providers=[];
            $find=function(string $table,array $key,array $values)use(&$counts){$row=DB::table($table)->where($key)->first();if($row)return $row;$id=DB::table($table)->insertGetId($key+$values);$counts[$table]++;return DB::table($table)->where($key)->first();};
            foreach(Definition::places() as $code=>[$city,$airport,$station]){
                $places[$code]=$find('DIAPHUONG',['TenDiaPhuong'=>$city],[])->MaDiaPhuong;
                $definitions=[];
                if($airport)$definitions['Flight']='Sân bay '.$airport;
                if($code!=='PQC')$definitions['Bus']=(DB::table('DIEMDONTRA')->where(['LoaiPhuongTien'=>'Bus','TenDiem'=>'Bến xe '.$city])->where('KyHieuDiem','<>',$prefix.'-'.$code.'-B')->exists()?'Bến xe khách ':'Bến xe ').$city;
                if($station)$definitions['Train']='Ga '.$station;
                foreach($definitions as $mode=>$name){$row=$find('DIEMDONTRA',['LoaiPhuongTien'=>$mode,'KyHieuDiem'=>$prefix.'-'.$code.'-'.$mode[0]],['TenDiem'=>$name,'MaDiaPhuong'=>$places[$code],'DiaChi'=>'Khu vực '.$city]);$points[$code][$mode]=$row->MaDiem;}
                if(in_array($code,['HAN','SGN','DAD','VCA','CXR','DLI'],true))$find('DIEMDONTRA',['LoaiPhuongTien'=>'Bus','KyHieuDiem'=>$prefix.'-'.$code.'-B2'],['TenDiem'=>'Bến xe trung tâm '.$city,'MaDiaPhuong'=>$places[$code],'DiaChi'=>'Trung tâm '.$city]);
            }
            foreach(Definition::providers() as $mode=>$names)foreach($names as $i=>$name){
                // Mã và số điện thoại nối tiếp 10 nhà cung cấp có sẵn trong presentation.sql.
                $order=['Flight'=>11,'Bus'=>14,'Train'=>18][$mode]+$i;
                $n=$find('NHACUNGCAP',['KyHieuNhaCungCap'=>$prefix==='SMP'?'NCC-0'.$order:$prefix.'-'.$mode[0].'-'.($i+1)],['TenNhaCungCap'=>$name,'SoDienThoai'=>'02812345'.$order,'MaDiaPhuong'=>$places[$i%2?'SGN':'HAN'],'HoatDong'=>1]);
                $providers[$mode][$i]=$n->MaNhaCungCap;
                if(!DB::table('DICHVUNHACUNGCAP')->where(['MaNhaCungCap'=>$n->MaNhaCungCap,'LoaiPhuongTien'=>$mode])->exists()){
                    DB::table('DICHVUNHACUNGCAP')->insert(['MaNhaCungCap'=>$n->MaNhaCungCap,'LoaiPhuongTien'=>$mode,'ChinhSach'=>'Xem điều kiện đổi, hủy và hành lý trước khi đặt vé.']);$counts['DICHVUNHACUNGCAP']++;
                }
            }
            $completed=0;
            foreach($plan['pairs'] as $index=>$pair)foreach([false,true] as $reverse){
                $a=$reverse?$pair['b']:$pair['a'];$b=$reverse?$pair['a']:$pair['b'];$mode=$pair['mode'];$supplier=$providers[$mode][$pair['provider']];
                $routeCode=$prefix.'-'.$pair['key'].($reverse?'R':'O');
                $route=$find('TUYEN',['KyHieuTuyen'=>$routeCode],['TenTuyen'=>Definition::places()[$a][0].' → '.Definition::places()[$b][0].' · '.$pair['variant'],
                    'MaNhaCungCap'=>$supplier,'LoaiPhuongTien'=>$mode,'MaDiemDon'=>$points[$a][$mode],'MaDiemTra'=>$points[$b][$mode],
                    'KhoangCachKm'=>$pair['km'],'ThoiGianDuKien'=>$pair['minutes'],'HoatDong'=>1]);
                if($route->MaNhaCungCap!=$supplier||$route->LoaiPhuongTien!==$mode||$route->MaDiemDon!=$points[$a][$mode]||$route->MaDiemTra!=$points[$b][$mode])throw new RuntimeException('Tuyến mẫu '.$routeCode.' đã được thay đổi cấu hình. Không tự ghi đè.');
                $cycles=max(1,(int)ceil(($pair['minutes']+180)/1440));$fleet=[];
                for($cycle=0;$cycle<$cycles;$cycle++){
                    $vehicle=$find('PHUONGTIEN',['MaNhaCungCap'=>$supplier,'KyHieuPhuongTien'=>$routeCode.'-V'.($cycle+1)],['LoaiPhuongTien'=>$mode,'KieuPhuongTien'=>$this->vehicleLabel($pair['variant']),'HoatDong'=>1]);
                    $this->seats($vehicle->MaPhuongTien,$pair['variant'],$counts);
                    $fleet[]=['vehicle'=>$vehicle->MaPhuongTien,'seats'=>DB::table('GHE')->where('MaPhuongTien',$vehicle->MaPhuongTien)->orderBy('MaGhe')->get()];
                }
                for($day=0;$day<$days;$day++){
                    $date=$start->addDays($day);$code=$routeCode.'-'.$date->format('Ymd');
                    // An absolute day keeps fleet rotation stable when tomorrow's seed window shifts.
                    $unit=$fleet[((int)floor($date->timestamp/86400))%$cycles];
                    $hour=$pair[$reverse?'returnHour':'hour']??[6,8,10,13,16,18,20,22][($index+($reverse?2:0))%8];
                    $departure=$date->setTime($hour,($index%2)*30);
                    $trip=DB::table('CHUYEN')->where('KyHieuChuyen',$code)->first();
                    if(!$trip){
                        $factor=($date->isWeekend()?110:100)+(($index+$day)%3)*3;
                        $id=DB::table('CHUYEN')->insertGetId(['KyHieuChuyen'=>$code,'MaTuyen'=>$route->MaTuyen,'MaPhuongTien'=>$unit['vehicle'],
                            'ThoiGianKhoiHanh'=>$departure->utc()->toDateTimeString(),'ThoiGianDen'=>$departure->addMinutes($pair['minutes'])->utc()->toDateTimeString(),
                            'GiaVe'=>(int)(ceil($pair['fare']*$factor/100/1000)*1000),'HanhLyXachTay'=>$mode==='Flight'?7:10,'HanhLyKyGui'=>$mode==='Flight'?23:20,'TrangThai'=>'Scheduled']);$counts['CHUYEN']++;
                        $trip=DB::table('CHUYEN')->where('MaChuyen',$id)->first();
                    }
                    if((int)$trip->MaTuyen!==(int)$route->MaTuyen||(int)$trip->MaPhuongTien!==(int)$unit['vehicle'])throw new RuntimeException('Chuyến mẫu '.$code.' đã đổi cấu hình. Không tự ghi đè.');
                    $existing=DB::table('GHETHEOCHUYEN')->where('MaChuyen',$trip->MaChuyen)->pluck('MaGhe')->flip();$rows=[];
                    foreach($unit['seats'] as $position=>$seat){if($existing->has($seat->MaGhe))continue;$open=(($position+$day+$index)%19)!==18;
                        // Closed-sale demo scenarios, without inserting fake bookings or payments.
                        if($pair['key']==='BX01'&&$date->day%7===5)$open=$position<4;
                        if($pair['key']==='T20'&&$date->day%11===5)$open=false;
                        $rows[]=['MaChuyen'=>$trip->MaChuyen,'MaGhe'=>$seat->MaGhe,'PhuThu'=>$this->extra($seat),'MoBan'=>$open];}
                    foreach(array_chunk($rows,250) as $chunk)DB::table('GHETHEOCHUYEN')->insert($chunk);
                    $counts['GHETHEOCHUYEN']+=count($rows);
                }
                $completed++;if($progress)$progress($completed,count($plan['pairs'])*2,$routeCode,$counts);
            }
            return ['start'=>$start->toDateString(),'end'=>$start->addDays($days-1)->toDateString(),'inserted'=>$counts,'planned_trips'=>$plan['trips']];
        });}finally{DB::selectOne('SELECT RELEASE_LOCK(?) AS released',['travelbooking.catalog.'.$prefix]);}
    }

    private function vehicleLabel(string $variant): string
    {
        return ['Air'=>'Máy bay 120 ghế','Standard'=>'Xe ghế ngồi 45 chỗ','Sleeper'=>'Xe giường nằm 34 chỗ','Limousine'=>'Limousine 9 chỗ','Rail'=>'Tàu 8 toa'][ $variant ];
    }

    private function seats(int $vehicle,string $variant,array &$counts): void
    {
        $rows=[];$add=function($label,$class,$coach,$row,$column)use(&$rows,$vehicle){$rows[]=['MaPhuongTien'=>$vehicle,'KyHieuGhe'=>$label,'LoaiGhe'=>$class,'KhoangToa'=>$coach,'SoHang'=>$row,'KyHieuCot'=>$column];};
        if($variant==='Air')for($r=1;$r<=20;$r++)foreach(str_split('ABCDEF') as $col)$add($r.$col,$r<=2?'Business':($r<=4?'PremiumEconomy':'Economy'),'',$r,$col);
        elseif($variant==='Rail')for($coach=1;$coach<=8;$coach++){
            $class=$coach<=4?'SoftSeat':($coach<=6?'Sleeper4':'Sleeper6');$n=$coach<=4?32:($coach<=6?16:24);
            for($i=1;$i<=$n;$i++)$add(str_pad($i,2,'0',STR_PAD_LEFT),$class,(string)$coach,(int)ceil($i/4),'ABCD'[($i-1)%4]);
        }elseif($variant==='Limousine'){
            foreach([1,1,2,2,3,3,4,4,4] as $i=>$line){
                $add(sprintf('%02d',$i+1),$variant,'',$line,'BCACACABC'[$i]);
            }
        }else{$n=['Standard'=>45,'Sleeper'=>34][$variant];for($i=1;$i<=$n;$i++)$add(str_pad($i,2,'0',STR_PAD_LEFT),$variant,'',(int)ceil($i/4),'ABCD'[($i-1)%4]);}
        $existing=DB::table('GHE')->where('MaPhuongTien',$vehicle)->get(['KyHieuGhe','KhoangToa'])->mapWithKeys(fn($s)=>[$s->KhoangToa.'|'.$s->KyHieuGhe=>true]);
        $rows=array_values(array_filter($rows,fn($s)=>!$existing->has($s['KhoangToa'].'|'.$s['KyHieuGhe'])));
        foreach(array_chunk($rows,250) as $chunk)DB::table('GHE')->insert($chunk);$counts['GHE']+=count($rows);
    }

    private function extra(object $seat): int
    {
        $base=['Business'=>650000,'PremiumEconomy'=>220000,'Economy'=>0,'Standard'=>0,'Sleeper'=>0,'Limousine'=>0,'SoftSeat'=>0,'Sleeper4'=>180000,'Sleeper6'=>110000][$seat->LoaiGhe]??0;
        if(in_array($seat->LoaiGhe,['Economy','PremiumEconomy','Business'],true))return $base+(in_array($seat->KyHieuCot,['A','F'],true)?30000:20000);
        return $base+(in_array($seat->KyHieuCot,['A','D'],true)?10000:0);
    }
}
