<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class KhachHangController extends Controller
{
    private const PER_PAGE = 7;

    private array $statusNames = [
        'Active' => 'Đang hoạt động',
        'Suspended' => 'Đã khóa',
    ];

    private function customerCode($id): string
    {
        return 'KH-' . str_pad((string) $id, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Database lưu giờ UTC; chuyển sang múi giờ của ứng dụng khi hiển thị.
     */
    private function localTime($value): ?Carbon
    {
        return $value ? Carbon::parse($value, 'UTC')->timezone(config('app.timezone')) : null;
    }

    /**
     * Đổi một ngày (theo múi giờ ứng dụng) thành khoảng [từ, đến) theo UTC.
     */
    private function dayRangeUtc($date): array
    {
        if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return [null, null];
        }

        try {
            $start = Carbon::parse($date, config('app.timezone'))->startOfDay();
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
        return DB::table('TAIKHOAN as tk')->where('tk.VaiTro', 'Customer');
    }

    /**
     * Danh sách khách hàng theo bộ lọc hiện tại.
     * Dùng chung cho trang danh sách và chức năng xuất file.
     * Không chọn cột MatKhauHash.
     */
    private function filteredQuery(Request $request)
    {
        $query = $this->baseQuery()->select(
            'tk.MaTaiKhoan',
            'tk.HoTen',
            'tk.Email',
            'tk.SoDienThoai',
            'tk.NgaySinh',
            'tk.GioiTinh',
            'tk.QuocTich',
            'tk.TrangThai',
            'tk.NgayTao',
            DB::raw('(SELECT COUNT(*) FROM DONDATVE d WHERE d.MaTaiKhoan = tk.MaTaiKhoan) AS SoDon')
        );

        if ($request->filled('search')) {
            $search = trim($request->search);
            $like = '%' . addcslashes($search, '%_\\') . '%';

            $query->where(function ($q) use ($search, $like) {
                $q->where('tk.HoTen', 'like', $like)
                    ->orWhere('tk.Email', 'like', $like)
                    ->orWhere('tk.SoDienThoai', 'like', $like);

                // Cho phép tìm theo mã hiển thị, ví dụ KH-007
                if (preg_match('/^KH-?(\d+)$/i', $search, $m)) {
                    $q->orWhere('tk.MaTaiKhoan', (int) $m[1]);
                }
            });
        }

        if ($request->filled('date')) {
            [$from, $to] = $this->dayRangeUtc($request->date);

            if ($from) {
                $query->where('tk.NgayTao', '>=', $from)->where('tk.NgayTao', '<', $to);
            }
        }

        if (in_array($request->status, array_keys($this->statusNames), true)) {
            $query->where('tk.TrangThai', $request->status);
        }

        return $query->orderBy('tk.MaTaiKhoan', 'asc');
    }

    private function present($row)
    {
        $row->code = $this->customerCode($row->MaTaiKhoan);
        $row->created = $this->localTime($row->NgayTao)?->format('d/m/Y') ?? '—';
        $row->birthText = $row->NgaySinh ? Carbon::parse($row->NgaySinh)->format('d/m/Y') : '';
        $row->statusLabel = $this->statusNames[$row->TrangThai] ?? $row->TrangThai;

        return $row;
    }

    private function errorMessage(\Throwable $e, string $fallback): string
    {
        return $e instanceof \RuntimeException ? $e->getMessage() : $fallback;
    }

    public function index(Request $request)
    {
        $statusNames = $this->statusNames;

        $customers = $this->filteredQuery($request)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $customers->getCollection()->transform(fn ($row) => $this->present($row));

        // Thống kê
        $stats = $this->baseQuery()
            ->selectRaw("COUNT(*) AS total,
                SUM(tk.TrangThai = 'Active') AS active,
                SUM(tk.TrangThai = 'Suspended') AS suspended")
            ->first();

        $total = (int) $stats->total;
        $active = (int) $stats->active;
        $suspended = (int) $stats->suspended;

        return view('khach-hang.index', compact(
            'customers',
            'total',
            'active',
            'suspended',
            'statusNames'
        ));
    }

    /**
     * Trả toàn bộ dòng theo bộ lọc hiện tại (không phân trang) để xuất Excel / PDF.
     */
    public function export(Request $request)
    {
        $rows = $this->filteredQuery($request)->get()->map(function ($item) {
            $item = $this->present($item);

            return [
                'code' => $item->code,
                'name' => $item->HoTen,
                'phone' => $item->SoDienThoai ?: '—',
                'email' => $item->Email ?: '—',
                'created' => $item->created,
                'status' => $item->statusLabel,
            ];
        });

        return response()->json(['data' => $rows]);
    }

    public function update(Request $request, $id)
    {
        // Khóa / mở khóa nhanh từ popup xác nhận
        if ($request->input('toggle_status_only') === '1') {
            $validator = Validator::make($request->all(), [
                'TrangThai' => ['required', Rule::in(array_keys($this->statusNames))],
            ]);

            if ($validator->fails()) {
                return back()->with('error', 'Trạng thái không hợp lệ.');
            }

            $customer = $this->baseQuery()->where('tk.MaTaiKhoan', $id)->first();

            if (!$customer) {
                return back()->with('error', 'Không tìm thấy khách hàng.');
            }

            try {
                DB::table('TAIKHOAN')
                    ->where('MaTaiKhoan', $id)
                    ->where('VaiTro', 'Customer')
                    ->update(['TrangThai' => $request->TrangThai]);
            } catch (\Throwable $e) {
                return back()->with('error', 'Không thể cập nhật trạng thái tài khoản.');
            }

            $action = $request->TrangThai === 'Suspended' ? 'Khóa tài khoản' : 'Mở khóa tài khoản';

            return back()->with('success', "Đã thực hiện: {$action} · {$this->customerCode($id)}.");
        }

        $validator = Validator::make($request->all(), [
            'HoTen' => 'required|string|max:100',
            'SoDienThoai' => [
                'nullable', 'string', 'max:16', 'regex:/^[+]?[0-9]{8,15}$/',
                'required_without:Email',
                Rule::unique('TAIKHOAN', 'SoDienThoai')->ignore($id, 'MaTaiKhoan'),
            ],
            'Email' => [
                'nullable', 'email', 'max:150',
                'required_without:SoDienThoai',
                Rule::unique('TAIKHOAN', 'Email')->ignore($id, 'MaTaiKhoan'),
            ],
            'NgaySinh' => 'nullable|date|before_or_equal:today',
            'GioiTinh' => 'nullable|string|max:20',
            'QuocTich' => 'nullable|string|max:50',
            'TrangThai' => ['required', Rule::in(array_keys($this->statusNames))],
        ], [
            'HoTen.required' => 'Vui lòng nhập họ và tên.',
            'SoDienThoai.required_without' => 'Vui lòng nhập số điện thoại hoặc email.',
            'SoDienThoai.regex' => 'Số điện thoại không hợp lệ (8–15 chữ số, có thể bắt đầu bằng +).',
            'SoDienThoai.unique' => 'Số điện thoại đã được dùng cho tài khoản khác.',
            'Email.required_without' => 'Vui lòng nhập email hoặc số điện thoại.',
            'Email.email' => 'Email không hợp lệ.',
            'Email.unique' => 'Email đã được dùng cho tài khoản khác.',
            'NgaySinh.date' => 'Ngày sinh không hợp lệ.',
            'NgaySinh.before_or_equal' => 'Ngày sinh không được ở tương lai.',
            'TrangThai.required' => 'Vui lòng chọn trạng thái.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            DB::transaction(function () use ($request, $id) {
                $customer = $this->baseQuery()->where('tk.MaTaiKhoan', $id)->first();

                if (!$customer) {
                    throw new \RuntimeException('Không tìm thấy khách hàng.');
                }

                DB::table('TAIKHOAN')
                    ->where('MaTaiKhoan', $id)
                    ->where('VaiTro', 'Customer')
                    ->update([
                        'HoTen' => $request->HoTen,
                        'SoDienThoai' => $request->filled('SoDienThoai') ? trim($request->SoDienThoai) : null,
                        'Email' => $request->filled('Email') ? mb_strtolower(trim($request->Email)) : null,
                        'NgaySinh' => $request->filled('NgaySinh') ? $request->NgaySinh : null,
                        'GioiTinh' => $request->filled('GioiTinh') ? $request->GioiTinh : null,
                        'QuocTich' => $request->filled('QuocTich') ? $request->QuocTich : null,
                        'TrangThai' => $request->TrangThai,
                    ]);
            });

            return back()->with('success', "Đã thực hiện: Cập nhật khách hàng · {$this->customerCode($id)}.");
        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->with('error', $this->errorMessage($e, 'Không thể cập nhật khách hàng.'));
        }
    }

    public function destroy($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $customer = $this->baseQuery()->where('tk.MaTaiKhoan', $id)->first();

                if (!$customer) {
                    throw new \RuntimeException('Khách hàng không tồn tại.');
                }

                if (DB::table('DONDATVE')->where('MaTaiKhoan', $id)->exists()) {
                    throw new \RuntimeException('Khách hàng đã có đơn đặt dịch vụ. Hãy khóa tài khoản thay vì xóa.');
                }

                DB::table('DATLAIMATKHAU')->where('MaTaiKhoan', $id)->delete();
                DB::table('LIENKETDANGNHAP')->where('MaTaiKhoan', $id)->delete();
                DB::table('TAIKHOAN')->where('MaTaiKhoan', $id)->where('VaiTro', 'Customer')->delete();
            });

            return back()->with('success', "Đã xóa khách hàng {$this->customerCode($id)}.");
        } catch (\Throwable $e) {
            return back()->with('error', $this->errorMessage($e, 'Không thể xóa khách hàng.'));
        }
    }
}

