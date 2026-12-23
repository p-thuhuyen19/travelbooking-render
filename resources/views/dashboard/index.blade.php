@extends('layouts.admin')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')

@php
    $img = asset('images/dashboard');
    $chartMetric = $filters['metric'] ?? 'orders';
    $isMoneyChart = $chartMetric === 'payments';

    $query = [
        'from' => $filters['from'],
        'to' => $filters['to'],
        'compare' => $filters['compare'],
        'service' => $filters['service'],
    ];

    $metricIcons = [
        'orders' => 'calendar',
        'money' => 'coins',
        'payment' => 'hourglass',
        'confirmation' => 'clipboard-check',
    ];

    $serviceIcons = [
        'all' => 'popup-service-all',
        'Bus' => 'popup-service-bus',
        'Train' => 'popup-service-train',
        'Flight' => 'popup-service-flight',
    ];

    $compareOptions = [
        'month' => [
            'Cùng kỳ tháng trước',
            'Cùng ngày trong tháng liền trước',
        ],
        'previous' => [
            'Kỳ trước',
            'Khoảng thời gian liền trước',
        ],
        'year' => [
            'Cùng kỳ năm trước',
            'Cùng ngày trong năm trước',
        ],
        'none' => [
            'Không so sánh',
            'Chỉ hiện dữ liệu đang xem',
        ],
    ];

    $serviceOptions = [
        'all' => 'Tất cả dịch vụ',
        'Bus' => 'Xe khách',
        'Train' => 'Tàu hỏa',
        'Flight' => 'Máy bay',
    ];

    $statusLabels = [
        'PendingConfirmation' => 'Chờ xác nhận',
        'PendingPayment' => 'Chờ thanh toán',
        'Confirmed' => 'Đã xác nhận',
        'Completed' => 'Hoàn thành',
        'Cancelled' => 'Đã hủy',
        'Expired' => 'Hết hạn',
    ];

    $chartMax = max(1, (float) $chartMaximum);

    $points = collect($chartDays)->values()->map(
        function ($day, $index) use ($chartDays, $chartMax) {
            $x = count($chartDays) > 1
                ? 97 + 856 * $index / (count($chartDays) - 1)
                : 525;

            return [
                'x' => round($x, 2),
                'label' => $day['label'],
                'current' => $day['current'],
                'previous' => $day['previous'],
                'currentY' => round(137 - 125 * $day['current'] / $chartMax, 2),
                'previousY' => round(137 - 125 * $day['previous'] / $chartMax, 2),
            ];
        }
    );

    $currentLine = $points
        ->map(fn ($p) => $p['x'] . ',' . $p['currentY'])
        ->implode(' ');

    $previousLine = $points
        ->map(fn ($p) => $p['x'] . ',' . $p['previousY'])
        ->implode(' ');

    $formatTick = fn ($value) => $isMoneyChart
        ? rtrim(rtrim(number_format($value / 1000000, 3, ',', '.'), '0'), ',') . ' tr'
        : number_format($value, 0, ',', '.');

    $hasComparison = $hasComparison ?? ($filters['compare'] !== 'none');

    $routeExists = function ($name, $method = 'GET') {
        $named = \Illuminate\Support\Facades\Route::getRoutes()->getByName($name);

        return $named
            && in_array($method, $named->methods(), true)
            && count($named->parameterNames()) === 0;
    };

    $period = array_intersect_key($filters, array_flip(['from','to','service']));
    $ordersRoute = collect([
        'admin.orders.index',
        'orders.index',
        'transport-orders.index',
    ])->first(fn ($name) => $routeExists($name));

    $paymentsRoute = collect([
        'admin.payments.index',
        'payments.index',
        'transport-payments.index',
    ])->first(fn ($name) => $routeExists($name));

    $tripsRoute = $routeExists('transport-trips.index')
        ? 'transport-trips.index'
        : null;

@endphp

<div class="db-screen"
     data-today="{{ \App\Support\TravelClock::today()->toDateString() }}">

    {{-- Banner --}}
    <div class="db-hero" aria-hidden="true">
        <img class="db-landscape"
             src="{{ $img }}/ha-long.png" alt="">

        <div class="db-plane">
            <img src="{{ $img }}/plane.png" alt="">
        </div>

        <img class="db-gradient"
             src="{{ $img }}/header-gradient.svg" alt="">
    </div>

    <header class="db-intro">
        <div>
            <h1>Dashboard</h1>
            <p>Tổng quan hoạt động kinh doanh và vận hành.</p>
        </div>

        <button type="button"
                id="db-export-trigger"
                class="db-export-button"
                data-db-popup="db-export"
                aria-haspopup="dialog"
                aria-expanded="false">
            <img src="{{ $img }}/download.svg" alt="">
            Xuất báo cáo
        </button>
    </header>

    {{-- Bộ lọc --}}
    <form class="db-filters"
          id="db-filter-form"
          method="GET"
          action="{{ route('dashboard') }}">

        <input type="hidden" name="metric" value="{{ $chartMetric }}">

        @foreach(['from' => 'Từ ngày', 'to' => 'Đến ngày'] as $name => $label)
            <div class="db-field db-{{ $name }}">
                <span class="db-filter-label">
                    <span class="db-filter-icon">
                        <img src="{{ $img }}/filter-calendar.svg" alt="">
                    </span>
                    {{ $label }}
                </span>

                <input type="hidden"
                       id="db-date-{{ $name }}"
                       name="{{ $name }}"
                       value="{{ $filters[$name] }}">

                <button type="button"
                        class="db-trigger"
                        data-db-popup="db-calendar"
                        data-date-field="{{ $name }}"
                        aria-haspopup="dialog"
                        aria-expanded="false"
                        aria-label="{{ $label }}">
                    <span class="db-value">
                        {{ \Carbon\CarbonImmutable::parse($filters[$name])->format('d/m/Y') }}
                    </span>
                    <img src="{{ $img }}/chevron-down.svg" alt="">
                </button>
            </div>

            @if($name === 'from')
                <span class="db-date-separator">–</span>
            @endif
        @endforeach

        <div class="db-field db-compare">
            <span class="db-filter-label">
                <span class="db-filter-icon db-compare-icon">
                    <img src="{{ $img }}/compare.svg" alt="">
                </span>
                So sánh với
            </span>

            <input type="hidden"
                   id="db-compare-input"
                   name="compare"
                   value="{{ $filters['compare'] }}">

            <button type="button"
                    class="db-trigger"
                    data-db-popup="db-compare-pop"
                    aria-haspopup="dialog"
                    aria-expanded="false">
                <span class="db-value">
                    {{ $compareOptions[$filters['compare']][0] }}
                </span>
                <img src="{{ $img }}/chevron-down.svg" alt="">
            </button>
        </div>

        <div class="db-field db-service">
            <span class="db-filter-label">
                <span class="db-filter-icon">
                    <img src="{{ $img }}/filter-layers.svg" alt="">
                </span>
                Loại dịch vụ
            </span>

            <input type="hidden"
                   id="db-service-input"
                   name="service"
                   value="{{ $filters['service'] }}">

            <button type="button"
                    class="db-trigger"
                    data-db-popup="db-service-pop"
                    aria-haspopup="dialog"
                    aria-expanded="false">
                <span class="db-value">
                    {{ $serviceOptions[$filters['service']] }}
                </span>
                <img src="{{ $img }}/chevron-down.svg" alt="">
            </button>
        </div>

        <button type="submit" class="db-btn db-primary">
            <img src="{{ $img }}/filter.svg" alt="">
            Lọc
        </button>

        <a href="{{ route('dashboard') }}" class="db-btn db-outline">
            <img src="{{ $img }}/reset.svg" alt="">
            Đặt lại
        </a>

        <p class="db-comparison">
            <img src="{{ $img }}/comparison-clock.svg" alt="">
            <span>
                {{ $hasComparison ? 'Kỳ so sánh: ' . $comparisonRange : 'Không so sánh' }}
            </span>
            <small id="db-filter-dirty" hidden>Nhấn Lọc để áp dụng</small>
        </p>
    </form>

    {{-- 4 thẻ thống kê --}}
    <section class="db-metrics" aria-label="Chỉ số Dashboard">
        @foreach($stats as $stat)
            <article class="db-metric db-stat-{{ $stat['kind'] }}">
                <span class="db-metric-icon">
                    <img src="{{ $img }}/{{ $metricIcons[$stat['kind']] }}.svg" alt="">
                </span>

                <div class="db-metric-info">
                    <h2>{{ $stat['label'] }}</h2>

                    <div class="db-stat-line">
                        <p class="db-stat-value" title="{{ $stat['value'] }}">
                            {{ $stat['value'] }}
                        </p>

                        @if($hasComparison)
                            @php
                                $percent = $stat['change']['percent'];
                                $pillClass = ($percent !== null && $percent == 0)
                                    ? 'db-neutral'
                                    : ($stat['change']['good'] ? 'db-good' : 'db-bad');
                            @endphp

                            <span class="db-pill {{ $pillClass }}">
                                @if($percent === null)
                                    Mới
                                @elseif($percent == 0)
                                    0%
                                @else
                                    {{ $stat['change']['up'] ? '↑' : '↓' }}
                                    {{ number_format($percent, $percent == floor($percent) ? 0 : 1, ',', '.') }}%
                                @endif
                            </span>
                        @endif
                    </div>
                </div>

                <p class="db-previous">
                    {{ $hasComparison
                        ? $comparisonLabel . ': ' . $stat['previous']
                        : 'Không so sánh' }}
                </p>
            </article>
        @endforeach
    </section>

    {{-- Biểu đồ xu hướng và cơ cấu --}}
    <section class="db-grid db-primary-grid">
        <article class="db-panel db-trend">
            <div class="db-panel-heading">
                <h2>
                    <span class="db-heading-icon">
                        <img src="{{ $img }}/trend.svg" alt="">
                    </span>
                    Xu hướng đặt dịch vụ
                </h2>

                <div class="db-toggle" aria-label="Chỉ số biểu đồ">
                    <a class="{{ !$isMoneyChart ? 'selected' : '' }}"
                       href="{{ route('dashboard', $query + ['metric' => 'orders']) }}">
                        Số đơn
                    </a>

                    <a class="{{ $isMoneyChart ? 'selected' : '' }}"
                       href="{{ route('dashboard', $query + ['metric' => 'payments']) }}">
                        Tiền thanh toán
                    </a>
                </div>
            </div>

            <p class="db-axis-title">
                {{ $isMoneyChart ? 'Tiền thanh toán (triệu đồng)' : 'Số đơn' }}
            </p>

            <svg class="db-chart"
                 viewBox="0 0 1016 174"
                 preserveAspectRatio="none"
                 role="img"
                 aria-label="Biểu đồ xu hướng đặt dịch vụ">

                @for($i = 0; $i <= 4; $i++)
                    @php $y = 137 - $i * 31.25; @endphp

                    <line x1="70"
                          y1="{{ $y }}"
                          x2="980"
                          y2="{{ $y }}"
                          class="{{ $i === 0 ? 'db-chart-axis' : 'db-chart-gridline' }}"/>

                    <text x="58"
                          y="{{ $y + 4 }}"
                          class="db-chart-y"
                          text-anchor="end">
                        {{ $formatTick($chartMax * $i / 4) }}
                    </text>
                @endfor

                <line x1="70" y1="12" x2="70" y2="137"
                      class="db-chart-axis"/>

                @if($hasComparison)
                    <polyline points="{{ $previousLine }}"
                              class="db-chart-line db-chart-prev"/>
                @endif

                <polyline points="{{ $currentLine }}"
                          class="db-chart-line db-chart-current"/>

                @foreach($points as $index => $point)
                    @if($hasComparison)
                        <circle cx="{{ $point['x'] }}"
                                cy="{{ $point['previousY'] }}"
                                r="4.5"
                                class="db-point-prev">
                            <title>
                                {{ $point['label'] }} –
                                {{ $comparisonLabel }}:
                                {{ number_format($point['previous'], 0, ',', '.') }}
                            </title>
                        </circle>
                    @endif

                    <circle cx="{{ $point['x'] }}"
                            cy="{{ $point['currentY'] }}"
                            r="4.5"
                            data-chart-point
                            data-label="{{ $point['label'] }}"
                            data-current="{{ $point['current'] }}"
                            data-previous="{{ $point['previous'] }}"
                            data-comparison="{{ $hasComparison ? 'true' : 'false' }}"
                            data-metric="{{ $chartMetric }}"
                            tabindex="0"
                            class="db-point-current">
                        <title>
                            {{ $point['label'] }} – Kỳ hiện tại:
                            {{ number_format($point['current'], 0, ',', '.') }}
                        </title>
                    </circle>

                    @if($points->count() <= 10 || $index % (int) ceil($points->count() / 8) === 0 || $loop->last)
                        <text x="{{ $point['x'] }}"
                              y="157"
                              class="db-chart-x"
                              text-anchor="middle">
                            {{ $point['label'] }}
                        </text>
                    @endif
                @endforeach
            </svg>

            <div class="db-legend">
                <span>
                    <i></i>
                    Kỳ hiện tại ({{ $currentRange }})
                </span>

                @if($hasComparison)
                    <span>
                        <i class="db-legend-prev"></i>
                        {{ $comparisonLabel }} ({{ $comparisonRange }})
                    </span>
                @endif
            </div>
        </article>

        <article class="db-panel db-composition">
            <div class="db-panel-heading">
                <h2>
                    <span class="db-heading-icon">
                        <img src="{{ $img }}/layers-heading.svg" alt="">
                    </span>
                    Cơ cấu đơn đặt dịch vụ
                </h2>
            </div>

            <div class="db-composition-list">
                @foreach($serviceBreakdown as $item)
                    <div class="db-composition-row">
                        <span>{{ $item['name'] }}</span>

                        <span class="db-track">
                            <i style="width: {{ min(100, max(0, $item['width'])) }}%"></i>
                        </span>

                        <strong>
                            {{ $item['count'] }}
                            ({{ number_format($item['percentage'], 1, ',', '.') }}%)
                        </strong>
                    </div>
                @endforeach
            </div>
            <p class="db-composition-total">
                Tổng cộng <strong>{{ number_format(collect($serviceBreakdown)->sum('count'), 0, ',', '.') }} đơn</strong>
            </p>
        </article>
    </section>

    {{-- Đơn đặt dịch vụ gần đây --}}
    <section class="db-grid db-lower-grid">
        <article class="db-panel db-recent">
            <div class="db-panel-heading">
                <h2>
                    <span class="db-heading-icon">
                        <img src="{{ $img }}/calendar.svg" alt="">
                    </span>
                    Đơn đặt dịch vụ gần đây
                </h2>

                @if($ordersRoute)
                    <a class="db-link" href="{{ route($ordersRoute, $period + ['dashboard'=>'orders']) }}">
                        Xem tất cả →
                    </a>
                @else
                    <span class="db-link db-disabled"
                          aria-disabled="true"
                          title="Chưa kết nối route quản lý đơn">
                        Xem tất cả →
                    </span>
                @endif
            </div>

            <div class="db-table-wrap" tabindex="0" role="region" aria-label="Danh sách đơn đặt dịch vụ gần đây">
                <table class="db-table">
                    <colgroup>
                        <col style="width:13%">
                        <col style="width:9%">
                        <col style="width:14%">
                        <col style="width:32%">
                        <col style="width:14%">
                        <col style="width:18%">
                    </colgroup>

                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Dịch vụ</th>
                            <th>Khách hàng</th>
                            <th>Thông tin đặt dịch vụ</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($recentOrders as $order)
                            @php
                                $serviceLabel = $serviceNames[$order->LoaiPhuongTien]
                                    ?? $order->LoaiPhuongTien;

                                [$statusClass, $statusIcon] = match($order->TrangThai) {
                                    'PendingConfirmation' => ['db-wait', 'status-clock'],
                                    'PendingPayment' => ['db-wait', 'status-hourglass'],
                                    'Confirmed', 'Completed' => ['db-paid', 'status-check'],
                                    default => ['db-muted', null],
                                };

                                $origin = $order->diem_di_display ?? $order->diem_di;
                                $destination = $order->diem_den_display ?? $order->diem_den;
                                $journey = $origin && $destination
                                    ? $origin . ' → ' . $destination
                                    : 'Đặt ' . mb_strtolower($serviceLabel);
                                $journeyFull = $order->diem_di && $order->diem_den
                                    ? $order->diem_di . ' → ' . $order->diem_den
                                    : $journey;
                            @endphp

                            <tr>
                                <td>
                                    <span class="db-order-code db-ellipsis"
                                          title="{{ $order->MaTraCuu }}">
                                        {{ $order->MaTraCuu }}
                                    </span>
                                </td>

                                <td>{{ $serviceLabel }}</td>

                                <td>
                                    <span class="db-ellipsis"
                                          title="{{ $order->TenLienHe }}">
                                        {{ $order->TenLienHe }}
                                    </span>
                                </td>

                                <td>
                                    <span class="db-journey" title="{{ $journeyFull }}">{{ $journey }}</span>

                                    @if($order->departure_label)
                                        <small>Khởi hành {{ $order->departure_label }}</small>
                                    @endif
                                </td>

                                <td class="db-amount">
                                    {{ number_format($order->TongTien, 0, ',', '.') }} đ
                                </td>

                                <td>
                                    <span class="db-status {{ $statusClass }}">
                                        @if($statusIcon)
                                            <span class="db-status-icon">
                                                <img src="{{ $img }}/{{ $statusIcon }}.svg" alt="">
                                            </span>
                                        @else
                                            <i></i>
                                        @endif

                                        {{ $statusLabels[$order->TrangThai] ?? $order->TrangThai }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="db-empty">
                                    Chưa có đơn đặt dịch vụ trong khoảng thời gian này.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        {{-- Cần xử lý --}}
        <article class="db-panel db-actions">
            <div class="db-panel-heading">
                <h2>
                    <span class="db-heading-icon">
                        <img src="{{ $img }}/bell.svg" alt="">
                    </span>
                    Cần xử lý
                </h2>
                @if($taskTotal)<span class="db-task-total">{{ $taskTotal }} mục</span>@endif
            </div>

            <div class="db-action-list {{ $taskPreview->isNotEmpty() ? 'db-preview' : '' }}">
                @php
                    $tasks = [
                        ['orange', $actions['pendingConfirmation'], 'Đơn chờ xác nhận', 'Kiểm tra thông tin và xác nhận đơn.', $ordersRoute, $period + ['dashboard'=>'orders','status'=>'pending','task'=>'confirm']],
                        ['yellow', $actions['pendingPayment'], 'Đơn chờ thanh toán', 'Khách hàng chưa hoàn tất thanh toán.', $paymentsRoute, $period + ['dashboard'=>'payment']],
                        ['blue', $actions['processing'], 'Giao dịch đang xử lý', 'Kiểm tra kết quả giao dịch.', $paymentsRoute, $period + ['dashboard'=>'payment','task'=>'processing']],
                        ['purple', $actions['reviews'], 'Đánh giá chờ duyệt', 'Kiểm duyệt phản hồi của khách hàng.', 'admin.reviews.index', $period + ['dashboard'=>'reviews']],
                    ];
                @endphp
                @forelse(array_filter($tasks, fn($item) => $item[1] > 0) as [$color, $count, $label, $description, $link, $params])

                    @if($taskPreview->isNotEmpty())
                        <div class="db-task-heading">
                            <strong><i class="db-count-{{ $color }}"></i>{{ $label }}</strong>
                            @if($link)<a class="db-link" href="{{ route($link, $params) }}">Xem tất cả →</a>@endif
                        </div>
                        @foreach($taskPreview as [$code, $name, $value, $id])
                            <div class="db-task-item">
                                <b>{{ $code }}</b>
                                <span title="{{ $name }}">{{ $name }}</span>
                                <strong @class(['db-rating' => $color === 'purple'])>{{ $value }}</strong>
                                @if($link)
                                    <a class="db-link" aria-label="Xem {{ $code }}" href="{{ route($link, $params + ['focus'=>$id]) }}">Xem →</a>
                                @endif
                            </div>
                        @endforeach
                    @else
                    <div class="db-action-row">
                        <span class="db-count db-count-{{ $color }}">
                            {{ $count ?? '—' }}
                        </span>

                        <div>
                            <h3>{{ $label }}</h3>
                            <p>{{ $description }}</p>
                        </div>

                        @if($link)
                            <a class="db-link" href="{{ route($link, $params) }}">
                                Xem →
                            </a>
                        @else
                            <span class="db-link db-disabled"
                                  aria-disabled="true"
                                  title="Chưa kết nối route">
                                Xem →
                            </span>
                        @endif
                    </div>
                    @endif
                @empty
                    <div class="db-tasks-empty"><strong>✓ Đã xử lý tất cả</strong><span>Không có công việc cần xử lý trong kỳ đã chọn.</span></div>
                @endforelse
            </div>
        </article>
    </section>

    {{-- Nền phủ popup --}}
    <div id="db-overlay" class="db-overlay" hidden></div>

    {{-- Popup so sánh --}}
    <section id="db-compare-pop"
             class="db-pop db-option-pop"
             role="dialog"
             aria-label="So sánh với"
             hidden>

        @foreach($compareOptions as $code => [$label, $desc])
            <button type="button"
                    class="db-option {{ $filters['compare'] === $code ? 'selected' : '' }}"
                    data-select="compare"
                    data-value="{{ $code }}"
                    data-label="{{ $label }}"
                    aria-pressed="{{ $filters['compare'] === $code ? 'true' : 'false' }}">

                <span>
                    <strong>{{ $label }}</strong>
                    <small>{{ $desc }}</small>
                </span>

                <b class="db-check" aria-hidden="true">✓</b>
            </button>
        @endforeach
    </section>

    {{-- Popup loại dịch vụ --}}
    <section id="db-service-pop"
             class="db-pop db-service-pop"
             role="dialog"
             aria-label="Loại dịch vụ"
             hidden>

        @foreach($serviceOptions as $code => $label)
            <button type="button"
                    class="db-option {{ $filters['service'] === $code ? 'selected' : '' }}"
                    data-select="service"
                    data-value="{{ $code }}"
                    data-label="{{ $label }}"
                    aria-pressed="{{ $filters['service'] === $code ? 'true' : 'false' }}">

                <span class="db-menu-icon">
                    <img src="{{ $img }}/{{ $serviceIcons[$code] }}.svg" alt="">
                </span>

                <strong>{{ $label }}</strong>
                <b class="db-check" aria-hidden="true">✓</b>
            </button>
        @endforeach
    </section>

    {{-- Popup lịch --}}
    <section id="db-calendar"
             class="db-pop db-calendar"
             role="dialog"
             aria-label="Chọn ngày"
             hidden>

        <div class="db-cal-title">
            <strong id="db-cal-label">Từ ngày</strong>
            <button type="button" data-db-close>Đóng</button>
        </div>

        <div class="db-cal-heading">
            <button type="button"
                    id="db-cal-prev"
                    aria-label="Tháng trước">
                <img src="{{ $img }}/calendar-prev.svg" alt="">
            </button>

            <strong id="db-cal-month"></strong>

            <button type="button"
                    id="db-cal-next"
                    aria-label="Tháng sau">
                <img src="{{ $img }}/calendar-next.svg" alt="">
            </button>
        </div>

        <div class="db-cal-week">
            @foreach(['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'] as $dow)
                <span>{{ $dow }}</span>
            @endforeach
        </div>

        <div class="db-cal-days" id="db-cal-days"></div>

        <div class="db-cal-legend">
            <span><i></i>Đang chọn</span>
            <span><em></em>Hôm nay</span>
            <span><b>20</b>Không chọn được</span>
        </div>
    </section>

        {{-- Popup xuất báo cáo --}}
    <section id="db-export" class="db-pop db-export-pop" role="dialog" aria-labelledby="db-export-heading" hidden>
        <div class="db-export-title">
            <h2 id="db-export-heading">Xuất báo cáo</h2>
            <button type="button" data-db-close aria-label="Đóng">×</button>
        </div>
        <p>Áp dụng bộ lọc hiện tại trên Dashboard.</p>

        <form id="db-report-form" method="GET" action="{{ route('dashboard') }}">
            @foreach($query + ['metric' => $chartMetric] as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach

            @php($hasZip = class_exists(\ZipArchive::class))
            <fieldset class="db-export-fieldset">
                <legend>Định dạng</legend>
                <div class="db-export-formats">
                    <label class="db-export-format">
                        <input type="radio" name="export" value="{{ $hasZip ? 'xlsx' : 'csv' }}" checked>
                        <span>{{ $hasZip ? 'Excel (.xlsx)' : 'CSV (Excel)' }}</span>
                    </label>
                    <label class="db-export-format">
                        <input type="radio" name="export" value="pdf">
                        <span>PDF (.pdf)</span>
                    </label>
                </div>
            </fieldset>

            <small id="db-export-note" class="db-export-note" hidden>
                Chọn “Lưu dưới dạng PDF” trong hộp thoại in.
            </small>

            <div class="db-export-actions">
                <button type="button" class="db-btn db-outline" data-db-close>Hủy</button>
                <button type="submit" class="db-btn db-primary">Xuất báo cáo</button>
            </div>
        </form>
    </section>


</div>

<script src="{{ asset('js/dashboard-revised.js') }}?v={{ filemtime(public_path('js/dashboard-revised.js')) }}" defer></script>

@endsection
