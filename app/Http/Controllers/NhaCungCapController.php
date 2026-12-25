<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class NhaCungCapController extends Controller
{
    private const PER_PAGE = 7;

    private array $serviceNames = [
        'Bus' => 'Xe khách',
        'Train' => 'Tàu hỏa',
        'Flight' => 'Máy bay',
    ];

    /**
     * Truy vấn danh sách nhà cung cấp kèm bộ lọc hiện tại.
     * Dùng chung cho trang danh sách và chức năng xuất file.
     */
    private function filteredQuery(Request $request, bool $withStatus = true)
    {
        $serviceQuery = DB::table('DICHVUNHACUNGCAP')
            ->select(
                'MaNhaCungCap',
                DB::raw('GROUP_CONCAT(LoaiPhuongTien ORDER BY LoaiPhuongTien SEPARATOR ",") as DichVu')
            )
            ->groupBy('MaNhaCungCap');

        $query = DB::table('NHACUNGCAP as ncc')
            ->leftJoin('DIAPHUONG as dp', 'ncc.MaDiaPhuong', '=', 'dp.MaDiaPhuong')
            ->leftJoinSub($serviceQuery, 'dv', function ($join) {
                $join->on('ncc.MaNhaCungCap', '=', 'dv.MaNhaCungCap');
            })
            ->select('ncc.*', 'dp.TenDiaPhuong', 'dv.DichVu');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('ncc.KyHieuNhaCungCap', 'like', "%{$search}%")
                    ->orWhere('ncc.TenNhaCungCap', 'like', "%{$search}%")
                    ->orWhere('ncc.SoDienThoai', 'like', "%{$search}%");
            });
        }

        if ($request->filled('service')) {
            $query->whereExists(function ($q) use ($request) {
                $q->select(DB::raw(1))
                    ->from('DICHVUNHACUNGCAP as dv_filter')
                    ->whereColumn('dv_filter.MaNhaCungCap', 'ncc.MaNhaCungCap')
                    ->where('dv_filter.LoaiPhuongTien', $request->service);
            });
        }

        if ($request->filled('location')) {
            $query->where('ncc.MaDiaPhuong', $request->location);
        }

        if ($withStatus && $request->status !== null && $request->status !== '') {
            $query->where('ncc.HoatDong', $request->status);
        }

        return $query->orderBy('ncc.MaNhaCungCap', 'asc');
    }

    public function index(Request $request)
    {
        $serviceNames = $this->serviceNames;

        $suppliers = $this->filteredQuery($request)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        // Gắn danh sách dịch vụ dạng mảng để sử dụng trong Blade
        $suppliers->getCollection()->transform(function ($item) {
            $item->services = $item->DichVu ? explode(',', $item->DichVu) : [];

            return $item;
        });

        $locations = DB::table('DIAPHUONG')->orderBy('TenDiaPhuong')->get();

        // Thống kê
        $summary = $this->filteredQuery($request, false)->reorder();
        $total = (clone $summary)->count();
        $active = (clone $summary)->where('ncc.HoatDong', 1)->count();
        $inactive = (clone $summary)->where('ncc.HoatDong', 0)->count();

        // Mã dự kiến hiển thị trong popup "Thêm nhà cung cấp"
        $nextCode = 'NCC-' . str_pad(
            (int) DB::table('NHACUNGCAP')->max('MaNhaCungCap') + 1,
            3,
            '0',
            STR_PAD_LEFT
        );

        return view('nha-cung-cap.index', compact(
            'suppliers',
            'locations',
            'total',
            'active',
            'inactive',
            'serviceNames',
            'nextCode'
        ));
    }

    /**
     * Trả toàn bộ dòng theo bộ lọc hiện tại (không phân trang) để xuất Excel / PDF.
     */
    public function export(Request $request)
    {
        $rows = $this->filteredQuery($request)->get()->map(function ($item) {
            $services = $item->DichVu ? explode(',', $item->DichVu) : [];

            return [
                'code' => $item->KyHieuNhaCungCap,
                'name' => $item->TenNhaCungCap,
                'phone' => $item->SoDienThoai,
                'service' => collect($services)
                    ->map(fn ($s) => $this->serviceNames[$s] ?? $s)
                    ->implode(', '),
                'location' => $item->TenDiaPhuong ?? '',
                'status' => $item->HoatDong ? 'Đang hoạt động' : 'Tạm ngưng',
            ];
        });

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'TenNhaCungCap' => ['required', 'string', 'max:150', Rule::unique('NHACUNGCAP', 'TenNhaCungCap')],
            'SoDienThoai' => ['required', 'regex:/^\+?[0-9]{8,15}$/'],
            'MaDiaPhuong' => 'required|exists:DIAPHUONG,MaDiaPhuong',
            'services' => 'required|array|min:1',
            'services.*' => ['required', Rule::in(array_keys($this->serviceNames))],
        ], [
            'TenNhaCungCap.required' => 'Vui lòng nhập tên nhà cung cấp.',
            'SoDienThoai.required' => 'Vui lòng nhập số điện thoại.',
            'SoDienThoai.regex' => 'Số điện thoại cần có từ 8 đến 15 chữ số.',
            'TenNhaCungCap.unique' => 'Đã có nhà cung cấp tên này.',
            'MaDiaPhuong.required' => 'Vui lòng chọn tỉnh/thành phố.',
            'services.required' => 'Vui lòng chọn ít nhất một phương tiện.',
            'services.min' => 'Vui lòng chọn ít nhất một phương tiện.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $code = null;

            DB::transaction(function () use ($request, &$code) {
                $nextId = DB::table('NHACUNGCAP')->max('MaNhaCungCap') + 1;
                $code = 'NCC-' . str_pad($nextId, 3, '0', STR_PAD_LEFT);

                $supplierId = DB::table('NHACUNGCAP')->insertGetId([
                    'KyHieuNhaCungCap' => $code,
                    'TenNhaCungCap' => $request->TenNhaCungCap,
                    'SoDienThoai' => $request->SoDienThoai,
                    'MaDiaPhuong' => $request->MaDiaPhuong,
                    'HoatDong' => 1,
                ]);

                foreach (array_unique($request->services) as $service) {
                    DB::table('DICHVUNHACUNGCAP')->insert([
                        'MaNhaCungCap' => $supplierId,
                        'LoaiPhuongTien' => $service,
                    ]);
                }
            });

            return redirect()
                ->route('admin.nha-cung-cap.index')
                ->with('success', "Đã thực hiện: Thêm nhà cung cấp · {$code}.");
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('error', 'Không thêm được nhà cung cấp. Tải lại trang rồi thử lại.');
        }
    }

    public function update(Request $request, $id)
    {
        // Đổi trạng thái nhanh từ popup xác nhận
        if ($request->input('toggle_status_only') === '1') {
            $validator = Validator::make($request->all(), [
                'HoatDong' => 'required|in:0,1',
            ]);

            if ($validator->fails()) {
                return back()->with('error', 'Trạng thái không hợp lệ.');
            }

            $supplier = DB::table('NHACUNGCAP')->where('MaNhaCungCap', $id)->first();

            if (!$supplier) {
                return back()->with('error', 'Không tìm thấy nhà cung cấp.');
            }

            DB::table('NHACUNGCAP')
                ->where('MaNhaCungCap', $id)
                ->update(['HoatDong' => $request->HoatDong]);

            $action = $request->HoatDong == '1'
                ? 'Kích hoạt lại nhà cung cấp'
                : 'Tạm ngưng nhà cung cấp';

            return redirect()
                ->route('admin.nha-cung-cap.index')
                ->with('success', "Đã thực hiện: {$action} · {$supplier->KyHieuNhaCungCap}.");
        }

        $validator = Validator::make($request->all(), [
            'TenNhaCungCap' => ['required', 'string', 'max:150', Rule::unique('NHACUNGCAP', 'TenNhaCungCap')->ignore($id, 'MaNhaCungCap')],
            'SoDienThoai' => ['required', 'regex:/^\+?[0-9]{8,15}$/'],
            'MaDiaPhuong' => 'required|exists:DIAPHUONG,MaDiaPhuong',
            'HoatDong' => 'required|in:0,1',
            'services' => 'required|array|min:1',
            'services.*' => ['required', Rule::in(array_keys($this->serviceNames))],
        ], [
            'TenNhaCungCap.required' => 'Vui lòng nhập tên nhà cung cấp.',
            'SoDienThoai.required' => 'Vui lòng nhập số điện thoại.',
            'SoDienThoai.regex' => 'Số điện thoại cần có từ 8 đến 15 chữ số.',
            'TenNhaCungCap.unique' => 'Đã có nhà cung cấp tên này.',
            'MaDiaPhuong.required' => 'Vui lòng chọn tỉnh/thành phố.',
            'HoatDong.required' => 'Vui lòng chọn trạng thái.',
            'services.required' => 'Vui lòng chọn ít nhất một phương tiện.',
            'services.min' => 'Vui lòng chọn ít nhất một phương tiện.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $code = null;

            DB::transaction(function () use ($request, $id, &$code) {
                $supplier = DB::table('NHACUNGCAP')->where('MaNhaCungCap', $id)->first();

                if (!$supplier) {
                    throw new \Exception('Không tìm thấy nhà cung cấp.');
                }

                $code = $supplier->KyHieuNhaCungCap;

                DB::table('NHACUNGCAP')
                    ->where('MaNhaCungCap', $id)
                    ->update([
                        'TenNhaCungCap' => $request->TenNhaCungCap,
                        'SoDienThoai' => $request->SoDienThoai,
                        'MaDiaPhuong' => $request->MaDiaPhuong,
                        'HoatDong' => $request->HoatDong,
                    ]);

                $newServices = array_unique($request->services);

                $oldServices = DB::table('DICHVUNHACUNGCAP')
                    ->where('MaNhaCungCap', $id)
                    ->pluck('LoaiPhuongTien')
                    ->toArray();

                $removeServices = array_diff($oldServices, $newServices);

                foreach ($removeServices as $service) {
                    if (DB::table('TUYEN')->where('MaNhaCungCap', $id)->where('LoaiPhuongTien', $service)->exists()
                        || DB::table('PHUONGTIEN')->where('MaNhaCungCap', $id)->where('LoaiPhuongTien', $service)->exists()) {
                        throw new \DomainException("{$supplier->TenNhaCungCap} đang có tuyến hoặc phương tiện loại {$this->serviceNames[$service]} nên chưa bỏ được phương tiện này.");
                    }
                }

                if (!empty($removeServices)) {
                    DB::table('DICHVUNHACUNGCAP')
                        ->where('MaNhaCungCap', $id)
                        ->whereIn('LoaiPhuongTien', $removeServices)
                        ->delete();
                }

                foreach (array_diff($newServices, $oldServices) as $service) {
                    DB::table('DICHVUNHACUNGCAP')->insert([
                        'MaNhaCungCap' => $id,
                        'LoaiPhuongTien' => $service,
                    ]);
                }
            });

            return redirect()
                ->route('admin.nha-cung-cap.index')
                ->with('success', "Đã thực hiện: Cập nhật nhà cung cấp · {$code}.");
        } catch (\DomainException $e) {
            return back()->withInput()->withErrors(['services' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Không cập nhật được nhà cung cấp. Tải lại trang rồi thử lại.');
        }
    }

    public function destroy($id)
    {
        try {
            $code = null;

            DB::transaction(function () use ($id, &$code) {
                $supplier = DB::table('NHACUNGCAP')->where('MaNhaCungCap', $id)->first();

                if (!$supplier) {
                    throw new \Exception('Nhà cung cấp không tồn tại.');
                }

                $code = $supplier->KyHieuNhaCungCap;

                // Xóa dịch vụ trước khi xóa nhà cung cấp.
                DB::table('DICHVUNHACUNGCAP')->where('MaNhaCungCap', $id)->delete();
                DB::table('NHACUNGCAP')->where('MaNhaCungCap', $id)->delete();
            });

            return redirect()
                ->route('admin.nha-cung-cap.index')
                ->with('success', "Đã xóa nhà cung cấp {$code}.");
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.nha-cung-cap.index')
                ->with('error', 'Không thể xóa nhà cung cấp. Có thể nhà cung cấp đã được sử dụng trong tuyến hoặc chuyến.');
        }
    }
}
