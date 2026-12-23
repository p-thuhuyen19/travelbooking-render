@extends('layouts.admin')
@section('title', 'Quản lý tuyến')
@section('heading', 'Quản lý tuyến')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/quan-ly-tuyen.css') }}">
@endpush
@section('content')
<script>window.transportBoot = @json($transportBoot);</script>


<svg class="rt-symbols" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
    <symbol id="rt-i-grid" viewBox="0 0 24 24">
        <rect x="3" y="3" width="7" height="7" rx="1"/>
        <rect x="14" y="3" width="7" height="7" rx="1"/>
        <rect x="3" y="14" width="7" height="7" rx="1"/>
        <rect x="14" y="14" width="7" height="7" rx="1"/>
    </symbol>
    <symbol id="rt-i-bus" viewBox="0 0 24 24">
        <rect x="5" y="3" width="14" height="16" rx="3"/>
        <path d="M5 11h14M8 19v2m8-2v2M8 15h1m6 0h1M9 6h6M2 7v4m20-4v4"/>
    </symbol>
    <symbol id="rt-i-train" viewBox="0 0 24 24">
        <rect x="6" y="3" width="12" height="15" rx="4"/>
        <path d="M6 10h12m-6-7v7M8 21l2-3m6 3-2-3M9 14h.01M15 14h.01"/>
    </symbol>
    <symbol id="rt-i-plane" viewBox="0 0 24 24">
        <path d="m21 3-1 7-5 3v6l-3 2-2-7-5 3-3-1 7-6-4-5 2-2 6 4 5-4Z"/>
    </symbol>
    <symbol id="rt-i-check" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>
    </symbol>
    <symbol id="rt-i-pause" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="9"/><path d="M10 8v8m4-8v8"/>
    </symbol>
    <symbol id="rt-i-search" viewBox="0 0 24 24">
        <circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>
    </symbol>
    <symbol id="rt-i-filter" viewBox="0 0 24 24">
        <path d="M3 4h18l-7 8v7l-4 2v-9Z"/>
    </symbol>
    <symbol id="rt-i-reset" viewBox="0 0 24 24">
        <path d="M4 10a8 8 0 1 1 2 8M4 4v6h6"/>
    </symbol>
    <symbol id="rt-i-download" viewBox="0 0 24 24">
        <path d="M12 3v12m-4-4 4 4 4-4M4 15v5h16v-5"/>
    </symbol>
    <symbol id="rt-i-columns" viewBox="0 0 24 24">
        <rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16m6-16v16"/>
    </symbol>
    <symbol id="rt-i-info" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="9"/><path d="M12 11v6m0-10h.01"/>
    </symbol>
    <symbol id="rt-i-plus" viewBox="0 0 24 24">
        <path d="M12 5v14M5 12h14"/>
    </symbol>
</svg>

<div class="rt-screen" id="rt-screen" data-route-url="{{ route('transport-routes.index') }}">
    <header class="rt-header">
        <div>
            <h1>Quản lý tuyến</h1>
            <p>Quản lý tuyến theo dịch vụ, điểm đi, điểm đến và trạng thái hoạt động.</p>
        </div>
        <img class="rt-plane" src="{{ asset('images/dashboard/plane.png') }}" alt="">

        <nav class="rt-tabs" aria-label="Loại dịch vụ">
            <button type="button" class="selected" data-service="all" aria-pressed="true">
                <svg class="rt-ui-icon" aria-hidden="true"><use href="#rt-i-grid"/></svg>
                Tất cả
            </button>
            <button type="button" data-service="Bus" aria-pressed="false">
                <svg class="rt-ui-icon" aria-hidden="true"><use href="#rt-i-bus"/></svg>
                Xe khách
            </button>
            <button type="button" data-service="Train" aria-pressed="false">
                <svg class="rt-ui-icon" aria-hidden="true"><use href="#rt-i-train"/></svg>
                Tàu hỏa
            </button>
            <button type="button" data-service="Flight" aria-pressed="false">
                <svg class="rt-ui-icon" aria-hidden="true"><use href="#rt-i-plane"/></svg>
                Máy bay
            </button>
        </nav>
    </header>

    <section class="rt-summary" aria-label="Thống kê tuyến">
        <button type="button" class="rt-stat selected" data-status="all" aria-pressed="true">
            <span>
                <span class="rt-stat-icon">
                    <svg class="rt-ui-icon" aria-hidden="true"><use href="#rt-i-grid"/></svg>
                </span>
                Tất cả
            </span>
            <strong id="rt-count-all">0</strong>
        </button>

        <button type="button" class="rt-stat" data-status="Active" aria-pressed="false">
            <span>
                <span class="rt-stat-icon">
                    <svg class="rt-ui-icon" aria-hidden="true"><use href="#rt-i-check"/></svg>
                </span>
                Đang hoạt động
            </span>
            <strong id="rt-count-active">0</strong>
        </button>

        <button type="button" class="rt-stat" data-status="Paused" aria-pressed="false">
            <span>
                <span class="rt-stat-icon">
                    <svg class="rt-ui-icon" aria-hidden="true"><use href="#rt-i-pause"/></svg>
                </span>
                Tạm ngưng
            </span>
            <strong id="rt-count-paused">0</strong>
        </button>

        <button type="button" class="rt-button rt-primary" id="rt-add">
            <svg class="rt-ui-icon" aria-hidden="true"><use href="#rt-i-plus"/></svg>
            Thêm tuyến
        </button>
    </section>

    <form class="rt-filters" id="rt-filter-form">
        <label>Tìm tuyến
            <span class="rt-search-field">
                <svg class="rt-ui-icon" aria-hidden="true"><use href="#rt-i-search"/></svg>
                <input type="search" id="rt-search" placeholder="Tên tuyến hoặc mã tuyến…" maxlength="120">
            </span>
        </label>
        <label>Điểm đi
            <select id="rt-origin"><option value="">Tất cả</option></select>
        </label>
        <label>Điểm đến
            <select id="rt-destination"><option value="">Tất cả</option></select>
        </label>
        <label>Nhà cung cấp
            <select id="rt-supplier"><option value="">Tất cả</option></select>
        </label>
        <button type="submit" class="rt-button rt-primary">
            <svg class="rt-ui-icon" aria-hidden="true"><use href="#rt-i-filter"/></svg>
            Lọc
        </button>
        <button type="button" class="rt-button" id="rt-reset">
            <svg class="rt-ui-icon" aria-hidden="true"><use href="#rt-i-reset"/></svg>
            Đặt lại
        </button>
    </form>

    <section class="rt-list" aria-label="Danh sách tuyến">
        <div class="rt-list-heading">
            <div class="rt-result">
                <strong id="rt-result-count">0 tuyến phù hợp</strong>
                <span id="rt-selected-count"></span>
                <button type="button" class="rt-text-button" id="rt-clear-selection" hidden>Bỏ chọn</button>
            </div>
            <div class="rt-tools">
                <button type="button" class="rt-button rt-small" data-import-open>
                    <svg class="rt-ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V3m-4 4 4-4 4 4M4 15v5h16v-5"/></svg>
                    Nhập từ Excel
                </button>
                <button type="button" class="rt-button rt-small" id="rt-export">
                    <svg class="rt-ui-icon" aria-hidden="true"><use href="#rt-i-download"/></svg>
                    <span id="rt-export-label">Xuất danh sách</span>
                </button>
                <button type="button" class="rt-button rt-small" id="rt-columns">
                    <svg class="rt-ui-icon" aria-hidden="true"><use href="#rt-i-columns"/></svg>
                    Cột hiển thị
                </button>
            </div>
        </div>

        <div class="rt-table-wrap">
            <table class="rt-table">
                <colgroup>
                    <col style="width:4%">
                    <col data-col="code" style="width:9%">
                    <col data-col="journey" style="width:21%">
                    <col data-col="service" style="width:10%">
                    <col data-col="supplier" style="width:13%">
                    <col data-col="stops" style="width:18%">
                    <col data-col="status" style="width:13%">
                    <col style="width:12%">
                </colgroup>
                <thead>
                    <tr>
                        <th><input type="checkbox" id="rt-select-page" aria-label="Chọn các tuyến trên trang"></th>
                        <th data-col="code">Mã tuyến</th>
                        <th data-col="journey">Hành trình</th>
                        <th data-col="service">Phương tiện</th>
                        <th data-col="supplier">Nhà cung cấp</th>
                        <th data-col="stops">Điểm đón / trả</th>
                        <th data-col="status">Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody id="rt-table-body"></tbody>
            </table>
        </div>

        <footer class="rt-pagination">
            <span id="rt-page-description"></span>
            <div>
                <button type="button" class="rt-page-button" id="rt-prev" aria-label="Trang trước">‹</button>
                <span id="rt-page-number"></span>
                <button type="button" class="rt-page-button" id="rt-next" aria-label="Trang sau">›</button>
            </div>
        </footer>
    </section>

    <p class="rt-note">
        <svg class="rt-ui-icon" aria-hidden="true"><use href="#rt-i-info"/></svg>
        <span class="rt-note-text">Các tuyến tạm ngưng sẽ không hiển thị khi khách tìm kiếm và đặt vé.</span>
        
    </p>
</div>

<dialog class="rt-dialog rt-editor" id="rt-editor" aria-labelledby="rt-editor-title">
    <form id="rt-editor-form">
        <header class="rt-dialog-heading">
            <div>
                <h2 id="rt-editor-title">Thêm tuyến mới</h2>
                <p>Các trường có dấu * là bắt buộc.</p>
            </div>
            <button type="button" class="rt-close" data-close aria-label="Đóng">×</button>
        </header>

        <div class="rt-dialog-body">
            <h3>Dịch vụ & nhà cung cấp</h3>
            <div class="rt-form-grid">
                <label>Loại dịch vụ *
                    <select name="service" required>
                        <option value="Bus">Xe khách</option>
                        <option value="Train">Tàu hỏa</option>
                        <option value="Flight">Máy bay</option>
                    </select>
                </label>
                <label>Nhà cung cấp *
                    <input name="supplier" list="rt-supplier-list" required maxlength="100">
                </label>
            </div>

            <h3>Thông tin tuyến</h3>
            <div class="rt-form-grid">
                <label>Mã tuyến *
                    <input name="code" required maxlength="24" pattern="[A-Za-z0-9_-]+" autocomplete="off">
                </label>
                <label>Tên tuyến *
                    <input name="name" required maxlength="150" placeholder="Ví dụ · TP.HCM → Đà Lạt">
                </label>
                <label>Điểm đi *
                    <input name="origin" list="rt-location-list" required maxlength="100">
                </label>
                <label>Điểm đến *
                    <input name="destination" list="rt-location-list" required maxlength="100">
                </label>
            </div>

            <h3>Điểm đón & điểm trả</h3>
            <div class="rt-form-grid">
                <label>Điểm đón *
                    <input name="pickup" required maxlength="150">
                </label>
                <label>Điểm trả *
                    <input name="dropoff" required maxlength="150">
                </label>
            </div>

            <h3>Cài đặt tuyến</h3>
            <div class="rt-form-grid rt-form-three">
                <label>Khoảng cách (km)
                    <input name="distance" type="number" min="0" max="100000" step="0.1">
                </label>
                <label>Thời gian (phút) *
                    <input name="duration" type="number" min="1" max="100000" step="1" required>
                </label>
                <label>Trạng thái *
                    <select name="status" required>
                        <option value="Active">Đang hoạt động</option>
                        <option value="Paused">Tạm ngưng</option>
                    </select>
                </label>
            </div>

            <label class="rt-note-field">Ghi chú
                <textarea name="note" rows="2" maxlength="1000"></textarea>
            </label>
            <p class="rt-form-error" id="rt-form-error" role="alert" hidden></p>
        </div>

        <footer class="rt-dialog-actions">
            <button type="button" class="rt-button" data-close>Hủy</button>
            <button type="submit" class="rt-button rt-primary" id="rt-save">Lưu tuyến</button>
        </footer>
    </form>
</dialog>

<dialog class="rt-dialog rt-detail-dialog" id="rt-detail" aria-labelledby="rt-detail-title">
    <header class="rt-dialog-heading">
        <h2 id="rt-detail-title">Chi tiết tuyến</h2>
        <button type="button" class="rt-close" data-close aria-label="Đóng">×</button>
    </header>
    <dl class="rt-detail-list" id="rt-detail-list"></dl>
    <footer class="rt-dialog-actions">
        <button type="button" class="rt-button" data-close>Đóng</button>
        <button type="button" class="rt-button rt-primary" id="rt-detail-edit">Sửa tuyến</button>
    </footer>
</dialog>

<dialog class="rt-dialog rt-confirm-dialog" id="rt-confirm" aria-labelledby="rt-confirm-title">
    <header class="rt-dialog-heading">
        <h2 id="rt-confirm-title">Xác nhận xóa</h2>
        <button type="button" class="rt-close" data-close aria-label="Đóng">×</button>
    </header>
    <p id="rt-confirm-message"></p>
    <p class="rt-confirm-hint">Tuyến sẽ được xóa khỏi database.</p>
    <footer class="rt-dialog-actions">
        <button type="button" class="rt-button" data-close>Quay lại</button>
        <button type="button" class="rt-button rt-danger" id="rt-confirm-delete">Xóa</button>
    </footer>
</dialog>

<dialog class="rt-dialog rt-column-dialog" id="rt-column-dialog" aria-labelledby="rt-column-title">
    <header class="rt-dialog-heading">
        <h2 id="rt-column-title">Cột hiển thị</h2>
        <button type="button" class="rt-close" data-close aria-label="Đóng">×</button>
    </header>
    <div class="rt-column-options" id="rt-column-options"></div>
    <footer class="rt-dialog-actions">
        <button type="button" class="rt-button rt-primary" data-close>Xong</button>
    </footer>
</dialog>

<dialog class="rt-dialog rt-action-dialog" id="rt-action-dialog" aria-labelledby="rt-action-title">
    <header class="rt-dialog-heading">
        <h2 id="rt-action-title">Thao tác tuyến</h2>
        <button type="button" class="rt-close" data-close aria-label="Đóng">×</button>
    </header>
    <div class="rt-action-options">
        <button type="button" class="rt-button" id="rt-toggle-status">Tạm ngưng tuyến</button>
        <button type="button" class="rt-button rt-delete-outline" id="rt-open-delete">Xóa tuyến</button>
    </div>
</dialog>

<datalist id="rt-location-list"></datalist>
<datalist id="rt-supplier-list"></datalist>
<div class="rt-toast" id="rt-toast" role="status" hidden></div>

<script src="{{ asset('js/quan-ly-tuyen.js') }}?v={{ filemtime(public_path('js/quan-ly-tuyen.js')) }}" defer></script>
@include('partials.import', ['module' => 'transport-routes', 'noun' => 'tuyến'])
@endsection