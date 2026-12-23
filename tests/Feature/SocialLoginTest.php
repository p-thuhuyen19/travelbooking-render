<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\SocialAccount;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\TravelFixture;
use Tests\TestCase;

class SocialLoginTest extends TestCase
{
    use DatabaseTransactions, TravelFixture;

    public static function providers(): array
    {
        return [['google'], ['facebook']];
    }

    private function providerUser(string $provider, ?string $email, ?string $id = null, bool $verified = true): string
    {
        $id ??= (string) Str::uuid();
        $user = (new User)->setRaw(['email_verified' => $verified])->map([
            'id' => $id, 'name' => 'Khách thử OAuth', 'email' => $email,
        ]);
        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->once()->andReturn($user);
        Socialite::shouldReceive('driver')->with($provider)->once()->andReturn($driver);

        return $id;
    }

    #[DataProvider('providers')]
    public function test_callback_creates_customer_and_social_link(string $provider): void
    {
        $email = Str::uuid().'@example.test';
        $id = $this->providerUser($provider, $email);
        $this->get('/auth/'.$provider.'/callback')->assertRedirect('/')->assertSessionHasNoErrors();

        $account = Account::where('Email', $email)->firstOrFail();
        $this->assertAuthenticatedAs($account);
        $this->assertSame('Customer', $account->VaiTro);
        $this->assertSame('Active', $account->TrangThai);
        $this->assertNull($account->MatKhauHash);
        $this->assertDatabaseHas('TAIKHOANMANGXAHOI', [
            'MaTaiKhoan' => $account->MaTaiKhoan, 'Provider' => $provider, 'ProviderUserId' => $id,
        ]);
    }

    #[DataProvider('providers')]
    public function test_linked_identity_signs_in_without_current_email(string $provider): void
    {
        $account = $this->accountFixture();
        $id = $this->providerUser($provider, null, verified: false);
        SocialAccount::create(['MaTaiKhoan' => $account->MaTaiKhoan, 'Provider' => $provider, 'ProviderUserId' => $id]);

        $this->get('/auth/'.$provider.'/callback')->assertRedirect('/')->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($account);
        $this->assertSame(1, SocialAccount::where('Provider', $provider)->where('ProviderUserId', $id)->count());
    }

    #[DataProvider('providers')]
    public function test_duplicate_email_cannot_link_an_existing_account(string $provider): void
    {
        $account = $this->accountFixture();
        $id = $this->providerUser($provider, $account->Email);
        $this->get('/auth/'.$provider.'/callback')->assertRedirect('/dang-nhap')->assertSessionHasErrors('identity');
        $this->assertGuest();
        $this->assertDatabaseMissing('TAIKHOANMANGXAHOI', ['Provider' => $provider, 'ProviderUserId' => $id]);
    }

    #[DataProvider('providers')]
    public function test_suspended_linked_account_cannot_sign_in(string $provider): void
    {
        $account = $this->accountFixture();
        $account->TrangThai = 'Suspended';
        $account->save();
        $id = $this->providerUser($provider, $account->Email);
        SocialAccount::create(['MaTaiKhoan' => $account->MaTaiKhoan, 'Provider' => $provider, 'ProviderUserId' => $id]);

        $this->get('/auth/'.$provider.'/callback')->assertRedirect('/dang-nhap')->assertSessionHasErrors('identity');
        $this->assertGuest();
    }

    public function test_new_facebook_identity_without_email_gets_a_clear_error(): void
    {
        $id = $this->providerUser('facebook', null);
        $this->get('/auth/facebook/callback')->assertRedirect('/dang-nhap')->assertSessionHasErrors('identity');
        $this->assertStringContainsString('Facebook chưa cung cấp email', session('errors')->first('identity'));
        $this->assertGuest();
        $this->assertDatabaseMissing('TAIKHOANMANGXAHOI', ['Provider' => 'facebook', 'ProviderUserId' => $id]);
    }

    public function test_google_requires_verified_email_for_a_new_account(): void
    {
        $email = Str::uuid().'@example.test';
        $this->providerUser('google', $email, verified: false);
        $this->get('/auth/google/callback')->assertRedirect('/dang-nhap')->assertSessionHasErrors('identity');
        $this->assertGuest();
        $this->assertDatabaseMissing('TAIKHOAN', ['Email' => $email]);
    }

    #[DataProvider('providers')]
    public function test_invalid_oauth_state_cannot_sign_in(string $provider): void
    {
        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->once()->andThrow(new InvalidStateException);
        Socialite::shouldReceive('driver')->with($provider)->once()->andReturn($driver);

        $this->get('/auth/'.$provider.'/callback')->assertRedirect('/dang-nhap')->assertSessionHasErrors('identity');
        $this->assertGuest();
    }

    #[DataProvider('providers')]
    public function test_cancelled_authorization_returns_to_login(string $provider): void
    {
        Socialite::shouldReceive('driver')->never();
        $this->get('/auth/'.$provider.'/callback?error=access_denied')
            ->assertRedirect('/dang-nhap')->assertSessionHasErrors('identity');
        $this->assertGuest();
    }
}
