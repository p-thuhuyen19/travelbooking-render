<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class DatDichVuController extends Controller
{
    private const GROUPS = [
        'pending' => ['PendingConfirmation'],
        'confirmed' => ['Confirmed', 'Completed'],
        'cancelled' => ['Cancelled', 'Expired'],
    ];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'service' => 'nullable|in:all,Bus,Train,Flight',
            'status' => 'nullable|in:pending,confirmed,cancelled',
            'search' => 'nullable|string|max:120',
            'trip' => 'nullable|in:OneWay,RoundTrip',
            'date' => 'nullable|date_format:Y-m-d',
            'ids' => 'sometimes|array|max:7',
            'ids.*' => 'integer',
        ]);
        $query = DB::table('DONDATVE as d');
        if ($request->query('dashboard') !== 'orders' && ($filters['service'] ?? 'all') !== 'all') {
            $query->where('d.LoaiPhuongTien', $filters['service']);
        }
        if ($request->query('dashboard') === 'orders') {
            \App\Support\DashboardScope::period($request, $query, 'd.NgayDat', 'd.LoaiPhuongTien');
            if ($request->query('task') === 'confirm') \App\Support\DashboardScope::confirmation($query);
        }
        if ($request->filled('search')) {
            $term = '%'.$filters['search'].'%';
            $query->where(fn ($q) => $q->where('d.MaTraCuu', 'like', $term)
                ->orWhere('d.TenLienHe', 'like', $term)->orWhere('d.DienThoaiLienHe', 'like', $term));
        }
        if ($request->filled('trip')) {
            $query->where('d.KieuHanhTrinh', $filters['trip']);
        }
        if ($request->filled('date')) {
            $start = \Carbon\CarbonImmutable::parse($filters['date'], 'Asia/Ho_Chi_Minh')->utc();
            $query->where('d.NgayDat', '>=', $start)->where('d.NgayDat', '<', $start->addDay());
        }

        $counts = (clone $query)->selectRaw('d.TrangThai, COUNT(*) as n')->groupBy('d.TrangThai')->pluck('n', 'TrangThai');
        $totals = ['all' => $counts->sum()];
        foreach (self::GROUPS as $key => $states) {
            $totals[$key] = $counts->only($states)->sum();
        }
        $status = $filters['status'] ?? 'all';
        if ($status !== 'all') {
            $query->whereIn('d.TrangThai', self::GROUPS[$status]);
        }
        // One outbound leg per order, including round trips.
        $query->leftJoin('HANHTRINH as h', fn ($join) => $join->on('h.MaDon', '=', 'd.MaDon')->where('h.ChieuDi', 'Outbound'))
            ->leftJoin('CHUYEN as c', 'c.MaChuyen', '=', 'h.MaChuyen')
            ->leftJoin('TUYEN as t', 't.MaTuyen', '=', 'c.MaTuyen')
            ->leftJoin('DIEMDONTRA as a', 'a.MaDiem', '=', 't.MaDiemDon')
            ->leftJoin('DIEMDONTRA as b', 'b.MaDiem', '=', 't.MaDiemTra')
            ->leftJoin('DIAPHUONG as x', 'x.MaDiaPhuong', '=', 'a.MaDiaPhuong')
            ->leftJoin('DIAPHUONG as y', 'y.MaDiaPhuong', '=', 'b.MaDiaPhuong')
            ->select('d.*', 'x.TenDiaPhuong as origin', 'y.TenDiaPhuong as destination',
                'a.TenDiem as pickup', 'b.TenDiem as dropoff', 'c.ThoiGianKhoiHanh')
            // "Đã hủy" chỉ dành cho đơn từng thanh toán thành công; chưa trả tiền thì là "Hết hạn".
            ->selectRaw("EXISTS(SELECT 1 FROM THANHTOAN tt WHERE tt.MaDon = d.MaDon AND (tt.TrangThai = 'Success' OR (tt.TrangThai IN ('RefundPending','Refunded') AND tt.DaXacNhanDon = 1))) as DaTra")
            ->orderByDesc('d.NgayDat')->orderByDesc('d.MaDon');

        $columns = ['code'=>'Mã đơn','name'=>'Khách hàng','service'=>'Phương tiện','date'=>'Ngày đặt',
            'route'=>'Hành trình','amount'=>'Tổng tiền','status'=>'Trạng thái'];
        $format = function ($row) {
            $row->cells = [
                'code'=>$row->MaTraCuu, 'name'=>$row->TenLienHe,
                'service'=>['Flight'=>'Máy bay','Train'=>'Tàu hỏa','Bus'=>'Xe khách'][$row->LoaiPhuongTien],
                'date'=>\Carbon\CarbonImmutable::parse($row->NgayDat, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y'),
                'route'=>$row->origin ? $row->origin.($row->KieuHanhTrinh === 'RoundTrip' ? ' ↔ ' : ' → ').$row->destination : '—',
                'amount'=>number_format($row->TongTien, 0, ',', '.').' đ',
                'status'=>['PendingConfirmation'=>'Chờ xác nhận','Confirmed'=>'Đã xác nhận','Completed'=>'Đã hoàn thành',
                    'Cancelled'=>$row->DaTra ? 'Đã hủy' : 'Hết hạn','Expired'=>'Hết hạn'][$row->TrangThai],
            ];
            return $row;
        };
        if ($request->boolean('export')) {
            if (!empty($filters['ids'])) {
                $query->whereIn('d.MaDon', $filters['ids']);
            }
            return response()->streamDownload(function () use ($query, $columns, $format) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, array_values($columns));
                foreach ($query->cursor() as $row) {
                    fputcsv($out, array_map(fn ($v) => preg_match('/^\s*[=+@-]/', $v) ? "'".$v : $v, $format($row)->cells));
                }
                fclose($out);
            }, 'don-dat-ve.csv', ['Content-Type'=>'text/csv; charset=UTF-8']);
        }
        $orders = $query->paginate(7)->withQueryString()->through($format);
        return view('dat-dich-vu.index', compact('columns', 'orders', 'totals', 'status'));
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate(['action'=>'required|in:confirm,cancel', 'reason'=>'nullable|required_if:action,cancel|string|max:255']);
        try {
            DB::transaction(function () use ($id, $data) {
                $order = DB::table('DONDATVE')->where('MaDon', $id);
                $current = (clone $order)->lockForUpdate()->first();
                abort_unless($current, 404);
                $cancel = $data['action'] === 'cancel';
                if ($current->TrangThai !== 'PendingConfirmation' && !($cancel && $current->TrangThai === 'Confirmed')) {
                    throw ValidationException::withMessages(['action'=>'Đơn đã đổi trạng thái. Vui lòng kiểm tra lại.']);
                }
                if (!$cancel) {
                    // Database trigger validates payment, passengers, seats and totals.
                    $order->update(['TrangThai'=>'Confirmed']);
                    return;
                }
                if (DB::table('THANHTOAN')->where('MaDon', $id)->whereIn('TrangThai', ['Pending','Processing'])->lockForUpdate()->first()) {
                    throw ValidationException::withMessages(['action'=>'Giao dịch đang chờ hoặc đang xử lý. Hãy kiểm tra thanh toán trước khi hủy.']);
                }
                $order->update(['TrangThai'=>'Cancelled','NgayHuy'=>now('UTC'),'LyDoHuy'=>$data['reason']]);
                $details = DB::table('CHITIETDATVE')->where('MaDon', $id);
                DB::table('VE')->whereIn('MaChiTiet', (clone $details)->select('MaChiTiet'))
                    ->where('TrangThai', 'Issued')->update(['TrangThai'=>'Invalid']);
                $details->whereIn('TrangThai', ['Held','Confirmed'])->update(['TrangThai'=>'Released']);
            });
        } catch (QueryException $e) {
            if ($e->getCode() != '45000') {
                throw $e;
            }
            return back()->withErrors(['action'=>'Không thể cập nhật đơn. Kiểm tra thanh toán, ghế, hành trình và thời gian đặt.']);
        }
        return back()->with('orderMessage', $data['action'] === 'cancel' ? 'Đã hủy đơn. Thanh toán được xử lý riêng.' : 'Đã xác nhận đơn.');
    }
}
