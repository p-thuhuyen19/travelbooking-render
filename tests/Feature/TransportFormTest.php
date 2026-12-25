<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\TravelFixture;
use Tests\TestCase;

class TransportFormTest extends TestCase
{
    use DatabaseTransactions,TravelFixture;

    private function admin(): array
    {
        $fixture=$this->travelFixture();$admin=$this->accountFixture();$admin->forceFill(['VaiTro'=>'Admin'])->save();$this->actingAs($admin,'travel');
        return $fixture;
    }

    private function trip(array $row,array $change=[]): \Illuminate\Testing\TestResponse
    {
        $boot=$this->get('/quan-ly-chuyen')->assertOk()->viewData('transportBoot');
        return $this->postJson(route('transport-trips.save'),['version'=>$boot['version'],'changes'=>[$change+$row],'removed'=>[]]);
    }

    public function test_trip_picks_any_vehicle_and_adds_missing_route(): void
    {
        $f=$this->admin();$key=$f['key'];
        $boot=$this->get('/quan-ly-chuyen')->assertOk()->viewData('transportBoot');
        $old=collect($boot['routes'])->firstWhere('code',$key.'0');
        $other=DB::table('NHACUNGCAP')->insertGetId(['KyHieuNhaCungCap'=>$key.'B','TenNhaCungCap'=>'Nhà xe khác '.$key]);
        DB::table('DICHVUNHACUNGCAP')->insert(['MaNhaCungCap'=>$other,'LoaiPhuongTien'=>'Bus']);
        $vehicle=DB::table('PHUONGTIEN')->insertGetId(['KyHieuPhuongTien'=>'XE'.$key,'MaNhaCungCap'=>$other,'LoaiPhuongTien'=>'Bus','KieuPhuongTien'=>'Ghế ngồi']);
        DB::table('GHE')->insert(['MaPhuongTien'=>$vehicle,'KyHieuGhe'=>'1A','LoaiGhe'=>'Standard']);
        $day=now('Asia/Ho_Chi_Minh')->addDays(20)->toDateString();
        $row=['code'=>'N'.$key,'routeCode'=>'','origin'=>$old['origin'],'destination'=>$old['destination'],'pickup'=>$old['pickup'],'dropoff'=>$old['dropoff'],'service'=>'Bus',
            'supplier'=>'Nhà xe khác '.$key,'plate'=>'XE'.$key,'date'=>$day,'depart'=>'08:00','arrive'=>'10:30','arrivalDate'=>$day,'nextDay'=>false,'status'=>'Scheduled','price'=>200000];
        $this->trip($row)->assertOk();
        $trip=DB::table('CHUYEN')->where('KyHieuChuyen','N'.$key)->first();$route=DB::table('TUYEN')->where('MaTuyen',$trip->MaTuyen)->first();
        $this->assertSame([$other,150],[(int)$route->MaNhaCungCap,(int)$route->ThoiGianDuKien]);
        // Xe bận, giờ ngược và xe sai nhà cung cấp đều báo rõ lý do; tuyến đã có thì dùng lại.
        $this->trip($row,['code'=>'M'.$key,'depart'=>'09:00'])->assertUnprocessable()->assertSee('N'.$key);
        $this->trip($row,['code'=>'M'.$key,'depart'=>'11:00'])->assertUnprocessable()->assertJsonFragment(['Giờ đến phải sau giờ đi. Nếu chuyến chạy qua đêm, chọn ngày đến là ngày hôm sau.']);
        $this->trip($row,['code'=>'M'.$key,'depart'=>'11:00','arrive'=>'13:00'])->assertOk();
        $this->assertSame(1,DB::table('TUYEN')->where('MaNhaCungCap',$other)->count());
        $this->trip($row,['code'=>'K'.$key,'date'=>'2020-01-01','arrivalDate'=>'2020-01-01'])->assertUnprocessable();
    }

    public function test_route_form_offers_declared_choices_and_names_the_wrong_field(): void
    {
        $f=$this->admin();$boot=$this->get('/quan-ly-tuyen')->assertOk()->viewData('transportBoot');
        $row=collect($boot['rows'])->firstWhere('code',$f['key'].'0');
        $this->assertContains($row['id'],$boot['locked']);
        $this->assertTrue(collect($boot['points'])->contains(fn($p)=>$p->city===$row['origin']&&$p->service==='Bus'));
        $send=fn($r)=>$this->postJson(route('transport-routes.save'),['version'=>$boot['version'],'changes'=>[$r],'removed'=>[]])->assertUnprocessable()->json('errors.transport.0');
        $new=['id'=>'moi','code'=>'R'.$f['key']]+$row;
        $this->assertStringContainsString('đã có tuyến '.$row['code'],$send($new));
        $this->assertStringContainsString('Điểm đón "Bến lạ"',$send(['pickup'=>'Bến lạ']+$new));
        $this->assertStringContainsString('chưa khai báo dịch vụ',$send(['service'=>'Train']+$new));
        $this->assertStringContainsString('phải khác nhau',$send(['destination'=>$new['origin']]+$new));
    }

    public function test_distance_and_time_follow_the_chosen_places(): void
    {
        $route=fn($a,$b,$km,$m)=>['service'=>'Bus','origin'=>$a,'destination'=>$b,'distance'=>$km,'duration'=>$m];
        $cities=['Cần Thơ','Thành phố Hồ Chí Minh','Đà Nẵng','Vinh','Đồng Hới','Huế','Hà Nội','Phú Quốc'];
        $points=[];foreach($cities as $city)foreach(['Bus','Flight'] as $mode)$points[]=['city'=>$city,'service'=>$mode];
        $all=\App\Support\RouteEstimate::all([$route('Cần Thơ','Thành phố Hồ Chí Minh',170,240),$route('Đà Nẵng','Thành phố Hồ Chí Minh',960,1140),$route('Hà Nội','Đà Nẵng',770,960)],$points);
        $this->assertSame([170,240,true],$all['Bus']['Thành phố Hồ Chí Minh|Cần Thơ']);
        $this->assertSame([1130,1380,false],$all['Bus']['Cần Thơ|Đà Nẵng']);
        $this->assertEqualsWithDelta(370,$all['Bus']['Vinh|Huế'][0],60);
        $this->assertArrayNotHasKey('Cần Thơ|Phú Quốc',$all['Bus']);
        $this->assertEqualsWithDelta(130,$all['Flight']['Hà Nội|Thành phố Hồ Chí Minh'][1],10);
    }
}
