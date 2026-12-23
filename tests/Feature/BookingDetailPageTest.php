<?php
namespace Tests\Feature;
use Tests\TestCase;
use Tests\Concerns\TravelFixture;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

class BookingDetailPageTest extends TestCase
{
    use DatabaseTransactions, TravelFixture;
    public function test_booking_holds_seat_calculates_price_and_encrypts_document(): void
    {
        $f=$this->travelFixture();$account=$this->accountFixture();$service=app(BookingService::class);
        $data=$this->bookingData($f);$data['TienVe']=1;
        $id=$service->create($data,$account->getKey());
        $this->assertEquals(520000,DB::table('DONDATVE')->where('MaDon',$id)->value('TongTien'));
        $passenger=DB::table('HANHKHACH')->where('MaDon',$id)->first();
        $this->assertNotSame('TESTONLY123',$passenger->GiayToMaHoa);
        $this->assertSame('TESTONLY123',Crypt::decryptString($passenger->GiayToMaHoa));
        $this->actingAs($account)->get('/don-dat-ve/'.$id)->assertOk()->assertSee('Đang giữ ghế');
        session()->forget('password_hash_web');
        $this->actingAs($this->accountFixture())->get('/don-dat-ve/'.$id)->assertNotFound();
        $this->post('/don-dat-ve/'.$id.'/thanh-toan-thu')->assertNotFound();
    }
    public function test_same_seat_cannot_be_booked_twice(): void
    {
        $f=$this->travelFixture();$service=app(BookingService::class);$service->create($this->bookingData($f),null);
        $this->expectException(ValidationException::class);
        $service->create($this->bookingData($f),null);
    }
    public function test_round_trip_payment_is_atomic_and_idempotent(): void
    {
        $f=$this->travelFixture();$service=app(BookingService::class);$data=$this->bookingData($f);
        $data['return_trip']=$f['trips'][1];$data['return_seats']=$data['seats'];
        $id=$service->create($data,null);$service->payLocal($id);$service->payLocal($id);
        $this->assertSame('Confirmed',DB::table('DONDATVE')->where('MaDon',$id)->value('TrangThai'));
        $this->assertEquals(1,DB::table('THANHTOAN')->where('MaDon',$id)->count());
        $ids=DB::table('CHITIETDATVE')->where('MaDon',$id)->pluck('MaChiTiet');
        $this->assertEquals(2,DB::table('VE')->whereIn('MaChiTiet',$ids)->count());
    }
    public function test_cancelling_pending_order_releases_seats(): void
    {
        $f=$this->travelFixture();$service=app(BookingService::class);$id=$service->create($this->bookingData($f),null);
        $service->cancel($id);
        $this->assertSame('Cancelled',DB::table('DONDATVE')->where('MaDon',$id)->value('TrangThai'));
        $this->assertSame('Released',DB::table('CHITIETDATVE')->where('MaDon',$id)->value('TrangThai'));
        $this->assertIsInt($service->create($this->bookingData($f),null));
    }
    public function test_invalid_return_rolls_back_the_whole_order(): void
    {
        $f=$this->travelFixture();$data=$this->bookingData($f);$data['return_trip']=$data['outbound'];
        $before=DB::table('DONDATVE')->count();
        try {app(BookingService::class)->create($data,null);$this->fail('Must reject invalid return');} catch(ValidationException $e) {}
        $this->assertEquals($before,DB::table('DONDATVE')->count());
    }

    public function test_http_form_creates_owned_order_and_duplicate_submit_is_idempotent(): void
    {
        $f=$this->travelFixture();$account=$this->accountFixture();$this->actingAs($account);
        $entry=$this->get('/dat-ve/'.$f['trips'][0].'?passengers=1')->assertRedirect();
        $this->get($entry->headers->get('Location'))->assertOk();
        $flow=session('database_booking');
        $this->post(route('chon-ghe.tiep-tuc','xe-khach'),['flow_key'=>$flow['key'],'seats'=>[$f['seats'][0]]])->assertSessionHasNoErrors();
        $data=$this->bookingData($f)+['flow_key'=>$flow['key']];
        $first=$this->post(route('dien-thong-tin.store','xe-khach'),$data)->assertSessionHasNoErrors();
        $id=session('database_booking_orders.'.$flow['key']);$first->assertRedirect(route('booking.payment',$id));
        $this->post(route('dien-thong-tin.store','xe-khach'),$data)->assertRedirect(route('booking.payment',$id));
        $this->getJson('/don-dat-ve/'.$id.'/truc-tiep')->assertOk()->assertJsonStructure(['regions'=>['order']]);
        $this->post('/don-dat-ve/'.$id.'/thanh-toan-thu')->assertRedirect('/don-dat-ve/'.$id);
        $this->assertSame('Confirmed',DB::table('DONDATVE')->where('MaDon',$id)->value('TrangThai'));
    }

    public function test_coupon_reserves_last_usage_across_pending_orders(): void
    {
        $f=$this->travelFixture();$data=$this->bookingData($f);$account=$this->accountFixture();
        $code='TEST-'.$f['key'];
        DB::table('UUDAI')->insert(['MaApDung'=>$code,'TenUuDai'=>'Test','LoaiPhuongTien'=>'Bus','LoaiGiamGia'=>'Percentage',
            'GiaTriGiam'=>10,'GiamToiDa'=>50000,'GiaTriDonToiThieu'=>300000,'GioiHanLuotDung'=>1,
            'NgayBatDau'=>now('UTC')->subDay(),'NgayKetThuc'=>now('UTC')->addDay()]);
        $data['coupon']=$code;$service=app(BookingService::class);$id=$service->create($data,$account->getKey());
        $this->assertEquals(470000,DB::table('DONDATVE')->where('MaDon',$id)->value('TongTien'));
        $data['seats']=[$f['seats'][1]];
        $this->expectException(ValidationException::class);$service->create($data,$account->getKey());
    }

    public function test_expired_order_releases_seat_and_cannot_be_paid(): void
    {
        $f=$this->travelFixture();$service=app(BookingService::class);
        try {
            DB::statement('SET timestamp = '.(time()-1800));
            $id=$service->create($this->bookingData($f),null);
        } finally { DB::statement('SET timestamp = 0'); }
        $service->expire();
        $this->assertSame('Expired',DB::table('DONDATVE')->where('MaDon',$id)->value('TrangThai'));
        $this->assertSame('Released',DB::table('CHITIETDATVE')->where('MaDon',$id)->value('TrangThai'));
        $this->expectException(ValidationException::class);$service->payLocal($id);
    }

    public function test_designed_pages_show_the_real_order(): void
    {
        $f=$this->travelFixture();$service=app(BookingService::class);$data=$this->bookingData($f);
        $data['return_trip']=$f['trips'][1];$data['return_seats']=$data['seats'];
        $id=$service->create($data,null);$code=DB::table('DONDATVE')->where('MaDon',$id)->value('MaTraCuu');
        $this->withSession(['guest_orders'=>[$id]]);
        $this->get('/don-dat-ve/'.$id)->assertOk()->assertSee('Vé sẽ hiển thị khi đơn được xác nhận')->assertSee('Hủy đơn, trả ghế')->assertDontSee('NGUYEN VAN A');
        $service->payLocal($id,'EWallet');
        $this->get('/don-dat-ve/'.$id)->assertOk()->assertSee('Chi tiết đơn đặt xe khách')->assertSee($code)->assertSee('1.040.000 đ')->assertSee('Ví điện tử')->assertSee('Lượt về')->assertDontSee('Dữ liệu minh họa');
        $this->get('/dat-ve/ket-qua/'.$id)->assertOk()->assertSee('Đặt vé thành công')->assertSee('tt-ticket',false)->assertSee('1.040.000 đ')->assertSee('Đã thanh toán');
    }
}
