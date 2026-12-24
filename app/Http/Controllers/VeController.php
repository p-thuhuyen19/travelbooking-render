<?php

namespace App\Http\Controllers;

use App\Services\TicketGate;
use App\Services\TicketMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VeController extends Controller
{
    private const PER_PAGE = 7;
    private const SERVICES = ['Bus' => 'Xe khách', 'Train' => 'Tàu hỏa', 'Flight' => 'Máy bay'];
    private const STATUSES = ['pending' => 'Chờ phát hành', 'issued' => 'Đã phát hành', 'used' => 'Đã sử dụng', 'cancelled' => 'Đã hủy'];

    // Trạng thái hiển thị được suy ra từ vé, đơn, chi tiết đặt và chuyến.
    private const STATUS_SQL = "CASE
        WHEN v.TrangThai = 'Invalid' OR d.TrangThai IN ('Cancelled','Expired') OR ct.TrangThai = 'Released' OR c.TrangThai = 'Cancelled' THEN 'cancelled'
        WHEN v.MaVe IS NULL THEN 'pending'
        WHEN c.TrangThai = 'Completed' THEN 'used'
        ELSE 'issued' END";

    /** Vé đã quét qua cổng luôn là "Đã sử dụng". */
    private function statusSql(): string
    {
        return TicketGate::ready() ? str_replace('CASE', 'CASE WHEN sv.MaVe IS NOT NULL THEN \'used\'', self::STATUS_SQL) : self::STATUS_SQL;
    }

    private function baseQuery()
    {
        return DB::table('CHITIETDATVE as ct')
            ->join('DONDATVE as d', 'd.MaDon', '=', 'ct.MaDon')
            ->join('HANHKHACH as hk', 'hk.MaHanhKhach', '=', 'ct.MaHanhKhach')
            ->join('CHUYEN as c', 'c.MaChuyen', '=', 'ct.MaChuyen')
            ->join('TUYEN as t', 't.MaTuyen', '=', 'c.MaTuyen')
            ->join('NHACUNGCAP as ncc', 'ncc.MaNhaCungCap', '=', 't.MaNhaCungCap')
            ->join('DIEMDONTRA as don', 'don.MaDiem', '=', 't.MaDiemDon')
            ->join('DIEMDONTRA as tra', 'tra.MaDiem', '=', 't.MaDiemTra')
            ->join('DIAPHUONG as p1', 'p1.MaDiaPhuong', '=', 'don.MaDiaPhuong')
            ->join('DIAPHUONG as p2', 'p2.MaDiaPhuong', '=', 'tra.MaDiaPhuong')
            ->join('GHE as g', 'g.MaGhe', '=', 'ct.MaGhe')
            ->leftJoin('VE as v', 'v.MaChiTiet', '=', 'ct.MaChiTiet')
            // Chỉ đơn đã thanh toán mới có vé. Đơn chưa trả tiền chỉ nằm ở Quản lý đặt dịch vụ.
            ->where(fn ($q) => $q->whereNotNull('v.MaVe')->orWhereExists(fn ($p) => $p->selectRaw('1')->from('THANHTOAN as tt')->whereColumn('tt.MaDon', 'd.MaDon')
                ->where(fn ($s) => $s->where('tt.TrangThai', 'Success')
                    ->orWhere(fn ($r) => $r->whereIn('tt.TrangThai', ['RefundPending', 'Refunded'])->where('tt.DaXacNhanDon', 1)))))
            ->when(TicketGate::ready(), fn ($q) => $q->leftJoin('SOATVE as sv', 'sv.MaVe', '=', 'v.MaVe')->leftJoin('TAIKHOAN as ns', 'ns.MaTaiKhoan', '=', 'sv.MaNguoiSoat'));
    }

    private function filteredQuery(Request $request, bool $withStatus = true)
    {
        $query = $this->baseQuery();

        if ($request->filled('search')) {
            $like = '%' . $request->string('search') . '%';
            $query->where(fn ($q) => $q->where('v.KyHieuVe', 'like', $like)
                ->orWhere('d.MaTraCuu', 'like', $like)
                ->orWhere('hk.HoTen', 'like', $like));
        }
        if ($request->filled('service')) $query->where('t.LoaiPhuongTien', $request->service);
        if ($request->filled('supplier')) $query->where('ncc.MaNhaCungCap', $request->supplier);
        // Database lưu giờ UTC, còn người quản trị lọc theo ngày Việt Nam.
        if ($request->filled('date') && preg_match('/^\d{4}-\d{2}-\d{2}$/D', (string) $request->date)) {
            $query->whereRaw('DATE(DATE_ADD(c.ThoiGianKhoiHanh, INTERVAL 7 HOUR)) = ?', [$request->date]);
        }
        if ($request->filled('trip')) {
            [$from, $to] = array_pad(explode('-', (string) $request->string('trip')), 2, 0);
            $query->where('p1.MaDiaPhuong', $from)->where('p2.MaDiaPhuong', $to);
        }
        if ($withStatus && $request->filled('status')) {
            $query->whereRaw('(' . $this->statusSql() . ') = ?', [$request->status]);
        }

        return $query;
    }

    private function selectRows($query)
    {
        return $query->select(
            'ct.MaChiTiet', 'ct.MaDon', 'v.KyHieuVe', 'd.MaTraCuu', 'd.EmailLienHe', 'd.DienThoaiLienHe', 'hk.HoTen',
            't.LoaiPhuongTien', 'p1.TenDiaPhuong as DiemDi', 'p2.TenDiaPhuong as DiemDen',
            'g.KyHieuGhe', 'g.KhoangToa', 'c.ThoiGianKhoiHanh', 'ncc.TenNhaCungCap',
            DB::raw('(' . $this->statusSql() . ') as status'),
            DB::raw(TicketGate::ready() ? 'sv.ThoiGianSoat, ns.HoTen as NguoiSoat' : 'NULL as ThoiGianSoat, NULL as NguoiSoat')
        )->orderBy('ct.MaChiTiet');
    }

    private function present($r): array
    {
        return [
            'id' => $r->MaChiTiet,
            'code' => $r->KyHieuVe ?? 'Chưa cấp',
            'order' => $r->MaTraCuu,
            'passenger' => $r->HoTen,
            'service' => self::SERVICES[$r->LoaiPhuongTien] ?? $r->LoaiPhuongTien,
            'trip' => "{$r->DiemDi} → {$r->DiemDen}",
            'seat' => $r->KhoangToa ? "{$r->KhoangToa} · {$r->KyHieuGhe}" : $r->KyHieuGhe,
            'time' => \Carbon\CarbonImmutable::parse($r->ThoiGianKhoiHanh, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i'),
            'status' => self::STATUSES[$r->status],
            'statusKey' => $r->status,
            'supplier' => $r->TenNhaCungCap,
            'email' => $r->EmailLienHe,
            'phone' => $r->DienThoaiLienHe,
            'scanned' => $r->ThoiGianSoat ? \Carbon\CarbonImmutable::parse($r->ThoiGianSoat, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y') . ($r->NguoiSoat ? " · {$r->NguoiSoat}" : '') : '',
        ];
    }

    public function index(Request $request)
    {
        $tickets = $this->selectRows($this->filteredQuery($request))
            ->paginate(self::PER_PAGE)->withQueryString()
            ->through(fn ($r) => $this->present($r));

        $counts = $this->filteredQuery($request, false)
            ->selectRaw('(' . $this->statusSql() . ') as s, COUNT(*) as n')
            ->groupBy('s')->pluck('n', 's');

        $trips = $this->baseQuery()
            ->select('p1.MaDiaPhuong as f', 'p2.MaDiaPhuong as t', 'p1.TenDiaPhuong as fn', 'p2.TenDiaPhuong as tn')
            ->distinct()->orderBy('fn')->get();

        $suppliers = DB::table('NHACUNGCAP')->orderBy('TenNhaCungCap')->get();

        return view('admin.ve.index', [
            'tickets' => $tickets, 'counts' => $counts, 'trips' => $trips, 'suppliers' => $suppliers,
            'services' => self::SERVICES, 'statuses' => self::STATUSES,
        ]);
    }

    /** Màn hình máy quét cho người soát vé. */
    public function scanner()
    {
        return view('admin.ve.soat-ve', ['ready' => TicketGate::ready(), 'recent' => TicketGate::recent()]);
    }

    public function check(Request $request, TicketGate $gate)
    {
        abort_unless(TicketGate::ready(), 503);
        $data = $request->validate(['code' => 'required|string|max:200', 'confirmed' => 'boolean']);

        return response()->json($gate->scan($data['code'], (int) $request->user('travel')->getKey(), $data['confirmed'] ?? false));
    }

    public function export(Request $request)
    {
        return response()->json([
            'data' => $this->selectRows($this->filteredQuery($request))->get()->map(fn ($r) => $this->present($r)),
        ]);
    }

    private function find($id)
    {
        $row = $this->selectRows($this->baseQuery()->where('ct.MaChiTiet', $id))->first();
        abort_if(!$row, 404);

        return $row;
    }

    public function issue($id)
    {
        if ($this->find($id)->status !== 'pending') {
            return back()->with('error', 'Vé này không ở trạng thái chờ phát hành.');
        }

        $code = 'VE-' . str_pad($id, 6, '0', STR_PAD_LEFT);
        try {
            DB::table('VE')->insert(['MaChiTiet' => $id, 'KyHieuVe' => $code, 'TrangThai' => 'Issued']);
        } catch (\Illuminate\Database\QueryException $e) {
            report($e);
            return back()->with('error', 'Chưa thể phát hành: đơn và ghế phải được xác nhận, thanh toán đủ.');
        }

        return back()->with('success', "Đã phát hành vé {$code}.");
    }

    public function cancel($id)
    {
        $ticket = $this->find($id);
        if ($ticket->status !== 'issued') {
            return back()->with('error', 'Chỉ có thể hủy vé đã phát hành và chưa sử dụng.');
        }

        DB::table('VE')->where('MaChiTiet', $id)->update(['TrangThai' => 'Invalid']);

        return back()->with('success', "Đã hủy vé {$ticket->KyHieuVe}.");
    }

    public function send($id)
    {
        $t = $this->find($id);
        if ($t->status !== 'issued') {
            return back()->with('error', 'Chỉ có thể gửi lại vé đã phát hành.');
        }

        if (!TicketMailer::configured()) {
            return back()->with('error', 'Chưa cấu hình gửi email thật (MAIL_MAILER trong file .env), vé chưa được gửi.');
        }

        try {
            if (!TicketMailer::send($t->MaDon, (int) $id)) return back()->with('error', 'Vé không còn hiệu lực nên không gửi.');
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Không gửi được email. Kiểm tra cấu hình MAIL trong file .env.');
        }

        return back()->with('success', "Đã gửi vé {$t->KyHieuVe} đến {$t->EmailLienHe}.");
    }
}
