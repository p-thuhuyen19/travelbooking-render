<?php

namespace Tests\Feature;

use App\Services\BookingService;
use App\Services\TicketGate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\TravelFixture;
use Tests\TestCase;

class TicketManagementTest extends TestCase
{
    use DatabaseTransactions, TravelFixture;

    private function ticket(): object
    {
        $service = app(BookingService::class);
        $id = $service->create($this->bookingData($this->travelFixture()), null);
        $service->payLocal($id);

        return DB::table('CHITIETDATVE as c')->join('VE as v', 'v.MaChiTiet', '=', 'c.MaChiTiet')->join('DONDATVE as d', 'd.MaDon', '=', 'c.MaDon')
            ->join('CHUYEN as t', 't.MaChuyen', '=', 'c.MaChuyen')->where('c.MaDon', $id)->first(['c.MaChiTiet', 'v.KyHieuVe', 'd.MaTraCuu', 't.ThoiGianKhoiHanh']);
    }

    private function admin(): void
    {
        $account = $this->accountFixture();
        $account->forceFill(['VaiTro' => 'Admin'])->save();
        $this->actingAs($account, 'travel');
    }

    public function test_guests_and_customers_cannot_open_or_change_tickets(): void
    {
        $t = $this->ticket();
        $this->get('/admin/ve')->assertRedirect(route('login'));
        $this->post("/admin/ve/$t->MaChiTiet/huy")->assertRedirect(route('login'));
        $this->actingAs($this->accountFixture())->get('/admin/ve')->assertForbidden();
        $this->assertSame('Issued', DB::table('VE')->where('MaChiTiet', $t->MaChiTiet)->value('TrangThai'));
    }

    public function test_admin_lists_filters_and_cancels(): void
    {
        $t = $this->ticket();
        $this->admin();
        $start = \Carbon\CarbonImmutable::parse($t->ThoiGianKhoiHanh, 'UTC')->setTimezone('Asia/Ho_Chi_Minh');
        $query = fn ($more = []) => '/admin/ve?'.http_build_query(['search' => $t->MaTraCuu] + $more);
        $this->get($query())->assertOk()->assertSee('Quản lý vé')->assertSee($t->KyHieuVe)->assertSee($start->format('d/m/Y H:i'));
        $this->get($query(['date' => $start->toDateString(), 'service' => 'Bus', 'status' => 'issued']))->assertOk()->assertSee($t->KyHieuVe);
        $this->get($query(['date' => $start->subDays(3)->toDateString()]))->assertOk()->assertDontSee($t->KyHieuVe);
        $this->getJson('/admin/ve/export?search='.$t->MaTraCuu)->assertOk()->assertJsonPath('data.0.code', $t->KyHieuVe);
        $this->post("/admin/ve/$t->MaChiTiet/huy")->assertSessionHas('success');
        $this->assertSame('Invalid', DB::table('VE')->where('MaChiTiet', $t->MaChiTiet)->value('TrangThai'));
        $this->post("/admin/ve/$t->MaChiTiet/huy")->assertSessionHas('error');
        $this->get($query(['status' => 'cancelled']))->assertOk()->assertSee($t->KyHieuVe);
    }

    public function test_unpaid_orders_stay_in_orders_and_never_appear_as_tickets(): void
    {
        $id = app(BookingService::class)->create($this->bookingData($this->travelFixture()), null);
        $order = DB::table('DONDATVE')->where('MaDon', $id)->first();
        $detail = DB::table('CHITIETDATVE')->where('MaDon', $id)->value('MaChiTiet');
        $this->admin();
        $hidden = function () use ($order, $detail) {
            $this->getJson('/admin/ve/export?search='.$order->MaTraCuu)->assertOk()->assertJsonCount(0, 'data');
            $this->post("/admin/ve/$detail/phat-hanh")->assertNotFound();
            $this->get('/admin/quan-ly-dat-dich-vu?search='.$order->MaTraCuu)->assertOk()->assertSee($order->MaTraCuu)->assertDontSee('>Đã hủy<', false);
        };
        $hidden();
        DB::table('THANHTOAN')->insert(['MaDon' => $id, 'MaLanThu' => 'TEST-'.$order->MaTraCuu, 'SoTien' => $order->TongTien, 'PhuongThuc' => 'EWallet', 'CongThanhToan' => 'MoMo', 'TrangThai' => 'Failed']);
        DB::table('DONDATVE')->where('MaDon', $id)->update(['TrangThai' => 'Cancelled', 'NgayHuy' => now('UTC'), 'LyDoHuy' => 'Thanh toán không thành công']);
        DB::table('CHITIETDATVE')->where('MaDon', $id)->update(['TrangThai' => 'Released']);
        $hidden();
    }

    public function test_sending_does_not_claim_success_without_a_real_mailer(): void
    {
        $t = $this->ticket();
        $this->admin();
        config(['mail.default' => 'log']);
        $this->post("/admin/ve/$t->MaChiTiet/gui-email")->assertSessionHas('error');
    }

    private function today(object $t): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse($t->ThoiGianKhoiHanh, 'UTC')->subMinute());
    }

    public function test_orders_and_offers_export_rows_for_the_picker(): void
    {
        $this->admin();
        $order = DB::table('DONDATVE')->orderByDesc('NgayDat')->orderByDesc('MaDon')->first();
        $rows = $this->getJson('/admin/quan-ly-dat-dich-vu?export=1')->assertOk()->assertJsonPath('data.0.code', $order->MaTraCuu)->json('data');
        $this->assertCount(DB::table('DONDATVE')->count(), $rows);
        $this->getJson('/admin/quan-ly-dat-dich-vu?export=1&search='.$order->MaTraCuu)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/admin/quan-ly-uu-dai?export=1')->assertOk()->assertJsonCount(DB::table('UUDAI')->count(), 'data');
    }

    private function scan(string $code, bool $confirmed = false)
    {
        return $this->postJson('/admin/ve/soat-ve', compact('code', 'confirmed'))->assertOk();
    }

    public function test_scanning_a_signed_qr_marks_the_ticket_used_once(): void
    {
        $t = $this->ticket();
        $this->today($t);
        $this->admin();
        $this->get('/admin/ve/soat-ve')->assertOk()->assertSee('Bật camera');
        $this->scan(TicketGate::token($t->KyHieuVe))->assertJsonPath('status', 'ok')->assertJsonPath('ticket.code', $t->KyHieuVe);
        $this->scan(TicketGate::token($t->KyHieuVe))->assertJsonPath('status', 'used');
        $this->assertSame(1, DB::table('SOATVE as s')->join('VE as v', 'v.MaVe', '=', 's.MaVe')->where('v.KyHieuVe', $t->KyHieuVe)->count());
        $this->get('/admin/ve?status=used&search='.$t->MaTraCuu)->assertOk()->assertSee($t->KyHieuVe);
        $this->get('/admin/ve?status=issued&search='.$t->MaTraCuu)->assertOk()->assertDontSee($t->KyHieuVe);
        $this->post("/admin/ve/$t->MaChiTiet/huy")->assertSessionHas('error');
    }

    public function test_forged_unknown_and_cancelled_tickets_are_refused(): void
    {
        $t = $this->ticket();
        $this->today($t);
        $this->admin();
        $this->scan('TBV.'.$t->KyHieuVe.'.'.str_repeat('A', 20), true)->assertJsonPath('status', 'invalid');
        $this->scan('TBV.', true)->assertJsonPath('status', 'invalid');
        $this->scan('https://example.com', true)->assertJsonPath('status', 'invalid');
        DB::table('VE')->where('MaChiTiet', $t->MaChiTiet)->update(['TrangThai' => 'Invalid']);
        $this->scan(TicketGate::token($t->KyHieuVe), true)->assertJsonPath('status', 'invalid');
        $this->assertFalse(DB::table('SOATVE as s')->join('VE as v', 'v.MaVe', '=', 's.MaVe')->where('v.KyHieuVe', $t->KyHieuVe)->exists());
    }

    public function test_wrong_day_is_refused_without_asking_and_typed_codes_need_confirmation(): void
    {
        $t = $this->ticket();
        $this->admin();
        $scans = fn () => DB::table('SOATVE')->whereIn('MaVe', DB::table('VE')->where('KyHieuVe', $t->KyHieuVe)->select('MaVe'))->count();
        // Chưa tới ngày: không hỏi, xác nhận cũng không qua, vé vẫn còn nguyên.
        foreach ([false, true] as $confirmed) {
            $this->scan(TicketGate::token($t->KyHieuVe), $confirmed)->assertJsonPath('status', 'invalid')->assertJsonPath('confirm', false)->assertJsonPath('title', 'Chưa tới ngày đi');
        }
        $this->assertSame(0, $scans());
        // Đúng ngày quét lại thì qua bình thường; mã gõ tay phải đối chiếu giấy tờ.
        $this->today($t);
        $this->scan(strtolower($t->KyHieuVe))->assertJsonPath('status', 'warning')->assertJsonPath('confirm', true);
        $this->scan($t->KyHieuVe, true)->assertJsonPath('status', 'ok');
        $this->assertSame(1, $scans());
    }

    public function test_a_trip_just_after_midnight_can_be_scanned_the_evening_before(): void
    {
        $t = $this->ticket();
        $this->admin();
        $start = \Carbon\CarbonImmutable::parse($t->ThoiGianKhoiHanh, 'UTC');
        $this->travelTo($start->subHours(5));
        $this->scan(TicketGate::token($t->KyHieuVe))->assertJsonPath('status', 'ok');
    }

    public function test_round_trip_tickets_are_checked_one_by_one(): void
    {
        $service = app(BookingService::class);
        $f = $this->travelFixture();
        $data = $this->bookingData($f);
        $id = $service->create(['return_trip' => $f['trips'][1], 'return_seats' => $data['seats']] + $data, null);
        $service->payLocal($id);
        $rows = DB::table('VE as v')->join('CHITIETDATVE as c', 'c.MaChiTiet', '=', 'v.MaChiTiet')->join('HANHTRINH as h', 'h.MaHanhTrinh', '=', 'c.MaHanhTrinh')
            ->join('CHUYEN as t', 't.MaChuyen', '=', 'c.MaChuyen')->where('c.MaDon', $id)->get(['v.KyHieuVe', 'h.ChieuDi', 't.ThoiGianKhoiHanh'])->keyBy('ChieuDi');
        $out = \Carbon\CarbonImmutable::parse($rows['Outbound']->ThoiGianKhoiHanh, 'UTC');
        $this->admin();
        $this->travelTo($out->subMinute());
        $this->scan(TicketGate::token($rows['Outbound']->KyHieuVe))->assertJsonPath('status', 'ok');
        $this->travelTo(\Carbon\CarbonImmutable::parse($rows['Return']->ThoiGianKhoiHanh, 'UTC')->subDays(2));
        $this->assertStringContainsString('Vé lượt về', $this->scan(TicketGate::token($rows['Return']->KyHieuVe))->assertJsonPath('title', 'Chưa tới ngày đi')->json('message'));
        $this->travelTo(\Carbon\CarbonImmutable::parse($rows['Return']->ThoiGianKhoiHanh, 'UTC')->subMinute());
        $this->scan(TicketGate::token($rows['Return']->KyHieuVe))->assertJsonPath('status', 'ok');
    }

    public function test_only_staff_can_scan(): void
    {
        $token = TicketGate::token($this->ticket()->KyHieuVe);
        $this->postJson('/admin/ve/soat-ve', ['code' => $token])->assertUnauthorized();
        $this->actingAs($this->accountFixture())->postJson('/admin/ve/soat-ve', ['code' => $token])->assertForbidden();
    }
}
