<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Request;
use App\Support\DashboardScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $tz = 'Asia/Ho_Chi_Minh';
        $today = \App\Support\TravelClock::today();
        $minimum = CarbonImmutable::create(1900, 1, 1, 0, 0, 0, $tz);

        $lookback = \App\Support\TravelClock::isDemo() ? 10 : 7;
        $from = $this->date($request->input('from'), $today->subDays($lookback), $tz);
        $to = $this->date($request->input('to'), $today, $tz);
        $from = $from->max($minimum)->min($today);
        $to = $to->max($minimum)->min($today);

        if ($from->gt($to)) {
            $to = $from;
        }

        $end = $to->addDay();
        $days = max(1, (int) $from->diffInDays($end));
        $services = ['Flight' => 'Máy bay', 'Bus' => 'Xe khách', 'Train' => 'Tàu hỏa'];
        $allowed = array_keys($services);

        $service = $request->input('service', 'all');
        if (!in_array($service, ['all', ...$allowed], true)) {
            $service = 'all';
        }

        $compare = $request->input('compare', 'previous');
        if (!in_array($compare, ['previous', 'month', 'year', 'none'], true)) {
            $compare = 'previous';
        }

        $metric = $request->input('metric', 'orders');
        if (!in_array($metric, ['orders', 'payments'], true)) {
            $metric = 'orders';
        }

        $hasComparison = $compare !== 'none';

        if ($compare === 'month') {
            $previousFrom = $from->subMonthNoOverflow();
            $previousEnd = $to->subMonthNoOverflow()->addDay();
            $comparisonLabel = 'Cùng kỳ tháng trước';
        } elseif ($compare === 'year') {
            $previousFrom = $from->subYearNoOverflow();
            $previousEnd = $to->subYearNoOverflow()->addDay();
            $comparisonLabel = 'Cùng kỳ năm trước';
        } else {
            $previousFrom = $from->subDays($days);
            $previousEnd = $from;
            $comparisonLabel = $hasComparison ? 'Kỳ trước' : 'Không so sánh';
        }

        $orders = fn ($start, $finish) => DB::table('DONDATVE as d')
            ->whereIn('d.LoaiPhuongTien', $allowed)
            ->where('d.NgayDat', '>=', $start->utc())
            ->where('d.NgayDat', '<', $finish->utc())
            ->when($service !== 'all', fn ($query) => $query->where('d.LoaiPhuongTien', $service));

        $payments = fn ($start, $finish) => DB::table('THANHTOAN as p')
            ->join('DONDATVE as d', 'd.MaDon', '=', 'p.MaDon')
            ->whereIn('d.LoaiPhuongTien', $allowed)
            ->where('p.NgayThanhToan', '>=', $start->utc())
            ->where('p.NgayThanhToan', '<', $finish->utc())
            ->when($service !== 'all', fn ($query) => $query->where('d.LoaiPhuongTien', $service));

        $paid = fn ($start, $finish) => $payments($start, $finish)
            ->where('p.TrangThai', 'Success')
            ->where('p.DaXacNhanDon', true);

        $paymentTasks = fn ($start, $finish, $state = 'Pending') => DB::table('THANHTOAN as p')
            ->join('DONDATVE as d', 'd.MaDon', '=', 'p.MaDon')
            ->whereIn('d.LoaiPhuongTien', $allowed)
            ->where('d.TrangThai', 'PendingConfirmation')
            ->whereIn('p.MaThanhToan', DashboardScope::latestPayments())
            ->where('p.TrangThai', $state)
            ->where('p.NgayTao', '>=', $start->utc())
            ->where('p.NgayTao', '<', $finish->utc())
            ->when($service !== 'all', fn ($query) => $query->where('d.LoaiPhuongTien', $service));
        $pendingPayments = fn ($start, $finish) => $paymentTasks($start, $finish)->count();

        // Booking and payment states are independent, as in the two management lists.
        $pendingConfirmations = fn ($start, $finish) => DashboardScope::confirmation($orders($start, $finish))->count();

        $currentOrders = $orders($from, $end)->count();
        $previousOrders = $hasComparison ? $orders($previousFrom, $previousEnd)->count() : 0;
        $currentPaid = (float) $paid($from, $end)->sum('p.SoTien');
        $previousPaid = $hasComparison ? (float) $paid($previousFrom, $previousEnd)->sum('p.SoTien') : 0;
        $currentPendingPayment = $pendingPayments($from, $end);
        $previousPendingPayment = $hasComparison ? $pendingPayments($previousFrom, $previousEnd) : 0;
        $currentPendingConfirmation = $pendingConfirmations($from, $end);
        $previousPendingConfirmation = $hasComparison ? $pendingConfirmations($previousFrom, $previousEnd) : 0;

        $daily = function ($start, $finish) use ($metric, $orders, $paid) {
            $query = $metric === 'payments'
                ? $paid($start, $finish)->selectRaw(
                    'DATE(DATE_ADD(p.NgayThanhToan, INTERVAL 7 HOUR)) AS day, SUM(p.SoTien) AS total'
                )
                : $orders($start, $finish)->selectRaw(
                    'DATE(DATE_ADD(d.NgayDat, INTERVAL 7 HOUR)) AS day, COUNT(*) AS total'
                );

            return $query->groupBy('day')->pluck('total', 'day');
        };

        $currentDaily = $daily($from, $end);
        $previousDaily = $hasComparison ? $daily($previousFrom, $previousEnd) : collect();
        $previousDays = max(1, (int) $previousFrom->diffInDays($previousEnd));
        $bucketCount = min(31, $days);
        $chartDays = array_fill(0, $bucketCount, ['label' => '', 'current' => 0, 'previous' => 0]);

        for ($index = 0; $index < $bucketCount; $index++) {
            $firstOffset = (int) ceil($index * $days / $bucketCount);
            $lastOffset = (int) ceil(($index + 1) * $days / $bucketCount) - 1;
            $firstDate = $from->addDays($firstOffset);
            $lastDate = $from->addDays($lastOffset);

            $chartDays[$index]['label'] = $firstOffset === $lastOffset
                ? $firstDate->format('d/m')
                : $firstDate->format('d/m') . '–' . $lastDate->format('d/m');
        }

        foreach ($currentDaily as $day => $total) {
            $offset = (int) $from->diffInDays(CarbonImmutable::parse($day, $tz)->startOfDay(), false);
            $bucket = max(0, min($bucketCount - 1, (int) floor($offset * $bucketCount / $days)));
            $chartDays[$bucket]['current'] += (float) $total;
        }

        foreach ($previousDaily as $day => $total) {
            $offset = (int) $previousFrom->diffInDays(CarbonImmutable::parse($day, $tz)->startOfDay(), false);
            $bucket = max(0, min($bucketCount - 1, (int) floor($offset * $bucketCount / $previousDays)));
            $chartDays[$bucket]['previous'] += (float) $total;
        }

        $peak = (float) collect($chartDays)->max(fn ($point) => max($point['current'], $point['previous']));

        if ($metric === 'payments') {
            $rough = max(1000, $peak / 4);
            $power = pow(10, floor(log10($rough)));
            $normalized = $rough / $power;
            $factor = collect([1, 2, 2.5, 5, 10])
                ->first(fn ($candidate) => $candidate >= $normalized) ?? 10;
            $step = (int) ($factor * $power);
        } else {
            $step = max(1, (int) ceil($peak / 4));
        }

        $chartMaximum = $step * 4;

        $counts = $orders($from, $end)
            ->select('d.LoaiPhuongTien', DB::raw('COUNT(*) AS total'))
            ->groupBy('d.LoaiPhuongTien')
            ->pluck('total', 'LoaiPhuongTien');

        $totalOrders = (int) $counts->sum();

        $serviceBreakdown = collect($services)->map(function ($name, $code) use ($counts, $totalOrders) {
            $count = (int) ($counts[$code] ?? 0);
            $percentage = $totalOrders > 0 ? $count / $totalOrders * 100 : 0;

            return [
                'name' => $name,
                'count' => $count,
                'percentage' => round($percentage, 1),
                'width' => round($percentage, 2),
            ];
        })->values();

        $recentOrders = $orders($from, $end)
            ->orderByDesc('d.NgayDat')
            ->orderByDesc('d.MaDon')
            ->limit(15)
            ->get(['d.MaDon', 'd.MaTraCuu', 'd.LoaiPhuongTien', 'd.TenLienHe', 'd.TongTien', 'd.TrangThai']);

        $firstOutbound = DB::table('HANHTRINH as h')
            ->join('CHUYEN as c', 'c.MaChuyen', '=', 'h.MaChuyen')
            ->leftJoin('TUYEN as t', 't.MaTuyen', '=', 'c.MaTuyen')
            ->leftJoin('DIEMDONTRA as origin', 'origin.MaDiem', '=', 't.MaDiemDon')
            ->leftJoin('DIEMDONTRA as destination', 'destination.MaDiem', '=', 't.MaDiemTra')
            ->whereIn('h.MaDon', $recentOrders->pluck('MaDon'))
            ->where('h.ChieuDi', 'Outbound')
            ->orderBy('c.ThoiGianKhoiHanh')
            ->get([
                'h.MaDon', 'origin.TenDiem as diem_di',
                'destination.TenDiem as diem_den', 'c.ThoiGianKhoiHanh',
            ])
            ->groupBy('MaDon')
            ->map(fn ($rows) => $rows->first());

        $recentOrders = $recentOrders->map(function ($order) use ($firstOutbound, $tz) {
            $leg = $firstOutbound->get($order->MaDon);
            $order->diem_di = $leg?->diem_di;
            $order->diem_den = $leg?->diem_den;
            $order->diem_di_display = $this->dashboardLocation($order->diem_di);
            $order->diem_den_display = $this->dashboardLocation($order->diem_den);
            $order->departure_label = $leg?->ThoiGianKhoiHanh
                ? CarbonImmutable::parse($leg->ThoiGianKhoiHanh, 'UTC')->setTimezone($tz)->format('d/m')
                : null;

            return $order;
        });

        $stats = [
            [
                'label' => 'Tổng đơn đặt dịch vụ',
                'value' => number_format($currentOrders, 0, ',', '.'),
                'previous' => number_format($previousOrders, 0, ',', '.'),
                'kind' => 'orders',
                'change' => $this->change($currentOrders, $previousOrders),
            ],
            [
                'label' => 'Tiền thanh toán thành công',
                'value' => number_format($currentPaid, 0, ',', '.') . ' đ',
                'previous' => number_format($previousPaid, 0, ',', '.') . ' đ',
                'kind' => 'money',
                'change' => $this->change($currentPaid, $previousPaid),
            ],
            [
                'label' => 'Đơn chờ thanh toán',
                'value' => number_format($currentPendingPayment, 0, ',', '.'),
                'previous' => number_format($previousPendingPayment, 0, ',', '.'),
                'kind' => 'payment',
                'change' => $this->change($currentPendingPayment, $previousPendingPayment, true),
            ],
            [
                'label' => 'Đơn chờ xác nhận',
                'value' => number_format($currentPendingConfirmation, 0, ',', '.'),
                'previous' => number_format($previousPendingConfirmation, 0, ',', '.'),
                'kind' => 'confirmation',
                'change' => $this->change($currentPendingConfirmation, $previousPendingConfirmation, true),
            ],
        ];

        $now = \App\Support\TravelClock::nowUtc()->startOfSecond();
        $nextTrips = DB::table('CHUYEN as c')
            ->where('c.TrangThai', 'Scheduled')
            ->where('c.ThoiGianKhoiHanh', '>=', $now)
            ->where('c.ThoiGianKhoiHanh', '<', $now->addDay());

        $tripScopeKnown = true;

        if (Schema::hasColumn('CHUYEN', 'LoaiPhuongTien')) {
            $nextTrips->whereIn('c.LoaiPhuongTien', $allowed)
                ->when($service !== 'all', fn ($query) => $query->where('c.LoaiPhuongTien', $service));
        } elseif (Schema::hasColumn('TUYEN', 'LoaiPhuongTien')) {
            $nextTrips->join('TUYEN as t', 't.MaTuyen', '=', 'c.MaTuyen')
                ->whereIn('t.LoaiPhuongTien', $allowed)
                ->when($service !== 'all', fn ($query) => $query->where('t.LoaiPhuongTien', $service));
        } else {
            $tripScopeKnown = false;
        }

        $reviews = DashboardScope::reviews()->where('d.TrangThai', 'Pending')
                    ->whereIn('t.LoaiPhuongTien', $allowed)
                    ->where('d.NgayDanhGia', '>=', $from->utc())->where('d.NgayDanhGia', '<', $end->utc())
                    ->when($service !== 'all', fn ($q) => $q->where('t.LoaiPhuongTien', $service));
        $reviewCount = $reviews->count();
        $processing = $paymentTasks($from, $end, 'Processing');
        $processingCount = $processing->count();
        $taskTotal = $currentPendingConfirmation + $currentPendingPayment + $processingCount + $reviewCount;
        $taskPreview = collect();
        // Only load individual items when the panel contains one category.
        if ($taskTotal > 0 && $taskTotal === max($currentPendingConfirmation, $currentPendingPayment, $processingCount, $reviewCount)) {
            if ($reviewCount) {
                $taskPreview = $reviews->orderByDesc('d.NgayDanhGia')->orderByDesc('d.MaDanhGia')->limit(3)
                    ->get(['d.MaDanhGia','a.HoTen','d.SoSao'])
                    ->map(fn ($r) => [sprintf('DG-%03d', $r->MaDanhGia), $r->HoTen, $r->SoSao.' ★', $r->MaDanhGia]);
            } elseif ($currentPendingConfirmation) {
                $taskPreview = DashboardScope::confirmation($orders($from, $end))
                    ->orderByDesc('d.NgayDat')->orderByDesc('d.MaDon')->limit(3)
                    ->get(['d.MaDon','d.MaTraCuu','d.TenLienHe','d.TongTien'])
                    ->map(fn ($o) => [$o->MaTraCuu, $o->TenLienHe, number_format($o->TongTien,0,',','.').' đ', $o->MaDon]);
            } else {
                $taskPreview = ($processingCount ? $processing : $paymentTasks($from, $end))
                    ->orderByDesc('d.NgayDat')->orderByDesc('p.MaThanhToan')->limit(3)
                    ->get(['p.MaThanhToan','d.TenLienHe','p.SoTien'])
                    ->map(fn ($p) => [sprintf('TT-%03d', $p->MaThanhToan), $p->TenLienHe, number_format($p->SoTien,0,',','.').' đ', $p->MaThanhToan]);
            }
        }

        $data = compact(
            'taskTotal', 'taskPreview',
            'stats', 'chartDays', 'serviceBreakdown', 'recentOrders',
            'chartMaximum', 'comparisonLabel', 'hasComparison'
        ) + [
            'tripStart' => $now->timestamp,
            'serviceNames' => $services,
            'filters' => [
                'from' => $from->format('Y-m-d'),
                'to' => $to->format('Y-m-d'),
                'compare' => $compare,
                'service' => $service,
                'metric' => $metric,
            ],
            'comparisonRange' => $hasComparison
                ? $this->rangeLabel($previousFrom, $previousEnd->subDay())
                : null,
            'currentRange' => $this->rangeLabel($from, $to),
            'actions' => [
                'pendingConfirmation' => $currentPendingConfirmation,
                'pendingPayment' => $currentPendingPayment,
                'processing' => $processingCount,
                'reviews' => $reviewCount,
                'nextDayTrips' => $tripScopeKnown ? $nextTrips->distinct()->count('c.MaChuyen') : null,
            ],
        ];

        if ($request->input('export') === 'pdf') {
            return view('dashboard.report', $data);
        }

        if ($request->input('export') === 'xlsx' && class_exists(\ZipArchive::class)) {
            return $this->xlsx($data);
        }

        if (in_array($request->input('export'), ['csv', 'xlsx'], true)) {
            return response()->streamDownload(function () use ($data) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");

                foreach ($this->reportRows($data) as $row) {
                    $safe = array_map(
                        fn ($value) => preg_match('/^\s*[=+@-]/u', (string) $value)
                            ? "'" . $value
                            : (string) $value,
                        $row
                    );
                    fputcsv($out, $safe, ',', '"', '');
                }

                fclose($out);
            }, 'bao-cao-dashboard.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('dashboard.index', $data);
    }

    private function dashboardLocation(?string $name): ?string
    {
        if ($name === null || trim($name) === '') {
            return null;
        }

        $label = preg_replace('/\s*[-–—]\s*Demo\s*$/iu', '', trim($name));
        $label = preg_replace('/^(?:Bến xe|Sân bay|Ga)\s+/iu', '', $label);
        return trim($label);
    }

    private function date(mixed $value, CarbonImmutable $fallback, string $tz): CarbonImmutable
    {
        if (is_string($value)) {
            foreach (['!Y-m-d', '!d/m/Y'] as $format) {
                $parsed = DateTimeImmutable::createFromFormat($format, $value, new DateTimeZone($tz));
                $outputFormat = $format === '!Y-m-d' ? 'Y-m-d' : 'd/m/Y';

                if ($parsed && $parsed->format($outputFormat) === $value) {
                    return CarbonImmutable::instance($parsed)->startOfDay();
                }
            }
        }

        return $fallback->startOfDay();
    }

    private function rangeLabel(CarbonImmutable $from, CarbonImmutable $to): string
    {
        return $from->format($from->year === $to->year ? 'd/m' : 'd/m/Y')
            . ' – ' . $to->format('d/m/Y');
    }

    private function change(int|float $current, int|float $previous, bool $lowerIsGood = false): array
    {
        $percent = $previous > 0
            ? round(($current - $previous) / $previous * 100, 1)
            : ($current > 0 ? null : 0);

        return [
            'percent' => $percent === null ? null : abs($percent),
            'up' => $current >= $previous,
            'good' => $lowerIsGood ? $current <= $previous : $current >= $previous,
        ];
    }

    private function reportRows(array $data): array
    {
        $rows = [
            ['TRAVELBOOKING - BÁO CÁO DASHBOARD'],
            ['Kỳ hiện tại', $data['currentRange']],
            ['So sánh', $data['comparisonLabel'], $data['comparisonRange'] ?? '—'],
            ['Dịch vụ', $data['serviceNames'][$data['filters']['service']] ?? 'Tất cả dịch vụ'],
            ['Chỉ số', 'Kỳ hiện tại', $data['hasComparison'] ? $data['comparisonLabel'] : 'Không so sánh'],
        ];

        foreach ($data['stats'] as $stat) {
            $rows[] = [$stat['label'], $stat['value'], $data['hasComparison'] ? $stat['previous'] : '—'];
        }

        $rows[] = [];
        $rows[] = ['Cơ cấu đơn đặt dịch vụ', 'Số đơn', 'Tỷ lệ (%)'];

        foreach ($data['serviceBreakdown'] as $item) {
            $rows[] = [$item['name'], $item['count'], $item['percentage']];
        }

        $rows[] = [];
        $rows[] = [
            $data['filters']['metric'] === 'payments' ? 'Tiền thanh toán (đ)' : 'Xu hướng số đơn',
            'Kỳ hiện tại',
            $data['comparisonLabel'],
        ];

        foreach ($data['chartDays'] as $day) {
            $rows[] = [$day['label'], $day['current'], $data['hasComparison'] ? $day['previous'] : '—'];
        }

        $rows[] = [];
        $rows[] = ['Mã đơn', 'Dịch vụ', 'Khách hàng', 'Hành trình', 'Tổng tiền (đ)', 'Trạng thái'];

        foreach ($data['recentOrders'] as $order) {
            $rows[] = [
                $order->MaTraCuu,
                $data['serviceNames'][$order->LoaiPhuongTien] ?? $order->LoaiPhuongTien,
                $order->TenLienHe,
                ($order->diem_di_display ?? '—') . ' → ' . ($order->diem_den_display ?? '—'),
                $order->TongTien,
                match ($order->TrangThai) {
                    'PendingConfirmation' => 'Chờ xác nhận',
                    'Confirmed' => 'Đã xác nhận',
                    'Completed' => 'Hoàn thành',
                    'Cancelled' => 'Đã hủy',
                    'Expired' => 'Hết hạn',
                    default => $order->TrangThai,
                },
            ];
        }

        $rows[] = [];
        $rows[] = ['Cần xử lý', 'Số lượng'];
        $rows[] = ['Đơn chờ xác nhận', $data['actions']['pendingConfirmation']];
        $rows[] = ['Đơn chờ thanh toán', $data['actions']['pendingPayment']];
        $rows[] = ['Lịch chuyến trong 24 giờ', $data['actions']['nextDayTrips'] ?? '—'];

        return $rows;
    }

    private function xlsx(array $data)
    {
        $path = tempnam(sys_get_temp_dir(), 'tb-report-');
        abort_if($path === false, 500, 'Không tạo được báo cáo.');
        $zip = new \ZipArchive();

        if ($zip->open($path, \ZipArchive::OVERWRITE) !== true) {
            @unlink($path);
            abort(500, 'Không tạo được báo cáo Excel.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>
            <Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
                <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
                <Default Extension="xml" ContentType="application/xml"/>
                <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
                <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
            </Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?>
            <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
                <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
            </Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?>
            <workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"
                xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
                <sheets><sheet name="Dashboard" sheetId="1" r:id="rId1"/></sheets>
            </workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>
            <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
                <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
            </Relationships>');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>
            <worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
                <cols>
                    <col min="1" max="1" width="40" customWidth="1"/>
                    <col min="2" max="6" width="24" customWidth="1"/>
                </cols>
                <sheetData>';

        foreach ($this->reportRows($data) as $index => $cells) {
            $row = $index + 1;
            $xml .= '<row r="' . $row . '">';

            foreach ($cells as $column => $value) {
                $ref = chr(65 + $column) . $row;

                if (is_int($value) || is_float($value)) {
                    $xml .= '<c r="' . $ref . '"><v>' . $value . '</v></c>';
                } else {
                    $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string) $value);
                    $text = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $xml .= '<c r="' . $ref . '" t="inlineStr"><is><t xml:space="preserve">'
                        . $text . '</t></is></c>';
                }
            }

            $xml .= '</row>';
        }

        $zip->addFromString('xl/worksheets/sheet1.xml', $xml . '</sheetData></worksheet>');

        if (!$zip->close()) {
            @unlink($path);
            abort(500, 'Không lưu được Excel.');
        }

        return response()->download(
            $path,
            'bao-cao-dashboard.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }
}
