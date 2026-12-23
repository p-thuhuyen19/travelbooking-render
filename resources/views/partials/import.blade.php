{{-- Hộp thoại nhập từ Excel/CSV. Tham số: $module (tên route), $noun. Nút mở: data-import-open. --}}
<link rel="stylesheet" href="{{ asset('css/nhap-excel.css') }}?v={{ filemtime(public_path('css/nhap-excel.css')) }}">
<dialog class="xl-dialog" id="xl-dialog" aria-labelledby="xl-title" data-url="{{ route($module.'.import.store', [], false) }}" data-noun="{{ $noun }}">
    <header><h2 id="xl-title">Nhập {{ $noun }} từ Excel</h2><button type="button" data-xl-close aria-label="Đóng">×</button></header>
    <div class="xl-body">
        <div id="xl-choose">
            <p>1. Tải file mẫu, điền danh sách vào rồi lưu lại. <a href="{{ route($module.'.import.template', [], false) }}">Tải file mẫu</a></p>
            <p>2. Chọn file đã điền. Nhận Excel (.xlsx) và CSV, tối đa {{ number_format(\App\Imports\Importer::MAX_ROWS, 0, ',', '.') }} dòng.</p>
            <label class="xl-drop" id="xl-drop"><input type="file" id="xl-file" accept=".xlsx,.csv"><strong>Chọn file</strong><span>hoặc kéo file thả vào đây</span></label>
        </div>
        <div id="xl-result" hidden>
            <p id="xl-name"></p>
            <div class="xl-counts"><span class="ok"><b id="xl-ok">0</b> dòng hợp lệ</span><span class="skip"><b id="xl-skip">0</b> đã có</span><span class="bad"><b id="xl-bad">0</b> dòng lỗi</span></div>
            <div id="xl-problems"></div>
            <div id="xl-preview"></div>
        </div>
        <p class="xl-error" id="xl-error" role="alert" hidden></p>
    </div>
    <footer><button type="button" id="xl-again" hidden>Chọn file khác</button><button type="button" data-xl-close>Đóng</button><button type="button" class="primary" id="xl-save" hidden></button></footer>
</dialog>
<script src="{{ asset('js/nhap-excel.js') }}?v={{ filemtime(public_path('js/nhap-excel.js')) }}" defer></script>
