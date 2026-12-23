<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class QuanLyThanhToanController extends Controller
{
    private const PER_PAGE = 7;

    private array $serviceNames = [
        'Bus' => 'Xe khách',
        'Train' => 'Tàu hỏa',
        'Flight' => 'Máy bay',
    ];

    private array $methodNames = [
        'Card' => 'Thẻ ngân hàng',
        'BankTransfer' => 'Chuyển khoản',
        'EWallet' => 'Ví điện tử',
    ];

    /** [nhãn, class badge trong admin.css] */
    private array $statuses = [
        'Pending' => ['Chờ thanh toán', 'inactive-badge'],
        'Processing' => ['Đang xử lý', 'processing-badge'],
        'Success' => ['Thành công', 'active-badge'],
        'Failed' => ['Thất bại', 'danger-badge'],
        'Expired' => ['Hết hạn', 'danger-badge'],
        'RefundPending' => ['Chờ hoàn tiền', 'refund-badge'],
        'Refunded' => ['Đã hoàn tiền', 'refund-badge'],
    ];

    /** Nhóm trạng thái dùng cho 3 thẻ thống kê. */
    private array $groups = [
        'pending' => ['Pending', 'Processing'],
        'success' => ['Success'],
        'failed' => ['Failed', 'Expired', 'RefundPending', 'Refunded'],
    ];

    private array $orderStatusNames = [
        'PendingConfirmation' => 'Chờ xác nhận',
        'Confirmed' => 'Đã xác nhận',
        'Completed' => 'Hoàn thành',
        'Cancelled' => 'Đã hủy',
        'Expired' => 'Hết hạn',
    ];

    /** Các thao tác quản trị được phép; việc chuyển trạng thái còn lại do cổng thanh toán cập nhật. */
    private array $actions = [
        'fail' => ['to' => 'Failed', 'label' => 'Đánh dấu thất bại'],
        'expire' => ['to' => 'Expired', 'label' => 'Đánh dấu hết hạn'],
        'refund_request' => ['to' => 'RefundPending', 'label' => 'Yêu cầu hoàn tiền'],
        'refund_done' => ['to' => 'Refunded', 'label' => 'Xác nhận đã hoàn tiền'],
    ];

    /** Thông báo lỗi từ trigger MySQL (không dấu) sang tiếng Việt. */
    private array $dbMessages = [
        'Phai huy don truoc khi hoan tien' => 'Cần hủy đơn đặt trước khi hoàn tiền giao dịch này.',
        'Chuyen trang thai thanh toan khong hop le' => 'Không thể chuyển giao dịch sang trạng thái này.',
        'Thieu ngay thanh toan' => 'Giao dịch chưa có ngày thanh toán nên chưa thể hoàn tiền.',
        'Thoi diem hoan tien khong hop le' => 'Thời điểm hoàn tiền không hợp lệ.',
    ];

    private function pad($id, string $prefix): string
    {
        return $prefix . str_pad((string) $id, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Database lưu giờ UTC; chuyển sang múi giờ của ứng dụng khi hiển thị.
     */
    private function formatTime($value): string
    {
        return $value
            ? Carbon::parse($value, 'UTC')->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i')
            : '';
    }

    private function dayRangeUtc($date): array
    {
        if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return [null, null];
        }

        try {
            $start = Carbon::parse($date, 'Asia/Ho_Chi_Minh')->startOfDay();
        } catch (\Throwable $e) {
            return [null, null];
        }

        return [
            $start->copy()->utc()->format('Y-m-d H:i:s'),
            $start->copy()->addDay()->utc()->format('Y-m-d H:i:s'),
        ];
    }

    private function baseQuery()
    {
        return DB::table('THANHTOAN as tt')
            ->join('DONDATVE as dd', 'dd.MaDon', '=', 'tt.MaDon');
    }

    /**
     * Truy vấn giao dịch kèm bộ lọc hiện tại.
     * Dùng chung cho trang danh sách và chức năng xuất file.
     */
    private function filteredQuery(Request $request)
    {
        $query = $this->baseQuery()->select(
            'tt.MaThanhToan',
            'tt.MaDon',
            'tt.SoTien',
            'tt.PhuongThuc',
            'tt.CongThanhToan',
            'tt.MaGiaoDich',
            'tt.TrangThai',
            'tt.NgayTao',
            'tt.NgayThanhToan',
            'tt.NgayHoanTien',
            'tt.MaGiaoDichHoanTien',
            'dd.MaTraCuu',
            'dd.TenLienHe',
            'dd.EmailLienHe',
            'dd.DienThoaiLienHe',
            'dd.LoaiPhuongTien',
            'dd.TrangThai as TrangThaiDon'
        );

        if ($request->query('dashboard') === 'payment') {
            \App\Support\DashboardScope::period($request, $query, 'tt.NgayTao', 'dd.LoaiPhuongTien');
            $query->where('dd.TrangThai', 'PendingConfirmation')
                ->whereIn('tt.MaThanhToan', \App\Support\DashboardScope::latestPayments())
                ->where('tt.TrangThai', $request->query('task') === 'processing' ? 'Processing' : 'Pending');
        }
        if ($request->filled('search')) {
            $search = trim($request->search);
            $like = '%' . addcslashes($search, '%_\\') . '%';

            $query->where(function ($q) use ($search, $like) {
                $q->where('tt.MaLanThu', 'like', $like)
                    ->orWhere('tt.MaGiaoDich', 'like', $like)
                    ->orWhere('dd.MaTraCuu', 'like', $like)
                    ->orWhere('dd.TenLienHe', 'like', $like);

                // Cho phép tìm theo mã hiển thị, ví dụ TT-007 hoặc DV-012
                if (preg_match('/^TT-?(\d+)$/i', $search, $m)) {
                    $q->orWhere('tt.MaThanhToan', (int) $m[1]);
                }
                if (preg_match('/^DV-?(\d+)$/i', $search, $m)) {
                    $q->orWhere('dd.MaDon', (int) $m[1]);
                }
            });
        }

        if ($request->filled('service') && isset($this->serviceNames[$request->service])) {
            $query->where('dd.LoaiPhuongTien', $request->service);
        }

        if ($request->filled('method') && isset($this->methodNames[$request->method])) {
            $query->where('tt.PhuongThuc', $request->method);
        }

        if ($request->filled('group') && isset($this->groups[$request->group])) {
            $query->whereIn('tt.TrangThai', $this->groups[$request->group]);
        }

        if ($request->filled('date')) {
            [$from, $to] = $this->dayRangeUtc($request->date);

            if ($from) {
                $query->where('tt.NgayThanhToan', '>=', $from)->where('tt.NgayThanhToan', '<', $to);
            }
        }

        return $query;
    }

    /**
     * Thao tác quản trị khả dụng cho một giao dịch.
     * Cần các trường: TrangThai, TrangThaiDon, NgayThanhToan.
     */
    private function availableActions($row): array
    {
        $status = $row->TrangThai;

        if (in_array($status, ['Pending', 'Processing'], true)) {
            return ['fail', 'expire'];
        }

        // Giao dịch đã thành công chỉ hoàn tiền được khi đơn đã hủy/hết hạn (trigger yêu cầu)
        if ($status === 'Success' && in_array($row->TrangThaiDon, ['Cancelled', 'Expired'], true)) {
            return ['refund_request'];
        }

        // Giao dịch lỗi/hết hạn chỉ hoàn tiền được nếu đã từng ghi nhận tiền
        if (in_array($status, ['Failed', 'Expired'], true) && $row->NgayThanhToan) {
            return ['refund_request'];
        }

        if ($status === 'RefundPending') {
            return ['refund_done'];
        }

        return [];
    }

    private function present($row)
    {
        [$statusLabel, $badge] = $this->statuses[$row->TrangThai] ?? [$row->TrangThai, 'refund-badge'];

        $row->code = $this->pad($row->MaThanhToan, 'TT-');
        $row->booking = $this->pad($row->MaDon, 'DV-');
        $row->serviceLabel = $this->serviceNames[$row->LoaiPhuongTien] ?? $row->LoaiPhuongTien;
        $row->methodName = $this->methodNames[$row->PhuongThuc] ?? $row->PhuongThuc;
        $row->methodLabel = $row->methodName . (in_array($row->CongThanhToan,['LocalDemo','SharedDemo','Demo'],true) ? '' : ' · '.$row->CongThanhToan);
        $row->amountText = number_format((int) $row->SoTien, 0, ',', '.') . ' đ';
        $row->paidAt = $this->formatTime($row->NgayThanhToan) ?: '—';
        $row->createdAt = $this->formatTime($row->NgayTao) ?: '—';
        $row->refundedAt = $this->formatTime($row->NgayHoanTien);
        $row->statusLabel = $statusLabel;
        $row->badge = $badge;
        $row->orderStatusLabel = $this->orderStatusNames[$row->TrangThaiDon] ?? $row->TrangThaiDon;
        $row->actions = $this->availableActions($row);

        return $row;
    }

    private function errorMessage(\Throwable $e, string $fallback): string
    {
        if ($e instanceof \RuntimeException) {
            return $e->getMessage();
        }

        // Lỗi SIGNAL từ trigger có mã 1644
        if ($e instanceof \Illuminate\Database\QueryException && ($e->errorInfo[1] ?? null) == 1644) {
            $raw = $e->errorInfo[2] ?? '';

            return $this->dbMessages[$raw] ?? ($fallback . ' ' . $raw);
        }

        return $fallback;
    }

    public function index(Request $request)
    {
        $payments=$this->filteredQuery($request)->orderByDesc('dd.NgayDat')->orderByDesc('tt.MaThanhToan')->get()->map(fn($r)=>$this->present($r));
        $rows=[];$actions=[];
        foreach($payments as $p){
            $rows[]=[$p->code,$p->MaTraCuu,$p->TenLienHe,$p->serviceLabel,$p->methodLabel,$p->amountText,$p->paidAt,$p->statusLabel];
            $actions[$p->code]=$p->actions;
        }
        $actionLabels=collect($this->actions)->map(fn($a)=>$a['label'])->all();
        return view('quan-ly-thanh-toan.index',compact('rows','actions','actionLabels'));
    }

    /**
     * Trả toàn bộ dòng theo bộ lọc hiện tại (không phân trang) để xuất Excel / PDF.
     */
    public function export(Request $request)
    {
        $rows = $this->filteredQuery($request)
            ->orderByDesc('dd.NgayDat')
            ->orderByDesc('tt.MaThanhToan')
            ->get()
            ->map(function ($item) {
                $item = $this->present($item);

                return [
                    'code' => $item->code,
                    'booking' => $item->booking,
                    'customer' => $item->TenLienHe,
                    'service' => $item->serviceLabel,
                    'method' => $item->methodLabel,
                    'amount' => $item->amountText,
                    'paid' => $item->paidAt,
                    'status' => $item->statusLabel,
                ];
            });

        return response()->json(['data' => $rows]);
    }

    public function update(Request $request)
    {
        $request->validate(['id'=>['required','string','regex:/^TT-[0-9]+$/D']]);
        $id=(int)substr($request->id,3);
        $validator = Validator::make($request->all(), [
            'action' => ['required', Rule::in(array_keys($this->actions))],
            'MaGiaoDichHoanTien' => 'required_if:action,refund_done|nullable|string|max:100',
        ], [
            'action.required' => 'Thao tác không hợp lệ.',
            'action.in' => 'Thao tác không hợp lệ.',
            'MaGiaoDichHoanTien.max' => 'Mã giao dịch hoàn tiền tối đa 100 ký tự.',
        ]);

        if ($validator->fails()) {
            return response()->json(['message'=>$validator->errors()->first()],422);
        }

        $action = $request->action;

        try {
            $code = null;

            DB::transaction(function () use ($request, $id, $action, &$code) {
                $payment = $this->baseQuery()
                    ->where('tt.MaThanhToan', $id)
                    ->select('tt.*', 'dd.TrangThai as TrangThaiDon')
                    ->lockForUpdate()
                    ->first();

                if (!$payment) {
                    throw new \RuntimeException('Không tìm thấy giao dịch.');
                }

                if (!in_array($action, $this->availableActions($payment), true)) {
                    throw new \RuntimeException('Giao dịch không còn ở trạng thái phù hợp để thực hiện thao tác này.');
                }

                $code = $this->pad($payment->MaThanhToan, 'TT-');
                $data = ['TrangThai' => $this->actions[$action]['to']];

                if ($action === 'refund_done') {
                    $data['NgayHoanTien'] = Carbon::now('UTC')->format('Y-m-d H:i:s');
                    $data['MaGiaoDichHoanTien'] = $request->filled('MaGiaoDichHoanTien')
                        ? trim($request->MaGiaoDichHoanTien)
                        : null;
                }

                DB::table('THANHTOAN')->where('MaThanhToan', $id)->update($data);
            });

            $row=$this->present($this->filteredQuery(new Request)->where('tt.MaThanhToan',$id)->first());
            return response()->json(['paid'=>$row->paidAt,'status'=>$row->statusLabel,'actions'=>$row->actions]);
        } catch (\Throwable $e) {
            return response()->json(['message'=>$this->errorMessage($e, 'Không thể cập nhật giao dịch.')],422);
        }
    }
}
