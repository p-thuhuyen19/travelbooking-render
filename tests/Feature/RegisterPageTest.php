<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\Account;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;

class RegisterPageTest extends TestCase
{
    use DatabaseTransactions;
    private function data(): array {return ['full_name'=>'Khách mới','email'=>'new-account-test@example.test','phone'=>'0981234567','password'=>'Example123!','password_confirmation'=>'Example123!','terms'=>'1','VaiTro'=>'Admin'];}
    public function test_page_and_required_fields(): void
    {
        $this->get('/dang-ky')->assertOk()->assertSee('Tạo tài khoản mới');
        $this->post('/dang-ky',[])->assertSessionHasErrors(['full_name','phone','email','password','terms']);
    }
    public function test_registration_persists_hash_and_cannot_self_assign_admin(): void
    {
        $this->post('/dang-ky',$this->data())->assertSessionHasNoErrors()->assertRedirect('/');
        $account=Account::where('Email',$this->data()['email'])->firstOrFail();
        $this->assertTrue(Hash::check('Example123!',$account->MatKhauHash));
        $this->assertSame('Customer',$account->VaiTro);
        $this->assertAuthenticatedAs($account);
    }
    public function test_duplicate_email_and_normalized_phone_are_rejected(): void
    {
        $this->post('/dang-ky',$this->data())->assertRedirect('/');
        $this->post('/dang-xuat');
        $data=$this->data();$data['phone']='+84981234567';
        $this->post('/dang-ky',$data)->assertSessionHasErrors(['email','phone']);
    }
    public function test_mismatch_does_not_flash_password(): void
    {
        $data=$this->data();$data['password_confirmation']='different';unset($data['terms']);
        $this->post('/dang-ky',$data)->assertSessionHasErrors(['password','terms'])->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.password_confirmation');
    }
}
