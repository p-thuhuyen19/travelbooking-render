<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\TravelFixture;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class PasswordRecoveryDemoTest extends TestCase
{
    use DatabaseTransactions, TravelFixture;
    public function test_request_and_sms_validation(): void
    {
        $this->get('/quen-mat-khau')->assertOk();
        $this->post('/quen-mat-khau',['method'=>'phone','contact'=>'123'])->assertSessionHasErrors('contact');
    }
    public function test_database_otp_reset_and_single_use(): void
    {
        $account=$this->accountFixture();$code=null;
        Mail::shouldReceive('raw')->once()->andReturnUsing(function($text,$callback) use (&$code) { preg_match('/[0-9]{6}/',$text,$matches);$code=$matches[0]; });
        $this->post('/quen-mat-khau',['method'=>'email','contact'=>$account->Email])->assertRedirect('/nhap-ma-xac-thuc');
        $otp=DB::table('DATLAIMATKHAU')->where('MaTaiKhoan',$account->getKey())->first();
        $this->assertTrue(Hash::check($code,$otp->MaXacThucHash));
        $this->get('/nhap-ma-xac-thuc')->assertDontSee($code);
        $wrong=$code==='111111'?'222222':'111111';
        $this->post('/nhap-ma-xac-thuc',['digits'=>str_split($wrong)])->assertSessionHasErrors('otp');
        $this->post('/nhap-ma-xac-thuc',['digits'=>str_split($code)])->assertRedirect('/dat-lai-mat-khau');
        $this->post('/dat-lai-mat-khau',['password'=>'Changed123!','password_confirmation'=>'Changed123!'])->assertRedirect('/dat-lai-mat-khau-thanh-cong');
        $this->assertTrue(Hash::check('Changed123!',$account->fresh()->MatKhauHash));
        $this->assertNotNull(DB::table('DATLAIMATKHAU')->where('MaYeuCau',$otp->MaYeuCau)->value('DaSuDungLuc'));
        $this->post('/dat-lai-mat-khau',['password'=>'Changed456!','password_confirmation'=>'Changed456!'])->assertForbidden();
    }
    public function test_unknown_account_does_not_get_reset_permission(): void
    {
        $this->post('/quen-mat-khau',['method'=>'email','contact'=>'unknown@example.test'])->assertRedirect('/nhap-ma-xac-thuc');
        $this->post('/nhap-ma-xac-thuc',['digits'=>str_split('123456')])->assertSessionHasErrors('otp');
        $this->get('/dat-lai-mat-khau')->assertRedirect('/quen-mat-khau');
    }

    public function test_five_failed_otp_attempts_block_the_correct_code(): void
    {
        $account=$this->accountFixture();$code=null;
        Mail::shouldReceive('raw')->once()->andReturnUsing(function($text) use(&$code){preg_match('/[0-9]{6}/',$text,$m);$code=$m[0];});
        $this->post('/quen-mat-khau',['method'=>'email','contact'=>$account->Email])->assertRedirect('/nhap-ma-xac-thuc');
        $wrong=$code==='111111'?'222222':'111111';
        for($i=0;$i<5;$i++)$this->post('/nhap-ma-xac-thuc',['digits'=>str_split($wrong)])->assertSessionHasErrors('otp');
        $this->post('/nhap-ma-xac-thuc',['digits'=>str_split($code)])->assertSessionHasErrors('otp');
        $this->assertEquals(5,DB::table('DATLAIMATKHAU')->where('MaTaiKhoan',$account->getKey())->value('SoLanThu'));
    }

    private function fakeSms(string $result = '100'): void
    {
        config(['services.sms.driver'=>'esms','services.esms.api_key'=>'test','services.esms.secret_key'=>'test',
            'services.esms.brandname'=>'TEST','services.esms.sandbox'=>true,'services.sms.template'=>'OTP {code}']);
        Http::preventStrayRequests();
        Http::fake(['https://rest.esms.vn/*'=>Http::response(['CodeResult'=>$result])]);
    }

    public function test_phone_resend_and_reset(): void
    {
        $this->fakeSms();
        $a = $this->accountFixture();
        $this->post('/quen-mat-khau',['method'=>'phone','contact'=>'+84'.substr($a->SoDienThoai,1)])
            ->assertRedirect('/nhap-ma-xac-thuc')->assertSessionHas('recovery.method','phone');
        $this->get('/nhap-ma-xac-thuc')->assertOk()->assertSee('SMS')->assertDontSee($a->SoDienThoai);
        $this->post('/gui-lai-ma')->assertSessionHasErrors('otp');
        Http::assertSentCount(1);
        $state = session('recovery');
        $this->withSession(['recovery'=>array_merge($state,['resend_at'=>time()-1])])->post('/gui-lai-ma')
            ->assertRedirect('/nhap-ma-xac-thuc');
        Http::assertSentCount(2);
        $this->assertNotNull(DB::table('DATLAIMATKHAU')->where('MaYeuCau',$state['id'])->value('DaSuDungLuc'));
        $sms = Http::recorded()->last()[0];
        $this->assertSame($a->SoDienThoai,$sms['Phone']);
        $this->assertSame('1',$sms['Sandbox']);
        $code = substr($sms['Content'],4);
        $this->assertSame('SMS', DB::table('DATLAIMATKHAU')->where('MaYeuCau',session('recovery.id'))->value('KenhXacThuc'));
        $this->post('/nhap-ma-xac-thuc',['digits'=>str_split($code)])->assertRedirect('/dat-lai-mat-khau');
        $this->post('/dat-lai-mat-khau',['password'=>'Changed123!','password_confirmation'=>'Changed123!'])->assertRedirect('/dat-lai-mat-khau-thanh-cong');
        $this->assertTrue(Hash::check('Changed123!',$a->fresh()->MatKhauHash));
    }

    public function test_rejected_sms_is_invalidated(): void
    {
        $this->fakeSms('101');
        $a = $this->accountFixture();
        $this->post('/quen-mat-khau',['method'=>'phone','contact'=>$a->SoDienThoai])->assertRedirect('/nhap-ma-xac-thuc');
        Http::assertSentCount(1);
        $this->assertNotNull(DB::table('DATLAIMATKHAU')->where('MaYeuCau',session('recovery.id'))->value('DaSuDungLuc'));
    }
    public function test_sms_otp_is_sent_through_esms_and_resets_password(): void
    {
        config(['services.sms.driver'=>'esms','services.sms.template'=>'{code} la ma']);
        Http::fake(['rest.esms.vn/*'=>Http::response(['CodeResult'=>'100'])]);
        $account=$this->accountFixture();$code=null;
        $this->post('/quen-mat-khau',['method'=>'phone','contact'=>'+84'.substr($account->SoDienThoai,1)])->assertRedirect('/nhap-ma-xac-thuc');
        Http::assertSent(function($r) use(&$code,$account){$code=substr($r['Content'],0,6);return $r['Phone']===$account->SoDienThoai;});
        $this->assertEquals('SMS',DB::table('DATLAIMATKHAU')->where('MaTaiKhoan',$account->getKey())->value('KenhXacThuc'));
        $this->post('/nhap-ma-xac-thuc',['digits'=>str_split($code)])->assertRedirect('/dat-lai-mat-khau');
        $this->post('/dat-lai-mat-khau',['password'=>'Changed123!','password_confirmation'=>'Changed123!'])->assertRedirect('/dat-lai-mat-khau-thanh-cong');
        $this->assertTrue(Hash::check('Changed123!',$account->fresh()->MatKhauHash));
    }
    public function test_rejected_sms_invalidates_the_code(): void
    {
        config(['services.sms.driver'=>'esms']);
        Http::fake(['rest.esms.vn/*'=>Http::response(['CodeResult'=>'101'])]);
        $account=$this->accountFixture();
        $this->post('/quen-mat-khau',['method'=>'phone','contact'=>$account->SoDienThoai])->assertRedirect('/nhap-ma-xac-thuc');
        $this->assertNotNull(DB::table('DATLAIMATKHAU')->where('MaTaiKhoan',$account->getKey())->value('DaSuDungLuc'));
    }
}
