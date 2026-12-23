<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class QuanLyUuDaiController extends Controller
{
    private const ZONE = 'Asia/Ho_Chi_Minh';

    public function index(Request $request)
    {
        $services = ['Bus'=>'Xe khách', 'Flight'=>'Máy bay', 'Train'=>'Tàu hỏa'];
        $states = ['active'=>'Đang áp dụng', 'paused'=>'Tạm dừng', 'expired'=>'Hết hạn', 'future'=>'Sắp áp dụng'];
        $filters = $request->validate([
            'service'=>['nullable',Rule::in(array_keys($services))],
            'status'=>['nullable',Rule::in(array_keys($states))],
            'search'=>'nullable|string|max:150',
            'ids'=>'sometimes|array|max:7', 'ids.*'=>'integer',
        ]);
        $now = now('UTC');
        $base = DB::table('UUDAI')->select('*')->selectRaw(
            "CASE WHEN NgayKetThuc < ? THEN 'expired' WHEN HoatDong = 0 THEN 'paused'
             WHEN NgayBatDau > ? THEN 'future' ELSE 'active' END AS state", [$now,$now]);
        if ($request->filled('service')) {
            $base->where(fn ($q) => $q->whereNull('LoaiPhuongTien')->orWhere('LoaiPhuongTien',$filters['service']));
        }
        if ($request->filled('search')) {
            $term = '%'.$filters['search'].'%';
            $base->where(fn ($q) => $q->where('MaApDung','like',$term)->orWhere('TenUuDai','like',$term));
        }
        $query = DB::query()->fromSub($base,'offers');
        $totals = (clone $query)->selectRaw('state, count(*) as n')->groupBy('state')->pluck('n','state');
        $totals['all'] = $totals->sum();
        $status = $filters['status'] ?? 'all';
        if ($status !== 'all') {
            $query->where('state',$status);
        }
        $query->orderByDesc('MaUuDai');
        $columns = ['code'=>'Mã ưu đãi','name'=>'Tên chương trình','service'=>'Loại dịch vụ',
            'discount'=>'Mức giảm','minimum'=>'Điều kiện','period'=>'Hiệu lực','status'=>'Trạng thái'];
        $money = fn ($value) => number_format($value,0,',','.').' đ';
        $format = function ($row) use ($money,$services,$states) {
            $start = CarbonImmutable::parse($row->NgayBatDau,'UTC')->setTimezone(self::ZONE);
            $end = CarbonImmutable::parse($row->NgayKetThuc,'UTC')->setTimezone(self::ZONE);
            $row->NgayBatDau = $start->format('Y-m-d\TH:i:s');
            $row->NgayKetThuc = $end->format('Y-m-d\TH:i:s');
            $row->cells = [
                'code'=>$row->MaApDung, 'name'=>$row->TenUuDai,
                'service'=>$services[$row->LoaiPhuongTien] ?? 'Tất cả',
                'discount'=>$row->LoaiGiamGia === 'Percentage'
                    ? str_replace('.',',',(string)(float)$row->GiaTriGiam).'%'.($row->GiamToiDa ? ' · tối đa '.$money($row->GiamToiDa) : '')
                    : $money($row->GiaTriGiam),
                'minimum'=>$row->GiaTriDonToiThieu ? 'Đơn từ '.$money($row->GiaTriDonToiThieu) : 'Không giới hạn',
                'period'=>$start->format($start->isSameMonth($end) ? 'd' : ($start->isSameYear($end) ? 'd/m' : 'd/m/Y')).'–'.$end->format('d/m/Y'),
                'status'=>$states[$row->state],
            ];
            return $row;
        };
        if ($request->boolean('export')) {
            if (!empty($filters['ids'])) {
                $query->whereIn('MaUuDai',$filters['ids']);
            }
            return response()->streamDownload(function () use ($query,$columns,$format) {
                $out = fopen('php://output','w');
                fwrite($out,"\xEF\xBB\xBF");
                fputcsv($out,array_values($columns));
                foreach ($query->cursor() as $row) {
                    fputcsv($out,array_map(fn ($v) => preg_match('/^\s*[=+@-]/',$v) ? "'".$v : $v, $format($row)->cells));
                }
                fclose($out);
            },'uu-dai.csv',['Content-Type'=>'text/csv; charset=UTF-8']);
        }
        $offers = $query->paginate(7)->withQueryString()->through($format);
        return view('quan-ly-uu-dai.index',compact('offers','states','services','columns','totals','status'));
    }

    public function save(Request $request, ?int $id = null)
    {
        $row = DB::table('UUDAI')->where('MaUuDai',$id);
        abort_if($id !== null && !(clone $row)->exists(),404);
        if ($id && $request->input('action') === 'toggle') {
            $request->validate(['HoatDong'=>'required|boolean']);
            $row->where('NgayKetThuc','>=',now('UTC'))->update(['HoatDong'=>$request->boolean('HoatDong')]);
            return back()->with('offerMessage','Đã kiểm tra và cập nhật hiệu lực ưu đãi.');
        }
        $percentage = $request->input('LoaiGiamGia') === 'Percentage';
        $data = $request->validate([
            'MaApDung'=>['required','string','max:30',Rule::unique('UUDAI','MaApDung')->ignore($id,'MaUuDai')],
            'TenUuDai'=>'required|string|max:150',
            'LoaiPhuongTien'=>'nullable|in:Bus,Train,Flight',
            'LoaiGiamGia'=>'required|in:Percentage,FixedAmount',
            'GiaTriGiam'=>$percentage ? 'required|numeric|decimal:0,2|gt:0|max:100' : 'required|numeric|decimal:0,2|min:1|max:9999999999999|multiple_of:1',
            'GiamToiDa'=>'nullable|integer|min:1|max:9999999999999',
            'GiaTriDonToiThieu'=>'required|integer|min:0|max:9999999999999',
            'GioiHanLuotDung'=>'nullable|integer|min:1|max:4294967295',
            'GioiHanMoiKhach'=>'nullable|integer|min:1|max:4294967295',
            'NgayBatDau'=>'required|date_format:Y-m-d\TH:i,Y-m-d\TH:i:s',
            'NgayKetThuc'=>'required|date_format:Y-m-d\TH:i,Y-m-d\TH:i:s|after:NgayBatDau',
            'HoatDong'=>'required|boolean',
        ], [
            'MaApDung.unique'=>'Mã ưu đãi đã tồn tại.',
            'NgayKetThuc.after'=>'Thời điểm kết thúc phải sau thời điểm bắt đầu.',
            'GiaTriGiam.*'=>'Kiểm tra mức giảm. Phần trăm tối đa 100%, số tiền phải là số nguyên dương.',
        ]);
        foreach (['NgayBatDau','NgayKetThuc'] as $key) {
            $data[$key] = CarbonImmutable::parse($data[$key],self::ZONE)->utc();
        }
        if (!$percentage) {
            $data['GiamToiDa'] = null;
        }
        if ($id) {
            $row->update($data);
            return back()->with('offerMessage','Đã lưu thay đổi ưu đãi.');
        }
        DB::table('UUDAI')->insert($data);
        return to_route('admin.offers.index')->with('offerMessage','Đã thêm ưu đãi.');
    }
}
