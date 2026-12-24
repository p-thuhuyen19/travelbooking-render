<?php

namespace Tests\Feature;

use App\Services\BookingService;
use App\Services\SeatHold;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\TravelFixture;
use Tests\TestCase;

class SeatHoldTest extends TestCase
{
    use DatabaseTransactions, TravelFixture;

    private array $f;

    protected function setUp(): void
    {
        parent::setUp();
        $this->f = $this->travelFixture();
    }

    /** Mở trang chọn ghế như một khách mới. */
    private function customer(int $passengers = 1, bool $round = false): array
    {
        $this->flushSession();
        $this->get(route('chon-ghe.index', array_filter(['phuongTien' => 'xe-khach', 'outbound' => $this->f['trips'][0], 'return_trip' => $round ? $this->f['trips'][1] : null, 'passengers' => $passengers])))->assertOk();

        return session()->all();
    }

    private function click(array $session, int $seat, bool $on = true)
    {
        return $this->withSession($session)->postJson('/chon-ghe/giu-ghe', ['flow_key' => $session['database_booking']['key'], 'trip' => $this->f['trips'][0], 'seat' => $seat, 'on' => $on]);
    }

    public function test_first_click_wins_and_the_other_customer_sees_the_seat_taken(): void
    {
        [$a, $b] = [$this->customer(), $this->customer()];
        $seat = $this->f['seats'][0];
        $this->assertEqualsWithDelta(600, $this->click($a, $seat)->assertOk()->json('remaining'), 2);
        $this->click($b, $seat)->assertStatus(422)->assertJsonValidationErrors('booking');
        $view = fn ($s) => $this->withSession($s)->getJson(route('trip.seats', $this->f['trips'][0]))->assertOk()->json();
        $this->assertSame([$seat], $view($a)['mine']);
        $this->assertEmpty(collect($view($a)['seats'])->firstWhere('MaGhe', $seat)['occupied']);
        $this->assertNotEmpty(collect($view($b)['seats'])->firstWhere('MaGhe', $seat)['occupied']);
        $this->withSession($b)->post(route('chon-ghe.tiep-tuc', 'xe-khach'), ['flow_key' => $b['database_booking']['key'], 'seats' => [$seat]])->assertSessionHasErrors('booking');
        $this->click($a, $seat, false)->assertOk()->assertJson(['remaining' => 0]);
        $this->click($b, $seat)->assertOk();
    }

    public function test_hold_ends_after_ten_minutes_and_more_seats_do_not_extend_it(): void
    {
        [$a, $b] = [$this->customer(2), $this->customer()];
        $this->click($a, $this->f['seats'][0])->assertOk();
        $this->travel(9)->minutes();
        $this->assertLessThanOrEqual(60, $this->click($a, $this->f['seats'][1])->assertOk()->json('remaining'));
        $this->click($b, $this->f['seats'][0])->assertStatus(422);
        $this->travel(61)->seconds();
        $this->click($b, $this->f['seats'][0])->assertOk();
    }

    public function test_one_customer_cannot_hold_more_seats_than_passengers_or_two_selections(): void
    {
        $a = $this->customer();
        $this->click($a, $this->f['seats'][0])->assertOk();
        $this->click($a, $this->f['seats'][1])->assertStatus(422);
        $this->withSession($a)->get(route('chon-ghe.index', ['phuongTien' => 'xe-khach', 'outbound' => $this->f['trips'][1], 'passengers' => 1]))->assertOk();
        $this->assertSame([], SeatHold::mine($a['database_booking']['key'], $this->f['trips'][0]));
    }

    public function test_round_trip_takes_every_seat_or_none(): void
    {
        [$trips, $seats] = [$this->f['trips'], $this->f['seats']];
        SeatHold::take('khach-khac', [$trips[1] => [$seats[0]]], 1);
        try {
            SeatHold::take('toi', [$trips[0] => [$seats[0]], $trips[1] => [$seats[0]]], 1);
            $this->fail('Phải báo mất ghế.');
        } catch (ValidationException) {
        }
        $this->assertSame([], SeatHold::mine('toi', $trips[0]));
    }

    public function test_order_replaces_the_hold_and_refuses_seats_held_by_others(): void
    {
        $data = $this->bookingData($this->f);
        SeatHold::take('toi', [$this->f['trips'][0] => $data['seats']], 1);
        try {
            app(BookingService::class)->create($data, null);
            $this->fail('Không được đặt ghế người khác đang giữ.');
        } catch (ValidationException) {
        }
        $id = app(BookingService::class)->create($data + ['hold_key' => 'toi'], null);
        $this->assertSame([], SeatHold::mine('toi', $this->f['trips'][0]));
        $this->assertSame('Held', DB::table('CHITIETDATVE')->where('MaDon', $id)->value('TrangThai'));
    }

    /** Tạo đơn với đồng hồ database lùi lại, như thể khách đã ở trang thanh toán một lúc. */
    private function orderAged(int $minutes): int
    {
        DB::statement('SET TIMESTAMP = UNIX_TIMESTAMP() - ?', [$minutes * 60]);
        try {
            return app(BookingService::class)->create($this->bookingData($this->f), null);
        } finally {
            DB::statement('SET TIMESTAMP = DEFAULT');
        }
    }

    private function minutesLeft(int $id): float
    {
        return now()->diffInSeconds(\Carbon\CarbonImmutable::parse(DB::table('CHITIETDATVE')->where('MaDon', $id)->value('HetHanGiuGhe'), 'UTC')) / 60;
    }

    public function test_opening_a_payment_code_keeps_the_seat_longer_than_the_code(): void
    {
        $id = $this->orderAged(8);
        $this->assertEqualsWithDelta(2, $this->minutesLeft($id), .1);
        $this->assertEqualsWithDelta(600, now()->diffInSeconds(self::open($id)), 3);
        $this->assertEqualsWithDelta(12, $this->minutesLeft($id), .1);
    }

    /** Mở mã thành công: tính hạn mã rồi mới cộng giờ giữ ghế. */
    private static function open(int $id): ?\Carbon\CarbonImmutable
    {
        $until = BookingService::codeUntil($id);

        return $until && BookingService::extendHold($id) ? $until : null;
    }

    public function test_time_is_added_only_after_the_code_is_opened(): void
    {
        $id = $this->orderAged(8);
        $this->assertNotNull(BookingService::codeUntil($id));
        $this->assertEqualsWithDelta(2, $this->minutesLeft($id), .1);

        // MoMo lỗi: không có mã thì không được cộng giờ.
        config(['services.momo' => ['partner_code' => 'P', 'access_key' => 'A', 'secret_key' => 'S', 'create_url' => 'https://momo.test/create', 'ipn_url' => null]]);
        \Illuminate\Support\Facades\Http::fakeSequence()->push(['resultCode' => 11])->push(['resultCode' => 0, 'payUrl' => 'https://momo.test/pay']);
        $pay = fn () => $this->withSession(['guest_orders' => [$id]])->post("/dat-ve/thanh-toan/$id", ['phuong_thuc' => 'wallet', 'vi_demo' => 'momo', 'dong_y' => 1]);
        $pay()->assertRedirect(route('booking.payment', $id));
        $this->assertEqualsWithDelta(2, $this->minutesLeft($id), .1);
        $pay()->assertRedirect(route('momo.qr', $id));
        $this->assertEqualsWithDelta(12, $this->minutesLeft($id), .1);
    }

    public function test_total_hold_is_capped_at_thirty_minutes(): void
    {
        $id = $this->orderAged(9);
        // Đơn đã tạo 14 phút: chỉ còn được giữ thêm 6 phút, mã còn 4 phút.
        $this->shift($id, 5);
        $this->assertEqualsWithDelta(240, now()->diffInSeconds(self::open($id)), 5);
        $this->assertEqualsWithDelta(6, $this->minutesLeft($id), .1);
        // Còn dưới 3 phút của mức tối đa thì không mở mã nữa.
        $this->travel(4)->minutes();
        $this->assertNull(self::open($id));
        config(['services.vnpay' => ['tmn_code' => 'T', 'hash_secret' => 'S', 'url' => 'https://vnpay.test/pay']]);
        $this->withSession(['guest_orders' => [$id]])->post("/dat-ve/thanh-toan/$id", ['phuong_thuc' => 'bank', 'dong_y' => 1])
            ->assertRedirect(route('booking.payment', $id))->assertSessionHas('error', BookingService::TOO_LATE);
    }

    /** Dời giờ đặt đơn về trước, tương đương thời gian trôi thêm. */
    private function shift(int $id, int $minutes): void
    {
        DB::table('DONDATVE')->where('MaDon', $id)->update(['NgayDat' => DB::raw("NgayDat - INTERVAL $minutes MINUTE")]);
    }

    public function test_database_refuses_extending_beyond_the_rule(): void
    {
        $id = $this->orderAged(9);
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('CHITIETDATVE')->where('MaDon', $id)->update(['HetHanGiuGhe' => DB::raw('UTC_TIMESTAMP() + INTERVAL 20 MINUTE')]);
    }

    public function test_one_clock_runs_from_the_first_seat_to_the_payment_page(): void
    {
        $a = $this->customer();
        [$first, $second] = $this->f['seats'];
        $key = $a['database_booking']['key'];
        $this->click($a, $first)->assertOk();
        // Bỏ hết ghế rồi chọn ghế khác cũng không được tính giờ lại.
        $this->travel(2)->minutes();
        $this->click($a, $first, false)->assertOk();
        $this->assertEqualsWithDelta(480, $this->click($a, $second)->assertOk()->json('remaining'), 2);
        // Sang trang điền thông tin, quay lại rồi đi tiếp: đồng hồ vẫn chạy tiếp.
        $next = fn () => $this->post(route('chon-ghe.tiep-tuc', 'xe-khach'), ['flow_key' => $key, 'seats' => [$second]])->assertSessionHasNoErrors();
        $next();
        $this->travel(3)->minutes();
        $next();
        $this->assertEqualsWithDelta(300, SeatHold::remaining($key), 2);
        $this->travelBack();
        DB::table('GIUGHETAM')->where('MaPhien', $key)->update(['HetHan' => DB::raw('UTC_TIMESTAMP() + INTERVAL 4 MINUTE')]);
        // Đơn nhận đúng 4 phút còn lại, không phải 10 phút mới.
        $this->post(route('dien-thong-tin.store', 'xe-khach'), ['flow_key' => $key, 'contact_name' => 'Khách A', 'contact_email' => 'a@example.test', 'contact_phone' => '0901234567'])->assertSessionHasNoErrors();
        $this->assertEqualsWithDelta(4, $this->minutesLeft((int) DB::table('DONDATVE')->max('MaDon')), .1);
    }

    /** Đi tới trang thanh toán và trả về mã đơn; đồng hồ còn đúng số phút cho trước. */
    private function reachPayment(string $key, int $seat, int $minutes): int
    {
        $this->post(route('chon-ghe.tiep-tuc', 'xe-khach'), ['flow_key' => $key, 'seats' => [$seat]])->assertSessionHasNoErrors();
        DB::table('GIUGHETAM')->where('MaPhien', $key)->update(['HetHan' => DB::raw("UTC_TIMESTAMP() + INTERVAL $minutes MINUTE")]);
        $this->post(route('dien-thong-tin.store', 'xe-khach'), ['flow_key' => $key, 'contact_name' => 'Khách A', 'contact_email' => 'a@example.test', 'contact_phone' => '0901234567'])->assertSessionHasNoErrors();

        return (int) DB::table('DONDATVE')->max('MaDon');
    }

    public function test_going_back_from_payment_keeps_the_seat_the_details_and_the_clock(): void
    {
        $a = $this->customer();
        [$first, $second] = $this->f['seats'];
        $key = $a['database_booking']['key'];
        $this->click($a, $first)->assertOk();
        $id = $this->reachPayment($key, $first, 4);
        $info = route('dien-thong-tin.index', ['phuongTien' => 'xe-khach', 'flow' => $key]);
        $this->get(route('booking.payment', $id))->assertOk()->assertSee('Sửa thông tin')->assertSee('Đổi ghế');
        $this->post(route('booking.payment.edit', $id), ['to' => 'info'])->assertRedirect($info);
        $this->get($info)->assertOk()->assertSee('Khách A');
        $this->assertEqualsWithDelta(240, SeatHold::remaining($key), 3);
        $this->assertSame([$first], SeatHold::mine($key, $this->f['trips'][0]));
        $this->assertSame(BookingService::EDITED, DB::table('DONDATVE')->where('MaDon', $id)->value('LyDoHuy'));

        // Đổi sang ghế khác rồi thanh toán lại: vẫn đồng hồ cũ, ghế đầu được nhả.
        $new = $this->reachPayment($key, $second, 3);
        $this->assertNotSame($id, $new);
        $this->post(route('booking.payment.edit', $new), ['to' => 'seats'])->assertRedirect($a['database_booking']['seatUrl']);
        $this->assertEqualsWithDelta(180, SeatHold::remaining($key), 3);
        $session = session()->all();
        $this->click($session, $second, false)->assertOk();
        $this->assertEqualsWithDelta(180, $this->click($session, $first)->assertOk()->json('remaining'), 3);
    }

    public function test_order_cannot_be_edited_while_a_payment_code_is_alive_or_by_others(): void
    {
        $a = $this->customer();
        $key = $a['database_booking']['key'];
        $this->click($a, $this->f['seats'][0])->assertOk();
        $id = $this->reachPayment($key, $this->f['seats'][0], 4);
        $this->withSession(["gateway.$id" => time() + 300])->post(route('booking.payment.edit', $id), ['to' => 'info'])
            ->assertRedirect(route('booking.payment', $id))->assertSessionHas('error');
        $this->assertSame('PendingConfirmation', DB::table('DONDATVE')->where('MaDon', $id)->value('TrangThai'));
        $this->flushSession();
        $this->post(route('booking.payment.edit', $id), ['to' => 'info'])->assertNotFound();
    }

    public function test_time_out_requires_choosing_again_and_keeps_the_details(): void
    {
        $a = $this->customer();
        $seat = $this->f['seats'][0];
        $key = $a['database_booking']['key'];
        $this->withSession($a)->post(route('chon-ghe.tiep-tuc', 'xe-khach'), ['flow_key' => $key, 'seats' => [$seat]])->assertSessionHasNoErrors();
        $this->travel(601)->seconds();
        $this->post(route('dien-thong-tin.store', 'xe-khach'), ['flow_key' => $key, 'intent' => 'edit-seats', 'contact_name' => 'Khách A'])
            ->assertRedirect($a['database_booking']['seatUrl'])->assertSessionHasErrors('booking');
        $this->assertSame('Khách A', session("booking_drafts.$key.contact_name"));
        $this->assertSame(0, DB::table('CHITIETDATVE')->where('MaChuyen', $this->f['trips'][0])->count());
        // Chọn lại thì có đủ 10 phút mới.
        $this->assertEqualsWithDelta(600, $this->click(session()->all(), $seat)->assertOk()->json('remaining'), 2);
    }

    public function test_losing_the_seat_while_typing_returns_to_the_map_and_keeps_the_details(): void
    {
        [$a, $b] = [$this->customer(), $this->customer()];
        $seat = $this->f['seats'][0];
        $key = $a['database_booking']['key'];
        $this->withSession($a)->post(route('chon-ghe.tiep-tuc', 'xe-khach'), ['flow_key' => $key, 'seats' => [$seat]])->assertSessionHasNoErrors();
        $a = session()->all();
        $this->travel(11)->minutes();
        $this->flushSession();
        $this->click($b, $seat)->assertOk();
        $this->flushSession();
        $this->withSession($a)->post(route('dien-thong-tin.store', 'xe-khach'), ['flow_key' => $key, 'contact_name' => 'Khách A', 'contact_email' => 'a@example.test', 'contact_phone' => '0901234567'])
            ->assertRedirect($a['database_booking']['seatUrl'])->assertSessionHasErrors('booking');
        $this->assertSame('Khách A', session("booking_drafts.$key.contact_name"));
        $this->get(route('dien-thong-tin.index', ['phuongTien' => 'xe-khach', 'flow' => $key]))->assertRedirect($a['database_booking']['seatUrl']);
    }
}
