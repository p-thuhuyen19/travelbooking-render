<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Trang chọn chuyến cho máy bay, xe khách, tàu hỏa (một chiều / khứ hồi).
 * Một controller dùng chung; mỗi dịch vụ chỉ khác cấu hình trong $types.
 */
class TimChuyenController extends Controller
{
    private const PER_PAGE = 4;

    private array $types = [
        'may-bay' => [
            'enum' => 'Flight',
            'icon' => 'plane',
            'label' => 'Máy bay',
            'title' => 'Tìm chuyến bay',
            'tripLabel' => 'Loại chuyến bay',
            'seatLabel' => 'Hạng ghế',
            'seatAll' => 'Tất cả hạng',
            'searchBtn' => 'Tìm chuyến bay',
            'searchHint' => 'Bạn muốn tìm hãng bay nào?',
            'countText' => 'Tìm thấy {n} chuyến bay',
            'chooseBtn' => 'Chọn chuyến bay',
            'detailBtn' => 'Chi tiết chuyến bay',
            'unit' => 'chuyến bay',
            'facets' => ['dung', 'ncc'],
            'nccTitle' => 'Hãng hàng không',
            'kieuTitle' => '',
            'quick' => [['Dưới 1 triệu', 0, 1000000], ['1–2 triệu', 1000000, 2000000], ['Trên 2 triệu', 2000000, null]],
        ],
        'xe-khach' => [
            'enum' => 'Bus',
            'icon' => 'bus',
            'label' => 'Xe khách',
            'title' => 'Tìm xe khách',
            'tripLabel' => 'Loại chuyến xe',
            'seatLabel' => 'Loại xe',
            'seatAll' => 'Tất cả loại xe',
            'searchBtn' => 'Tìm xe khách',
            'searchHint' => 'Bạn muốn tìm hãng xe nào?',
            'countText' => '{n} chuyến xe phù hợp',
            'chooseBtn' => 'Chọn xe này',
            'detailBtn' => 'Điểm đón trả & tiện ích',
            'unit' => 'chuyến xe',
            'facets' => ['loai_cho', 'kieu', 'ncc'],
            'nccTitle' => 'Nhà xe',
            'kieuTitle' => 'Dòng xe',
            'quick' => [['Dưới 300.000 đ', 0, 300000], ['300.000–500.000 đ', 300000, 500000], ['Trên 500.000 đ', 500000, null]],
        ],
        'tau-hoa' => [
            'enum' => 'Train',
            'icon' => 'train',
            'label' => 'Tàu hỏa',
            'title' => 'Tìm tàu hỏa',
            'tripLabel' => 'Loại chuyến tàu',
            'seatLabel' => 'Loại chỗ',
            'seatAll' => 'Tất cả loại chỗ',
            'searchBtn' => 'Tìm tàu hỏa',
            'searchHint' => 'Bạn muốn tìm tàu hỏa nào?',
            'countText' => '{n} chuyến tàu phù hợp',
            'chooseBtn' => 'Chọn tàu',
            'detailBtn' => 'Chi tiết chuyến tàu',
            'unit' => 'chuyến tàu',
            'facets' => ['loai_cho', 'kieu'],
            'nccTitle' => 'Nhà cung cấp',
            'kieuTitle' => 'Tàu',
            'quick' => [['Dưới 200.000 đ', 0, 200000], ['200.000–500.000 đ', 200000, 500000], ['Trên 500.000 đ', 500000, null]],
        ],
    ];

    private array $hourBuckets = [
        'rang-sang' => [0, 6],
        'sang' => [6, 12],
        'chieu' => [12, 18],
        'toi' => [18, 24],
    ];

    // ------------------------------------------------------------------
    // Tiện ích thời gian (DB lưu UTC, hiển thị theo múi giờ ứng dụng)
    // ------------------------------------------------------------------

    private function tz(): string
    {
        return 'Asia/Ho_Chi_Minh';
    }

    private function offsetSeconds(): int
    {
        return (int) Carbon::now($this->tz())->getOffset();
    }

    private function nowUtc(): string
    {
        return Carbon::now('UTC')->format('Y-m-d H:i:s');
    }

    private function utc(Carbon $c): string
    {
        return $c->copy()->utc()->format('Y-m-d H:i:s');
    }

    private function parseDate($value): ?Carbon
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value, $this->tz())->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function type(string $slug): array
    {
        abort_unless(isset($this->types[$slug]), 404);

        return $this->types[$slug];
    }

    // ------------------------------------------------------------------
    // Truy vấn dùng chung
    // ------------------------------------------------------------------

    private function joins(string $loai)
    {
        return DB::table('CHUYEN as c')
            ->join('TUYEN as t', 't.MaTuyen', '=', 'c.MaTuyen')
            ->join('DIEMDONTRA as dd', 'dd.MaDiem', '=', 't.MaDiemDon')
            ->join('DIEMDONTRA as dt', 'dt.MaDiem', '=', 't.MaDiemTra')
            ->join('DIAPHUONG as pdi', 'pdi.MaDiaPhuong', '=', 'dd.MaDiaPhuong')
            ->join('DIAPHUONG as pden', 'pden.MaDiaPhuong', '=', 'dt.MaDiaPhuong')
            ->join('NHACUNGCAP as n', 'n.MaNhaCungCap', '=', 't.MaNhaCungCap')
            ->join('PHUONGTIEN as p', 'p.MaPhuongTien', '=', 'c.MaPhuongTien')
            ->where('t.LoaiPhuongTien', $loai);
    }

    /** Chuyến còn bán được của một tuyến (theo tỉnh đi/đến), chưa lọc ngày. */
    private function base(string $loai, int $di, int $den, ?Carbon $sau)
    {
        $q = $this->joins($loai)
            ->where('dd.MaDiaPhuong', $di)
            ->where('dt.MaDiaPhuong', $den)
            ->where('c.TrangThai', 'Scheduled')
            ->where('t.HoatDong', 1)
            ->where('p.HoatDong', 1)
            ->where('n.HoatDong', 1)
            ->where('c.ThoiGianKhoiHanh', '>', \App\Support\TravelClock::nowUtc()->toDateTimeString());

        // Lượt về phải khởi hành không sớm hơn lúc lượt đi đến nơi
        if ($sau) {
            $q->where('c.ThoiGianKhoiHanh', '>=', $this->utc($sau));
        }

        return $q;
    }

    /**
     * Ghế còn trống: mở bán và không bị giữ/đặt hiệu lực.
     * Ghế "Held" đã quá hạn giữ được tính là trống.
     */
    private function seatQuery(?array $classes = null)
    {
        $now = $this->nowUtc();

        $q = DB::table('GHETHEOCHUYEN as g')
            ->join('GHE as ge', 'ge.MaGhe', '=', 'g.MaGhe')
            ->where('g.MoBan', 1)
            ->whereNotExists(function ($sq) use ($now) {
                $sq->select(DB::raw(1))
                    ->from('CHITIETDATVE as ct')
                    ->whereColumn('ct.MaChuyen', 'g.MaChuyen')
                    ->whereColumn('ct.MaGhe', 'g.MaGhe')
                    ->where(function ($w) use ($now) {
                        $w->where('ct.TrangThai', 'Confirmed')
                            ->orWhere(function ($h) use ($now) {
                                $h->where('ct.TrangThai', 'Held')->where('ct.HetHanGiuGhe', '>', $now);
                            });
                    });
            })
            ->when(\App\Services\SeatHold::ready(), fn ($q) => $q->whereNotExists(fn ($sq) => \App\Services\SeatHold::others($sq, 'g.MaChuyen', 'g.MaGhe')));

        if ($classes) {
            $q->whereIn('ge.LoaiGhe', $classes);
        }

        return $q;
    }

    private function seatSummary(?array $classes, $tripIds = null)
    {
        return $this->seatQuery($classes)
            ->when($tripIds !== null, fn($q) => $q->whereIn('g.MaChuyen', $tripIds))
            ->groupBy('g.MaChuyen')
            ->select(
                'g.MaChuyen',
                DB::raw('COUNT(*) AS ConCho'),
                DB::raw('MIN(g.PhuThu) AS PhuThuMin'), DB::raw('MAX(g.PhuThu) AS PhuThuMax')
            );
    }

    private function selectTrips($q)
    {
        return $q->select(
            'c.MaChuyen',
            'c.KyHieuChuyen',
            'c.ThoiGianKhoiHanh',
            'c.ThoiGianDen',
            'c.GiaVe',
            'c.HanhLyXachTay',
            'c.HanhLyKyGui',
            't.MaNhaCungCap',
            't.KhoangCachKm',
            'n.TenNhaCungCap',
            'p.MaPhuongTien',
            'p.KyHieuPhuongTien',
            'p.KieuPhuongTien',
            'dd.TenDiem as TenDiemDon',
            'dd.DiaChi as DiaChiDon',
            'dt.TenDiem as TenDiemTra',
            'dt.DiaChi as DiaChiTra',
            'dd.MaDiaPhuong as ProvDi',
            'dt.MaDiaPhuong as ProvDen',
            'pdi.TenDiaPhuong as TinhDi',
            'pden.TenDiaPhuong as TinhDen'
        )->selectRaw('s.ConCho, s.PhuThuMin, s.PhuThuMax, (c.GiaVe + s.PhuThuMin) AS Gia');
    }

    /** Hạng ghế cần lọc: giao của "hạng ghế" (ô chọn trên) và "loại chỗ" (bộ lọc bên). */
    private function classFilter(Request $request, bool &$impossible): ?array
    {
        $impossible = false;
        $top = $request->filled('loai_ghe') ? [(string) $request->loai_ghe] : null;
        $side = array_values(array_filter((array) $request->input('loai_cho', []), 'is_string'));
        $side = $side ?: null;

        if ($top && $side) {
            $both = array_values(array_intersect($top, $side));
            $impossible = empty($both);

            return $both ?: null;
        }

        return $top ?: $side;
    }

    private function applyFilters($list, Request $request, int $khach): void
    {
        $off = $this->offsetSeconds();

        $ncc = array_filter(array_map('intval', (array) $request->input('ncc', [])));
        if ($ncc) {
            $list->whereIn('t.MaNhaCungCap', $ncc);
        }

        // Mô hình dữ liệu là chuyến thẳng tuyến: chỉ "bay thẳng" (0 điểm dừng) có kết quả
        $dung = array_map('strval', (array) $request->input('dung', []));
        if ($dung && !in_array('0', $dung, true)) {
            $list->whereRaw('1 = 0');
        }

        $kieu = array_filter((array) $request->input('kieu', []), 'is_string');
        if ($kieu) {
            $list->whereIn('p.KieuPhuongTien', $kieu);
        }

        if ($request->filled('q')) {
            $like = '%' . addcslashes(trim($request->q), '%_\\') . '%';
            $list->where(function ($w) use ($like) {
                $w->where('n.TenNhaCungCap', 'like', $like)
                    ->orWhere('c.KyHieuChuyen', 'like', $like)
                    ->orWhere('p.KieuPhuongTien', 'like', $like)
                    ->orWhere('p.KyHieuPhuongTien', 'like', $like);
            });
        }

        $buckets = array_intersect((array) $request->input('gio', []), array_keys($this->hourBuckets));
        if ($buckets) {
            $hour = "HOUR(DATE_ADD(c.ThoiGianKhoiHanh, INTERVAL {$off} SECOND))";
            $list->where(function ($w) use ($buckets, $hour) {
                foreach ($buckets as $b) {
                    [$from, $to] = $this->hourBuckets[$b];
                    $w->orWhereRaw("{$hour} >= ? AND {$hour} < ?", [$from, $to]);
                }
            });
        }

        $price = '(c.GiaVe + s.PhuThuMin)';

        if ($request->filled('gia_tu') && ctype_digit((string) $request->gia_tu)) {
            $list->whereRaw("{$price} >= ?", [(int) $request->gia_tu]);
        }
        if ($request->filled('gia_den') && ctype_digit((string) $request->gia_den)) {
            $list->whereRaw("{$price} <= ?", [(int) $request->gia_den]);
        }

        $ranges = [];
        foreach ((array) $request->input('khoang', []) as $r) {
            if (is_string($r) && preg_match('/^(\d+)-(\d*)$/', $r, $m)) {
                $ranges[] = [(int) $m[1], $m[2] === '' ? null : (int) $m[2]];
            }
        }
        if ($ranges) {
            $list->where(function ($w) use ($ranges, $price) {
                foreach ($ranges as [$min, $max]) {
                    if ($max === null) {
                        $w->orWhereRaw("{$price} >= ?", [$min]);
                    } else {
                        $w->orWhereRaw("({$price} >= ? AND {$price} < ?)", [$min, $max]);
                    }
                }
            });
        }

        $need = $khach;
        if ($request->boolean('min_cho')) {
            $need = max($need, 10);
        }
        $list->where('s.ConCho', '>=', $need);
    }

    // ------------------------------------------------------------------
    // Trang chính
    // ------------------------------------------------------------------

    public function index(Request $request, string $slug)
    {
        $cfg = $this->type($slug);
        $loai = $cfg['enum'];
        $tz = $this->tz();
        $today = \App\Support\TravelClock::today()->toMutable();

        $locations = DB::table('DIEMDONTRA as d')
            ->join('DIAPHUONG as p', 'p.MaDiaPhuong', '=', 'd.MaDiaPhuong')
            ->where('d.LoaiPhuongTien', $loai)
            ->select('p.MaDiaPhuong as value', 'p.TenDiaPhuong as label')
            ->distinct()
            ->orderBy('p.TenDiaPhuong')
            ->get();

        $hangGhe = DB::table('GHE as g')
            ->join('PHUONGTIEN as pt', 'pt.MaPhuongTien', '=', 'g.MaPhuongTien')
            ->where('pt.LoaiPhuongTien', $loai)
            ->distinct()
            ->orderBy('g.LoaiGhe')
            ->pluck('g.LoaiGhe');

        $standardClasses = ['Flight'=>['Economy','PremiumEconomy','Business'],'Bus'=>['Standard','Sleeper','Limousine'],'Train'=>['SoftSeat','Sleeper4','Sleeper6']];
        $hangGhe = $hangGhe->merge($standardClasses[$loai])->unique()->values();
        // Mặc định: tuyến có chuyến khởi hành gần nhất
        $next = $this->joins($loai)
            ->where('c.TrangThai', 'Scheduled')
            ->where('c.ThoiGianKhoiHanh', '>', \App\Support\TravelClock::nowUtc()->toDateTimeString())
            ->orderBy('c.ThoiGianKhoiHanh')
            ->select('dd.MaDiaPhuong as di', 'dt.MaDiaPhuong as den', 'c.ThoiGianKhoiHanh')
            ->first();

        $ngayMacDinh = $next
            ? Carbon::parse($next->ThoiGianKhoiHanh, 'UTC')->timezone($tz)->format('Y-m-d')
            : $today->format('Y-m-d');

        $ngay = $this->parseDate($request->ngay)?->format('Y-m-d') ?? $ngayMacDinh;
        $ngayVe = $this->parseDate($request->ngay_ve)?->format('Y-m-d')
            ?? Carbon::parse($ngay, $tz)->addDays(3)->format('Y-m-d');

        $hasLoc = fn ($id) => $locations->contains(fn ($l) => (string) $l->value === (string) $id);

        $di = $request->has('di') ? ($hasLoc($request->di) ? (string)$request->di : '') : ($next ? (string)$next->di : '');
        $den = $request->has('den') ? ($hasLoc($request->den) ? (string)$request->den : '') : ($next ? (string)$next->den : '');

        $hang = $hangGhe->contains($request->hang ?? $request->loai_ghe) ? ($request->hang ?? $request->loai_ghe) : '';

        $boot = [
            'slug' => $slug,
            'cfg' => $cfg,
            'locations' => $locations,
            'hangGhe' => $hangGhe,
            'today' => $today->format('Y-m-d'),
            'classLabels' => \App\Support\SeatClassLabels::LABELS,
            'init' => [
                'di' => $di,
                'den' => $den,
                'ngay' => $ngay,
                'ngayVe' => $ngayVe,
                'trip' => $request->input('chuyen') === 'khu-hoi' ? 'khu-hoi' : 'mot-chieu',
                'khach' => max(1, min(9, (int) $request->input('khach', 1))),
                'hang' => $hang,
            ],
            'urls' => [
                'data' => route('tim-chuyen.du-lieu', $slug),
                'seats' => route('chon-ghe.index', $slug),
                'page' => route('tim-chuyen', $slug),
            ],
        ];

        $tabs = [
            ['label' => 'Máy bay', 'icon' => 'plane', 'href' => route('tim-chuyen', 'may-bay'), 'active' => $slug === 'may-bay'],
            ['label' => 'Xe khách', 'icon' => 'bus', 'href' => route('tim-chuyen', 'xe-khach'), 'active' => $slug === 'xe-khach'],
            ['label' => 'Tàu hỏa', 'icon' => 'train', 'href' => route('tim-chuyen', 'tau-hoa'), 'active' => $slug === 'tau-hoa'],
        ];

        // Keep compatible itinerary fields across service tabs; class/provider filters never cross modes.
        $tabParams=['di'=>$di,'den'=>$den,'ngay'=>$ngay,'ngay_ve'=>$ngayVe,'chuyen'=>$boot['init']['trip'],'khach'=>$boot['init']['khach']];
        foreach($tabs as &$tab)$tab['href'].='?'.http_build_query($tabParams);
        unset($tab);
        return view('tim-chuyen.index', compact('cfg', 'boot', 'tabs'));
    }

    // ------------------------------------------------------------------
    // API dữ liệu (JSON)
    // ------------------------------------------------------------------

    public function data(Request $request, string $slug)
    {
        $cfg = $this->type($slug);
        $loai = $cfg['enum'];
        $tz = $this->tz();
        $off = $this->offsetSeconds();

        $di = (int) $request->di;
        $den = (int) $request->den;

        if (!$di || !$den || $di === $den) {
            return response()->json(['message' => 'Vui lòng chọn điểm đi và điểm đến khác nhau.'], 422);
        }

        $khach = max(1, min(9, (int) $request->input('khach', 1)));
        $today = \App\Support\TravelClock::today()->toMutable();
        $minDate = $today->copy();
        $sau = null;

        if ($request->filled('chuyen_di')) {
            $out = $this->routeInfo((int) $request->chuyen_di);

            if (!$out || (int) $out->ProvDi !== $den || (int) $out->ProvDen !== $di) {
                return response()->json(['message' => 'Chuyến lượt đi không hợp lệ.'], 422);
            }

            $sau = Carbon::parse($out->ThoiGianDen, 'UTC');
            $arrLocal = $sau->copy()->timezone($tz)->startOfDay();
            if ($arrLocal->gt($minDate)) {
                $minDate = $arrLocal;
            }
        }

        $date = $this->parseDate($request->ngay) ?? $minDate->copy();
        if ($date->lt($minDate)) {
            $date = $minDate->copy();
        }

        $base = $this->base($loai, $di, $den, $sau);

        // ----- Danh sách chuyến -----
        $impossible = false;
        $classes = $this->classFilter($request, $impossible);

        $list = (clone $base)
            ->where('c.ThoiGianKhoiHanh', '>=', $this->utc($date))
            ->where('c.ThoiGianKhoiHanh', '<', $this->utc($date->copy()->addDay()));
        $dayTripIds = (clone $list)->select('c.MaChuyen');
        $list->joinSub($this->seatSummary($classes, $dayTripIds), 's', 's.MaChuyen', '=', 'c.MaChuyen');

        if ($impossible) {
            $list->whereRaw('1 = 0');
        }

        $this->applyFilters($list, $request, $khach);
        $this->selectTrips($list);

        switch ($request->input('sort')) {
            case 'gia':
                $list->orderBy('Gia')->orderBy('c.ThoiGianKhoiHanh');
                break;
            case 'som':
                $list->orderBy('c.ThoiGianKhoiHanh');
                break;
            case 'muon':
                $list->orderByDesc('c.ThoiGianKhoiHanh');
                break;
            case 'nhanh':
                $list->orderByRaw('TIMESTAMPDIFF(MINUTE, c.ThoiGianKhoiHanh, c.ThoiGianDen)')
                    ->orderBy('c.ThoiGianKhoiHanh');
                break;
            default:
                $list->orderBy('c.ThoiGianKhoiHanh');
        }

        $paginator = $list->orderBy('c.MaChuyen')->paginate(self::PER_PAGE, ['*'], 'trang');
        $trips = $this->present(collect($paginator->items()), $loai, $classes);

        // ----- Thanh ngày (5 ngày, giá thấp nhất mỗi ngày của tuyến) -----
        $stripStart = $this->parseDate($request->strip) ?? $date->copy()->subDays(2);

        $calendar = (clone $base)
            ->where('c.ThoiGianKhoiHanh', '>=', $this->utc($stripStart))
            ->where('c.ThoiGianKhoiHanh', '<', $this->utc($stripStart->copy()->addDays(5)));
        $calendarIds = (clone $calendar)->select('c.MaChuyen');
        $calendar->joinSub($this->seatSummary($classes, $calendarIds), 's', 's.MaChuyen', '=', 'c.MaChuyen');
        if ($impossible) $calendar->whereRaw('1 = 0');
        $this->applyFilters($calendar, $request, $khach);
        $prices = $calendar->selectRaw("DATE(DATE_ADD(c.ThoiGianKhoiHanh, INTERVAL {$off} SECOND)) AS d, MIN(c.GiaVe + s.PhuThuMin) AS gia")
            ->groupBy('d')->pluck('gia', 'd');

        $weekdays = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
        $days = [];

        for ($i = 0; $i < 5; $i++) {
            $d = $stripStart->copy()->addDays($i);
            $key = $d->format('Y-m-d');

            $days[] = [
                'ngay' => $key,
                'nhan' => $weekdays[$d->dayOfWeek] . ', ' . $d->format('d/m'),
                'gia' => isset($prices[$key]) ? (int) $prices[$key] : null,
                'homnay' => $d->equalTo($today),
                'khoa' => $d->lt($minDate),
            ];
        }

        // ----- Dữ liệu cho bộ lọc (theo tuyến, không theo ngày) -----
        $nccFacet = (clone $base)
            ->select('t.MaNhaCungCap as id', 'n.TenNhaCungCap as ten')
            ->distinct()->orderBy('n.TenNhaCungCap')->get();

        $kieuFacet = (clone $base)->distinct()->orderBy('p.KieuPhuongTien')->pluck('p.KieuPhuongTien');

        $vehicleIds = (clone $base)->select('c.MaPhuongTien');
        $classFacet = DB::table('GHE as ge')
            ->whereIn('ge.MaPhuongTien', $vehicleIds)
            ->distinct()->orderBy('ge.LoaiGhe')->pluck('ge.LoaiGhe');

        $rangeQuery = (clone $base)
            ->where('c.ThoiGianKhoiHanh', '>=', $this->utc($date))
            ->where('c.ThoiGianKhoiHanh', '<', $this->utc($date->copy()->addDay()));
        $rangeQuery->joinSub($this->seatSummary($classes, $dayTripIds), 's', 's.MaChuyen', '=', 'c.MaChuyen')
            ->where('s.ConCho', '>=', $khach);
        if ($impossible) $rangeQuery->whereRaw('1 = 0');
        $range = $rangeQuery->selectRaw('MIN(c.GiaVe + s.PhuThuMin) AS mn, MAX(c.GiaVe + s.PhuThuMin) AS mx')->first();

        return response()->json([
            'tong' => $paginator->total(),
            'trang' => $paginator->currentPage(),
            'so_trang' => $paginator->lastPage(),
            'ngay' => $date->format('Y-m-d'),
            'min_ngay' => $minDate->format('Y-m-d'),
            'chuyen' => $trips,
            'ngay_thanh' => $days,
            'dai_gia' => [
                'min' => $range && $range->mn !== null ? (int) $range->mn : null,
                'max' => $range && $range->mx !== null ? (int) $range->mx : null,
            ],
            'facets' => [
                'ncc' => $nccFacet,
                'kieu' => $kieuFacet,
                'loai_cho' => $classFacet,
            ],
        ])->header('Cache-Control','no-store');
    }

    private function routeInfo(int $id)
    {
        return DB::table('CHUYEN as c')
            ->join('TUYEN as t', 't.MaTuyen', '=', 'c.MaTuyen')
            ->join('DIEMDONTRA as dd', 'dd.MaDiem', '=', 't.MaDiemDon')
            ->join('DIEMDONTRA as dt', 'dt.MaDiem', '=', 't.MaDiemTra')
            ->where('c.MaChuyen', $id)
            ->select('c.ThoiGianDen', 'dd.MaDiaPhuong as ProvDi', 'dt.MaDiaPhuong as ProvDen')
            ->first();
    }

    /**
     * Chuyển các dòng truy vấn thành mảng gửi cho giao diện.
     */
    private function present($rows, string $loai, ?array $classes = null): array
    {
        if ($rows->isEmpty()) {
            return [];
        }

        $tz = $this->tz();
        $ids = $rows->pluck('MaChuyen')->all();
        $nccIds = $rows->pluck('MaNhaCungCap')->unique()->values()->all();
        $ptIds = $rows->pluck('MaPhuongTien')->unique()->values()->all();

        $classRows = $this->seatQuery($classes)
            ->whereIn('g.MaChuyen', $ids)
            ->groupBy('g.MaChuyen', 'ge.LoaiGhe')
            ->select('g.MaChuyen', 'ge.LoaiGhe', DB::raw('COUNT(*) AS con'), DB::raw('MIN(g.PhuThu) AS phu'))
            ->orderBy('ge.LoaiGhe')
            ->get()
            ->groupBy('MaChuyen');

        $policies = DB::table('DICHVUNHACUNGCAP')
            ->whereIn('MaNhaCungCap', $nccIds)
            ->where('LoaiPhuongTien', $loai)
            ->pluck('ChinhSach', 'MaNhaCungCap');

        $ratings = collect();
        if ($loai === 'Bus') {
            $ratings = DB::table('DANHGIA as dg')
                ->join('HANHTRINH as h', 'h.MaHanhTrinh', '=', 'dg.MaHanhTrinh')
                ->join('CHUYEN as c2', 'c2.MaChuyen', '=', 'h.MaChuyen')
                ->join('TUYEN as t2', 't2.MaTuyen', '=', 'c2.MaTuyen')
                ->where('dg.TrangThai', 'Published')
                ->where('t2.LoaiPhuongTien', $loai)
                ->whereIn('t2.MaNhaCungCap', $nccIds)
                ->groupBy('t2.MaNhaCungCap')
                ->select('t2.MaNhaCungCap', DB::raw('AVG(dg.SoSao) AS diem'), DB::raw('COUNT(*) AS so'))
                ->get()
                ->keyBy('MaNhaCungCap');
        }

        $coaches = collect();
        if ($loai === 'Train') {
            $coaches = DB::table('GHE')
                ->whereIn('MaPhuongTien', $ptIds)
                ->where('KhoangToa', '<>', '')
                ->groupBy('MaPhuongTien')
                ->select('MaPhuongTien', DB::raw('COUNT(DISTINCT KhoangToa) AS so_toa'))
                ->pluck('so_toa', 'MaPhuongTien');
        }

        return $rows->map(function ($r) use ($tz, $loai, $classRows, $policies, $ratings, $coaches) {
            $dep = Carbon::parse($r->ThoiGianKhoiHanh, 'UTC')->timezone($tz);
            $arr = Carbon::parse($r->ThoiGianDen, 'UTC')->timezone($tz);
            $mins = max(0, (int) round(($arr->timestamp - $dep->timestamp) / 60));
            $h = intdiv($mins, 60);
            $m = $mins % 60;
            $duration = trim(($h ? "{$h} giờ" : '') . ($m ? " {$m} phút" : ''));

            $rating = $ratings->get($r->MaNhaCungCap);

            return [
                'id' => (int) $r->MaChuyen,
                'ma' => $r->KyHieuChuyen,
                'ten_hien_thi' => $loai==='Train' && preg_match('/^SMP-(T\d+)[OR]-\d{8}$/', $r->KyHieuChuyen, $match)
                    ? 'Tàu mẫu '.substr($match[1],1) : $r->KyHieuChuyen,
                'ncc_id' => (int) $r->MaNhaCungCap,
                'ncc' => $r->TenNhaCungCap,
                'pt' => $r->KyHieuPhuongTien,
                'kieu' => $r->KieuPhuongTien,
                'gio_di' => $dep->format('H:i'),
                'gio_den' => $arr->format('H:i'),
                'ngay_di' => $dep->format('Y-m-d'),
                'ngay_den' => $arr->format('Y-m-d'),
                'qua_ngay' => $dep->copy()->startOfDay()->diffInDays($arr->copy()->startOfDay()),
                'thoi_luong' => $duration ?: '—',
                'tinh_di' => $r->TinhDi,
                'tinh_den' => $r->TinhDen,
                'prov_di' => (int) $r->ProvDi,
                'prov_den' => (int) $r->ProvDen,
                // Máy bay hiển thị theo thành phố; xe khách/tàu hiển thị theo bến/ga
                'diem_don' => $loai === 'Flight' ? $r->TinhDi : $r->TenDiemDon,
                'diem_tra' => $loai === 'Flight' ? $r->TinhDen : $r->TenDiemTra,
                'dia_chi_don' => trim($r->TenDiemDon . ($r->DiaChiDon ? ' — ' . $r->DiaChiDon : '')),
                'dia_chi_tra' => trim($r->TenDiemTra . ($r->DiaChiTra ? ' — ' . $r->DiaChiTra : '')),
                'km' => $r->KhoangCachKm !== null ? (int) $r->KhoangCachKm : null,
                'gia' => (int) $r->Gia,
                'gia_tu' => (int)$r->PhuThuMin !== (int)$r->PhuThuMax || ($classRows->get($r->MaChuyen)?->count() ?? 0) > 1,
                'con_cho' => (int) $r->ConCho,
                'hanh_ly' => [
                    'xach_tay' => $r->HanhLyXachTay !== null ? (float) $r->HanhLyXachTay : null,
                    'ky_gui' => $r->HanhLyKyGui !== null ? (float) $r->HanhLyKyGui : null,
                ],
                'danh_gia' => $rating ? ['diem' => round((float) $rating->diem, 1), 'so' => (int) $rating->so] : null,
                'so_toa' => $coaches->get($r->MaPhuongTien),
                'chinh_sach' => $policies->get($r->MaNhaCungCap),
                'hang' => ($classRows->get($r->MaChuyen) ?? collect())->map(fn ($c) => [
                    'ma' => $c->LoaiGhe,
                    'ten' => \App\Support\SeatClassLabels::label($c->LoaiGhe),
                    'con' => (int) $c->con,
                    'gia' => (int) $r->GiaVe + (int) $c->phu,
                ])->values()->all(),
            ];
        })->values()->all();
    }

    // ------------------------------------------------------------------
    // Trang tóm tắt chuyến đã chọn (bước kế tiếp: nhập thông tin hành khách)
    // ------------------------------------------------------------------

    public function tomTat(Request $request)
    {
        $slug = (string) $request->loai;
        $cfg = $this->type($slug);
        $loai = $cfg['enum'];
        $khach = max(1, min(9, (int) $request->input('khach', 1)));
        $hang = $request->filled('hang') ? [(string) $request->hang] : null;

        $outId = (int) $request->di;
        $retId = (int) $request->ve;
        $ids = array_values(array_filter([$outId, $retId]));

        $error = null;
        $out = null;
        $ret = null;

        if (!$outId) {
            $error = 'Bạn chưa chọn chuyến nào.';
        } else {
            $rows = $this->selectTrips(
                $this->joins($loai)->joinSub($this->seatSummary($hang, $ids), 's', 's.MaChuyen', '=', 'c.MaChuyen')
            )
                ->whereIn('c.MaChuyen', $ids)
                ->where('c.TrangThai', 'Scheduled')
                ->where('c.ThoiGianKhoiHanh', '>', \App\Support\TravelClock::nowUtc()->toDateTimeString())
                ->get();

            $trips = collect($this->present($rows, $loai, $hang))->keyBy('id');
            $out = $trips->get($outId);
            $ret = $retId ? $trips->get($retId) : null;

            if (!$out || ($retId && !$ret)) {
                $error = 'Một trong các chuyến đã chọn không còn khả dụng. Vui lòng chọn lại.';
            } elseif ($out['con_cho'] < $khach || ($ret && $ret['con_cho'] < $khach)) {
                $error = 'Số chỗ còn lại không đủ cho ' . $khach . ' hành khách. Vui lòng chọn lại.';
            } elseif ($ret) {
                $outRow = $rows->firstWhere('MaChuyen', $outId);
                $retRow = $rows->firstWhere('MaChuyen', $retId);

                $reversed = (int) $outRow->ProvDi === (int) $retRow->ProvDen
                    && (int) $outRow->ProvDen === (int) $retRow->ProvDi;

                if (!$reversed || $retRow->ThoiGianKhoiHanh < $outRow->ThoiGianDen) {
                    $error = 'Chuyến về phải đi ngược tuyến và khởi hành sau khi chuyến đi đến nơi.';
                }
            }
        }

        $legs = $error ? [] : array_values(array_filter([
            ['nhan' => 'Lượt đi', 't' => $out],
            $ret ? ['nhan' => 'Lượt về', 't' => $ret] : null,
        ]));

        $total = collect($legs)->sum(fn ($l) => $l['t']['gia']) * $khach;

        $back = route('tim-chuyen', $slug) . '?' . http_build_query(array_filter([
            'di' => $out['prov_di'] ?? null,
            'den' => $out['prov_den'] ?? null,
            'ngay' => $out['ngay_di'] ?? null,
            'ngay_ve' => $ret['ngay_di'] ?? null,
            'chuyen' => $ret ? 'khu-hoi' : null,
            'khach' => $khach,
            'hang' => $request->hang,
        ]));

        if (!$error) return redirect()->route('chon-ghe.index', ['phuongTien'=>$slug, 'outbound'=>$outId, 'return_trip'=>$retId ?: null, 'passengers'=>$khach, 'seat'=>$request->input('hang', '')]);
        return view('tim-chuyen.tom-tat', compact('cfg', 'legs', 'khach', 'total', 'error', 'back'));
    }
}
