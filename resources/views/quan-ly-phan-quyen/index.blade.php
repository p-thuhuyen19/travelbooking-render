@extends('layouts.admin')
@section('title','Quản lý phân quyền')
@push('styles')
@foreach(['quan-ly-danh-gia','quan-ly-phan-quyen'] as $style)
<link rel="stylesheet" href="{{ asset('css/'.$style.'.css') }}?v={{ filemtime(public_path('css/'.$style.'.css')) }}">
@endforeach
@endpush
@push('scripts')
<script src="{{ asset('js/quan-ly-phan-quyen.js') }}?v={{ filemtime(public_path('js/quan-ly-phan-quyen.js')) }}" defer></script>
@endpush
@section('content')
<div class="admin-page-body permissions-admin">
    <header class="admin-banner">
        <div>
            <h1>Quản lý phân quyền</h1>
            <p>Thiết lập quyền truy cập theo vai trò của nhân viên.</p>
        </div>
    </header>

    <section class="permissions-content"
        data-url="{{ route('admin.permissions.update') }}"
        data-defaults="{{ json_encode(\App\Support\TravelPermissionPolicy::DEFAULT_VIEWS) }}"
        data-matrix="{{ json_encode($matrix, JSON_UNESCAPED_UNICODE) }}"
        data-roles="{{ json_encode($roles, JSON_UNESCAPED_UNICODE) }}"
        data-versions="{{ json_encode($versions) }}"
        >

        <!-- 03. DANH SÁCH VAI TRÒ -->
        <div class="permission-roles" aria-label="Vai trò nhân viên">
            @foreach ($roles as $key => $role)
                <div class="permission-role {{ $key === 'admin' ? 'is-active' : '' }}">
                    <button type="button" class="role-select" data-role="{{ $key }}"
                        aria-pressed="{{ $key === 'admin' ? 'true' : 'false' }}">
                        <i data-lucide="{{ $role['icon'] }}"></i>
                        <strong>{{ $role['label'] }}</strong>
                    </button>
                    <button type="button" class="role-members" data-members="{{ $key }}"
                        aria-label="Xem nhân viên {{ $role['label'] }}">
                        <span><b>{{ count($role['members']) }}</b> nhân viên</span>
                        <x-icon name="chevron-right" :size="14"/>
                    </button>
                </div>
            @endforeach
        </div>

        <!-- 04. MA TRẬN PHÂN QUYỀN -->
        <section class="permission-panel">
            <div class="permission-heading">
                <h2 id="permissionTitle">Quyền của vai trò Quản trị viên</h2>
                <button type="button" class="permission-info" data-open="permissionInfoModal" aria-label="Thông tin về phân quyền" title="Thông tin về phân quyền">
                    <i data-lucide="info"></i>
                </button>
            </div>
            <div class="permission-scroll">
                <table class="permission-table" aria-labelledby="permissionTitle">
                    <thead>
                        <tr>
                            <th scope="col">Chức năng</th>
                            @foreach ($actions as $action => $label)
                                <th scope="col">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($functions as $key => $label)
                            <tr>
                                <th scope="row">{{ $label }}</th>
                                @foreach ($actions as $action => $actionLabel)
                                    @php $unused = in_array($action, \App\Support\TravelPermissionPolicy::UNUSED[$key] ?? [], true); @endphp
                                    <td @if($unused) title="Trang này không có chức năng {{ $actionLabel }}" @endif>
                                        @if($unused)<span aria-label="Không có chức năng này" style="color:#9aa9b5">—</span>@endif
                                        <input type="checkbox" @if($unused) style="display:none" @endif data-function="{{ $key }}"
                                            data-action="{{ $action }}"
                                            aria-label="{{ $label }} — {{ $actionLabel }}"
                                            @checked($matrix['admin'][$key][$action])
                                            disabled>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <footer class="permission-footer">
                <span id="permissionNotice" role="status" aria-live="polite"></span>
                <div class="permission-actions">
                    <button type="button" class="outline-btn" id="resetPermissions" disabled>
                        <i data-lucide="rotate-ccw"></i> Đặt lại
                    </button>
                    <button type="button" class="primary-btn" id="savePermissions" disabled>
                        Lưu thay đổi
                    </button>
                </div>
            </footer>
        </section>

    </section>


<!-- 05. POPUP NHÂN VIÊN THEO VAI TRÒ -->
<dialog class="modal permission-modal" id="membersModal" aria-labelledby="membersTitle">
    <div class="modal-header">
        <h2 id="membersTitle">Nhân viên theo vai trò</h2>
        <button type="button" class="close-btn" data-close aria-label="Đóng"><i data-lucide="x"></i></button>
    </div>
    <strong id="membersRole"></strong>
    <div class="staff-scroll">
        <table aria-labelledby="membersTitle membersRole">
            <thead><tr><th>Mã NV</th><th>Họ và tên</th><th>Email</th><th>Trạng thái</th></tr></thead>
            <tbody id="membersList"></tbody>
        </table>
    </div>
</dialog>

<!-- 06. XÁC NHẬN LƯU QUYỀN -->
<dialog class="modal permission-confirm" id="savePermissionModal" aria-labelledby="savePermissionTitle">
    <div class="modal-header">
        <h2 id="savePermissionTitle">Xác nhận lưu thay đổi?</h2>
        <button type="button" class="close-btn" data-close aria-label="Đóng"><i data-lucide="x"></i></button>
    </div>
    <p id="savePermissionMessage"></p>
    <div class="modal-actions">
        <button type="button" class="outline-btn" data-close>Hủy</button>
        <button type="button" class="primary-btn" id="confirmSavePermissions">Xác nhận lưu</button>
    </div>
</dialog>

<!-- 07. CẢNH BÁO THAY ĐỔI CHƯA LƯU -->
<dialog class="modal permission-confirm" id="unsavedPermissionModal" aria-labelledby="unsavedPermissionTitle">
    <div class="modal-header">
        <h2 id="unsavedPermissionTitle">Có thay đổi chưa lưu</h2>
        <button type="button" class="close-btn" data-close aria-label="Đóng"><i data-lucide="x"></i></button>
    </div>
    <p>Bạn đã thay đổi quyền của vai trò hiện tại nhưng chưa lưu. Nếu tiếp tục, các thay đổi này sẽ bị mất.</p>
    <div class="modal-actions">
        <button type="button" class="outline-btn" data-close>Hủy</button>
        <button type="button" class="primary-btn" id="discardPermissions">Bỏ thay đổi và chuyển</button>
    </div>
</dialog>

<!-- 08. THÔNG TIN RÀNG BUỘC -->
<dialog class="modal permission-confirm" id="permissionInfoModal" aria-labelledby="permissionInfoTitle">
    <div class="modal-header">
        <h2 id="permissionInfoTitle">Thông tin phân quyền</h2>
        <button type="button" class="close-btn" data-close aria-label="Đóng"><i data-lucide="x"></i></button>
    </div>
    <p>Quản trị viên có toàn quyền. Vai trò được Sửa ở Quản lý phân quyền có thể tự cấp thêm quyền cho mình, nên chỉ cấp cho người tin cậy.</p>
    <p class="permission-modal-note">Tích hoặc bỏ tích là lưu ngay, nhân viên tải lại trang sẽ thấy quyền mới. Thêm, Sửa và Xóa yêu cầu quyền Xem. Nhập từ Excel, phát hành vé tính là Thêm. Tạm ngưng, xác nhận, duyệt, gửi lại vé tính là Sửa. Soát vé chỉ cần quyền Xem trang Quản lý vé. Hủy đơn, hủy vé, khóa nhân viên tính là Xóa. Nút nào vai trò không có quyền sẽ bị làm xám; dấu — là trang không có chức năng đó.</p>
    <div class="modal-actions"><button type="button" class="outline-btn" data-close>Đóng</button></div>
</dialog>

<div
    class="admin-toast"
    id="adminToast"
    role="status"
    aria-live="polite"
    hidden
>
    <i data-lucide="check"></i>

    <span id="toastMessage">Đã lưu thay đổi.</span>

    <button
        type="button"
        id="closeToast"
        aria-label="Đóng thông báo"
    >
        <i data-lucide="x"></i>
    </button>
</div>

</div>
@endsection
