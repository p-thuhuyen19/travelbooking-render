<?php

namespace Tests\Feature;

use App\Services\BookingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\TravelFixture;
use Tests\TestCase;

class VnpayPaymentTest extends TestCase
{
    use DatabaseTransactions, TravelFixture;

    private int $id;
    private string $code;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.vnpay' => ['tmn_code' => 'TMN00001', 'hash_secret' => 'S1', 'url' => 'https://vnpay.test/pay'], 'services.sepay.key' => null, 'services.momo.secret_key' => null]);
        $this->id = app(BookingService::class)->create($this->bookingData($this->travelFixture()), null);
        $this->code = DB::table('DONDATVE')->where('MaDon', $this->id)->value('MaTraCuu');
        $this->withSession(['guest_orders' => [$this->id]]);
    }

    /** Ký giống mẫu PHP của VNPay: sắp tên tham số rồi urlencode từng cặp. */
    private function sign(array $d): array
    {
        ksort($d);
        $raw = implode('&', array_map(fn ($k, $v) => urlencode($k).'='.urlencode($v), array_keys($d), $d));

        return $d + ['vnp_SecureHash' => hash_hmac('sha512', $raw, 'S1')];
    }

    private function gateway(array $change = []): string
    {
        return http_build_query($this->sign($change + ['vnp_TmnCode' => 'TMN00001', 'vnp_Amount' => '52000000', 'vnp_BankCode' => 'NCB', 'vnp_BankTranNo' => 'VNP1', 'vnp_CardType' => 'ATM',
            'vnp_PayDate' => '20261223141500', 'vnp_OrderInfo' => 'Thanh toan ve '.$this->code, 'vnp_TransactionNo' => '14226112', 'vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00', 'vnp_TxnRef' => $this->code.'abcdEFGH']));
    }

    private function orderStatus(): string
    {
        return DB::table('DONDATVE')->where('MaDon', $this->id)->value('TrangThai');
    }

    public function test_wallet_and_bank_redirect_with_valid_signature(): void
    {
        $this->get("/dat-ve/thanh-toan/$this->id")->assertOk()->assertSee('data-vnpay="1"', false)->assertSee('data-bank="1"', false)->assertSee('data-momo="0"', false)->assertSee('Thẻ ATM nội địa')->assertDontSee('id="card-number"', false)
            ->assertSee('VNPay dùng cổng thanh toán thử nghiệm, không trừ tiền thật. Ví MoMo là mô phỏng.')->assertDontSee('ZaloPay');
        foreach ([[['phuong_thuc' => 'card', 'loai_the' => 'noi-dia'], 'VNBANK'], [['phuong_thuc' => 'card', 'loai_the' => 'quoc-te'], 'INTCARD'], [['phuong_thuc' => 'wallet', 'vi_demo' => 'vnpay'], null], [['phuong_thuc' => 'bank'], 'VNBANK']] as [$input, $bank]) {
            $url = $this->post("/dat-ve/thanh-toan/$this->id", $input + ['dong_y' => 1])->assertRedirect()->headers->get('Location');
            $this->assertStringStartsWith('https://vnpay.test/pay?', $url);
            parse_str(parse_url($url, PHP_URL_QUERY), $q);
            $hash = $q['vnp_SecureHash'];
            unset($q['vnp_SecureHash']);
            $this->assertSame($this->sign($q)['vnp_SecureHash'], $hash);
            $this->assertSame('52000000', $q['vnp_Amount']);
            $this->assertSame($bank, $q['vnp_BankCode'] ?? null);
            $this->assertGreaterThan($q['vnp_CreateDate'], $q['vnp_ExpireDate']);
            $this->assertMatchesRegularExpression('/^[A-Za-z0-9]+$/', $q['vnp_TxnRef']);
        }
        $this->assertSame('PendingConfirmation', $this->orderStatus());
    }

    public function test_return_and_ipn_confirm_once(): void
    {
        $this->get('/dat-ve/vnpay/tra-ve?'.$this->gateway())->assertRedirect(route('booking.result', $this->id));
        $this->getJson('/api/vnpay/ipn?'.$this->gateway())->assertOk()->assertJson(['RspCode' => '02']);
        $this->assertSame('Confirmed', $this->orderStatus());
        $this->assertSame(1, DB::table('THANHTOAN')->where(['MaDon' => $this->id, 'CongThanhToan' => 'VNPay', 'TrangThai' => 'Success'])->count());
        $this->assertSame(1, DB::table('THANHTOAN')->where('MaDon', $this->id)->count());
    }

    public function test_ipn_alone_confirms(): void
    {
        $this->getJson('/api/vnpay/ipn?'.$this->gateway())->assertJson(['RspCode' => '00']);
        $this->assertSame('Confirmed', $this->orderStatus());
    }

    public function test_rejects_forged_cancelled_unknown_and_wrong_amount(): void
    {
        $this->getJson('/api/vnpay/ipn?'.str_replace('52000000', '100', $this->gateway()))->assertJson(['RspCode' => '97']);
        $this->get('/dat-ve/vnpay/tra-ve?vnp_TxnRef=x')->assertStatus(400);
        $this->getJson('/api/vnpay/ipn?'.$this->gateway(['vnp_TxnRef' => 'TBKHONGCOabcdEFGH']))->assertJson(['RspCode' => '01']);
        $this->get('/dat-ve/vnpay/tra-ve?'.$this->gateway(['vnp_ResponseCode' => '24', 'vnp_TransactionStatus' => '02']))->assertRedirect(route('booking.payment', $this->id));
        $this->assertSame(0, DB::table('THANHTOAN')->where('MaDon', $this->id)->count());
        $this->getJson('/api/vnpay/ipn?'.$this->gateway(['vnp_Amount' => '100000', 'vnp_TransactionNo' => '9']))->assertJson(['RspCode' => '00']);
        $this->assertSame('PendingConfirmation', $this->orderStatus());
        $this->assertSame('RefundPending', DB::table('THANHTOAN')->where('MaGiaoDich', '9')->value('TrangThai'));
    }
}
