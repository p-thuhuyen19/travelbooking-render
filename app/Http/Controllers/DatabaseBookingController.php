<?php

namespace App\Http\Controllers;

use App\Services\BookingService;
use App\Services\SeatHold;
use App\Services\Catalog;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DatabaseBookingController extends Controller
{
    public const TYPES = ['Flight' => 'may-bay', 'Bus' => 'xe-khach', 'Train' => 'tau-hoa'];

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['booking' => $message]);
    }

    private function trip(int $id, Catalog $catalog)
    {
        $trip = $catalog->tripQuery()->where('c.MaChuyen', $id)->first();
        if (!$trip || $trip->TrangThai !== 'Scheduled' || $trip->ThoiGianKhoiHanh <= \App\Support\TravelClock::nowUtc()->toDateTimeString()
            || !$trip->TuyenHoatDong || !$trip->XeHoatDong || !$trip->NccHoatDong) {
            $this->fail('Chuyến không còn mở bán. Vui lòng tìm và chọn lại chuyến.');
        }
        return $trip;
    }

    private function context(Request $request, string $type): array
    {
        $flow = $request->session()->get('database_booking');
        abort_unless($flow && $flow['type'] === $type && hash_equals($flow['key'], (string)($request->input('flow_key') ?? $request->query('flow'))), 419, 'Phiên đặt vé đã thay đổi. Vui lòng chọn lại chuyến.');
        return $flow;
    }

    public function searchUrl($trip, int $count, ?object $back = null, string $class = ''): string
    {
        $points = DB::table('DIEMDONTRA')->whereIn('MaDiem', [$trip->MaDiemDon, $trip->MaDiemTra])->pluck('MaDiaPhuong', 'MaDiem');
        return route('tim-chuyen', self::TYPES[$trip->LoaiPhuongTien]).'?'.http_build_query(array_filter([
            'di' => $points[$trip->MaDiemDon], 'den' => $points[$trip->MaDiemTra],
            'ngay' => CarbonImmutable::parse($trip->ThoiGianKhoiHanh, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->toDateString(),
            'ngay_ve' => $back ? CarbonImmutable::parse($back->ThoiGianKhoiHanh, 'UTC')->setTimezone('Asia/Ho_Chi_Minh')->toDateString() : null,
            'chuyen' => $back ? 'khu-hoi' : 'mot-chieu', 'khach' => $count, 'hang' => $class,
        ], fn($v) => $v !== null && $v !== ''));
    }

    public function seats(Request $request, string $type, Catalog $catalog)
    {
        $input = $request->validate(['outbound' => 'required|integer|min:1', 'return_trip' => 'nullable|integer|different:outbound', 'passengers' => 'nullable|integer|min:1|max:9', 'seat' => 'nullable|string|max:30']);
        $out = $this->trip((int)$input['outbound'], $catalog);
        abort_unless((self::TYPES[$out->LoaiPhuongTien] ?? '') === $type, 404);
        $back = !empty($input['return_trip']) ? $this->trip((int)$input['return_trip'], $catalog) : null;
        if ($back && ($back->LoaiPhuongTien !== $out->LoaiPhuongTien || $back->MaDiemDon !== $out->MaDiemTra || $back->MaDiemTra !== $out->MaDiemDon || $back->ThoiGianKhoiHanh < $out->ThoiGianDen)) $this->fail('Chuyến về phải đảo chiều và khởi hành sau khi chuyến đi đến nơi.');
        $count = (int)($input['passengers'] ?? 1);
        $class = (string)($input['seat'] ?? '');
        $identity = implode('|', [$type, $out->MaChuyen, $back?->MaChuyen, $count, $class]);
        $previous = $request->session()->get('database_booking', []);
        if (($previous['identity'] ?? '') === $identity && ($existingId = $request->session()->get('database_booking_orders.'.($previous['key'] ?? '')))) {
            $existing = $this->order($request, $existingId);
            if ($existing->TrangThai === 'PendingConfirmation') return redirect()->route('booking.payment', ['id'=>$existingId])->with('status','Hành trình này đã có đơn. Vui lòng tiếp tục hoặc hủy đơn trước khi đặt lại.');
            $previous = [];
        }
        $flow = ($previous['identity'] ?? '') === $identity ? $previous : [
            'key' => (string)Str::uuid(), 'identity' => $identity, 'type' => $type,
            'outbound' => (int)$out->MaChuyen, 'return_trip' => $back ? (int)$back->MaChuyen : null,
            'count' => $count, 'class' => $class, 'selected' => [],
        ];
        // Mỗi khách chỉ giữ ghế cho một lượt chọn: đổi chuyến thì nhả ghế cũ.
        if (($old = $request->session()->get('database_booking.key')) && $old !== $flow['key']) SeatHold::release($old);
        $flow['searchUrl'] = $this->searchUrl($out, $count, $back, $class);
        $flow['seatUrl'] = route('chon-ghe.index', $type).'?'.http_build_query(['outbound'=>$flow['outbound'],'return_trip'=>$flow['return_trip'],'passengers'=>$count,'seat'=>$class]);
        $request->session()->put('database_booking', $flow);
        $legs = $this->legs($flow, $catalog);
        $hold = SeatHold::remaining($flow['key']);
        return view('booking-flow.seats', compact('flow', 'legs', 'type', 'hold'));
    }

    /** Khách bấm chọn hoặc bỏ chọn một ghế trên sơ đồ. */
    public function hold(Request $request)
    {
        $data = $request->validate(['flow_key' => 'required|string', 'trip' => 'required|integer', 'seat' => 'required|integer', 'on' => 'required|boolean']);
        $flow = $request->session()->get('database_booking');
        abort_unless($flow && hash_equals($flow['key'], $data['flow_key']) && in_array((int)$data['trip'], [$flow['outbound'], $flow['return_trip']], true), 419);
        abort_if($request->session()->has('database_booking_orders.'.$flow['key']), 409);
        if ($data['on']) SeatHold::take($flow['key'], [(int)$data['trip'] => [(int)$data['seat']]], $flow['count']);
        else SeatHold::release($flow['key'], (int)$data['trip'], (int)$data['seat']);
        return response()->json(['remaining' => SeatHold::remaining($flow['key'])]);
    }

    private function selection(array $flow, array $selected): array
    {
        return array_filter([$flow['outbound'] => array_map('intval', $selected['seats'] ?? [])]
            + ($flow['return_trip'] ? [$flow['return_trip'] => array_map('intval', $selected['return_seats'] ?? [])] : []));
    }

    private function legs(array $flow, Catalog $catalog): array
    {
        $legs = [];
        foreach (array_filter([$flow['outbound'], $flow['return_trip']]) as $index => $id) {
            $trip = $this->trip($id, $catalog);
            $seats = $catalog->seats($id, $flow['key']);
            if ($flow['class'] !== '') $seats = $seats->where('LoaiGhe', $flow['class']);
            $className = $seats->pluck('LoaiGhe')->unique()
                ->map(fn($value) => \App\Support\SeatClassLabels::label($value))->join(', ');
            $legs[] = ['trip' => $trip, 'seats' => $seats, 'className' => $className, 'label' => $index ? 'Lượt về' : 'Lượt đi', 'field' => $index ? 'return_seats' : 'seats',
                'mine' => SeatHold::ready() ? SeatHold::mine($flow['key'], $id) : null];
        }
        return $legs;
    }

    private const HOLD_ENDED = 'Đã hết '.SeatHold::MINUTES.' phút giữ ghế. Vui lòng chọn lại ghế, thông tin đã điền vẫn còn.';

    /** Hết giờ thì phải chọn lại ghế, kể cả khi chưa ai lấy ghế đó. */
    private function requireHold(array $flow): void
    {
        if (SeatHold::ready() && !SeatHold::remaining($flow['key'])) $this->fail(self::HOLD_ENDED);
    }

    private function validateSeats(array $flow, array $selected, Catalog $catalog): void
    {
        foreach ($this->legs($flow, $catalog) as $leg) {
            $ids = array_map('intval', $selected[$leg['field']] ?? []);
            if (count($ids) !== $flow['count'] || count(array_unique($ids)) !== $flow['count']) $this->fail('Cần chọn '.$flow['count'].' ghế khác nhau cho mỗi lượt.');
            $available = $leg['seats']->filter(fn($s) => $s->MoBan && !$s->occupied)->pluck('MaGhe')->map(fn($id)=>(int)$id)->all();
            if (array_diff($ids, $available)) $this->fail('Một ghế đã được giữ/đặt hoặc không thuộc hạng đã chọn. Vui lòng chọn lại.');
        }
        if (!$flow['return_trip'] && !empty($selected['return_seats'])) $this->fail('Hành trình một chiều không có ghế lượt về.');
    }

    public function select(Request $request, string $type, Catalog $catalog)
    {
        $flow = $this->context($request, $type);
        $selected = $request->validate(['seats'=>'required|array|max:9','seats.*'=>'required|integer|distinct','return_seats'=>'nullable|array|max:9','return_seats.*'=>'integer|distinct']);
        $this->validateSeats($flow, $selected, $catalog);
        $seats = $this->selection($flow, $selected);
        foreach ($seats as $trip => $ids) SeatHold::release($flow['key'], $trip, null, $ids);
        SeatHold::take($flow['key'], $seats, $flow['count']);
        $flow['selected'] = $selected;
        $request->session()->put('database_booking', $flow);
        return redirect()->route('dien-thong-tin.index', ['phuongTien'=>$type,'flow'=>$flow['key']]);
    }

    public function information(Request $request, string $type, Catalog $catalog)
    {
        $flow = $this->context($request, $type);
        if ($id = $request->session()->get('database_booking_orders.'.$flow['key'])) return redirect()->route('booking.payment', compact('id'));
        if (empty($flow['selected'])) return redirect($flow['seatUrl']);
        try {
            $this->requireHold($flow);
            $this->validateSeats($flow, $flow['selected'], $catalog);
        } catch (ValidationException $error) {
            // Ghế đã mất thì về sơ đồ chọn lại; quay lại chính trang này sẽ lặp vô tận.
            return redirect($flow['seatUrl'])->withErrors($error->errors());
        }
        $legs = $this->legs($flow, $catalog);
        $draft=$request->session()->get('booking_drafts.'.$flow['key'],[]);
        if (($draft['saved_at']??0)<time()-1800) $draft=[];
        $search = $request->session()->get('portal_search', []);
        if ((['flight'=>'may-bay','bus'=>'xe-khach','train'=>'tau-hoa'][$search['service'] ?? ''] ?? null) === $type) {
            $draft += ['coupon' => $search['coupon'] ?? ''];
        }
        $policies = DB::table('TUYEN as t')
            ->join('DICHVUNHACUNGCAP as d', function ($join) {
                $join->on('d.MaNhaCungCap', '=', 't.MaNhaCungCap')
                    ->on('d.LoaiPhuongTien', '=', 't.LoaiPhuongTien');
            })
            ->whereIn('t.MaTuyen', collect($legs)->pluck('trip.MaTuyen'))
            ->pluck('d.ChinhSach', 't.MaTuyen');

        $hold = SeatHold::ready() ? SeatHold::remaining($flow['key']) : null;
        return view('thong-tin-hanh-khach-'.$type, compact('flow','legs','type','draft','policies','hold'));
    }

    /** Nút Áp dụng: xem trước số tiền giảm. Lúc tạo đơn mã vẫn được kiểm tra lại. */
    public function coupon(Request $request, string $type, Catalog $catalog, BookingService $bookings)
    {
        $flow = $this->context($request, $type);
        $code = $request->validate(['coupon' => 'required|string|max:30'], ['coupon.required' => 'Vui lòng nhập mã ưu đãi.'])['coupon'];
        abort_if(empty($flow['selected']), 409);
        $legs = $this->legs($flow, $catalog);
        $subtotal = collect($legs)->sum(fn ($leg) => (int)$leg['trip']->GiaVe * $flow['count'] + $leg['seats']->whereIn('MaGhe', $flow['selected'][$leg['field']])->sum('PhuThu'));
        try {
            [$offer, $discount] = $bookings->discount($code, $legs[0]['trip']->LoaiPhuongTien, (int)$subtotal, $request->user()?->getKey());
        } catch (ValidationException $error) {
            return response()->json(['message' => collect($error->errors())->flatten()->first()], 422);
        }

        return response()->json(['discount' => $discount, 'message' => 'Đã áp dụng '.$offer->MaApDung.' · '.$offer->TenUuDai]);
    }

    public function store(Request $request, string $type, Catalog $catalog, BookingService $bookings)
    {
        $flow = $this->context($request, $type);
        if ($type === 'may-bay' && is_array($request->input('passengers'))) {
            $people = $request->input('passengers');
            foreach ($people as $index => $person) {
                if (!is_array($person) || !array_key_exists('family_name', $person)) continue;
                $family = $person['family_name'] ?? '';
                $given = $person['given_name'] ?? '';
                $people[$index]['name'] = is_string($family) && is_string($given)
                    ? trim($family.' '.$given) : '';
            }
            $request->merge(['passengers' => $people]);
        }
        if($request->input('intent')==='edit-seats'&&!$request->session()->has('database_booking_orders.'.$flow['key'])){
            $draft=$request->validate([
                'contact_name'=>'nullable|string|max:100','contact_email'=>'nullable|string|max:150','contact_phone'=>'nullable|string|max:16','coupon'=>'nullable|string|max:30',
            'extras'=>'sometimes|array|max:100','extras.*'=>'string|distinct|max:40',
                'passengers'=>'nullable|array|max:9','passengers.*.family_name'=>'nullable|string|max:50','passengers.*.given_name'=>'nullable|string|max:100','passengers.*.gender'=>'nullable|in:Nam,Nữ,Khác',
                'passengers.*.name'=>'nullable|string|max:100','passengers.*.birth_date'=>'nullable|string|max:10',
                'passengers.*.nationality'=>'nullable|string|max:50','passengers.*.document_type'=>'nullable|in:CCCD,Passport','passengers.*.document'=>'nullable|string|max:50',
            ]);
            $request->session()->put('booking_drafts.'.$flow['key'],$draft+['saved_at'=>time()]);
            if (SeatHold::ready() && !SeatHold::remaining($flow['key'])) return redirect($flow['seatUrl'])->withErrors(['booking'=>self::HOLD_ENDED]);
            return redirect($flow['seatUrl']);
        }

        if ($id = $request->session()->get('database_booking_orders.'.$flow['key'])) {
            $this->order($request, $id);
            return redirect()->route('booking.payment', ['id'=>$id]);
        }
        $nameRule = ['required','string','max:100',"regex:/^\\p{L}[\\p{L}\\p{M}]*(?:[ '’\\-]\\p{L}[\\p{L}\\p{M}]*)*$/uD"];
        $data = $request->validate([
            'contact_name'=>$nameRule,'contact_email'=>'required|email|max:150','contact_phone'=>['required','regex:/^(?:0|\+84)[35789][0-9]{8}$/D'],
            ...($type === 'xe-khach' ? [] : [
            'passengers'=>'required|array|size:'.$flow['count'],'passengers.*.family_name'=>'required_with:passengers.*.given_name|nullable|string|max:50','passengers.*.given_name'=>'required_with:passengers.*.family_name|nullable|string|max:100',
            'passengers.*.name'=>$nameRule, 'passengers.*.gender'=>'nullable|in:Nam,Nữ,Khác',
            'passengers.*.birth_date'=>'required|date_format:Y-m-d|before_or_equal:'.\App\Support\TravelClock::today()->toDateString(),'passengers.*.nationality'=>[...$nameRule,'max:50'],
            'passengers.*.document_type'=>'required|in:CCCD,Passport','passengers.*.document'=>['bail','required','string',function($attribute,$number,$fail) use($request) {
                $kind = $request->input($attribute.'_type');
                foreach ($request->input('passengers', []) as $index => $person) {
                    if ($attribute !== "passengers.$index.document" && ($person['document_type'] ?? null) === $kind
                        && is_string($person['document'] ?? null) && strcasecmp($person['document'], $number) === 0) {
                        $fail('Số giấy tờ bị trùng giữa các hành khách.');
                        return;
                    }
                }
                if ($kind === 'CCCD' && !preg_match('/^[0-9]{12}$/D',$number)) $fail('CCCD phải gồm đúng 12 chữ số.');
                if ($kind === 'Passport' && !preg_match('/^[a-zA-Z0-9]{6,12}$/D',$number)) $fail('Hộ chiếu cần 6–12 chữ cái hoặc chữ số.');
            }],
            ]),
            'coupon'=>'nullable|string|max:30',
            'extras'=>'sometimes|array|max:100','extras.*'=>'string|distinct|max:40',
        ], [
            'passengers.*.name.regex'=>'Họ tên hành khách không hợp lệ.',
            'contact_phone.regex'=>'Nhập số di động Việt Nam bắt đầu bằng 0 hoặc +84.',
            'contact_name.regex'=>'Họ tên liên hệ không hợp lệ.',
            'passengers.*.nationality.regex'=>'Quốc tịch không hợp lệ.',
        ]);
        try {
            $this->requireHold($flow);
            $this->validateSeats($flow, $flow['selected'], $catalog);
        } catch (ValidationException $error) {
            // Giữ lại thông tin đã điền để khách chỉ phải chọn ghế khác.
            $request->session()->put('booking_drafts.'.$flow['key'], $request->only(['contact_name','contact_email','contact_phone','coupon','extras','passengers'])+['saved_at'=>time()]);
            return redirect($flow['seatUrl'])->withErrors($error->errors());
        }
        try {
            $id = $bookings->create($data + ['outbound'=>$flow['outbound'],'return_trip'=>$flow['return_trip'],'hold_key'=>$flow['key']] + $flow['selected'], $request->user()?->getKey());
        } catch (\Illuminate\Database\QueryException $error) {
            if (in_array($error->errorInfo[1] ?? 0, [1062,1644], true)) $this->fail('Chuyến hoặc ghế vừa thay đổi. Vui lòng kiểm tra lại lựa chọn.');
            throw $error;
        }
        if (!$request->user()) $request->session()->put('guest_orders', array_slice(array_unique([...$request->session()->get('guest_orders', []), $id]), -50));
        $request->session()->put('database_booking_orders.'.$flow['key'], $id);
        $request->session()->forget('portal_search.coupon');
        // Giữ lại để khách từ trang thanh toán quay lại sửa không phải điền từ đầu.
        $request->session()->put('booking_drafts.'.$flow['key'], $request->only(['contact_name','contact_email','contact_phone','coupon','extras','passengers'])+['saved_at'=>time()]);
        return redirect()->route('booking.payment', ['id'=>$id]);
    }

    private function order(Request $request, int $id)
    {
        $order = DB::table('DONDATVE')->where('MaDon', $id)->first();
        abort_unless($order && (($request->user() && (int)$order->MaTaiKhoan === (int)$request->user()->getKey()) || (!$order->MaTaiKhoan && in_array($id, $request->session()->get('guest_orders', []), true))), 404);
        return $order;
    }

    private static function duration(int $minutes): string
    {
        return trim(intdiv($minutes,60).' giờ '.($minutes%60 ? ($minutes%60).' phút' : ''));
    }

    /** Các lượt đi/về để in trên thẻ hành trình. */
    private function ticketLegs(iterable $journeys): array
    {
        $legs=[];
        foreach($journeys as $journey){
            $trip=$journey->trip;
            $seats=DB::table('CHITIETDATVE as d')->join('GHE as g','g.MaGhe','=','d.MaGhe')->where('d.MaHanhTrinh',$journey->MaHanhTrinh)->get(['g.KyHieuGhe','g.KhoangToa','g.LoaiGhe']);
            $start=CarbonImmutable::parse($trip->ThoiGianKhoiHanh,'UTC')->setTimezone('Asia/Ho_Chi_Minh');$end=CarbonImmutable::parse($trip->ThoiGianDen,'UTC')->setTimezone('Asia/Ho_Chi_Minh');
            $legs[]=['ten'=>$trip->TenNhaCungCap,'soHieu'=>$trip->KyHieuChuyen,'nhan'=>$journey->ChieuDi==='Outbound'?'Lượt đi':'Lượt về','tu'=>$trip->NoiDi,'den'=>$trip->NoiDen,
                'ngayHienThi'=>$start->format('d/m/Y'),'gioDi'=>$start->format('H:i'),'gioDen'=>$end->format('H:i'),'thoiLuong'=>self::duration((int)$start->diffInMinutes($end)),'hang'=>$seats->pluck('LoaiGhe')->unique()->map(fn($class)=>\App\Support\SeatClassLabels::label($class))->join(', '),
                'thongTinGhe'=>$seats->map(fn($s)=>(!empty($s->KhoangToa)?'Toa '.$s->KhoangToa.' · ':'').'Ghế '.$s->KyHieuGhe)->join(', ')];
        }
        return $legs;
    }

    public function payment(Request $request, int $id, BookingService $bookings, Catalog $catalog)
    {
        $this->order($request, $id);
        $bookings->expire();
        $order = $this->order($request, $id);
        if ($order->TrangThai !== 'PendingConfirmation') return redirect()->route('booking.result', compact('id'));
        $journeys = DB::table('HANHTRINH')->where('MaDon',$id)->orderBy('MaHanhTrinh')->get();
        foreach ($journeys as $journey) $journey->trip = $catalog->tripQuery()->where('c.MaChuyen',$journey->MaChuyen)->first();
        $expires = DB::table('CHITIETDATVE')->where('MaDon',$id)->where('TrangThai','Held')->min('HetHanGiuGhe');
        $dichVu = self::TYPES[$order->LoaiPhuongTien];
        $names=['may-bay'=>['Máy bay','plane'],'xe-khach'=>['Xe khách','bus'],'tau-hoa'=>['Tàu hỏa','train']];
        $legs=$this->ticketLegs($journeys);
        $ve=['tieuDe'=>'Thanh toán vé '.mb_strtolower($names[$dichVu][0]),'icon'=>$names[$dichVu][1],'chinhSach'=>'Điều kiện đặt vé','luot'=>$legs,
            // Ba dòng đầu luôn hiện như thiết kế; phụ thu, hành lý, ưu đãi chỉ hiện khi có tiền.
            'chiTietGia'=>['Giá vé'=>(int)$order->TienVe,'Thuế và phí'=>(int)$order->Thue,'Phí dịch vụ'=>0,...array_filter([...\App\Support\PassengerExtras::breakdown($order),'Ưu đãi'=>-(int)$order->TienGiam])],
            'tongTien'=>(int)$order->TongTien,'chonUrl'=>route('booking.show',$id)];
        $expiresAt=$expires?CarbonImmutable::parse($expires,'UTC')->timestamp:time();$maDatCho=$order->MaTraCuu;$token=(string)$id;
        return view('booking-flow.payment', compact('order','journeys','expires','ve','dichVu','expiresAt','maDatCho','token') + ['editable'=>(bool)$this->editing($request, $id)]);
    }

    /** Lượt đặt trong phiên này đã tạo ra đơn; null khi đơn được mở từ nơi khác nên không còn thông tin để sửa. */
    private function editing(Request $request, int $id): ?array
    {
        $flow = $request->session()->get('database_booking');

        return $flow && (int)$request->session()->get('database_booking_orders.'.$flow['key']) === $id ? $flow : null;
    }

    /** Từ trang thanh toán quay lại sửa thông tin hoặc đổi ghế, vẫn tính chung đồng hồ giữ ghế. */
    public function edit(Request $request, int $id, BookingService $bookings)
    {
        $this->order($request, $id);
        $to = $request->validate(['to'=>'required|in:info,seats'])['to'];
        $payment = redirect()->route('booking.payment', $id);
        if (!$flow = $this->editing($request, $id)) return $payment;
        $until = max((int)$request->session()->get("momo.$id.until"), (int)$request->session()->get("gateway.$id"));
        if ($until > time()) {
            return $payment->with('error', 'Mã thanh toán vừa mở còn hiệu lực tới '.CarbonImmutable::createFromTimestamp($until, 'Asia/Ho_Chi_Minh')->format('H:i').' nên chưa sửa đơn được. Bạn thanh toán bằng mã đó, hoặc hủy đơn để đặt lại.');
        }
        try {
            $bookings->reopen($id, $flow['key']);
        } catch (ValidationException $error) {
            return $payment->withErrors($error->errors());
        }
        $request->session()->forget(['database_booking_orders.'.$flow['key'], "momo.$id", "gateway.$id"]);

        return $to === 'seats' ? redirect($flow['seatUrl']) : redirect()->route('dien-thong-tin.index', ['phuongTien'=>$flow['type'],'flow'=>$flow['key']]);
    }

    public function pay(Request $request, int $id, BookingService $bookings)
    {
        $this->order($request, $id);
        $request->merge(['method'=>$request->input('method')??(['card'=>'Card','wallet'=>'EWallet','bank'=>'BankTransfer'][$request->input('phuong_thuc','')]??null),'agree'=>$request->input('agree',$request->input('dong_y'))]);
        $rules=['method'=>'required|in:Card,BankTransfer,EWallet','agree'=>'accepted'];
        if($request->input('phuong_thuc')==='wallet')$rules['vi_demo']=['nullable',\Illuminate\Validation\Rule::in(array_keys(\App\Support\DatVeDemo::WALLETS))];
        // Có VNPay thì thẻ nhập ở trang VNPay, web không nhận số thẻ hay OTP.
        if($request->input('phuong_thuc')==='card' && !config('services.vnpay.hash_secret'))$rules['otp_demo']='required|in:123456';
        $data = $request->validate($rules);
        // Có khóa trong .env thì dùng cổng thật; chưa có thì vẫn thanh toán mô phỏng.
        if ($data['method'] === 'BankTransfer' && config('services.sepay.key')) {
            $request->session()->put("gateway.$id", time() + 600);
            return redirect()->route('sepay.qr', $id);
        }
        if ($data['method'] === 'EWallet' && $request->input('vi_demo') === 'momo' && config('services.momo.secret_key')) return MomoController::start($id, $bookings);
        if (config('services.vnpay.hash_secret')) {
            if ($data['method'] === 'Card') return VnpayController::start($request, $id, $bookings, $request->input('loai_the') === 'quoc-te' ? 'INTCARD' : 'VNBANK');
            if ($data['method'] === 'EWallet' && $request->input('vi_demo') === 'vnpay') return VnpayController::start($request, $id, $bookings);
            // Chưa bật SePay thì chuyển khoản đi qua trang ngân hàng của VNPay.
            if ($data['method'] === 'BankTransfer') return VnpayController::start($request, $id, $bookings, 'VNBANK');
        }
        $bookings->payLocal($id, $data['method']);
        return redirect()->route('booking.result', compact('id'));
    }

    public function result(Request $request, int $id, Catalog $catalog)
    {
        $order = $this->order($request, $id);
        $journeys = DB::table('HANHTRINH')->where('MaDon',$id)->orderBy('MaHanhTrinh')->get();
        foreach ($journeys as $journey) $journey->trip = $catalog->tripQuery()->where('c.MaChuyen',$journey->MaChuyen)->first();
        $legs = $this->ticketLegs($journeys);
        $dichVu = self::TYPES[$order->LoaiPhuongTien];
        $names = DB::table('HANHKHACH')->where('MaDon',$id)->orderBy('MaHanhKhach')->pluck('HoTen');
        $ve = ['luot'=>$legs,'tongTien'=>(int)$order->TongTien,
            'tenChuyen'=>$legs[0]['ten'].($dichVu === 'xe-khach' ? '' : ' · '.$legs[0]['soHieu']),
            'hanhKhach'=>$names->count() === 1 ? $names->first() : $names->count().' hành khách'];
        $payment = \App\Support\PaymentLabels::latest($id);
        // Trả tiền xong thì không giữ thông tin hành khách trong phiên nữa.
        if ($order->TrangThai === 'Confirmed' && $flow = $this->editing($request, $id)) $request->session()->forget('booking_drafts.'.$flow['key']);

        return view('booking-flow.result', compact('order','ve','dichVu','payment'));
    }
}