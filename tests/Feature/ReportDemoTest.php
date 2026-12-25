<?php

namespace Tests\Feature;

use App\Services\BookingService;
use App\Services\Catalog;
use App\Services\DemoCatalogSeeder;
use App\Support\DemoCatalogDefinition;
use App\Support\TravelClock;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\TravelFixture;
use Tests\TestCase;

class ReportDemoTest extends TestCase
{
    use DatabaseTransactions, TravelFixture;

    private function localDemo(): void
    {
        $this->app['env']='local';
        config(['travel_demo.enabled'=>true,'travel_demo.date'=>'2026-12-25']);
    }

    public function test_presentation_clock_is_local_only_and_does_not_replace_real_time(): void
    {
        $real=now('UTC')->toDateString();$this->localDemo();
        $this->assertTrue(TravelClock::isDemo());
        $this->assertSame('2026-12-25',TravelClock::today()->toDateString());
        $this->assertSame(max('2026-12-24 17:00:00',now('UTC')->toDateTimeString()),TravelClock::nowUtc()->toDateTimeString());
        $this->assertSame($real,now('UTC')->toDateString());
        foreach(['production','testing']as$env){$this->app['env']=$env;$this->assertFalse(TravelClock::isDemo());$this->assertSame(now('Asia/Ho_Chi_Minh')->toDateString(),TravelClock::today()->toDateString());}
    }

    public function test_presentation_clock_never_offers_departures_before_real_database_time(): void
    {
        $this->localDemo();
        try {
            \Carbon\Carbon::setTestNow('2026-12-26 10:00:00 UTC');
            CarbonImmutable::setTestNow('2026-12-26 10:00:00 UTC');
            $this->assertSame('2026-12-25',TravelClock::today()->toDateString());
            $this->assertSame('2026-12-26 10:00:00',TravelClock::nowUtc()->toDateTimeString());
        } finally { \Carbon\Carbon::setTestNow();CarbonImmutable::setTestNow(); }
    }
    public function test_invalid_or_disabled_demo_date_falls_back_to_real_date(): void
    {
        $this->localDemo();config(['travel_demo.date'=>'2026-02-31']);$this->assertFalse(TravelClock::isDemo());
        config(['travel_demo.date'=>'2026-12-25','travel_demo.enabled'=>false]);$this->assertFalse(TravelClock::isDemo());
        $this->assertSame(now('Asia/Ho_Chi_Minh')->toDateString(),TravelClock::today()->toDateString());
    }

    public function test_home_and_search_use_report_day_and_validate_the_same_boundary(): void
    {
        $this->localDemo();
        $this->get('/')->assertOk()->assertSee('value="2026-12-25"',false)->assertSee('value="2026-12-28"',false);
        $query=['service'=>'flight','trip'=>'roundtrip','from'=>'Hà Nội','to'=>'Thành phố Hồ Chí Minh','depart'=>'2026-12-24','return'=>'2026-12-28','passengers'=>6,'seat'=>'Thương gia'];
        $this->get('/tim-chuyen?'.http_build_query($query))->assertSessionHasErrors('depart');
        $query['depart']='2026-12-25';$response=$this->get('/tim-chuyen?'.http_build_query($query))->assertRedirect();
        $this->assertStringContainsString('ngay=2026-12-25',$response->headers->get('Location'));
        $boot=$this->get('/tim-chuyen/may-bay')->assertOk()->viewData('boot');$this->assertSame('2026-12-25',$boot['today']);$this->assertSame('2026-12-25',$boot['init']['ngay']);
    }

    public function test_expanded_plan_respects_unique_supplier_routes_and_has_three_modes(): void
    {
        $plan=app(DemoCatalogSeeder::class)->plan(45);$this->assertSame(9180,$plan['trips']);$this->assertSame(38,$plan['places']);
        $keys=[];$routes=[];
        foreach(DemoCatalogDefinition::pairs()as$p){$this->assertArrayNotHasKey($p['key'],$keys);$keys[$p['key']]=true;foreach([[$p['a'],$p['b']],[$p['b'],$p['a']]]as[$a,$b]){$key=implode('|',[$p['mode'],$p['provider'],$a,$b]);$this->assertArrayNotHasKey($key,$routes);$routes[$key]=true;}}
        $this->assertCount(204,$routes);
    }

    public function test_filtered_train_metadata_prices_counts_and_calendar_use_the_same_class(): void
    {
        $prefix='RC'.strtoupper(Str::random(4));$date=now('Asia/Ho_Chi_Minh')->addDays(7)->toDateString();
        app(DemoCatalogSeeder::class)->seed(1,$date,['T01'],$prefix);
        $t=DB::table('CHUYEN')->where('KyHieuChuyen',$prefix.'-T01O-'.str_replace('-','',$date))->first();
        $trip=app(Catalog::class)->tripQuery()->where('c.MaChuyen',$t->MaChuyen)->first();
        $places=DB::table('DIEMDONTRA')->whereIn('MaDiem',[$trip->MaDiemDon,$trip->MaDiemTra])->pluck('MaDiaPhuong','MaDiem');
        $q=['di'=>$places[$trip->MaDiemDon],'den'=>$places[$trip->MaDiemTra],'ngay'=>$date,'q'=>$t->KyHieuChuyen,'khach'=>6];
        $all=$this->getJson('/tim-chuyen/tau-hoa/du-lieu?'.http_build_query($q))->assertOk()->json('chuyen.0');$this->assertCount(3,$all['hang']);
        $filtered=$this->getJson('/tim-chuyen/tau-hoa/du-lieu?'.http_build_query($q+['loai_ghe'=>'Sleeper4']))->assertOk();$row=$filtered->json('chuyen.0');
        $this->assertCount(1,$row['hang']);$this->assertSame('Giường nằm khoang 4',$row['hang'][0]['ten']);$this->assertSame('Sleeper4',$row['hang'][0]['ma']);
        $this->assertSame($row['con_cho'],$row['hang'][0]['con']);$this->assertSame($row['gia'],$row['hang'][0]['gia']);$this->assertLessThan($all['con_cho'],$row['con_cho']);
        $this->assertSame($row['gia'],collect($filtered->json('ngay_thanh'))->firstWhere('ngay',$date)['gia']);
        $this->getJson('/tim-chuyen/tau-hoa/du-lieu?'.http_build_query($q+['loai_ghe'=>'Sleeper4','loai_cho'=>['SoftSeat']]))->assertOk()->assertJsonPath('tong',0);
    }

    public function test_demo_trip_eligibility_and_real_hold_expiration_are_separate(): void
    {
        $f=$this->travelFixture();$this->localDemo();$service=app(BookingService::class);
        DB::table('CHUYEN')->where('MaChuyen',$f['trips'][0])->update(['ThoiGianKhoiHanh'=>'2026-12-24 03:00:00','ThoiGianDen'=>'2026-12-24 05:00:00']);
        try{$service->create($this->bookingData($f),null);$this->fail('A trip before the presentation date was accepted.');}catch(ValidationException $e){$this->assertArrayHasKey('booking',$e->errors());}
        DB::table('CHUYEN')->where('MaChuyen',$f['trips'][0])->update(['ThoiGianKhoiHanh'=>'2026-12-25 16:00:00','ThoiGianDen'=>'2026-12-25 18:00:00']);
        $id=$service->create($this->bookingData($f),null);$service->expire();$this->assertSame('PendingConfirmation',DB::table('DONDATVE')->where('MaDon',$id)->value('TrangThai'));
        $expiry=DB::table('CHITIETDATVE')->where('MaDon',$id)->value('HetHanGiuGhe');$dbNow=DB::selectOne('SELECT UTC_TIMESTAMP() AS t')->t;
        $seconds=CarbonImmutable::parse($dbNow,'UTC')->diffInSeconds(CarbonImmutable::parse($expiry,'UTC'));$this->assertGreaterThan(0,$seconds);$this->assertLessThanOrEqual(1800,$seconds);
        $trip=app(Catalog::class)->tripQuery()->where('c.MaChuyen',$f['trips'][0])->first();
        $places=DB::table('DIEMDONTRA')->whereIn('MaDiem',[$trip->MaDiemDon,$trip->MaDiemTra])->pluck('MaDiaPhuong','MaDiem');
        $q=['di'=>$places[$trip->MaDiemDon],'den'=>$places[$trip->MaDiemTra],'ngay'=>'2026-12-25','khach'=>1,'q'=>$trip->KyHieuChuyen];
        $this->getJson('/tim-chuyen/xe-khach/du-lieu?'.http_build_query($q))->assertOk()->assertJsonPath('chuyen.0.con_cho',1);
    }

    public function test_service_tabs_preserve_itinerary_but_do_not_reuse_an_invalid_location(): void
    {
        $f=$this->travelFixture();$t=app(Catalog::class)->tripQuery()->where('c.MaChuyen',$f['trips'][0])->first();
        $places=DB::table('DIEMDONTRA')->whereIn('MaDiem',[$t->MaDiemDon,$t->MaDiemTra])->pluck('MaDiaPhuong','MaDiem');
        $q=['di'=>$places[$t->MaDiemDon],'den'=>$places[$t->MaDiemTra],'ngay'=>substr($t->ThoiGianKhoiHanh,0,10),'ngay_ve'=>substr($t->ThoiGianKhoiHanh,0,10),'khach'=>6,'chuyen'=>'khu-hoi'];
        $response=$this->get('/tim-chuyen/xe-khach?'.http_build_query($q))->assertOk();foreach($response->viewData('tabs')as$tab){parse_str(parse_url($tab['href'],PHP_URL_QUERY),$params);$this->assertSame('6',$params['khach']);$this->assertSame('khu-hoi',$params['chuyen']);$this->assertArrayNotHasKey('hang',$params);}
        $boot=$this->get('/tim-chuyen/may-bay?'.http_build_query($q))->assertOk()->viewData('boot');$this->assertSame('',$boot['init']['di']);$this->assertSame('',$boot['init']['den']);$this->assertSame(6,$boot['init']['khach']);
    }
}
