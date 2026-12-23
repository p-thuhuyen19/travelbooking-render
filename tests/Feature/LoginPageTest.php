<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\TravelFixture;

class LoginPageTest extends TestCase
{
    use DatabaseTransactions, TravelFixture;
    public function test_login_page_and_alias_render(): void
    {
        $this->get('/dang-nhap')->assertOk()->assertSee('Chào mừng bạn trở lại!');
        $this->get('/login')->assertRedirect('/dang-nhap');
    }
    public function test_empty_form_is_rejected(): void
    {
        $this->post('/dang-nhap',[])->assertSessionHasErrors(['identity','password']);
    }
    public function test_login_reads_mysql_and_logout_clears_session(): void
    {
        $account=$this->accountFixture();
        $this->post('/dang-nhap',['identity'=>$account->Email,'password'=>'Example123!','remember'=>'1'])->assertRedirect('/');
        $this->assertAuthenticatedAs($account);
        $this->post('/dang-xuat')->assertRedirect('/dang-nhap');
        $this->assertGuest();
    }
    public function test_wrong_password_and_suspended_account_cannot_login(): void
    {
        $account=$this->accountFixture();
        $this->post('/dang-nhap',['identity'=>$account->Email,'password'=>'wrong'])->assertSessionHasErrors('identity');
        $account->TrangThai='Suspended';$account->save();
        $this->post('/dang-nhap',['identity'=>$account->Email,'password'=>'Example123!'])->assertSessionHasErrors('identity');
        $this->assertGuest();
    }
}
