<?php

namespace Tests\Feature;

use App\Services\BookingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\TravelFixture;
use Tests\TestCase;

class MomoPaymentTest extends TestCase
{
    use DatabaseTransactions, TravelFixture;

    private int $id;
    private string $code;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.momo' => ['partner_code' => 'P1', 'access_key' => 'A1', 'secret_key' => 'S1', 'create_url' => 'https://momo.test/create', 'ipn_url' => 'https://ngrok.test/api/momo/ipn']]);
        $this->id = app(BookingService::class)->create($this->bookingData($this->travelFixture()), null);
        $this->code = DB::table('DONDATVE')->where('MaDon', $this->id)->value('MaTraCuu');
        $this->withSession(['guest_orders' => [$this->id]]);
    }

    private function momoResult(array $change = []): array
    {
        $d = $change + ['amount' => 520000, 'extraData' => '', 'message' => 'Thành công.', 'orderId' => $this->code.'-abcdEFGH', 'orderInfo' => 'Thanh toan ve', 'orderType' => 'momo_wallet', 'partnerCode' => 'P1', 'payType' => 'qr', 'requestId' => 'r1', 'responseTime' => 1798008134466, 'resultCode' => 0, 'transId' => 4014083433];
        $raw = "accessKey=A1&amount={$d['amount']}&extraData={$d['extraData']}&message={$d['message']}&orderId={$d['orderId']}&orderInfo={$d['orderInfo']}&orderType={$d['orderType']}&partnerCode={$d['partnerCode']}&payType={$d['payType']}&requestId={$d['requestId']}&responseTime={$d['responseTime']}&resultCode={$d['resultCode']}&transId={$d['transId']}";

        return $d + ['signature' => hash_hmac('sha256', $raw, 'S1')];
    }

    private function orderStatus(): string
    {
        return DB::table('DONDATVE')->where('MaDon', $this->id)->value('TrangThai');
    }

    public function test_redirects_to_momo_with_signed_request(): void
    {
        Http::fake(['momo.test/*' => Http::response(['resultCode' => 0, 'payUrl' => 'https://test-payment.momo.vn/pay'])]);
        $this->get("/dat-ve/thanh-toan/$this->id")->assertOk()->assertSee('data-momo="1"', false);
        $this->post("/dat-ve/thanh-toan/$this->id", ['phuong_thuc' => 'wallet', 'vi_demo' => 'momo', 'dong_y' => 1])->assertRedirect(route('momo.qr', $this->id));
        $this->get(route('momo.qr', $this->id))->assertOk()->assertSee('src="https://test-payment.momo.vn/pay"', false);
        Http::assertSent(function ($r) {
            $raw = "accessKey=A1&amount=520000&extraData=&ipnUrl={$r['ipnUrl']}&orderId={$r['orderId']}&orderInfo={$r['orderInfo']}&partnerCode=P1&redirectUrl={$r['redirectUrl']}&requestId={$r['requestId']}&requestType=captureWallet";

            return $r['signature'] === hash_hmac('sha256', $raw, 'S1') && !isset($r['accessKey']) && $r['ipnUrl'] === 'https://ngrok.test/api/momo/ipn' && $r['amount'] === 520000;
        });
        $this->assertSame('PendingConfirmation', $this->orderStatus());
    }

    public function test_create_failure_returns_to_payment_page(): void
    {
        Http::fake(['momo.test/*' => Http::response(['resultCode' => 11007, 'message' => 'sai chữ ký'], 400)]);
        $this->post("/dat-ve/thanh-toan/$this->id", ['phuong_thuc' => 'wallet', 'vi_demo' => 'momo', 'dong_y' => 1])
            ->assertRedirect(route('booking.payment', $this->id))->assertSessionHas('error');
    }

    public function test_ipn_and_return_confirm_once(): void
    {
        $this->postJson('/api/momo/ipn', $this->momoResult())->assertNoContent();
        $this->get(route('momo.return', $this->momoResult()))->assertRedirect(route('booking.result', $this->id));
        $this->assertSame('Confirmed', $this->orderStatus());
        $this->assertSame(1, DB::table('THANHTOAN')->where(['MaDon' => $this->id, 'CongThanhToan' => 'MoMo', 'TrangThai' => 'Success'])->count());
        $this->assertSame(1, DB::table('THANHTOAN')->where('MaDon', $this->id)->count());
        $this->get(route('booking.result', $this->id))->assertOk()->assertSee('Đặt vé thành công');
    }

    public function test_return_alone_confirms_when_ipn_cannot_reach_localhost(): void
    {
        $this->get(route('momo.return', $this->momoResult()))->assertRedirect(route('booking.result', $this->id));
        $this->assertSame('Confirmed', $this->orderStatus());
    }

    public function test_rejects_forged_failed_and_wrong_amount(): void
    {
        $this->postJson('/api/momo/ipn', ['amount' => 1] + $this->momoResult())->assertStatus(400);
        $this->postJson('/api/momo/ipn', $this->momoResult(['resultCode' => 1006]))->assertNoContent();
        $this->get(route('momo.return', $this->momoResult(['resultCode' => 1006])))->assertRedirect(route('booking.payment', $this->id));
        $this->assertSame(0, DB::table('THANHTOAN')->where('MaDon', $this->id)->count());
        $this->postJson('/api/momo/ipn', $this->momoResult(['amount' => 1000, 'transId' => 9]))->assertNoContent();
        $this->assertSame('PendingConfirmation', $this->orderStatus());
        $this->assertSame('RefundPending', DB::table('THANHTOAN')->where('MaGiaoDich', '9')->value('TrangThai'));
    }

    private function openQr(array $query): void
    {
        Http::fake(['momo.test/create' => Http::response(['resultCode' => 0, 'payUrl' => 'https://test-payment.momo.vn/pay']),
            'momo.test/query' => Http::response($query)]);
        $pay = fn () => $this->post("/dat-ve/thanh-toan/$this->id", ['phuong_thuc' => 'wallet', 'vi_demo' => 'momo', 'dong_y' => 1])->assertRedirect(route('momo.qr', $this->id));
        $pay();
        $pay();
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r['orderExpireTime'] === 10);
        $this->get(route('momo.qr', $this->id))->assertOk()->assertSee('<iframe', false);
    }

    public function test_qr_page_confirms_by_asking_momo(): void
    {
        $this->openQr(['resultCode' => 0, 'amount' => 520000, 'transId' => 77]);
        $this->getJson(route('momo.status', $this->id))->assertJson(['next' => route('booking.result', $this->id)]);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/query') && $r['signature'] === hash_hmac('sha256', "accessKey=A1&orderId={$r['orderId']}&partnerCode=P1&requestId={$r['requestId']}", 'S1'));
        $this->assertSame('Confirmed', $this->orderStatus());
        $this->get(route('momo.qr', $this->id))->assertRedirect(route('booking.result', $this->id));
        $this->postJson('/api/momo/ipn', $this->momoResult(['transId' => 77]))->assertNoContent();
        $this->assertSame(1, DB::table('THANHTOAN')->where('MaDon', $this->id)->count());
    }

    public function test_qr_page_waits_then_reports_cancel(): void
    {
        $this->openQr(['resultCode' => 1000]);
        $this->getJson(route('momo.status', $this->id))->assertExactJson(['next' => null]);
        $this->assertSame('PendingConfirmation', $this->orderStatus());
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['*' => Http::response(['resultCode' => 1006])]);
        $this->getJson(route('momo.status', $this->id))->assertJson(['next' => route('booking.payment', $this->id)]);
        $this->getJson(route('momo.status', $this->id))->assertNotFound();
        $this->assertSame('PendingConfirmation', $this->orderStatus());
    }

    public function test_retries_when_the_gateway_answers_403(): void
    {
        Http::fake(['momo.test/create' => Http::sequence()->push('Forbidden', 403)->push(['resultCode' => 0, 'payUrl' => 'https://test-payment.momo.vn/pay'])]);
        $this->post("/dat-ve/thanh-toan/$this->id", ['phuong_thuc' => 'wallet', 'vi_demo' => 'momo', 'dong_y' => 1])->assertRedirect(route('momo.qr', $this->id));
        Http::assertSentCount(2);
    }

    public function test_money_paid_as_the_hold_expires_is_queued_for_refund(): void
    {
        $this->openQr(['resultCode' => 0, 'amount' => 520000, 'transId' => 78]);
        $this->travel(20)->minutes();
        app(BookingService::class)->expire();
        $this->getJson(route('momo.status', $this->id))->assertJson(['next' => route('booking.result', $this->id)]);
        $this->assertSame('Expired', $this->orderStatus());
        $this->assertSame('RefundPending', DB::table('THANHTOAN')->where('MaGiaoDich', '78')->value('TrangThai'));
    }
}
