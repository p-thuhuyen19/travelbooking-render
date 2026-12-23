@extends('layouts.admin-management')
@section('title', 'Quản lý đặt dịch vụ')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/dat-dich-vu.css') }}?v={{ filemtime(public_path('css/dat-dich-vu.css')) }}">
@endpush
@push('scripts')
<script src="{{ asset('js/dat-dich-vu.js') }}" defer></script>
@endpush
@section('content')
@php
    $cards = [
        'all'=>['Tất cả','grid'], 'pending'=>['Chờ xác nhận','clock'],
        'confirmed'=>['Đã xác nhận','check-circle'], 'cancelled'=>['Đã hủy','x-circle']
    ];
    $url = route('admin.orders.index');
    $scope = request('dashboard') === 'orders' ? request()->only('dashboard','from','to','service','task') : request()->only('service');
@endphp
<div class="page-banner">
    <div class="banner-content">
        <h1>Quản lý đặt dịch vụ</h1>
        <p>@if(request('dashboard') === 'orders')Dashboard · Đơn trong kỳ · {{ request('from') }} – {{ request('to') }} · <a href="{{ $url }}">Xem tất cả</a>@else Theo dõi hành trình, thông tin khách hàng và trạng thái đơn đặt vé.@endif</p>
    </div>
    <nav class="service-tabs" aria-label="Phương tiện">
        @foreach(['all'=>['grid','Tất cả'],'Bus'=>['bus','Xe khách'],'Train'=>['train','Tàu hỏa'],'Flight'=>['plane','Máy bay']] as $mode=>[$icon,$label])
            @php
                $selected = (request('service') ?: 'all') === $mode;
                $value = $mode === 'all' && request('dashboard') !== 'orders' ? null : $mode;
            @endphp
            <a class="service-tab {{ $selected ? 'selected' : '' }}" @if($selected) aria-current="page" @endif
               href="{{ request()->fullUrlWithQuery(['service'=>$value,'page'=>null]) }}">
                <x-icon :name="$icon" :size="16" /> {{ $label }}
            </a>
        @endforeach
    </nav>
</div>
<div class="page-container order-management">
    <div class="stats-grid stats-grid-4">
        @foreach($cards as $key => [$label,$icon])
            <a class="stat-card order-{{ $key }}" @if($key === $status) aria-current="true" @endif
               href="{{ route('admin.orders.index', $scope + request()->only('trip','date','search') + ['status'=>$key === 'all' ? null : $key]) }}">
                <span class="stat-icon"><x-icon :name="$icon" :size="16"/></span>
                <span>{{ $label }}</span><strong>{{ $totals[$key] }}</strong>
            </a>
        @endforeach
    </div>
    <form action="{{ $url }}" class="filter-panel">
        @foreach($scope as $name=>$value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
        @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
        <div class="filter-field">
            <label for="orderSearch">Tìm đơn đặt vé</label>
            <div class="input-icon"><x-icon name="search" :size="14"/>
                <input id="orderSearch" type="text" name="search" maxlength="120" value="{{ request('search') }}" placeholder="Mã đơn, tên khách, SĐT…">
            </div>
        </div>
        <div class="filter-field">
            <label for="trip">Hành trình</label>
            <select id="trip" name="trip">
                <option value="">Tất cả</option>
                <option value="OneWay" @selected(request('trip')==='OneWay')>Một chiều</option>
                <option value="RoundTrip" @selected(request('trip')==='RoundTrip')>Khứ hồi</option>
            </select>
        </div>
        <div class="filter-field">
            <label for="orderDate">Ngày đặt vé</label>
            <input id="orderDate" type="date" name="date" value="{{ request('date') }}">
        </div>
        <div class="filter-field filter-buttons">
            <button class="btn-primary" type="submit"><x-icon name="filter" :size="13"/> Lọc</button>
            <a class="btn-light" href="{{ $url }}"><x-icon name="reset" :size="13"/> Đặt lại</a>
        </div>
    </form>
    <section class="table-panel">
        <div class="table-heading">
            <strong>{{ $orders->total() }} đơn đặt vé phù hợp</strong>
            <div class="table-tools">
                <div class="popover-wrapper">
                    <button class="btn-light" id="orderExport" data-url="{{ route('admin.orders.index', $scope + request()->only('status','search','trip','date') + ['export'=>1]) }}" title="Xuất CSV các dòng đã chọn hoặc toàn bộ kết quả lọc">
                        <x-icon name="download" :size="13"/> Xuất danh sách
                    </button>
                </div>
                <div class="popover-wrapper">
                    <button class="btn-light" data-column-page="orders"><x-icon name="columns" :size="13"/> Cột hiển thị</button>
                    <div class="popover popover-columns" id="columnMenu" hidden>
                        <div class="popover-title"><strong>Cột hiển thị</strong><button class="mini-close" onclick="closeAllMenus()" aria-label="Đóng">×</button></div>
                        @foreach($columns as $key=>$label)
                            <label class="popover-option"><input type="checkbox" checked @disabled($key==='code') data-column="{{ $key }}" onchange="toggleColumn(this)"> {{ $label }}</label>
                        @endforeach
                        <button class="link-button" onclick="resetColumns()">Khôi phục mặc định</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="supplier-table" id="orderTable">
                <thead><tr>
                    <th><input id="selectAll" type="checkbox" aria-label="Chọn tất cả trên trang"></th>
                    @foreach($columns as $key=>$label)<th data-column="{{ $key }}">{{ $label }}</th>@endforeach
                    <th>Thao tác</th>
                </tr></thead>
                <tbody>
                @forelse($orders as $order)
                    <tr data-id="{{ $order->MaDon }}">
                        <td><input class="row-checkbox" type="checkbox" value="{{ $order->MaDon }}" aria-label="Chọn {{ $order->MaTraCuu }}"></td>
                        @foreach($order->cells as $key=>$value)
                            <td data-column="{{ $key }}" title="{{ $value }}">
                                @if($key==='status')
                                    <span class="order-badge state-{{ $order->TrangThai }}">{{ $value }}</span>
                                @elseif($key==='route')
                                    {{ str_replace('Thành phố Hồ Chí Minh', 'TP. Hồ Chí Minh', $value) }}
                                @else
                                    {{ $value }}
                                @endif
                            </td>
                        @endforeach
                        <td>
                            <button class="icon-button" data-detail="{{ $order->MaDon }}" aria-label="Xem {{ $order->MaTraCuu }}"><x-icon name="eye" :size="14"/></button>
                            @if(in_array($order->TrangThai, ['PendingConfirmation','Confirmed'], true) && (request()->user('travel')?->VaiTro === 'Admin' || (request()->attributes->get('moduleGrants', [])['edit'] ?? false)))
                                <button class="icon-button" data-actions="{{ $order->MaDon }}" aria-label="Thao tác với {{ $order->MaTraCuu }}"><x-icon name="more" :size="14"/></button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-row">Không tìm thấy đơn đặt vé phù hợp.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="table-footer">
            <span>Hiển thị {{ $orders->firstItem() ?? 0 }}–{{ $orders->lastItem() ?? 0 }} / {{ $orders->total() }} đơn đặt vé</span>
            <nav class="pagination" aria-label="Phân trang">
                <a class="page-btn {{ $orders->onFirstPage() ? 'disabled':'' }}" @if($orders->previousPageUrl()) href="{{ $orders->previousPageUrl() }}" @endif aria-label="Trang trước">‹</a>
                @include('partials.admin-page-links', ['paginator' => $orders]) 
                <a class="page-btn {{ !$orders->hasMorePages()?'disabled':'' }}" @if($orders->nextPageUrl()) href="{{ $orders->nextPageUrl() }}" @endif aria-label="Trang sau">›</a>
            </nav>
        </div>
    </section>
    <div class="bottom-warning" role="status"><x-icon name="info" :size="14"/>
        {{ $errors->first() ?: session('orderMessage', 'Trạng thái đơn đặt và trạng thái thanh toán được quản lý riêng biệt.') }}
    </div>
</div>
@foreach($orders as $order)
<dialog class="order-dialog" id="detail-{{ $order->MaDon }}" aria-label="Đơn {{ $order->MaTraCuu }}">
    <div class="modal-header"><h2>Đơn {{ $order->MaTraCuu }}</h2><button class="modal-close" onclick="this.closest('dialog').close()" aria-label="Đóng">×</button></div>
    <div class="modal-body">
        @foreach($order->cells + ['phone'=>$order->DienThoaiLienHe,'trip'=>$order->KieuHanhTrinh==='RoundTrip'?'Khứ hồi':'Một chiều'] as $key=>$value)
            <div class="detail-row"><span>{{ $columns[$key] ?? ($key==='phone'?'Số điện thoại':'Hành trình') }}</span><strong>{{ $value }}</strong></div>
        @endforeach
        @if($order->pickup)<div class="detail-row"><span>Đón / trả</span><strong>{{ $order->pickup }} → {{ $order->dropoff }}</strong></div>@endif
        @if($order->LyDoHuy)<div class="detail-row"><span>Lý do hủy</span><strong>{{ $order->LyDoHuy }}</strong></div>@endif
        <div class="order-actions" hidden>
            @if(in_array($order->TrangThai, ['PendingConfirmation','Confirmed']))
                <form method="post" action="{{ route('admin.orders.update', $order->MaDon) }}">
                    @csrf
                    <p>Hủy đơn sẽ vô hiệu hóa vé và nhả ghế. Thanh toán được xử lý riêng.</p>
                    <input name="reason" required maxlength="255" placeholder="Lý do hủy đơn" aria-label="Lý do hủy đơn">
                    <button class="btn-light" name="action" value="cancel">Hủy đơn</button>
                    @if($order->TrangThai==='PendingConfirmation')
                        <button class="btn-primary" name="action" value="confirm" formnovalidate>Xác nhận đơn</button>
                    @endif
                </form>
            @else
                <p>Đơn đã kết thúc, không thể thay đổi trạng thái.</p>
            @endif
        </div>
    </div>
</dialog>
@endforeach
@endsection
