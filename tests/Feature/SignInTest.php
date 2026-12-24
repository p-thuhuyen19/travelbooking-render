<?php

namespace Tests\Feature;

use App\Models\TravelAccount;
use App\Models\Account;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Tests\Concerns\TravelFixture;
use Tests\TestCase;

class SignInTest extends TestCase
{
    use DatabaseTransactions, TravelFixture;

    private function both(): void
    {
        $customer = $this->accountFixture();
        $admin = TravelAccount::where('VaiTro', 'Admin')->firstOrFail();
        $this->actingAs(Account::findOrFail($customer->getKey()), 'web')->actingAs($admin, 'travel');
        Auth::shouldUse('web');
    }

    public function test_staff_logout_keeps_the_customer_signed_in(): void
    {
        $this->both();
        $this->post(route('admin.permissions.logout'))->assertRedirect(route('login'));
        $this->assertTrue(Auth::guard('web')->check());
        $this->assertFalse(Auth::guard('travel')->check());
    }

    public function test_customer_logout_keeps_staff_signed_in_and_clears_booking_data(): void
    {
        $this->both();
        $this->withSession(['database_booking' => ['key' => 'x'], 'guest_orders' => [1]])->post(route('logout'))->assertRedirect(route('login'))->assertSessionMissing(['database_booking', 'guest_orders']);
        $this->assertFalse(Auth::guard('web')->check());
        $this->assertTrue(Auth::guard('travel')->check());
    }

    public function test_my_orders_returns_to_the_same_page_after_signing_in(): void
    {
        $this->get(route('booking.mine'))->assertRedirect(route('login'));
        $this->assertSame(route('booking.mine'), session('url.intended'));
    }
}
