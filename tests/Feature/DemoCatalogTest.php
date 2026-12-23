<?php

namespace Tests\Feature;

use App\Services\DemoCatalogSeeder;
use App\Support\DemoCatalogDefinition;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\TravelFixture;
use Tests\TestCase;

class DemoCatalogTest extends TestCase
{
    use DatabaseTransactions,TravelFixture;

    public function test_plan_covers_destinations_modes_and_thirty_days_without_writes(): void
    {
        $before=DB::table('CHUYEN')->count();$plan=app(DemoCatalogSeeder::class)->plan();
        $this->assertSame(38,$plan['places']);$this->assertSame(6120,$plan['trips']);
        foreach(['Flight','Bus','Train'] as $mode)$this->assertGreaterThan(0,$plan['counts'][$mode]['trips']);
        $this->assertSame($before,DB::table('CHUYEN')->count());
        foreach(DemoCatalogDefinition::pairs() as $pair){$points=DemoCatalogDefinition::places();
            if($pair['mode']==='Flight'){$this->assertNotNull($points[$pair['a']][1]);$this->assertNotNull($points[$pair['b']][1]);}
            if($pair['mode']==='Train'){$this->assertNotNull($points[$pair['a']][2]);$this->assertNotNull($points[$pair['b']][2]);}
            if($pair['mode']==='Bus'){$this->assertNotSame('PQC',$pair['a']);$this->assertNotSame('PQC',$pair['b']);}
        }
    }

    public function test_seed_is_repeatable_preserves_edits_and_does_not_create_accounts_or_orders(): void
    {
        $prefix='TS'.strtoupper(Str::random(4));$date=now('Asia/Ho_Chi_Minh')->addDays(2)->format('Y-m-d');
        $accounts=DB::table('TAIKHOAN')->count();$orders=DB::table('DONDATVE')->count();
        $service=app(DemoCatalogSeeder::class);$first=$service->seed(1,$date,['A01'],$prefix);
        $this->assertSame(2,$first['inserted']['CHUYEN']);$this->assertSame(240,$first['inserted']['GHETHEOCHUYEN']);
        $trips=DB::table('CHUYEN')->where('KyHieuChuyen','like',$prefix.'-%')->get();
        foreach($trips as $trip){
            $business=DB::table('GHETHEOCHUYEN as s')->join('GHE as g','g.MaGhe','=','s.MaGhe')->where('s.MaChuyen',$trip->MaChuyen)->where('g.LoaiGhe','Business')->where('s.MoBan',1)->count();$this->assertGreaterThanOrEqual(9,$business);
        }
        $trip=$trips->first();DB::table('CHUYEN')->where('MaChuyen',$trip->MaChuyen)->update(['GiaVe'=>999000]);
        $seat=DB::table('GHETHEOCHUYEN')->where('MaChuyen',$trip->MaChuyen)->where('MoBan',1)->first();
        DB::table('GHETHEOCHUYEN')->where('MaChuyen',$trip->MaChuyen)->where('MaGhe',$seat->MaGhe)->update(['MoBan'=>0]);
        $second=$service->seed(1,$date,['A01'],$prefix);$this->assertSame(0,array_sum($second['inserted']));
        $this->assertEquals(999000,DB::table('CHUYEN')->where('MaChuyen',$trip->MaChuyen)->value('GiaVe'));
        $this->assertEquals(0,DB::table('GHETHEOCHUYEN')->where('MaChuyen',$trip->MaChuyen)->where('MaGhe',$seat->MaGhe)->value('MoBan'));
        $this->assertSame($accounts,DB::table('TAIKHOAN')->count());$this->assertSame($orders,DB::table('DONDATVE')->count());
    }

    public function test_long_train_timetable_has_no_overlapping_vehicle_runs(): void
    {
        $prefix='TT'.strtoupper(Str::random(4));$service=app(DemoCatalogSeeder::class);
        $result=$service->seed(3,now('Asia/Ho_Chi_Minh')->addDays(3)->format('Y-m-d'),['T01'],$prefix);
        $this->assertSame(6,$result['inserted']['CHUYEN']);$this->assertSame(1248,$result['inserted']['GHETHEOCHUYEN']);
        $next=$service->seed(3,now('Asia/Ho_Chi_Minh')->addDays(4)->format('Y-m-d'),['T01'],$prefix);
        $this->assertSame(2,$next['inserted']['CHUYEN']);$this->assertSame(0,$next['inserted']['PHUONGTIEN']);
        $trips=DB::table('CHUYEN')->where('KyHieuChuyen','like',$prefix.'-%')->orderBy('ThoiGianKhoiHanh')->get()->groupBy('MaPhuongTien');
        foreach($trips as $runs){$previous=null;foreach($runs as $trip){if($previous)$this->assertGreaterThanOrEqual($previous->ThoiGianDen,$trip->ThoiGianKhoiHanh);$previous=$trip;}}
    }

    public function test_admin_patch_saves_only_changed_database_rows_and_supports_multi_day_arrival(): void
    {
        $fixture=$this->travelFixture();$admin=$this->accountFixture();$admin->forceFill(['VaiTro'=>'Admin'])->save();$this->actingAs($admin, 'travel');
        $boot=$this->get('/quan-ly-tuyen')->assertOk()->viewData('transportBoot');
        $id=DB::table('CHUYEN')->where('MaChuyen',$fixture['trips'][0])->value('MaTuyen');
        $row=collect($boot['rows'])->firstWhere('id',(string)$id);$row['note']='Sửa một dòng qua database chung';
        $this->postJson(route('transport-routes.save'),['version'=>$boot['version'],'changes'=>[$row],'removed'=>[]])->assertOk();
        $this->assertSame($row['note'],DB::table('TUYEN')->where('MaTuyen',$id)->value('GhiChu'));
        $trip=DB::table('CHUYEN')->where('MaChuyen',$fixture['trips'][0])->first();$end=CarbonImmutable::parse($trip->ThoiGianKhoiHanh,'UTC')->addHours(38);
        DB::table('CHUYEN')->where('MaChuyen',$trip->MaChuyen)->update(['ThoiGianDen'=>$end->toDateTimeString()]);
        $boot=$this->get('/quan-ly-chuyen')->assertOk()->viewData('transportBoot');
        $row=collect($boot['rows'])->firstWhere('code',$trip->KyHieuChuyen);$this->assertSame($end->setTimezone('Asia/Ho_Chi_Minh')->toDateString(),$row['arrivalDate']);$row['price']=610000;
        $this->postJson(route('transport-trips.save'),['version'=>$boot['version'],'changes'=>[$row],'removed'=>[]])->assertOk();
        $saved=DB::table('CHUYEN')->where('MaChuyen',$trip->MaChuyen)->first();$this->assertEquals(610000,$saved->GiaVe);$this->assertSame($end->toDateTimeString(),$saved->ThoiGianDen);
        $this->postJson(route('transport-trips.save'),['version'=>$boot['version'],'changes'=>[$row],'removed'=>[]])->assertUnprocessable();
    }
    public function test_search_uses_vietnam_days_and_selected_class_prices_even_when_app_timezone_is_utc(): void
    {
        config(['app.timezone'=>'UTC']);
        $fixture=$this->travelFixture();
        $date=CarbonImmutable::now('Asia/Ho_Chi_Minh')->addDays(7)->startOfDay();
        $departure=$date->setTime(0,30);
        DB::table('CHUYEN')->where('MaChuyen',$fixture['trips'][0])->update(['ThoiGianKhoiHanh'=>$departure->utc()->toDateTimeString(),'ThoiGianDen'=>$departure->addHours(2)->utc()->toDateTimeString()]);
        $route=DB::table('CHUYEN as c')->join('TUYEN as t','t.MaTuyen','=','c.MaTuyen')->where('c.MaChuyen',$fixture['trips'][0])->first(['t.MaDiemDon','t.MaDiemTra']);
        $origin=DB::table('DIEMDONTRA')->where('MaDiem',$route->MaDiemDon)->value('MaDiaPhuong');
        $destination=DB::table('DIEMDONTRA')->where('MaDiem',$route->MaDiemTra)->value('MaDiaPhuong');
        $params=['di'=>$origin,'den'=>$destination,'ngay'=>$date->toDateString(),'khach'=>1,'loai_ghe'=>'Standard'];
        $response=$this->getJson('/tim-chuyen/xe-khach/du-lieu?'.http_build_query($params))->assertOk()
            ->assertJsonPath('chuyen.0.id',$fixture['trips'][0])->assertJsonPath('chuyen.0.ngay_di',$date->toDateString())
            ->assertJsonPath('chuyen.0.gio_di','00:30')->assertJsonPath('chuyen.0.gio_den','02:30')
            ->assertJsonPath('chuyen.0.gia',520000)->assertJsonPath('dai_gia.min',520000)->assertJsonPath('dai_gia.max',520000);
        $this->assertSame(520000,collect($response->json('ngay_thanh'))->firstWhere('ngay',$date->toDateString())['gia']);
        $late=$date->setTime(23,30);
        DB::table('CHUYEN')->where('MaChuyen',$fixture['trips'][0])->update(['ThoiGianKhoiHanh'=>$late->utc()->toDateTimeString(),'ThoiGianDen'=>$late->addHours(2)->utc()->toDateTimeString()]);
        $this->getJson('/tim-chuyen/xe-khach/du-lieu?'.http_build_query($params))->assertOk()->assertJsonPath('chuyen.0.gio_di','23:30')->assertJsonPath('chuyen.0.ngay_den',$date->addDay()->toDateString());
        $this->getJson('/tim-chuyen/xe-khach/du-lieu?'.http_build_query(['di'=>$destination,'den'=>$origin,'ngay'=>$date->toDateString(),'khach'=>1,'chuyen_di'=>$fixture['trips'][0]]))
            ->assertOk()->assertJsonPath('min_ngay',$date->addDay()->toDateString())->assertJsonPath('ngay',$date->addDay()->toDateString());
    }

}
