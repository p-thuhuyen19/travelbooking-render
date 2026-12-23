<?php

namespace Tests\Feature;

use App\Mail\TicketMail;
use App\Services\BookingService;
use App\Services\TicketMailer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\TravelFixture;
use Tests\TestCase;

class TicketMailTest extends TestCase
{
    use DatabaseTransactions, TravelFixture;

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('GUIVE')->update(['TrangThai' => 'Skipped']);
        config(['mail.default' => 'array']);
    }

    private function paid(): int
    {
        $f = $this->travelFixture();
        $bookings = app(BookingService::class);
        $id = $bookings->create(['return_trip' => $f['trips'][1], 'return_seats' => [$f['seats'][0]]] + $this->bookingData($f), null);
        $order = DB::table('DONDATVE')->where('MaDon', $id)->first();
        $bookings->payBank($order->MaTraCuu, (int) $order->TongTien, 'mail-'.$id, 'MoMo', 'EWallet');
        $bookings->payBank($order->MaTraCuu, (int) $order->TongTien, 'mail-'.$id, 'MoMo', 'EWallet');

        return $id;
    }

    private function row(int $id): ?object
    {
        return DB::table('GUIVE')->where('MaDon', $id)->first();
    }

    public function test_paid_order_is_mailed_once_with_a_real_qr_per_ticket(): void
    {
        $id = $this->paid();
        $this->assertSame('Pending', $this->row($id)->TrangThai);
        $this->assertSame(1, TicketMailer::sendPending());
        $this->assertSame(0, TicketMailer::sendPending());
        $this->assertSame('Sent', $this->row($id)->TrangThai);

        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $mail = $messages[0]->getOriginalMessage();
        $this->assertSame('contact@example.test', $mail->getTo()[0]->getAddress());
        $codes = DB::table('VE as v')->join('CHITIETDATVE as c', 'c.MaChiTiet', '=', 'v.MaChiTiet')->where('c.MaDon', $id)->pluck('v.KyHieuVe');
        $this->assertCount(2, $codes);
        foreach ($codes as $code) $this->assertStringContainsString($code, $mail->getHtmlBody());
        $this->assertCount(2, $mail->getAttachments());
        $this->assertStringStartsWith("\x89PNG", $mail->getAttachments()[0]->getBody());
        $this->assertStringContainsString('cid:', $mail->getHtmlBody());
        $this->assertStringContainsString('Lượt về', $mail->getTextBody());
    }

    public function test_a_failing_mail_server_never_breaks_payment_and_is_retried(): void
    {
        $id = $this->paid();
        Mail::shouldReceive('to')->times(5)->andThrow(new \RuntimeException('smtp down'));
        foreach (range(1, 6) as $_) {
            TicketMailer::sendPending();
            $this->travel(40)->minutes();
        }
        $this->assertSame('Confirmed', DB::table('DONDATVE')->where('MaDon', $id)->value('TrangThai'));
        $this->assertSame('Failed', $this->row($id)->TrangThai);
        $this->assertSame(5, (int) $this->row($id)->SoLan);
    }

    public function test_nothing_is_queued_without_a_real_mailer_and_cancelled_tickets_are_skipped(): void
    {
        config(['mail.default' => 'log']);
        $this->assertNull($this->row($this->paid()));
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.username' => null]);
        $this->assertNull($this->row($this->paid()));
        config(['mail.default' => 'array']);
        $id = $this->paid();
        DB::table('VE')->whereIn('MaChiTiet', DB::table('CHITIETDATVE')->where('MaDon', $id)->pluck('MaChiTiet'))->update(['TrangThai' => 'Invalid']);
        $this->assertSame(0, TicketMailer::sendPending());
        $this->assertSame('Skipped', $this->row($id)->TrangThai);
    }

    public function test_admin_resends_one_ticket(): void
    {
        $id = $this->paid();
        $detail = DB::table('CHITIETDATVE')->where('MaDon', $id)->min('MaChiTiet');
        $account = $this->accountFixture();
        $account->forceFill(['VaiTro' => 'Admin'])->save();
        Mail::fake();
        $this->actingAs($account, 'travel')->post("/admin/ve/$detail/gui-email")->assertSessionHas('success');
        Mail::assertSent(TicketMail::class, fn ($m) => count($m->legs) === 1 && count($m->legs[0]['tickets']) === 1 && $m->hasTo('contact@example.test'));
    }
}
