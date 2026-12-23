<?php

namespace App\Services;

use App\Mail\TicketMail;
use App\Support\PlaceLabel;
use App\Support\QrPng;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * Gửi vé điện tử qua email. Đơn vừa thanh toán được xếp vào GUIVE, tiến trình nền gửi và tự thử lại,
 * nên máy chủ mail chậm hay lỗi cũng không ảnh hưởng tới thanh toán.
 */
class TicketMailer
{
    private const TRIES = 5;
    private static ?bool $ready = null;

    /** MAIL_MAILER=log chỉ ghi nhật ký, không có thư nào tới khách. */
    public static function configured(): bool
    {
        $mailer = config('mail.default');
        if ($mailer === 'log' || (!$mailer)) return false;

        return $mailer !== 'smtp' || (config('mail.mailers.smtp.username') && config('mail.mailers.smtp.password'));
    }

    public static function enabled(): bool
    {
        return self::configured() && (self::$ready ??= Schema::hasTable('GUIVE'));
    }

    /** Gọi trong transaction xác nhận đơn. */
    public static function queue(int $order): void
    {
        if (self::enabled()) DB::table('GUIVE')->insertOrIgnore(['MaDon' => $order, 'ThuLaiLuc' => now('UTC')->toDateTimeString()]);
    }

    public static function sendPending(): int
    {
        if (!self::enabled()) return 0;
        $sent = 0;
        $rows = DB::table('GUIVE')->where('TrangThai', 'Pending')->where('ThuLaiLuc', '<=', now('UTC')->toDateTimeString())->orderBy('ThuLaiLuc')->limit(20)->get();
        foreach ($rows as $row) {
            $tries = $row->SoLan + 1;
            // Giữ chỗ trước khi gửi, để tiến trình khác không gửi trùng.
            $claimed = DB::table('GUIVE')->where(['MaDon' => $row->MaDon, 'SoLan' => $row->SoLan, 'TrangThai' => 'Pending'])
                ->update(['SoLan' => $tries, 'ThuLaiLuc' => now('UTC')->addMinutes(2 ** $tries)->toDateTimeString()]);
            if (!$claimed) continue;
            try {
                $done = self::send($row->MaDon) ? 'Sent' : 'Skipped';
                DB::table('GUIVE')->where('MaDon', $row->MaDon)->update(['TrangThai' => $done, 'GuiLuc' => $done === 'Sent' ? now('UTC')->toDateTimeString() : null]);
                $sent += $done === 'Sent';
            } catch (\Throwable $error) {
                Log::warning("Chưa gửi được vé của đơn $row->MaDon (lần $tries): ".$error->getMessage());
                if ($tries >= self::TRIES) DB::table('GUIVE')->where('MaDon', $row->MaDon)->update(['TrangThai' => 'Failed']);
            }
        }

        return $sent;
    }

    /** Gửi mọi vé còn hiệu lực của đơn, hoặc một vé. Trả về false khi không còn vé nào để gửi. */
    public static function send(int $id, ?int $detail = null): bool
    {
        $order = DB::table('DONDATVE')->where('MaDon', $id)->first();
        $rows = DB::table('VE as v')->join('CHITIETDATVE as ct', 'ct.MaChiTiet', '=', 'v.MaChiTiet')->join('HANHTRINH as h', 'h.MaHanhTrinh', '=', 'ct.MaHanhTrinh')
            ->join('HANHKHACH as p', 'p.MaHanhKhach', '=', 'ct.MaHanhKhach')->join('GHE as g', 'g.MaGhe', '=', 'ct.MaGhe')
            ->where('ct.MaDon', $id)->where('v.TrangThai', 'Issued')->when($detail, fn ($q) => $q->where('ct.MaChiTiet', $detail))
            ->orderBy('ct.MaHanhTrinh')->orderBy('ct.MaChiTiet')->get(['v.KyHieuVe', 'ct.MaChuyen', 'ct.MaHanhTrinh', 'h.ChieuDi', 'p.HoTen', 'g.KyHieuGhe', 'g.KhoangToa', 'g.LoaiGhe']);
        if (!$order || !in_array($order->TrangThai, ['Confirmed', 'Completed'], true) || $rows->isEmpty()) return false;

        $local = fn ($time) => CarbonImmutable::parse($time, 'UTC')->setTimezone('Asia/Ho_Chi_Minh');
        $legs = $rows->groupBy('MaHanhTrinh')->map(function ($tickets) use ($local, $order) {
            $trip = app(Catalog::class)->tripQuery()->where('c.MaChuyen', $tickets[0]->MaChuyen)->first();
            [$start, $end] = [$local($trip->ThoiGianKhoiHanh), $local($trip->ThoiGianDen)];

            return ['name' => $tickets[0]->ChieuDi === 'Outbound' ? 'Lượt đi' : 'Lượt về', 'carrier' => $trip->TenNhaCungCap.' · '.$trip->KyHieuChuyen,
                'from' => PlaceLabel::display($trip->NoiDi), 'to' => PlaceLabel::display($trip->NoiDen), 'fromPoint' => PlaceLabel::display($trip->DiemDi), 'toPoint' => PlaceLabel::display($trip->DiemDen),
                'date' => $start->format('d/m/Y'), 'start' => $start->format('H:i'), 'end' => $end->format('H:i').($start->isSameDay($end) ? '' : ' ('.$end->format('d/m').')'),
                'tickets' => $tickets->map(fn ($t) => ['code' => $t->KyHieuVe, 'passenger' => $t->HoTen,
                    'seat' => ($t->KhoangToa !== '' && $order->LoaiPhuongTien === 'Train' ? 'Toa '.$t->KhoangToa.' · ' : '').(str_starts_with($t->LoaiGhe, 'Sleeper') ? 'Giường ' : 'Ghế ').$t->KyHieuGhe.' · '.\App\Support\SeatClassLabels::label($t->LoaiGhe),
                    'png' => QrPng::make(TicketGate::token($t->KyHieuVe))])->all()];
        })->values()->all();
        Mail::to($order->EmailLienHe)->send(new TicketMail($order, $legs));

        return true;
    }
}
