<?php
namespace Tests\Feature;
use Tests\TestCase;
use Tests\Concerns\TravelFixture;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

class PortalPageTest extends TestCase
{
    use DatabaseTransactions, TravelFixture;
    public function test_pages_use_database_and_live_endpoint_reflects_updates(): void
    {
        $f=$this->travelFixture();
        $this->get('/')->assertOk()->assertSee('Điểm A '.$f['key']);
        $this->get('/kham-pha')->assertOk()->assertSee('Điểm A '.$f['key']);
        DB::table('DIAPHUONG')->where('TenDiaPhuong','Điểm A '.$f['key'])->update(['TenDiaPhuong'=>'Cập nhật '.$f['key']]);
        $this->getJson('/du-lieu-truc-tiep')->assertOk()->assertJsonPath('cities.bus.0',DB::table('DIAPHUONG as d')->join('DIEMDONTRA as p','p.MaDiaPhuong','=','d.MaDiaPhuong')->where('p.LoaiPhuongTien','Bus')->orderBy('d.TenDiaPhuong')->value('TenDiaPhuong'));
        $this->assertStringContainsString('Cập nhật '.$f['key'],$this->getJson('/du-lieu-truc-tiep')->json('regions.destinations'));
        $this->get('/uu-dai')->assertOk()->assertDontSee('Hạn mẫu 30/11/2026');
    }
    public function test_search_returns_database_prices_and_validates_dates(): void
    {
        $f=$this->travelFixture();$trip=DB::table('CHUYEN')->where('MaChuyen',$f['trips'][0])->first();
        $query=['service'=>'bus','trip'=>'oneway','from'=>'Điểm A '.$f['key'],'to'=>'Điểm B '.$f['key'],
            'depart'=>\Carbon\CarbonImmutable::parse($trip->ThoiGianKhoiHanh,'UTC')->setTimezone('Asia/Ho_Chi_Minh')->toDateString(),'passengers'=>1,'seat'=>'Ghế ngồi'];
        $response=$this->get('/tim-chuyen?'.http_build_query($query))->assertRedirect();
        $page=$this->get($response->headers->get('Location'))->assertOk();
        $init=$page->viewData('boot')['init'];
        $this->getJson('/tim-chuyen/xe-khach/du-lieu?'.http_build_query(['di'=>$init['di'],'den'=>$init['den'],'ngay'=>$init['ngay'],'khach'=>1,'loai_ghe'=>'Standard']))
            ->assertOk()->assertJsonPath('chuyen.0.id',$f['trips'][0])->assertJsonPath('chuyen.0.gia',520000);
        $query['to']=$query['from'];$this->get('/tim-chuyen?'.http_build_query($query))->assertSessionHasErrors('from');
    }

    public function test_live_polling_does_not_consume_login_rate_limit(): void
    {
        for($i=0;$i<12;$i++)$this->getJson('/du-lieu-truc-tiep')->assertOk();
        $this->post('/dang-nhap',[])->assertSessionHasErrors(['identity','password']);
    }
}
