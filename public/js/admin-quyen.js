// Làm xám những nút mà vai trò đang đăng nhập không được cấp quyền ở trang Quản lý phân quyền.
// Máy chủ vẫn kiểm tra lại từng thao tác (AdminAccess, TravelPermission), file này chỉ lo phần hiển thị.
(() => {
    const {module, grants} = window.ADMIN_QUYEN || {};
    if (!module) return;

    const NAMES = {create: 'Thêm', edit: 'Sửa', delete: 'Xóa'};
    const IMPORT = '[data-import-open]';
    // Mỗi dòng: [quyền cần có, các nút]. Nhiều quyền cách nhau bằng dấu | thì có một trong số đó là được.
    const BUTTONS = {
        routes: [['create', `#rt-add,${IMPORT}`], ['edit', '[data-action="edit"],#rt-detail-edit,#rt-toggle-status'],
            ['delete', '#rt-open-delete,#rt-confirm-delete'], ['edit|delete', '[data-action="more"]']],
        trips: [['create', `#ct-add,${IMPORT}`], ['edit', '[data-action="edit"],#ct-detail-edit,#ct-cancel'],
            ['delete', '#ct-delete'], ['edit|delete', '[data-action="more"]']],
        suppliers: [['create', `[onclick^="openAddModal"],${IMPORT}`],
            ['edit', '[onclick^="openEditModal"],[onclick^="editFromDetail"],[onclick^="openStatusModal"]'],
            ['delete', '[onclick^="openDeleteModal"]'], ['edit|delete', '[onclick^="toggleMore"]']],
        customers: [['create', IMPORT],
            ['edit', '[onclick^="openCustomerEdit"],[onclick^="editCustomerFromDetail"],[onclick^="openCustomerStatusModal"]'],
            ['delete', '[onclick^="openCustomerDeleteModal"]'], ['edit|delete', '[onclick^="toggleMore"]']],
        offers: [['create', `#newOffer,${IMPORT}`], ['edit', '#offerTable [data-edit],#offerTable [data-actions]']],
        bookings: [['edit', '.order-actions [value="confirm"]'], ['delete', '.order-actions [value="cancel"]'],
            ['edit|delete', '#orderTable [data-actions]']],
        tickets: [['create', `[onclick*="'phat-hanh'"]`], ['edit', `[onclick*="'gui-email'"],.ticket-scan,#start,#manual button`],
            ['delete', `[onclick*="'huy'"]`]],
        reviews: [['edit', '#approve,#hide,[data-action="approve"],[data-action="hide"]'],
            ['delete', '[data-action="delete"]'], ['edit|delete', '[data-more]']],
        payments: [['edit', '[data-more],#options [data-action]']],
        staff: [['create', `#addStaff,${IMPORT}`], ['edit', '[data-edit]'], ['delete', '[data-more],#toggleStaff']],
        permissions: [['edit', '#savePermissions,#resetPermissions,.permission-table input']],
    };

    const denied = (BUTTONS[module] || []).filter(([need]) => !need.split('|').some(action => grants[action]));
    if (!denied.length) return;

    const style = document.createElement('style');
    style.textContent = `:is(${denied.map(([, buttons]) => buttons).join(',')}){opacity:.4!important;filter:grayscale(1)!important;cursor:not-allowed!important;box-shadow:none!important}
        .quyen-toast{position:fixed;inset:auto auto 24px 50%;transform:translateX(-50%);margin:0;border:0;padding:11px 18px;border-radius:10px;background:#1f2f3d;color:#fff;font:500 14px/1.4 inherit;font-family:inherit;box-shadow:0 8px 24px #0003}`;
    document.head.append(style);

    const reason = target => {
        const hit = target instanceof Element && denied.find(([, buttons]) => target.closest(buttons));
        return hit && {button: target.closest(hit[1]), text: `Vai trò của bạn không có quyền ${hit[0].split('|').map(a => NAMES[a]).join(' hoặc ')} ở trang này.`};
    };

    let toast, timer;
    function notify(text) {
        if (!toast) {
            toast = Object.assign(document.createElement('div'), {className: 'quyen-toast', popover: 'manual'});
            toast.setAttribute('role', 'status');
            document.body.append(toast);
        }
        toast.textContent = text;
        // Mở lại để luôn nằm trên hộp thoại đang hiện.
        if (toast.matches(':popover-open')) toast.hidePopover();
        toast.showPopover();
        clearTimeout(timer);
        timer = setTimeout(() => toast.hidePopover(), 2500);
    }

    // Bắt ở pha capture nên chạy trước mọi xử lý riêng của từng trang, kể cả nút sinh ra sau.
    document.addEventListener('click', event => {
        const hit = reason(event.target);
        if (!hit) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        notify(hit.text);
    }, true);
    for (const type of ['mouseover', 'focusin']) document.addEventListener(type, event => {
        const hit = reason(event.target);
        if (!hit) return;
        hit.button.title = hit.text;
        hit.button.setAttribute('aria-disabled', 'true');
    }, true);
})();
