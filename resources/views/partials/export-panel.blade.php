{{-- Khung chọn phạm vi và định dạng khi xuất danh sách, xử lý trong admin-management.js --}}
<div class="popover popover-export" id="exportPanel" data-url="{{ $url }}">
    <div class="popover-title">
        <strong>Xuất danh sách</strong>
        <button type="button" class="mini-close" onclick="closeAllMenus()" aria-label="Đóng"><x-icon name="x" :size="13" /></button>
    </div>
    <div class="popover-label">Phạm vi</div>
    <label class="popover-option"><input type="radio" name="exportScope" value="filter" checked><span>Theo bộ lọc hiện tại</span></label>
    <label class="popover-option"><input type="radio" name="exportScope" value="selected"><span>Các dòng đã chọn</span><em id="exportSelectedCount">0 dòng</em></label>
    <hr class="popover-divider">
    <div class="popover-label">Định dạng</div>
    <label class="popover-option"><input type="radio" name="exportFormat" value="xlsx" checked><span>Excel (.xlsx)</span></label>
    <label class="popover-option"><input type="radio" name="exportFormat" value="pdf"><span>PDF</span></label>
    <hr class="popover-divider">
    <label class="popover-option"><input type="checkbox" id="exportVisibleOnly"><span>Chỉ xuất các cột đang hiển thị</span></label>
    <button type="button" class="btn-primary" id="exportSubmitBtn" onclick="submitExport()">Xuất danh sách</button>
</div>
