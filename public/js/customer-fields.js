(() => {
    const errors = new WeakMap();
    let firstInvalid;
    let serial = 0;
    function target(field) {
        if (field.matches('.tb-date-source')) return field.parentElement.querySelector('.tb-date-input');
        if (field.matches('.tb-select-source')) return field.parentElement.querySelector('.tb-select-trigger');
        return field;
    }
    function errorFor(field) {
        const control = target(field);
        if (errors.has(control)) return errors.get(control);
        let error = control.closest('.tb-date,.tb-select')?.querySelector('.tb-date-error,.tb-select-error')
            || control.closest('.form-group,.form-field,.field-group')?.querySelector('.field-error');
        if (!error) {
            error = document.createElement('small');
            error.className = 'customer-error';
            error.setAttribute('role','alert');
            (control.closest('.input-box,.input-wrapper') || control).after(error);
        }
        if (!error.id) error.id = 'customer-error-' + (++serial);
        const ids = new Set((control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
        ids.add(error.id);
        control.setAttribute('aria-describedby', [...ids].join(' '));
        errors.set(control, error);
        return error;
    }
    function message(field) {
        const name = field.name.split('[').pop().replace(']', '');
        const value = field.value.trim();
        if (field.required && !value) {
            if (field.type === 'date') return name === 'birth_date' ? 'Vui lòng chọn ngày sinh.' : 'Vui lòng chọn ngày.';
            if (field.tagName === 'SELECT') return 'Vui lòng chọn một mục.';
            return ({
                contact_name:'Vui lòng nhập họ và tên.', name:'Vui lòng nhập họ tên đúng giấy tờ.',
                contact_email:'Vui lòng nhập email.', contact_phone:'Vui lòng nhập số điện thoại.',
                nationality:'Vui lòng nhập quốc tịch.', document:'Vui lòng nhập số giấy tờ.',
                document_type:'Vui lòng chọn loại giấy tờ.', message:'Vui lòng nhập nội dung.'
            })[name] || 'Vui lòng nhập thông tin này.';
        }
        if (value && field.form?.matches('[data-passenger-form]')) {
            if (['name','contact_name','family_name','given_name','nationality'].includes(name) &&
                field.form.validPassengerName && !field.form.validPassengerName(value)) {
                return name === 'nationality' ? 'Quốc tịch không hợp lệ.' : 'Họ tên chỉ gồm chữ, khoảng trắng, dấu nối và dấu nháy.';
            }
            if (name === 'contact_phone' && !/^(?:0|\+84)[35789][0-9]{8}$/.test(value)) return 'Nhập số di động Việt Nam bắt đầu bằng 0 hoặc +84.';
            if (name === 'birth_date' && field.max && value > field.max) return 'Hành khách phải đủ 14 tuổi vào ngày khởi hành lượt đi.';
            if (name === 'document') {
                const kind = field.form.elements.namedItem(field.name.replace('[document]', '[document_type]')).value;
                if (kind === 'CCCD' && !/^[0-9]{12}$/.test(value)) return 'CCCD phải gồm đúng 12 chữ số.';
                if (kind === 'Passport' && !/^[a-zA-Z0-9]{6,12}$/.test(value)) return 'Hộ chiếu cần 6–12 chữ cái hoặc chữ số.';
                const documents = [...field.form.querySelectorAll('input[name$="[document]"]')];
                if (documents.some(other => other !== field && field.form.elements.namedItem(other.name.replace('[document]', '[document_type]')).value === kind && other.value.trim().toUpperCase() === value.toUpperCase())) return 'Số giấy tờ bị trùng giữa các hành khách.';
            }
        }
        if (value && field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) return 'Email không hợp lệ.';
        if (value && name === 'contact_phone' && !/^(0|\+84)[0-9]{9}$/.test(value)) return 'Số điện thoại không hợp lệ.';
        if (value && field.minLength > value.length) return 'Vui lòng nhập ít nhất ' + field.minLength + ' ký tự.';
        if (field.validity.valid) return '';
        if (field.type === 'email') return 'Email không hợp lệ.';
        if (field.type === 'date') return 'Ngày đã chọn không hợp lệ.';
        if (field.type === 'tel') return 'Số điện thoại không hợp lệ.';
        return 'Vui lòng kiểm tra lại thông tin.';
    }
    function show(field, text) {
        const control = target(field);
        if (!text && !errors.has(control)) return;
        const error = errorFor(field);
        error.textContent = text;
        error.hidden = !text;
        control.setAttribute('aria-invalid',String(Boolean(text)));
    }
    function focusOnce(control) {
        if (firstInvalid) return;
        firstInvalid = control;
        setTimeout(() => {
            firstInvalid.focus();
            firstInvalid = null;
        },0);
    }
    // Preserve native blocking for ordinary forms, replacing browser bubbles.
    document.addEventListener('invalid', event => {
        const field = event.target;
        if (!field.matches('input,select,textarea') || field.matches('[type=radio],[type=checkbox],[type=file]')) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        const source = field.matches('.tb-date-input') ? field.parentElement.querySelector('.tb-date-source') : field;
        const visible = target(source);
        const customDate = visible.matches('.tb-date-input') && visible.validity.customError;
        show(source, customDate ? visible.validationMessage : message(source) || 'Vui lòng chọn ngày.');
        focusOnce(visible);
    },true);
    function recheck(event) {
        const field = event.target;
        if (!field.matches('input,select,textarea') || field.matches('.tb-date-input,.tb-select-trigger')) return;
        if (errors.has(target(field))) show(field,message(field));
    }
    document.addEventListener('input',recheck,true);
    document.addEventListener('change',recheck,true);
    const booking = document.getElementById('portal-booking');
    booking?.addEventListener('journey-validation', event => {
        const {field, text} = event.detail;
        for (const item of booking.querySelectorAll('#from,#to,#depart,#return')) {
            if (target(item).validity.customError) continue;
            show(item, item === field ? text : '');
        }
    });
    const form = document.querySelector('[data-passenger-form]');
    if (!form) return;
    form.addEventListener('change', event => {
        if (!/\[document(_type)?\]$/.test(event.target.name)) return;
        for (const input of form.querySelectorAll('input[name$="[document]"]')) {
            if (input.value || errors.has(input)) show(input, message(input));
        }
    });
    form.noValidate = true;
    window.addEventListener('DOMContentLoaded', () => {
        const serverErrors = JSON.parse(form.dataset.fieldErrors || '{}');
        for (const field of form.querySelectorAll('.form-group [name]')) {
            const key = field.name.replace(/\[([^\]]+)\]/g, '.$1');
            if (serverErrors[key]?.length) show(field, serverErrors[key][0]);
        }
    });
    form.addEventListener('submit', event => {
        if (event.submitter?.formNoValidate) return;
        let first;
        for (const field of form.querySelectorAll('.form-group input[name], .form-group select[name]')) {
            if (field.disabled || field.readOnly) continue;
            const control = target(field);
            if (field.matches('.tb-date-source')) field.dispatchEvent(new Event('customer-date-commit'));
            const text = control.matches('.tb-date-input') && control.validity.customError
                ? control.validationMessage : message(field);
            show(field,text);
            if (text && field.closest('.pax-fields[hidden]')) field.closest('[data-passenger-card]').querySelector('.pax-toggle').click();
            if (text && !first) first = control;
        }
        if (first) {
            event.preventDefault();
            event.stopImmediatePropagation();
            first.focus();
        }
    },true);
})();
