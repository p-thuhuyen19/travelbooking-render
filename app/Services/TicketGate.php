<?php

namespace App\Services;

use App\Support\PlaceLabel;
use App\Support\TravelClock;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Cổng soát vé: tạo nội dung QR có chữ ký và ghi nhận mỗi vé đúng một lần. */
class TicketGate
{
    private const PREFIX = 'TBV';
    private static ?bool $ready = null;

    /** Bảng SOATVE có thể chưa được tạo trên máy vừa cập nhật code. */
    public static function ready(): bool
    {
        return self::$ready ??= Schema::hasTable('SOATVE');
    }

    /** Nội dung in vào QR. Không biết APP_KEY thì không tự tạo được mã hợp lệ. */
    public static function token(string $code): string
    {
        return self::PREFIX.'.'.$code.'.'.strtoupper(substr(hash_hmac('sha256', 've:'.$code, (string) config('app.key')), 0, 20));
    }

    /** @return array{status:string,title:string,message:string,ticket?:array,confirm?:bool} */
    public function scan(string $input, int $staff, bool $confirmed = false): array
    {
        $input = strtoupper(trim($input));
        $signed = str_starts_with($input, self::PREFIX.'.');
        $code = $signed ? (explode('.', $input)[1] ?? '') : $input;
        if ($signed && !hash_equals(self::token($code), $input)) {
            return $this->reply('invalid', 'Vé giả', 'Mã QR này không do TravelBooking phát hành.');
        }

        return DB::transaction(function () use ($code, $signed, $staff, $confirmed) {
            $row = $this->find($code);
            if (!$row) return $this->reply('invalid', 'Không có vé này', 'Mã không phải vé TravelBooking hoặc vé không tồn tại.');

            $ticket = $this->present($row);
            if ($row->ThoiGianSoat) {
                return $this->reply('used', 'Vé đã sử dụng', 'Đã soát lúc '.$this->local($row->ThoiGianSoat)->format('H:i:s d/m/Y').($row->NguoiSoat ? ' bởi '.$row->NguoiSoat : '').'.', $ticket);
            }
            if ($row->VeTrangThai !== 'Issued' || $row->ChiTiet !== 'Confirmed' || !in_array($row->Don, ['Confirmed', 'Completed'], true)) {
                return $this->reply('invalid', 'Vé đã hủy', 'Vé hoặc đơn không còn hiệu lực.', $ticket);
            }
            if ($row->Chuyen === 'Cancelled') return $this->reply('invalid', 'Chuyến đã hủy', 'Hướng dẫn khách liên hệ hỗ trợ.', $ticket);
            if ($row->Chuyen === 'Completed' || $row->ThoiGianDen < TravelClock::nowUtc()->toDateTimeString()) {
                return $this->reply('invalid', 'Chuyến đã kết thúc', 'Vé này của chuyến '.$ticket['time'].'.', $ticket);
            }
            // Mỗi vé chỉ xét đúng ngày đi của vé đó. Chuyến sát nửa đêm được soát trước hoặc sau 6 giờ.
            $start = $this->local($row->ThoiGianKhoiHanh);
            if (!$start->isSameDay(TravelClock::today()) && abs($start->diffInMinutes(TravelClock::nowUtc())) > 360) {
                $leg = $row->KieuHanhTrinh === 'RoundTrip' ? ($row->ChieuDi === 'Return' ? 'Vé lượt về, đi' : 'Vé lượt đi, đi') : 'Vé đi';

                return $this->reply('invalid', $start->gt(TravelClock::today()) ? 'Chưa tới ngày đi' : 'Đã qua ngày đi', $leg.' ngày '.$start->format('d/m/Y').'. Vé chưa bị tính là đã sử dụng.', $ticket);
            }
            // Mã gõ tay không có chữ ký nên cần nhân viên xem giấy tờ.
            if (!$signed && !$confirmed) return $this->reply('warning', 'Mã nhập tay', 'Đối chiếu họ tên với giấy tờ của khách trước khi cho qua.', $ticket, true);

            try {
                DB::table('SOATVE')->insert(['MaVe' => $row->MaVe, 'MaNguoiSoat' => $staff, 'CachSoat' => $signed ? 'QR' : 'NhapTay', 'ThoiGianSoat' => now('UTC')->toDateTimeString()]);
            } catch (QueryException $e) {
                if (($e->errorInfo[1] ?? 0) !== 1062) throw $e;

                return $this->reply('used', 'Vé đã sử dụng', 'Vé vừa được soát ở một máy khác.', $ticket);
            }

            return $this->reply('ok', 'Mời qua cổng', 'Đã ghi nhận sử dụng vé.', $ticket);
        });
    }

    /** Các lượt soát mới nhất để hiện dưới máy quét. */
    public static function recent(int $limit = 8)
    {
        return self::ready() ? DB::table('SOATVE as s')->join('VE as v', 'v.MaVe', '=', 's.MaVe')
            ->join('CHITIETDATVE as ct', 'ct.MaChiTiet', '=', 'v.MaChiTiet')->join('HANHKHACH as hk', 'hk.MaHanhKhach', '=', 'ct.MaHanhKhach')
            ->join('GHE as g', 'g.MaGhe', '=', 'ct.MaGhe')->orderByDesc('s.MaSoat')->limit($limit)
            ->get(['v.KyHieuVe', 'hk.HoTen', 'g.KyHieuGhe', 's.ThoiGianSoat']) : collect();
    }

    private function find(string $code): ?object
    {
        return DB::table('VE as v')->join('CHITIETDATVE as ct', 'ct.MaChiTiet', '=', 'v.MaChiTiet')
            ->join('DONDATVE as d', 'd.MaDon', '=', 'ct.MaDon')->join('HANHKHACH as hk', 'hk.MaHanhKhach', '=', 'ct.MaHanhKhach')
            ->join('HANHTRINH as h', 'h.MaHanhTrinh', '=', 'ct.MaHanhTrinh')
            ->join('GHE as g', 'g.MaGhe', '=', 'ct.MaGhe')->join('CHUYEN as c', 'c.MaChuyen', '=', 'ct.MaChuyen')->join('TUYEN as t', 't.MaTuyen', '=', 'c.MaTuyen')
            ->join('NHACUNGCAP as n', 'n.MaNhaCungCap', '=', 't.MaNhaCungCap')
            ->join('DIEMDONTRA as a', 'a.MaDiem', '=', 't.MaDiemDon')->join('DIAPHUONG as pa', 'pa.MaDiaPhuong', '=', 'a.MaDiaPhuong')
            ->join('DIEMDONTRA as b', 'b.MaDiem', '=', 't.MaDiemTra')->join('DIAPHUONG as pb', 'pb.MaDiaPhuong', '=', 'b.MaDiaPhuong')
            ->leftJoin('SOATVE as s', 's.MaVe', '=', 'v.MaVe')->leftJoin('TAIKHOAN as tk', 'tk.MaTaiKhoan', '=', 's.MaNguoiSoat')
            ->where('v.KyHieuVe', $code)->first(['v.MaVe', 'v.KyHieuVe', 'v.TrangThai as VeTrangThai', 'ct.TrangThai as ChiTiet', 'd.TrangThai as Don', 'd.MaTraCuu', 'd.KieuHanhTrinh', 'h.ChieuDi',
                'hk.HoTen', 'g.KyHieuGhe', 'g.KhoangToa', 'c.TrangThai as Chuyen', 'c.KyHieuChuyen', 'c.ThoiGianKhoiHanh', 'c.ThoiGianDen', 'n.TenNhaCungCap',
                'pa.TenDiaPhuong as Di', 'pb.TenDiaPhuong as Den', 's.ThoiGianSoat', 'tk.HoTen as NguoiSoat']);
    }

    private function present(object $row): array
    {
        return ['code' => $row->KyHieuVe, 'order' => $row->MaTraCuu, 'passenger' => $row->HoTen,
            'seat' => ($row->KhoangToa ? 'Toa '.$row->KhoangToa.' · ' : '').'Ghế '.$row->KyHieuGhe,
            'trip' => PlaceLabel::display($row->Di).' → '.PlaceLabel::display($row->Den),
            'carrier' => $row->TenNhaCungCap.' · '.$row->KyHieuChuyen, 'time' => $this->local($row->ThoiGianKhoiHanh)->format('H:i d/m/Y')];
    }

    private function local(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($time, 'UTC')->setTimezone('Asia/Ho_Chi_Minh');
    }

    private function reply(string $status, string $title, string $message, ?array $ticket = null, bool $confirm = false): array
    {
        return compact('status', 'title', 'message', 'ticket', 'confirm');
    }
}
