<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ThanhToanTest extends TestCase
{
    public static function journeys(): array
    {
        return [
            ['may-bay', false, 'card', 1000000], ['may-bay', true, 'card', 2000000],
            ['xe-khach', false, 'wallet', 280000], ['xe-khach', true, 'wallet', 560000],
            ['tau-hoa', false, 'bank', 350000], ['tau-hoa', true, 'bank', 700000],
        ];
    }

    private function prepare(string $type = 'may-bay', bool $roundTrip = false): array
    {
        $choice = ['ghe' => $type === 'may-bay' ? '3A' : '01', 'toa' => $type === 'tau-hoa' ? 2 : 0];
        $url = '/chon-ghe/'.$type.'?ngay_di=2027-01-20&ngay_ve=2027-01-25&khu_hoi='.($roundTrip ? '1' : '0');
        $this->post($url, ['chon' => array_fill(0, $roundTrip ? 2 : 1, $choice)])
            ->assertRedirect(route('dien-thong-tin.index', $type));
        $this->post('/dien-thong-tin/'.$type, ['ho_ten' => 'Nguyễn Thanh An', 'email' => 'test@example.test', 'dien_thoai' => '0900000001'])
            ->assertSessionHasNoErrors()->assertRedirect(route('thanh-toan.index', $type));
        $view = $this->get('/thanh-toan/'.$type)->assertOk();
        return ['token' => $view->viewData('token'), 've' => $view->viewData('ve'), 'ma' => $view->viewData('maDatCho')];
    }

    private function payload(array $attempt, string $method = 'card', string $status = 'Success'): array
    {
        return ['token' => $attempt['token'], 'phuong_thuc' => $method, 'dong_y' => '1', 'otp_demo' => '123456',
            'ket_qua_mo_phong' => $status] + ($method === 'wallet' ? ['vi_demo' => 'zalopay'] : []);
    }

    #[DataProvider('journeys')]
    public function test_complete_flow_preserves_selected_seats_dates_and_totals(string $type, bool $roundTrip, string $method, int $total): void
    {
        $attempt = $this->prepare($type, $roundTrip);
        $this->assertSame($total, $attempt['ve']['tongTien']);
        $this->assertCount($roundTrip ? 2 : 1, $attempt['ve']['luot']);
        $this->assertSame('2027-01-20', $attempt['ve']['luot'][0]['ngay']);
        $this->assertSame('Nguyễn Thanh An', $attempt['ve']['hanhKhach']);
        $payload = $this->payload($attempt, $method, $roundTrip ? 'Pending' : 'Success');
        $payload['tongTien'] = 1; // Giá từ trình duyệt không quyết định số tiền.
        $this->post('/thanh-toan/'.$type, $payload)->assertSessionHasNoErrors()
            ->assertRedirect(route('thanh-toan.ket-qua', $attempt['ma']));
        $this->get('/thanh-toan/ket-qua/'.$attempt['ma'])->assertOk()->assertViewHas('tongTien', $total);
        $this->get('/thanh-toan/don/'.$attempt['ma'])->assertOk()->assertSee('Nguyễn Thanh An');
        $this->get('/thanh-toan/tra-cuu?ma='.$attempt['ma'])->assertRedirect(route('thanh-toan.don', $attempt['ma']));
        if ($method === 'wallet') $this->assertSame('ZaloPay', session('ket_qua_demo.'.$attempt['ma'].'.phuongThuc'));
    }

    public function test_seat_categories_replace_fees_and_round_trip_adds_each_leg(): void
    {
        foreach (['1A' => 90000, '4F' => 50000, '6A' => 110000, '8A' => 30000] as $seat => $fee) {
            $this->prepare();
            $this->post('/chon-ghe/may-bay?ngay_di=2027-01-20', ['chon' => [['ghe' => $seat, 'toa' => 0]], 'phiChonGhe' => 1]);
            $this->post('/dien-thong-tin/may-bay', ['ho_ten' => 'Nguyễn Thanh An', 'email' => 'test@example.test', 'dien_thoai' => '0900000001']);
            $view = $this->get('/thanh-toan/may-bay')->assertOk();
            $this->assertSame(950000 + $fee, $view->viewData('ve')['tongTien']);
            $this->assertSame($fee, $view->viewData('ve')['luot'][0]['phiChonGhe']);
        }
        $this->post('/chon-ghe/may-bay?khu_hoi=1&ngay_di=2027-01-20&ngay_ve=2027-01-25', ['chon' => [['ghe' => '4F', 'toa' => 0], ['ghe' => '6A', 'toa' => 0]]]);
        $this->post('/dien-thong-tin/may-bay', ['ho_ten' => 'Nguyễn Thanh An', 'email' => 'test@example.test', 'dien_thoai' => '0900000001']);
        $view = $this->get('/thanh-toan/may-bay')->assertOk();
        $this->assertSame(2060000, $view->viewData('ve')['tongTien']);
        $this->assertCount(6, $view->viewData('ve')['chiTietGia']);
    }

    public function test_payment_requires_selection_and_passenger_information(): void
    {
        $this->get('/thanh-toan/may-bay')->assertRedirect(route('chon-ghe.index', 'may-bay'));
        $this->post('/chon-ghe/may-bay?ngay_di=2027-01-20', ['chon' => [['ghe' => '3A', 'toa' => 0]]]);
        $this->get('/thanh-toan/may-bay')->assertRedirect(route('dien-thong-tin.index', 'may-bay'));
        $this->postJson('/dien-thong-tin/may-bay', ['ho_ten' => '', 'email' => 'invalid', 'dien_thoai' => 'abc'])
            ->assertUnprocessable()->assertJsonValidationErrors(['ho_ten', 'email', 'dien_thoai']);
    }

    public function test_changing_only_seat_preserves_contact_but_requires_confirmation(): void
    {
        $this->prepare();
        $this->post('/chon-ghe/may-bay?ngay_di=2027-01-20', ['chon' => [['ghe' => '6A', 'toa' => 0]]]);
        $this->get('/dien-thong-tin/may-bay')->assertOk()->assertSee('test@example.test')->assertSee('Nguyễn Thanh An');
        $this->get('/thanh-toan/may-bay')->assertRedirect(route('dien-thong-tin.index', 'may-bay'));
        $this->withSession(['error' => 'Thông tin đã thay đổi'])->get('/dien-thong-tin/may-bay')->assertSee('Thông tin đã thay đổi');
    }

    public function test_retry_old_failed_order_does_not_replace_current_selection(): void
    {
        $attempt = $this->prepare();
        $this->post('/thanh-toan/may-bay', $this->payload($attempt, 'bank', 'Failed'));
        $this->post('/chon-ghe/may-bay?ngay_di=2027-01-20', ['chon' => [['ghe' => '6A', 'toa' => 0]]]);
        $this->post('/dien-thong-tin/may-bay', ['ho_ten' => 'Nguyễn Thanh An', 'email' => 'test@example.test', 'dien_thoai' => '0900000001']);
        $this->post('/thanh-toan/thu-lai/'.$attempt['ma'])->assertRedirect(route('thanh-toan.ket-qua', $attempt['ma']))->assertSessionHas('error');
        $this->get('/thanh-toan/ket-qua/'.$attempt['ma'])->assertOk()->assertSee('Kiểm tra lựa chọn hiện tại');
        $this->assertSame('6A', session('chon_ghe.chon.0.ghe'));
        $this->assertCount(1, session('thanh_toan_demo'));
    }

    public function test_refresh_reuses_attempt_and_duplicate_submission_reuses_result(): void
    {
        $attempt = $this->prepare();
        $this->get('/thanh-toan/may-bay')->assertViewHas('token', $attempt['token']);
        $payload = $this->payload($attempt);
        $this->post('/thanh-toan/may-bay', $payload)->assertRedirect(route('thanh-toan.ket-qua', $attempt['ma']));
        $this->post('/thanh-toan/may-bay', $payload)->assertRedirect(route('thanh-toan.ket-qua', $attempt['ma']));
        $this->assertCount(1, session('ket_qua_demo'));
        $this->assertArrayNotHasKey('otp_demo', session('ket_qua_demo.'.$attempt['ma']));
    }

    public function test_agreement_wallet_and_otp_are_validated_at_server(): void
    {
        $attempt = $this->prepare();
        $payload = $this->payload($attempt);
        $this->postJson('/thanh-toan/may-bay', array_replace($payload, ['dong_y' => '0']))->assertUnprocessable()->assertJsonValidationErrors('dong_y');
        $this->postJson('/thanh-toan/may-bay', array_replace($payload, ['otp_demo' => '000000']))->assertUnprocessable()->assertJsonValidationErrors('otp_demo');
        $this->postJson('/thanh-toan/may-bay', array_replace($payload, ['phuong_thuc' => 'wallet']))->assertUnprocessable()->assertJsonValidationErrors('vi_demo');
        $this->assertNull(session('ket_qua_demo.'.$attempt['ma']));
    }

    public function test_failed_payment_can_retry_without_changing_booking(): void
    {
        $attempt = $this->prepare('xe-khach', true);
        $this->post('/thanh-toan/xe-khach', $this->payload($attempt, 'wallet', 'Failed'))->assertSessionHasNoErrors();
        $this->get('/thanh-toan/ket-qua/'.$attempt['ma'])->assertOk()->assertSee('Thanh toán thất bại');
        $this->post('/thanh-toan/thu-lai/'.$attempt['ma'])->assertRedirect(route('thanh-toan.index', 'xe-khach'));
        $retry = $this->get('/thanh-toan/xe-khach')->assertOk();
        $this->assertNotSame($attempt['token'], $retry->viewData('token'));
        $this->assertSame($attempt['ve'], $retry->viewData('ve'));
        $this->assertSame('Failed', session('ket_qua_demo.'.$attempt['ma'].'.trangThai'));
    }

    public function test_pending_and_successful_payments_cannot_retry(): void
    {
        $attempt = $this->prepare();
        $this->post('/thanh-toan/may-bay', $this->payload($attempt, 'bank', 'Pending'));
        $this->post('/thanh-toan/thu-lai/'.$attempt['ma'])->assertConflict();
        $this->get('/thanh-toan/don/TBUNKNOWN')->assertNotFound();
    }

    public function test_expired_attempt_and_changed_seats_cannot_pay_old_amount(): void
    {
        $attempt = $this->prepare();
        $this->withSession(['thanh_toan_demo' => [$attempt['token'] => ['ve' => $attempt['ve'], 'dichVu' => 'may-bay', 'created_at' => now()->subMinutes(31)->timestamp]]]);
        $this->post('/thanh-toan/may-bay', $this->payload($attempt))->assertRedirect(route('thanh-toan.index', 'may-bay'));
        $freshView = $this->get('/thanh-toan/may-bay')->assertOk();
        $fresh = ['token' => $freshView->viewData('token')];
        $this->post('/chon-ghe/may-bay?ngay_di=2027-01-20', ['chon' => [['ghe' => '4A', 'toa' => 0]]]);
        $this->post('/thanh-toan/may-bay', $this->payload($fresh))->assertRedirect(route('thanh-toan.index', 'may-bay'));
        $this->assertEmpty(session('ket_qua_demo'));
    }
}
