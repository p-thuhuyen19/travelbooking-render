<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public const TOO_LATE = 'Đã hết giờ giữ ghế hoặc không còn đủ thời gian để thanh toán an toàn. Vui lòng chọn lại ghế.';

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['booking'=>$message]);
    }

    public function expire(): void
    {
        SeatHold::purge();
        $ids = DB::table('DONDATVE as d')->where('d.TrangThai', 'PendingConfirmation')
            ->whereExists(fn($q) => $q->selectRaw('1')->from('CHITIETDATVE as c')->whereColumn('c.MaDon','d.MaDon')
                ->where('c.TrangThai','Held')->where('c.HetHanGiuGhe','<=',now('UTC')))
            ->orderBy('d.MaDon')->limit(200)->pluck('d.MaDon');
        foreach ($ids as $id) DB::transaction(function () use ($id) {
            $order = DB::table('DONDATVE')->where('MaDon',$id)->lockForUpdate()->first();
            if (!$order || $order->TrangThai !== 'PendingConfirmation') return;
            if (!DB::table('CHITIETDATVE')->where('MaDon',$id)->where('TrangThai','Held')->where('HetHanGiuGhe','<=',now('UTC'))->exists()) return;
            DB::table('THANHTOAN')->where('MaDon',$id)->whereIn('TrangThai',['Pending','Processing'])
                ->where('CongThanhToan','LocalDemo') // Other gateways require reconciliation.
                ->where('DaXacNhanDon',0)->whereNull('NgayThanhToan')->update(['TrangThai'=>'Expired']);
            DB::table('DONDATVE')->where('MaDon',$id)->update(['TrangThai'=>'Expired']);
            DB::table('CHITIETDATVE')->where('MaDon',$id)->where('TrangThai','Held')->update(['TrangThai'=>'Released']);
        }, 3);
    }

    public static function latestBirthDate(string $departureUtc): string
    {
        return \Carbon\CarbonImmutable::parse($departureUtc, 'UTC')
            ->setTimezone('Asia/Ho_Chi_Minh')->subYearsNoOverflow(14)->toDateString();
    }

    /** Kiểm tra mã ưu đãi và tính số tiền giảm. Nút Áp dụng xem trước bằng hàm này, lúc tạo đơn tính lại có khóa dòng. */
    public function discount(string $code, string $service, int $subtotal, ?int $accountId, bool $lock = false): array
    {
        $query = DB::table('UUDAI')->where('MaApDung',trim($code));
        $offer = ($lock ? $query->lockForUpdate() : $query)->first();
        if (!$offer || !$offer->HoatDong || $offer->NgayBatDau > now('UTC')->toDateTimeString() || $offer->NgayKetThuc <= \App\Support\TravelClock::nowUtc()->toDateTimeString()
            || ($offer->LoaiPhuongTien && $offer->LoaiPhuongTien !== $service) || $subtotal < $offer->GiaTriDonToiThieu) $this->fail('Mã ưu đãi không áp dụng cho đơn này.');
        $used = DB::table('DONDATVE as d')->where('d.MaUuDai',$offer->MaUuDai)->where(function($q) {
            $q->whereIn('d.TrangThai',['Confirmed','Completed'])->orWhere(function($q) {
                $q->where('d.TrangThai','PendingConfirmation')->whereExists(fn($s) => $s->selectRaw('1')->from('CHITIETDATVE as ct')
                    ->whereColumn('ct.MaDon','d.MaDon')->where('ct.TrangThai','Held')->where('ct.HetHanGiuGhe','>',now('UTC')));
            });
        });
        if ($offer->GioiHanLuotDung && (clone $used)->count() >= $offer->GioiHanLuotDung) $this->fail('Mã ưu đãi đã hết lượt sử dụng.');
        if ($offer->GioiHanMoiKhach && (!$accountId || (clone $used)->where('d.MaTaiKhoan',$accountId)->count() >= $offer->GioiHanMoiKhach)) $this->fail('Vui lòng đăng nhập hoặc kiểm tra giới hạn mã theo tài khoản.');
        $discount = $offer->LoaiGiamGia === 'Percentage' ? (int)floor($subtotal * (float)$offer->GiaTriGiam / 100) : (int)$offer->GiaTriGiam;
        $discount = min($discount, $offer->GiamToiDa ?? $discount, $subtotal);

        return [$offer, $discount];
    }

    public function create(array $data, ?int $accountId): int
    {
        $this->expire();
        return DB::transaction(function () use ($data, $accountId) {
            $tripIds = [(int)$data['outbound']];
            if (!empty($data['return_trip'])) $tripIds[] = (int)$data['return_trip'];
            if (count(array_unique($tripIds)) !== count($tripIds)) $this->fail('Hai chiều phải là hai chuyến khác nhau.');
            $trips = DB::table('CHUYEN')->whereIn('MaChuyen',$tripIds)->orderBy('MaChuyen')->lockForUpdate()->get()->keyBy('MaChuyen');
            $routes = [];
            foreach ($tripIds as $id) {
                $trip = $trips->get($id);
                if (!$trip || $trip->TrangThai !== 'Scheduled' || $trip->ThoiGianKhoiHanh <= \App\Support\TravelClock::nowUtc()->toDateTimeString()) $this->fail('Chuyến đã hết giờ bán hoặc không còn hoạt động.');
                $routes[$id] = DB::table('TUYEN')->where('MaTuyen',$trip->MaTuyen)->first();
                $route = $routes[$id];
                if (!$route->HoatDong || !DB::table('PHUONGTIEN')->where('MaPhuongTien',$trip->MaPhuongTien)->where('HoatDong',1)->exists()
                    || !DB::table('NHACUNGCAP')->where('MaNhaCungCap',$route->MaNhaCungCap)->where('HoatDong',1)->exists()) $this->fail('Nhà cung cấp, tuyến hoặc phương tiện đã ngừng hoạt động.');
            }
            $out = $routes[$tripIds[0]];
            if (isset($tripIds[1])) {
                $back = $routes[$tripIds[1]];
                if ($back->LoaiPhuongTien !== $out->LoaiPhuongTien || $back->MaDiemDon !== $out->MaDiemTra || $back->MaDiemTra !== $out->MaDiemDon
                    || $trips[$tripIds[1]]->ThoiGianKhoiHanh < $trips[$tripIds[0]]->ThoiGianDen) $this->fail('Chuyến về phải đảo chiều tuyến và khởi hành sau khi chuyến đi đến nơi.');
            }
            $bus = $out->LoaiPhuongTien === 'Bus';
            if ($bus) {
                // Each seat needs a passenger link, even for contact-only bookings.
                $data['passengers'] = array_fill(0, count($data['seats']), ['name' => $data['contact_name']]);
            } else {
                $cutoff = self::latestBirthDate($trips[$tripIds[0]]->ThoiGianKhoiHanh);
                $errors = [];
                foreach ($data['passengers'] as $index => $person) {
                    if ($person['birth_date'] > $cutoff) {
                        $errors["passengers.$index.birth_date"] = 'Hành khách phải đủ 14 tuổi vào ngày khởi hành lượt đi.';
                    }
                }
                if ($errors) throw ValidationException::withMessages($errors);
            }
            $selected = []; $fare = 0; $extra = 0;
            foreach ($tripIds as $index=>$id) {
                $field = $index ? 'return_seats' : 'seats';
                $ids = $data[$field] ?? [];
                if (count($ids) !== count($data['passengers']) || count(array_unique($ids)) !== count($ids)) $this->fail('Mỗi hành khách cần một ghế riêng trên mỗi chiều.');
                $seats = DB::table('GHETHEOCHUYEN')->where('MaChuyen',$id)->whereIn('MaGhe',$ids)->orderBy('MaGhe')->lockForUpdate()->get()->keyBy('MaGhe');
                foreach ($ids as $seatId) {
                    $s = $seats->get($seatId);
                    if (!$s || !$s->MoBan || DB::table('CHITIETDATVE')->where('MaChuyen',$id)->where('MaGhe',$seatId)->whereIn('TrangThai',['Held','Confirmed'])->exists()) $this->fail('Ghế vừa được người khác giữ hoặc đã đóng bán. Vui lòng chọn lại.');
                    if (SeatHold::ready() && DB::table('GIUGHETAM')->where(['MaChuyen'=>$id,'MaGhe'=>$seatId])->where('HetHan','>',now('UTC')->toDateTimeString())->where('MaPhien','<>',$data['hold_key'] ?? '')->exists()) $this->fail('Ghế vừa được người khác giữ. Vui lòng chọn lại.');
                    $selected[$id][] = $s;
                    $fare += (int)$trips[$id]->GiaVe; $extra += (int)$s->PhuThu;
                }
            }
            $offer = null; $discount = 0;
            if (!empty($data['coupon'])) [$offer, $discount] = $this->discount((string)$data['coupon'], $out->LoaiPhuongTien, $fare + $extra, $accountId, true);
            $services = \App\Support\PassengerExtras::quote($out->LoaiPhuongTien, $tripIds, count($data['passengers']), $data['extras'] ?? []);
            $fees = 0;
            $baggage = [];
            foreach ($services as $item) {
                if ($item['code'] === 'bag') {
                    $baggage[$item['trip']][$item['passenger']-1] = $item['price'];
                    $extra += $item['price'];
                } else {
                    $fees += $item['price'];
                }
            }
            $order = DB::table('DONDATVE')->insertGetId(['MaTraCuu'=>'TB'.strtoupper(Str::random(20)), 'MaTaiKhoan'=>$accountId,
                'MaUuDai'=>$offer?->MaUuDai, 'LoaiPhuongTien'=>$out->LoaiPhuongTien, 'KieuHanhTrinh'=>count($tripIds)===2?'RoundTrip':'OneWay',
                'TenLienHe'=>$data['contact_name'], 'EmailLienHe'=>mb_strtolower($data['contact_email']), 'DienThoaiLienHe'=>$data['contact_phone'],
                'PhiDichVu'=>$fees, 'DichVuThem'=>$services ? json_encode($services, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : null,
                'TienVe'=>$fare, 'PhiBoSung'=>$extra, 'TienGiam'=>$discount]);
            $journeys = [];
            foreach ($tripIds as $index=>$id) $journeys[$id] = DB::table('HANHTRINH')->insertGetId(['MaDon'=>$order,'MaChuyen'=>$id,'ChieuDi'=>$index?'Return':'Outbound']);
            // Đơn đếm tiếp đồng hồ đã chạy từ lúc chọn ghế, không tính lại từ đầu.
            $until = SeatHold::ready() && !empty($data['hold_key']) ? SeatHold::until($data['hold_key']) : null;
            $passengers = [];
            foreach ($data['passengers'] as $p) $passengers[] = DB::table('HANHKHACH')->insertGetId(['MaDon'=>$order,'HoTen'=>$p['name'],
                'NgaySinh'=>$p['birth_date'] ?? null,'GioiTinh'=>$p['gender'] ?? null,'QuocTich'=>$p['nationality'] ?? null, 'LoaiGiayTo'=>$p['document_type'] ?? null, 'GiayToMaHoa'=>$bus ? null : Crypt::encryptString($p['document'])]);
            foreach ($tripIds as $id) foreach ($passengers as $index=>$passenger) {
                $seat = $selected[$id][$index];
                DB::table('CHITIETDATVE')->insert(['MaDon'=>$order,'MaHanhTrinh'=>$journeys[$id],'MaHanhKhach'=>$passenger,
                    'MaChuyen'=>$id,'MaGhe'=>$seat->MaGhe,'HetHanGiuGhe'=>$until,'GiaVeLucDat'=>$trips[$id]->GiaVe,'PhuThuGhe'=>$seat->PhuThu,
                    'HanhLyMuaThem'=>isset($baggage[$id][$index]) ? 23 : 0,
                    'PhiHanhLy'=>$baggage[$id][$index] ?? 0]);
            }
            if (!empty($data['hold_key']) && $cap = SeatHold::cap($data['hold_key'])) Cache::put("order-cap:$order", $cap, now()->addMinutes(SeatHold::MAX_MINUTES));
            SeatHold::release($data['hold_key'] ?? null);
            return $order;
        }, 3);
    }

    /** Giờ nhả ghế nếu mở mã ngay lúc này: thêm cho đủ 12 phút, tổng cộng không quá 30 phút từ ghế đầu tiên. */
    private static function extended(int $id): string
    {
        // Không nhớ được giờ chọn ghế đầu tiên thì tính 20 phút từ lúc tạo đơn (đơn tạo muộn nhất ở phút 10).
        $cap = Cache::get("order-cap:$id");
        $cap = $cap ? DB::getPdo()->quote($cap) : 'd.NgayDat + INTERVAL 20 MINUTE';

        return "GREATEST(ct.HetHanGiuGhe, LEAST(UTC_TIMESTAMP() + INTERVAL 12 MINUTE, $cap, d.NgayDat + INTERVAL 30 MINUTE, c.ThoiGianKhoiHanh))";
    }

    private const HELD = "CHITIETDATVE ct JOIN DONDATVE d ON d.MaDon = ct.MaDon JOIN CHUYEN c ON c.MaChuyen = ct.MaChuyen";
    private const HELD_WHERE = "ct.MaDon = ? AND ct.TrangThai = 'Held' AND d.TrangThai = 'PendingConfirmation' AND ct.HetHanGiuGhe > UTC_TIMESTAMP()";

    /**
     * Hạn của mã thanh toán nếu mở lúc này: tối đa 10 phút và sớm hơn giờ nhả ghế 2 phút.
     * Chưa cộng giờ cho ghế. Trả về null khi ghế đã hết giờ hoặc không còn đủ 3 phút để trả an toàn.
     */
    public static function codeUntil(int $id): ?\Carbon\CarbonImmutable
    {
        $hold = DB::selectOne('SELECT MIN('.self::extended($id).') AS hold FROM '.self::HELD.' WHERE '.self::HELD_WHERE, [$id])->hold;
        if (!$hold) return null;
        $hold = \Carbon\CarbonImmutable::parse($hold,'UTC');
        return $hold->lt(now('UTC')->addMinutes(3)) ? null : $hold->subMinutes(2)->min(now('UTC')->addMinutes(10));
    }

    /** Đã mở được mã: giữ ghế thêm để ghế luôn khóa lâu hơn mã. False khi ghế vừa hết giờ, không được đưa mã cho khách. */
    public static function extendHold(int $id): bool
    {
        try {
            DB::update('UPDATE '.self::HELD.' SET ct.HetHanGiuGhe = '.self::extended($id).' WHERE '.self::HELD_WHERE.' AND ct.HetHanGiuGhe < '.self::extended($id), [$id]);
        } catch (\Illuminate\Database\QueryException $error) {
            // 1644: database chưa chạy migration cho phép dời giờ; vẫn dùng giờ giữ ban đầu.
            if (($error->errorInfo[1] ?? 0) !== 1644) throw $error;
        }
        return DB::selectOne('SELECT COUNT(*) AS n FROM '.self::HELD.' WHERE '.self::HELD_WHERE, [$id])->n > 0;
    }

    public function payLocal(int $id, string $method = 'BankTransfer'): void
    {
        abort_unless(app()->environment('local','testing'), 404);
        $this->expire();
        DB::transaction(function () use ($id, $method) {
            $order = DB::table('DONDATVE')->where('MaDon',$id)->lockForUpdate()->first();
            abort_unless($order,404);
            if ($order->TrangThai === 'Confirmed') return; // POST lặp không phát hành lại.
            if ($order->TrangThai !== 'PendingConfirmation') $this->fail('Đơn đã hết hạn hoặc bị hủy.');
            $ids = DB::table('HANHTRINH')->where('MaDon',$id)->pluck('MaChuyen');
            DB::table('CHUYEN')->whereIn('MaChuyen',$ids)->orderBy('MaChuyen')->lockForUpdate()->get();
            $details = DB::table('CHITIETDATVE')->where('MaDon',$id)->where('TrangThai','Held')->orderBy('MaChiTiet')->lockForUpdate()->get();
            if ($details->isEmpty() || $details->contains(fn($d) => $d->HetHanGiuGhe <= now('UTC')->toDateTimeString())) $this->fail('Ghế đã hết hạn giữ.');
            $payment = DB::table('THANHTOAN')->where('MaDon',$id)->whereIn('TrangThai',['Pending','Processing','Success'])->lockForUpdate()->first();
            if ($payment && $payment->CongThanhToan !== 'LocalDemo') $this->fail('Đơn đang có giao dịch cần đối soát.');
            $paymentId = $payment?->MaThanhToan ?? DB::table('THANHTOAN')->insertGetId(['MaDon'=>$id,'MaLanThu'=>(string)Str::uuid(),
                'SoTien'=>$order->TongTien,'PhuongThuc'=>$method,'CongThanhToan'=>'LocalDemo']);
            DB::table('THANHTOAN')->where('MaThanhToan',$paymentId)->update(['TrangThai'=>'Success','DaXacNhanDon'=>1,
                'NgayThanhToan'=>now('UTC'),'MaGiaoDich'=>'DEMO-'.Str::uuid()]);
            DB::table('CHITIETDATVE')->where('MaDon',$id)->where('TrangThai','Held')->update(['TrangThai'=>'Confirmed']);
            DB::table('DONDATVE')->where('MaDon',$id)->update(['TrangThai'=>'Confirmed']);
            foreach ($details as $detail) DB::table('VE')->insert(['MaChiTiet'=>$detail->MaChiTiet,'KyHieuVe'=>'LOCAL-'.strtoupper(Str::random(18))]);
            TicketMailer::queue($id);
        }, 3);
    }

    /**
     * Ghi nhận tiền do SePay hoặc MoMo báo về. Gọi lặp lại cùng giao dịch không phát hành vé hai lần.
     */
    public function payBank(string $code, int $amount, string $transactionId, string $gateway = 'SePay', string $method = 'BankTransfer'): string
    {
        try {
            return $this->recordBank($code, $amount, $transactionId, $gateway, $method);
        } catch (\Illuminate\Database\QueryException $error) {
            // Hết giờ giữ đúng lúc đang ghi: database từ chối, ghi lại lần nữa sẽ vào danh sách chờ hoàn.
            if (!in_array($error->errorInfo[1] ?? 0, [1062, 1644], true)) throw $error;
            return $this->recordBank($code, $amount, $transactionId, $gateway, $method);
        }
    }

    private function recordBank(string $code, int $amount, string $transactionId, string $gateway, string $method): string
    {
        $this->expire();

        return DB::transaction(function () use ($code, $amount, $transactionId, $gateway, $method) {
            $order = DB::table('DONDATVE')->where('MaTraCuu', $code)->lockForUpdate()->first();
            if (!$order) return 'không tìm thấy đơn';
            if (DB::table('THANHTOAN')->where(['CongThanhToan'=>$gateway,'MaGiaoDich'=>$transactionId])->exists()) return 'đã xử lý trước đó';

            $payment = ['MaDon'=>$order->MaDon,'MaLanThu'=>(string)Str::uuid(),'SoTien'=>$amount,'PhuongThuc'=>$method,
                'CongThanhToan'=>$gateway,'MaGiaoDich'=>$transactionId,'NgayThanhToan'=>now('UTC')];
            $details = DB::table('CHITIETDATVE')->where('MaDon',$order->MaDon)->where('TrangThai','Held')->lockForUpdate()->get();
            $busy = DB::table('THANHTOAN')->where('MaDon',$order->MaDon)->whereIn('TrangThai',['Pending','Processing','Success','RefundPending'])->exists();
            if ($order->TrangThai !== 'PendingConfirmation' || $details->isEmpty() || $busy || $amount !== (int)$order->TongTien
                || $details->min('HetHanGiuGhe') <= now('UTC')->toDateTimeString()) {
                // Tiền đã vào nhưng đơn hết hạn, đã trả hoặc sai số tiền: chờ hoàn tiền thủ công.
                DB::table('THANHTOAN')->insert($payment + ['TrangThai'=>'RefundPending']);
                return 'chờ hoàn tiền';
            }

            // Trigger yêu cầu: tạo Pending trước, rồi chuyển Success kèm xác nhận đơn.
            $id = DB::table('THANHTOAN')->insertGetId(array_diff_key($payment, ['MaGiaoDich'=>1,'NgayThanhToan'=>1]));
            DB::table('THANHTOAN')->where('MaThanhToan',$id)->update(['TrangThai'=>'Success','DaXacNhanDon'=>1,
                'NgayThanhToan'=>$payment['NgayThanhToan'],'MaGiaoDich'=>$transactionId]);
            DB::table('CHITIETDATVE')->where('MaDon',$order->MaDon)->where('TrangThai','Held')->update(['TrangThai'=>'Confirmed']);
            DB::table('DONDATVE')->where('MaDon',$order->MaDon)->update(['TrangThai'=>'Confirmed']);
            foreach ($details as $detail) DB::table('VE')->insert(['MaChiTiet'=>$detail->MaChiTiet,'KyHieuVe'=>'TB-'.strtoupper(Str::random(18))]);
            TicketMailer::queue($order->MaDon);
            return 'đã xác nhận đơn';
        }, 3);
    }

    /** Lý do của đơn được đóng lại vì khách quay lại sửa; những đơn này không hiện trong Đơn của tôi. */
    public const EDITED = 'Khách quay lại sửa trước khi thanh toán';

    /** Đóng đơn chưa trả để khách sửa thông tin hoặc đổi ghế. Ghế vẫn được giữ, đồng hồ không tính lại. */
    public function reopen(int $id, string $key): void
    {
        DB::transaction(function () use ($id, $key) {
            $trips = DB::table('HANHTRINH')->where('MaDon',$id)->pluck('MaChuyen');
            // Khóa chuyến như lúc giữ ghế, để không ai chen vào giữa lúc nhả và giữ lại.
            DB::table('CHUYEN')->whereIn('MaChuyen',$trips)->orderBy('MaChuyen')->lockForUpdate()->get(['MaChuyen']);
            $seats = DB::table('CHITIETDATVE')->where('MaDon',$id)->where('TrangThai','Held')->where('HetHanGiuGhe','>',now('UTC')->toDateTimeString())->lockForUpdate()->get();
            if ($seats->isEmpty()) $this->fail('Đơn đã hết giờ giữ ghế. Vui lòng chọn lại ghế.');
            $this->cancel($id, self::EDITED);
            SeatHold::restore($key, $seats->groupBy('MaChuyen')->map(fn ($rows) => $rows->pluck('MaGhe')->all())->all(), $seats->min('HetHanGiuGhe'));
        }, 3);
    }

    public function cancel(int $id, string $reason = 'Khách yêu cầu hủy trước thanh toán'): void
    {
        DB::transaction(function () use ($id, $reason) {
            $order = DB::table('DONDATVE')->where('MaDon',$id)->lockForUpdate()->first();
            abort_unless($order,404);
            if (in_array($order->TrangThai,['Cancelled','Expired'])) return;
            if ($order->TrangThai !== 'PendingConfirmation') $this->fail('Đơn đã thanh toán cần chính sách hủy và quy trình hoàn tiền; chưa hỗ trợ hủy tự động.');
            if (DB::table('THANHTOAN')->where('MaDon',$id)->whereIn('TrangThai',['Pending','Processing','Success'])->exists()) $this->fail('Đang có giao dịch, cần đối soát trước khi hủy.');
            DB::table('DONDATVE')->where('MaDon',$id)->update(['TrangThai'=>'Cancelled','NgayHuy'=>now('UTC'),'LyDoHuy'=>$reason]);
            DB::table('CHITIETDATVE')->where('MaDon',$id)->where('TrangThai','Held')->update(['TrangThai'=>'Released']);
        }, 3);
    }
}
