<?php

namespace App\Http\Controllers;

use App\Services\BookingService;
use App\Services\Catalog;
use App\Services\SeatHold;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    private function authorizeOrder(Request $request, int $id)
    {
        $order = DB::table('DONDATVE')->where('MaDon',$id)->first();
        abort_unless($order && (($request->user() && (int)$order->MaTaiKhoan === (int)$request->user()->getKey())
            || (!$order->MaTaiKhoan && in_array($id, $request->session()->get('guest_orders',[]),true))), 404);
        return $order;
    }

    public function form(Request $request, int $trip, Catalog $catalog)
    {
        $data = $request->validate(['passengers'=>'nullable|integer|min:1|max:9','return_trip'=>'nullable|integer|different:trip', 'seat'=>'nullable|string|max:100']);
        $outbound = $catalog->tripQuery()->where('c.MaChuyen',$trip)->first();
        abort_unless($outbound && $outbound->TrangThai==='Scheduled' && $outbound->ThoiGianKhoiHanh>\App\Support\TravelClock::nowUtc()->toDateTimeString(),404);
        $back = !empty($data['return_trip']) ? $catalog->tripQuery()->where('c.MaChuyen',$data['return_trip'])->first() : null;
        if (!empty($data['return_trip'])) abort_unless($back && $back->MaDiemDon===$outbound->MaDiemTra && $back->MaDiemTra===$outbound->MaDiemDon
            && $back->LoaiPhuongTien===$outbound->LoaiPhuongTien && $back->ThoiGianKhoiHanh >= $outbound->ThoiGianDen,422);
        return redirect()->route('chon-ghe.index', ['phuongTien'=>DatabaseBookingController::TYPES[$outbound->LoaiPhuongTien], 'outbound'=>$trip, 'return_trip'=>$back?->MaChuyen, 'passengers'=>(int)($data['passengers']??1), 'seat'=>$data['seat']??'']);
    }

    public function seats(Request $request, int $trip, Catalog $catalog)
    {
        $row = DB::table('CHUYEN')->where('MaChuyen',$trip)->first();
        abort_unless($row,404);
        $key = $request->session()->get('database_booking.key');
        return response()->json(['trip'=>$row,'seats'=>$catalog->seats($trip,$key),
            'mine'=>SeatHold::ready() ? SeatHold::mine($key,$trip) : null,'remaining'=>SeatHold::remaining($key)])->header('Cache-Control','no-store');
    }

    public function create(Request $request, BookingService $bookings)
    {
        $data = $request->validate(['outbound'=>'required|integer','return_trip'=>'nullable|integer',
            'contact_name'=>'required|string|max:100','contact_email'=>'required|email|max:150',
            'contact_phone'=>['required','regex:/^(?:0|\+84)[0-9]{9}$/D'],
            'passengers'=>'required|array|min:1|max:9', 'passengers.*.name'=>'required|string|max:100',
            'passengers.*.birth_date'=>'required|date_format:Y-m-d|before_or_equal:'.\App\Support\TravelClock::today()->toDateString(), 'passengers.*.nationality'=>'required|string|max:50',
            'passengers.*.document_type'=>'required|in:CCCD,Passport', 'passengers.*.document'=>'required|string|min:6|max:50',
            'seats'=>'required|array|min:1|max:9','seats.*'=>'required|integer|distinct',
            'return_seats'=>'nullable|array|max:9','return_seats.*'=>'required|integer|distinct', 'coupon'=>'nullable|string|max:30']);
        if ($request->session()->get('last_booking_token') === $request->input('booking_token') && $request->input('booking_token')) {
            return redirect()->route('booking.show',['id'=>$request->session()->get('last_booking_id')]);
        }
        $expected = $request->session()->get('booking_tokens',[]);
        if (!in_array($request->input('booking_token'),$expected,true)) throw ValidationException::withMessages(['booking'=>'Phiên đặt vé không hợp lệ. Vui lòng mở lại trang chọn chuyến.']);
        try { $id = $bookings->create($data,$request->user()?->getKey()); }
        catch (QueryException $e) {
            if (in_array($e->errorInfo[1]??0,[1062,1644],true)) throw ValidationException::withMessages(['booking'=>'Chuyến, ghế hoặc đơn vừa thay đổi. Vui lòng kiểm tra lại trước khi đặt.']);
            throw $e;
        }
        $request->session()->put(['last_booking_token'=>$request->input('booking_token'),'last_booking_id'=>$id,
            'booking_tokens'=>array_values(array_diff($expected,[$request->input('booking_token')]))]);
        if (!$request->user()) $request->session()->put('guest_orders', array_slice(array_merge($request->session()->get('guest_orders',[]),[$id]),-50));
        return redirect()->route('booking.show',['id'=>$id]);
    }

    private function data(int $id, Catalog $catalog): array
    {
        $order = DB::table('DONDATVE')->where('MaDon',$id)->first();
        abort_unless($order,404);
        $journeys = DB::table('HANHTRINH')->where('MaDon',$id)->orderBy('MaHanhTrinh')->get();
        foreach ($journeys as $journey) {
            $journey->trip = $catalog->tripQuery()->where('c.MaChuyen',$journey->MaChuyen)->first();
            // Xe giường nằm chia đôi tầng dưới/tầng trên theo thứ tự ghế, giống sơ đồ chọn ghế.
            $beds = $order->LoaiPhuongTien === 'Bus' ? $catalog->seats($journey->MaChuyen)->where('LoaiGhe','Sleeper') : collect();
            $journey->lower = $beds->isNotEmpty() && $beds->pluck('KhoangToa')->unique()->count() === 1
                ? $beds->sortBy('KyHieuGhe',SORT_NATURAL)->take((int)ceil($beds->count()/2))->pluck('MaGhe')->all() : null;
        }
        $transaction = \App\Support\PaymentLabels::latest($id);
        $details = DB::table('CHITIETDATVE as c')->join('GHE as g','g.MaGhe','=','c.MaGhe')->join('HANHKHACH as p','p.MaHanhKhach','=','c.MaHanhKhach')
            ->leftJoin('VE as v','v.MaChiTiet','=','c.MaChiTiet')->where('c.MaDon',$id)
            ->when(\App\Services\TicketGate::ready(), fn($q)=>$q->leftJoin('SOATVE as sv','sv.MaVe','=','v.MaVe'))
            ->select('c.*','g.KyHieuGhe','g.KhoangToa','g.LoaiGhe','p.HoTen','p.NgaySinh','p.QuocTich','p.GioiTinh','v.KyHieuVe')
            ->selectRaw(\App\Services\TicketGate::ready() ? "CASE WHEN sv.MaVe IS NOT NULL THEN 'Used' ELSE v.TrangThai END as VeTrangThai, sv.ThoiGianSoat" : 'v.TrangThai as VeTrangThai, NULL as ThoiGianSoat')->get();
        return compact('order','journeys','details','transaction');
    }

    public function show(Request $request, int $id, Catalog $catalog, BookingService $service)
    {
        $this->authorizeOrder($request,$id); $service->expire();
        return view('portal.booking-live',$this->data($id,$catalog));
    }

    public function live(Request $request, int $id, Catalog $catalog, BookingService $service)
    {
        $this->authorizeOrder($request,$id); $service->expire();
        return response()->json(['regions'=>['order'=>view('portal.live-order',$this->data($id,$catalog))->render()]])->header('Cache-Control','no-store');
    }

    public function lookup(Request $request, Catalog $catalog, BookingService $service)
    {
        $data = ['submitted'=>$request->isMethod('post'), 'ma'=>'', 'contact'=>''];
        if ($data['submitted']) {
            $input = $request->validate(['ma'=>'required|string|max:30','contact'=>'required|string|max:150']);
            $data['ma'] = strtoupper(trim($input['ma']));
            $contact = $data['contact'] = trim($input['contact']);
            $record = DB::table('DONDATVE')->where('MaTraCuu',$data['ma'])->first();
            $phone = static function ($number) {
                $digits = preg_replace('/[\s().-]/','', $number ?? '');
                return preg_replace('/^\+84/', '0', $digits);
            };
            $valid = filter_var($contact, FILTER_VALIDATE_EMAIL)
                ? hash_equals(mb_strtolower(trim($record->EmailLienHe ?? '')), mb_strtolower($contact))
                : preg_match('/^\d{8,15}$/D',$phone($contact)) && hash_equals($phone($record->DienThoaiLienHe ?? ''),$phone($contact));
            if ($record && $valid) {
                $service->expire();
                $data += $this->data($record->MaDon,$catalog);
                $data['payment'] = DB::table('THANHTOAN')->where('MaDon',$record->MaDon)
                    ->orderByDesc('DaXacNhanDon')->orderByDesc('MaThanhToan')->value('TrangThai');
                // Read-only lookup never adds an order to the guest checkout session.
                $data['owned'] = $record->MaTaiKhoan
                    ? $request->user() && (int)$record->MaTaiKhoan === (int)$request->user()->getKey()
                    : in_array($record->MaDon,$request->session()->get('guest_orders',[]),true);
            }
        }
        return response()->view('portal.lookup',$data)->header('Cache-Control','private, no-store');
    }

    public function mine(Request $request, BookingService $service, Catalog $catalog)
    {
        // Chưa đăng nhập (hoặc phiên đã hết) thì đăng nhập xong quay lại đúng trang này.
        if (!$request->user()) return redirect()->guest(route('login'));
        $service->expire();
        $request->validate(['ma'=>'nullable|string|max:30','state'=>'nullable|in:waiting,active,done,closed']);
        $groups = ['waiting'=>['PendingConfirmation'],'active'=>['Confirmed'],'done'=>['Completed'],'closed'=>['Cancelled','Expired']];
        $mine = DB::table('DONDATVE')->where('MaTaiKhoan',$request->user()->getKey())
            ->where(fn($q) => $q->whereNull('LyDoHuy')->orWhere('LyDoHuy','<>',BookingService::EDITED));
        $hasAny = (clone $mine)->exists();
        $term = trim((string) $request->query('ma'));
        if ($term !== '') {
            $pattern = '%'.strtr($term, ['!'=>'!!', '%'=>'!%', '_'=>'!_']).'%';
            $matchingTrips = $catalog->tripQuery()->join('HANHTRINH as h','h.MaChuyen','=','c.MaChuyen')
                ->select('h.MaDon')->whereRaw("db.TenDiaPhuong LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("b.TenDiem LIKE ? ESCAPE '!'", [$pattern]);
            $mine->where(fn($q) => $q->whereRaw("MaTraCuu LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereIn('MaDon', $matchingTrips));
        }
        $totals = (clone $mine)->groupBy('TrangThai')->selectRaw('TrangThai, COUNT(*) as amount')->pluck('amount','TrangThai');
        $counts = [''=>$totals->sum()];
        foreach ($groups as $key=>$states) {
            $counts[$key] = $totals->only($states)->sum();
        }
        $orders = $mine
            ->when($request->filled('state'),fn($q)=>$q->whereIn('TrangThai',$groups[$request->query('state')]))
            ->orderByDesc('NgayDat')->orderByDesc('MaDon')->paginate(8)->withQueryString();
        $legs = $catalog->tripQuery()->join('HANHTRINH as h','h.MaChuyen','=','c.MaChuyen')
            ->leftJoin('DANHGIA as r','r.MaHanhTrinh','=','h.MaHanhTrinh')
            ->addSelect('h.MaHanhTrinh','h.MaDon','h.ChieuDi','r.MaDanhGia','r.SoSao','r.NgayDanhGia','r.NoiDung')
            ->whereIn('h.MaDon',$orders->pluck('MaDon'))->orderBy('h.MaHanhTrinh')->get()->groupBy('MaDon');
        return response()->view('don-dat-cua-toi.index', \App\Support\CustomerOrders::page($request->user(), $orders, $legs, $counts, $hasAny, $term))->header('Cache-Control','private, no-store');
    }

    public function review(Request $request)
    {
        if (!$request->user() && $request->expectsJson()) return response()->json(['message'=>'Vui lòng đăng nhập lại.'],401);
        abort_unless($request->user(),403);
        $data = $request->validate(['journey'=>'required|integer','stars'=>'required|integer|between:1,5','comment'=>'nullable|string|max:1000']);
        $eligible = DB::table('HANHTRINH as h')->join('DONDATVE as d','h.MaDon','=','d.MaDon')
            ->join('CHUYEN as c','h.MaChuyen','=','c.MaChuyen')
            ->where('h.MaHanhTrinh',$data['journey'])->where('d.MaTaiKhoan',$request->user()->getKey())
            ->whereIn('d.TrangThai',['Confirmed','Completed'])->where('c.TrangThai','Completed')->exists();
        abort_unless($eligible,403);
        try {
            DB::table('DANHGIA')->insert(['MaHanhTrinh'=>$data['journey'],'SoSao'=>$data['stars'],'NoiDung'=>$data['comment']??null]);
        } catch (QueryException $e) {
            if (!in_array($e->errorInfo[1]??0,[1062,1644],true)) throw $e;
            if ($request->expectsJson()) return response()->json(['message'=>'Chuyến đã được đánh giá hoặc chưa đủ điều kiện đánh giá.','da_danh_gia'=>DB::table('DANHGIA')->where('MaHanhTrinh',$data['journey'])->exists()],409);
            return back()->withErrors(['review'=>'Chuyến đã được đánh giá hoặc chưa đủ điều kiện đánh giá.']);
        }
        if ($request->expectsJson()) {
            $review = DB::table('DANHGIA')->where('MaHanhTrinh',$data['journey'])->first();
            return response()->json(['ok'=>true,'message'=>'Đã gửi đánh giá để xét duyệt.','review'=>[
                'sao'=>$review->SoSao,'noi_dung'=>$review->NoiDung,
                'ngay'=>\Carbon\CarbonImmutable::parse($review->NgayDanhGia,'UTC')->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y')
            ]]);
        }
        return back()->with('status','Đã gửi đánh giá để xét duyệt.');
    }

    public function pay(Request $request, int $id, BookingService $service)
    {
        $this->authorizeOrder($request,$id); $service->payLocal($id);
        return redirect()->route('booking.show',compact('id'))->with('status','Đã xác nhận giao dịch THỬ LOCAL. Không có tiền thật được thu.');
    }

    public function cancel(Request $request, int $id, BookingService $service)
    {
        $this->authorizeOrder($request,$id); $service->cancel($id);
        return redirect()->route('booking.show',compact('id'))->with('status','Đã hủy đơn và giải phóng ghế.');
    }
}
