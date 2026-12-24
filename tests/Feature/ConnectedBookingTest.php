<?php

namespace Tests\Feature;

use App\Http\Controllers\TransportAdminController;
use App\Services\Catalog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\TravelFixture;
use Tests\TestCase;

class ConnectedBookingTest extends TestCase
{
    use DatabaseTransactions, TravelFixture;

    public static function journeys(): array
    {
        $cases=[];foreach(['Bus'=>'xe-khach','Flight'=>'may-bay','Train'=>'tau-hoa'] as $enum=>$slug)foreach([false,true] as $round)$cases[$slug.'-'.(int)$round]=[$enum,$slug,$round];return $cases;
    }

    #[DataProvider('journeys')]
    public function test_passenger_services(string $enum,string $slug,bool $round): void
    {
        $f=$this->fixture($enum);
        $params=['outbound'=>$f['trips'][0],'return_trip'=>$round?$f['trips'][1]:null,'passengers'=>2,'seat'=>['Flight'=>'Economy','Train'=>'SoftSeat','Bus'=>'Standard'][$enum]];
        $this->get(route('chon-ghe.index',['phuongTien'=>$slug]+$params))->assertOk();
        $flow=session('database_booking');
        $selection=['flow_key'=>$flow['key'],'seats'=>$f['seats']];
        if($round) $selection['return_seats']=$f['seats'];
        $this->post(route('chon-ghe.tiep-tuc',$slug),$selection)->assertSessionHasNoErrors();
        $passenger=['name'=>'Hành khách','birth_date'=>'2000-01-01','nationality'=>'Việt Nam','document_type'=>'CCCD','document'=>'000000000001'];
        $data=['flow_key'=>$flow['key'],'contact_name'=>'Liên hệ','contact_email'=>'extras@example.test','contact_phone'=>'0901234567','passengers'=>[$passenger,array_replace($passenger,['document'=>'000000000002'])]];
        $this->post(route('dien-thong-tin.store',$slug),$data+['extras'=>['bag:1:9']])->assertSessionHasErrors('extras');
        if ($enum==='Bus') {
            $this->post(route('dien-thong-tin.store',$slug),$data+['extras'=>['meal:0:0']])->assertSessionHasErrors('extras');
            return;
        }
        $data['extras']=[($enum==='Flight'?'bag':'meal').':0:0','insurance:'.(int)$round.':1'];
        $bad = $data;
        $bad['passengers'][0]['document'] = 'BAD123';
        $this->post(route('dien-thong-tin.store',$slug),$bad)->assertSessionHasErrors('passengers.0.document');
        $unborn = $data;
        $unborn['passengers'][0]['birth_date'] = now()->addDays(2)->toDateString();
        $this->post(route('dien-thong-tin.store',$slug),$unborn)->assertSessionHasErrors('passengers.0.birth_date');
        // Trẻ em cũng đặt vé được.
        $data['passengers'][0]['birth_date'] = now()->subYears(5)->toDateString();
        $bad['passengers'][0]['document'] = $bad['passengers'][1]['document'];
        $this->post(route('dien-thong-tin.store',$slug),$bad)->assertSessionHasErrors('passengers.1.document');
        $this->post(route('dien-thong-tin.store',$slug),$data)->assertSessionHasNoErrors();
        $id=session('database_booking_orders.'.$flow['key']);
        $order=DB::table('DONDATVE')->where('MaDon',$id)->first();
        $this->assertEquals(1040000*($round?2:1)+($enum==='Flight'?350000:120000),$order->TongTien);
        $this->assertEquals($f['trips'][(int)$round],json_decode($order->DichVuThem,true)[1]['trip']);
        $this->get(route('booking.payment',$id))->assertOk()->assertSee('Bảo hiểm cơ bản')->assertSee('HK 2');
        $this->post(route('booking.payment.store',$id),['method'=>'Card','agree'=>1])->assertSessionHasNoErrors();
        $this->assertEquals($order->TongTien,DB::table('THANHTOAN')->where('MaDon',$id)->value('SoTien'));
    }

    private function fixture(string $enum): array
    {
        $f=$this->travelFixture();
        if($enum==='Bus')return $f;
        // Separate records preserve all composite foreign keys and production constraints.
        $key='I'.strtoupper(\Illuminate\Support\Str::random(9));
        $places=[];foreach(['A','B'] as $label)$places[]=DB::table('DIAPHUONG')->insertGetId(['TenDiaPhuong'=>$key.$label]);
        $points=[];foreach($places as $i=>$place)$points[]=DB::table('DIEMDONTRA')->insertGetId(['KyHieuDiem'=>$key.$i,'TenDiem'=>'Điểm '.$key.$i,'MaDiaPhuong'=>$place,'LoaiPhuongTien'=>$enum]);
        $n=DB::table('NHACUNGCAP')->insertGetId(['KyHieuNhaCungCap'=>$key,'TenNhaCungCap'=>'NCC '.$key]);DB::table('DICHVUNHACUNGCAP')->insert(['MaNhaCungCap'=>$n,'LoaiPhuongTien'=>$enum]);
        $v=DB::table('PHUONGTIEN')->insertGetId(['KyHieuPhuongTien'=>$key,'MaNhaCungCap'=>$n,'LoaiPhuongTien'=>$enum,'KieuPhuongTien'=>'Kiểm thử']);
        $seats=[];foreach(['1A','1B'] as $label)$seats[]=DB::table('GHE')->insertGetId(['MaPhuongTien'=>$v,'KyHieuGhe'=>$label,'LoaiGhe'=>$enum==='Flight'?'Economy':'SoftSeat']);
        $trips=[];foreach([$points,array_reverse($points)] as $i=>$ends){$r=DB::table('TUYEN')->insertGetId(['KyHieuTuyen'=>$key.$i,'TenTuyen'=>'Tuyến '.$key.$i,'MaNhaCungCap'=>$n,'LoaiPhuongTien'=>$enum,'MaDiemDon'=>$ends[0],'MaDiemTra'=>$ends[1],'ThoiGianDuKien'=>120]);$start=now('UTC')->addDays(8+$i*2)->startOfDay()->addHours(4);$id=DB::table('CHUYEN')->insertGetId(['KyHieuChuyen'=>$key.$i,'MaTuyen'=>$r,'MaPhuongTien'=>$v,'ThoiGianKhoiHanh'=>$start,'ThoiGianDen'=>$start->copy()->addHours(2),'GiaVe'=>500000]);foreach($seats as $s)DB::table('GHETHEOCHUYEN')->insert(['MaChuyen'=>$id,'MaGhe'=>$s,'PhuThu'=>20000]);$trips[]=$id;}
        return compact('trips','seats','key');
    }

    #[DataProvider('journeys')]
    public function test_connected_booking_preserves_actual_trips_two_passengers_and_orders(string $enum,string $slug,bool $round): void
    {
        $f=$this->fixture($enum);$class=['Bus'=>'Standard','Flight'=>'Economy','Train'=>'SoftSeat'][$enum];
        $params=['outbound'=>$f['trips'][0],'return_trip'=>$round?$f['trips'][1]:null,'passengers'=>2,'seat'=>$class];
        $this->get(route('chon-ghe.index',['phuongTien'=>$slug]+$params))->assertOk()->assertSee('2 hành khách');
        $flow=session('database_booking');$this->assertSame($f['trips'][0],$flow['outbound']);
        $selection=['flow_key'=>$flow['key'],'seats'=>$f['seats']];if($round)$selection['return_seats']=$f['seats'];
        $this->post(route('chon-ghe.tiep-tuc',$slug),$selection)->assertSessionHasNoErrors()->assertRedirect(route('dien-thong-tin.index',['phuongTien'=>$slug,'flow'=>$flow['key']]));
        $this->get(route('dien-thong-tin.index',['phuongTien'=>$slug,'flow'=>$flow['key']]))->assertOk()->assertSee($enum==='Bus'?'Thông tin liên hệ':'Hành khách 2');
        $passenger=['name'=>'Hành khách kiểm thử','birth_date'=>'2000-01-01','nationality'=>'Việt Nam','document_type'=>'CCCD','document'=>'000000000001'];
        if ($slug === 'may-bay') {
            unset($passenger['name']);
            $passenger += ['family_name'=>'Hành','given_name'=>'khách kiểm thử','gender'=>'Nữ'];
        }
        $data=['flow_key'=>$flow['key'],'contact_name'=>'Liên hệ kiểm thử','contact_email'=>'flow@example.test','contact_phone'=>'0901234567','passengers'=>[$passenger,array_replace($passenger,['document'=>'000000000002'])]];
        $this->post(route('dien-thong-tin.store',$slug),$data)->assertSessionHasNoErrors();
        $id=session('database_booking_orders.'.$flow['key']);$this->assertNotNull($id);
        $this->assertEquals(1040000*($round?2:1),DB::table('DONDATVE')->where('MaDon',$id)->value('TongTien'));
        $documents=DB::table('HANHKHACH')->where('MaDon',$id)->orderBy('MaHanhKhach')->pluck('GiayToMaHoa');
        $this->assertCount(2,$documents);
        if ($enum==='Bus') $this->assertNull($documents[0]);
        else $this->assertSame('000000000001',\Illuminate\Support\Facades\Crypt::decryptString($documents[0]));
        $this->get(route('booking.payment',$id))->assertOk()->assertSee('Kiểm tra đơn đặt vé')->assertSee('Thuế và phí');
        $this->post(route('dien-thong-tin.store',$slug),$data)->assertRedirect(route('booking.payment',$id));
        $this->assertEquals(1,DB::table('DONDATVE')->where('EmailLienHe','flow@example.test')->count());
        $this->get(route('chon-ghe.index',['phuongTien'=>$slug]+$params))->assertRedirect(route('booking.payment',$id));
        $this->post(route('booking.payment.store',$id),['method'=>'Card','agree'=>1])->assertSessionHasNoErrors()->assertRedirect(route('booking.result',$id));
        $this->post(route('booking.payment.store',$id),['method'=>'Card','agree'=>1])->assertRedirect(route('booking.result',$id));
        $order=DB::table('DONDATVE')->where('MaDon',$id)->first();$this->assertSame('Confirmed',$order->TrangThai);
        $this->assertEquals(1,DB::table('THANHTOAN')->where('MaDon',$id)->count());
        $this->assertSame('Card',DB::table('THANHTOAN')->where('MaDon',$id)->value('PhuongThuc'));
        $this->get('/don-cua-toi')->assertRedirect(route('login'));
        $this->post(route('booking.find'), [
            'ma' => $order->MaTraCuu,
            'contact' => $data['contact_email'],
        ])->assertOk()->assertSee($order->MaTraCuu)->assertViewHas('owned', true);
        $this->get(route('booking.result',$id))->assertOk()->assertSee($order->MaTraCuu);
        $this->get('/don-dat-ve/'.$id)->assertOk()->assertSee('Mã vé');
        $this->flushSession();$this->get(route('booking.payment',$id))->assertNotFound();$this->get(route('booking.result',$id))->assertNotFound();
    }

    public function test_search_translates_home_parameters_to_new_search_screen(): void
    {
        $f=$this->travelFixture();$trip=app(Catalog::class)->tripQuery()->where('c.MaChuyen',$f['trips'][0])->first();
        $date=\Carbon\Carbon::parse($trip->ThoiGianKhoiHanh,'UTC')->timezone('Asia/Ho_Chi_Minh')->format('Y-m-d');
        $response=$this->get('/tim-chuyen?'.http_build_query(['service'=>'bus','trip'=>'oneway','from'=>$trip->NoiDi,'to'=>$trip->NoiDen,'depart'=>$date,'passengers'=>2,'seat'=>'Ghế ngồi']));
        $response->assertRedirect();$url=$response->headers->get('Location');$this->assertStringContainsString('/tim-chuyen/xe-khach?',$url);
        parse_str(parse_url($url,PHP_URL_QUERY),$query);$this->assertEquals(2,$query['khach']);$this->assertSame('Standard',$query['hang']);
        $this->get($url)->assertOk()->assertViewHas('boot',fn($boot)=>$boot['init']['khach']===2&&$boot['init']['hang']==='Standard');
        $this->get('/dat-ve/tom-tat?'.http_build_query(['loai'=>'xe-khach','di'=>$f['trips'][0],'khach'=>2,'hang'=>'Standard']))->assertRedirect(route('chon-ghe.index',['phuongTien'=>'xe-khach','outbound'=>$f['trips'][0],'passengers'=>2,'seat'=>'Standard']));
    }

    public function test_editing_seats_preserves_passenger_draft_without_creating_an_order(): void
    {
        $f=$this->fixture('Train');
        $this->get(route('chon-ghe.index',['phuongTien'=>'tau-hoa','outbound'=>$f['trips'][0],'passengers'=>1]));
        $flow=session('database_booking');
        $this->post(route('chon-ghe.tiep-tuc','tau-hoa'),['flow_key'=>$flow['key'],'seats'=>[$f['seats'][0]]]);
        $this->post(route('dien-thong-tin.store','tau-hoa'),['flow_key'=>$flow['key'],'intent'=>'edit-seats','contact_name'=>'Liên hệ chưa hoàn tất','passengers'=>[['name'=>'Tên hành khách đã nhập','document_type'=>'Passport']]])->assertRedirect($flow['seatUrl']);
        $this->assertNull(session('database_booking_orders.'.$flow['key']));
        $this->get(route('dien-thong-tin.index',['phuongTien'=>'tau-hoa','flow'=>$flow['key']]))->assertOk()->assertSee('Tên hành khách đã nhập')->assertSee('Liên hệ chưa hoàn tất');
        $this->get('/thanh-toan/tau-hoa')->assertRedirect(route('dien-thong-tin.index',['phuongTien'=>'tau-hoa','flow'=>$flow['key']]));
    }

    public function test_coupon_can_be_previewed_before_the_order_is_created(): void
    {
        $f = $this->fixture('Train');
        $this->get(route('chon-ghe.index', ['phuongTien' => 'tau-hoa', 'outbound' => $f['trips'][0], 'passengers' => 1]));
        $key = session('database_booking')['key'];
        $this->post(route('chon-ghe.tiep-tuc', 'tau-hoa'), ['flow_key' => $key, 'seats' => [$f['seats'][0]]]);
        $code = 'TEST-'.substr(md5($key), 0, 10);
        DB::table('UUDAI')->insert(['MaApDung' => $code, 'TenUuDai' => 'Thử', 'LoaiPhuongTien' => 'Train', 'LoaiGiamGia' => 'FixedAmount', 'GiaTriGiam' => 12000,
            'GiaTriDonToiThieu' => 0, 'NgayBatDau' => now('UTC')->subDay(), 'NgayKetThuc' => now('UTC')->addWeek()]);
        $apply = fn ($value, $flow) => $this->postJson(route('booking.coupon', 'tau-hoa'), ['flow_key' => $flow, 'coupon' => $value]);
        $apply($code, $key)->assertOk()->assertJsonPath('discount', 12000);
        $apply('KHONG-CO', $key)->assertStatus(422)->assertJsonPath('message', 'Mã ưu đãi không áp dụng cho đơn này.');
        $apply($code, 'phien-khac')->assertStatus(419);
        $this->assertNull(session('database_booking_orders.'.$key));
    }

    public function test_legacy_booking_entry_redirects_to_the_same_seat_flow(): void
    {
        $f=$this->travelFixture();
        $this->get('/dat-ve/'.$f['trips'][0].'?passengers=2&seat=Standard')->assertRedirect(route('chon-ghe.index',['phuongTien'=>'xe-khach','outbound'=>$f['trips'][0],'passengers'=>2,'seat'=>'Standard']));
    }

    public function test_invalid_seat_count_and_foreign_session_are_rejected(): void
    {
        $f=$this->travelFixture();$this->get(route('chon-ghe.index',['phuongTien'=>'xe-khach','outbound'=>$f['trips'][0],'passengers'=>2]));$flow=session('database_booking');
        $this->post(route('chon-ghe.tiep-tuc','xe-khach'),['flow_key'=>$flow['key'],'seats'=>[$f['seats'][0]]])->assertSessionHasErrors('booking');
        $this->post(route('chon-ghe.tiep-tuc','xe-khach'),['flow_key'=>'another-session','seats'=>$f['seats']])->assertStatus(419);
    }

    public function test_profile_updates_only_signed_in_account_and_legacy_pages_redirect(): void
    {
        $user=$this->accountFixture();$other=$this->accountFixture();$this->actingAs($user);
        $this->get('/ho-so-bao-mat')->assertOk()->assertViewHas('taiKhoan',fn($data)=>$data['MaTaiKhoan']===$user->getKey());
        $this->postJson('/ho-so-bao-mat',['HoTen'=>'Tên mới','Email'=>$user->Email,'SoDienThoai'=>$user->SoDienThoai,'GioiTinh'=>'Nữ','QuocTich'=>'Việt Nam','MaTaiKhoan'=>$other->getKey(),'VaiTro'=>'Admin'])->assertOk();
        $this->assertSame('Tên mới',$user->fresh()->HoTen);$this->assertSame('Customer',$user->fresh()->VaiTro);$this->assertSame('Khách kiểm thử',$other->fresh()->HoTen);
        $this->get('/thong-tin-hanh-khach-may-bay')->assertRedirect(route('tim-chuyen','may-bay'));
        $this->get('/dieu-khoan-su-dung')->assertOk();$this->get('/chinh-sach-bao-mat')->assertOk();$this->get('/cai-dat')->assertRedirect('/ho-so-bao-mat');
    }

    public function test_transport_saves_persist_to_database_and_reject_stale_snapshots(): void
    {
        $f=$this->travelFixture();$admin=$this->accountFixture();$admin->forceFill(['VaiTro'=>'Admin'])->save();$this->actingAs($admin, 'travel');
        $page=$this->get('/quan-ly-tuyen')->assertOk();$boot=$page->viewData('transportBoot');
        $routeId=DB::table('CHUYEN')->where('MaChuyen',$f['trips'][0])->value('MaTuyen');
        $row=collect($boot['rows'])->firstWhere('id',(string)$routeId);$row['status']='Paused';$row['note']='Ghi chú tích hợp';
        $this->postJson(route('transport-routes.save'),['version'=>$boot['version'],'changes'=>[$row],'removed'=>[]])->assertOk();
        $this->assertEquals(0,DB::table('TUYEN')->where('MaTuyen',$routeId)->value('HoatDong'));
        $this->postJson(route('transport-routes.save'),['version'=>$boot['version'],'changes'=>[$row],'removed'=>[]])->assertUnprocessable();
        $this->get('/quan-ly-tuyen')->assertViewHas('transportBoot',fn($data)=>collect($data['rows'])->firstWhere('id',(string)$routeId)['note']==='Ghi chú tích hợp');
        $page=$this->get('/quan-ly-chuyen')->assertOk();$boot=$page->viewData('transportBoot');
        $row=collect($boot['rows'])->firstWhere('id',(string)$f['trips'][1]);$row['price']=620000;
        $this->postJson(route('transport-trips.save'),['version'=>$boot['version'],'changes'=>[$row],'removed'=>[]])->assertOk();
        $this->assertEquals(620000,DB::table('CHUYEN')->where('MaChuyen',$f['trips'][1])->value('GiaVe'));
    }
    public function test_profile_password_requires_current_password_and_keeps_current_session(): void
    {
        $user=$this->accountFixture();$this->actingAs($user);
        $this->postJson(route('profile.password'),['current_password'=>'wrong-password','password'=>'ChangedExample123!','password_confirmation'=>'ChangedExample123!'])->assertUnprocessable();
        $this->postJson(route('profile.password'),['current_password'=>'Example123!','password'=>'ChangedExample123!','password_confirmation'=>'ChangedExample123!'])->assertRedirect(route('profile.index'));
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('ChangedExample123!',$user->fresh()->MatKhauHash));
        $this->get(route('profile.index'))->assertOk();
    }

    public function test_transport_writes_require_admin_and_seat_entry_requires_actual_trip(): void
    {
        $this->postJson(route('transport-routes.save'),['rows'=>[],'version'=>'invalid'])->assertUnauthorized();
        $this->actingAs($this->accountFixture());
        $this->postJson(route('transport-trips.save'),['rows'=>[],'version'=>'invalid'])->assertForbidden();
        $this->get('/chon-ghe/may-bay')->assertRedirect(route('tim-chuyen',['slug'=>'may-bay','chuyen'=>'mot-chieu']));
    }
}
