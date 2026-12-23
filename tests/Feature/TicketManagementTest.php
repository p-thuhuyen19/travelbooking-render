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

    public function test_wrong_day_and_typed_codes_need_staff_confirmation(): void
    {
        $t = $this->ticket();
        $this->admin();
        $this->scan(TicketGate::token($t->KyHieuVe))->assertJsonPath('status', 'warning')->assertJsonPath('confirm', true);
        $this->today($t);
        $this->scan(strtolower($t->KyHieuVe))->assertJsonPath('status', 'warning');
        $this->scan($t->KyHieuVe, true)->assertJsonPath('status', 'ok');
    }

    public function test_only_staff_can_scan(): void
    {
        $token = TicketGate::token($this->ticket()->KyHieuVe);
        $this->postJson('/admin/ve/soat-ve', ['code' => $token])->assertUnauthorized();
        $this->actingAs($this->accountFixture())->postJson('/admin/ve/soat-ve', ['code' => $token])->assertForbidden();
    }
}
