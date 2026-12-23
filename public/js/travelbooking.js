/* global jQuery */
jQuery(function ($) {
    'use strict';

    $('.menu-toggle').on('click', function () {
        const expanded = $(this).attr('aria-expanded') !== 'true';
        $(this).attr('aria-expanded', String(expanded));
        $('#site-navigation').toggleClass('is-open', expanded);
    });

    $('#toggle-password, [data-password-target]').on('click', function () {
        const target = document.getElementById($(this).attr('data-password-target') || 'password');
        const show = target.type === 'password';
        const suffix = target.id === 'password_confirmation' ? ' xác nhận' : '';
        target.type = show ? 'text' : 'password';
        $(this).attr({ 'aria-pressed': String(show), 'aria-label': (show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu') + suffix });
    });

    function validateField(input) {
        const value = input.id === 'identity' ? input.value.trim() : input.value;
        let message = '';
        if (!value) {
            message = input.id === 'identity' ? 'Vui lòng nhập email hoặc số điện thoại.' : 'Vui lòng nhập mật khẩu.';
        } else if (input.id === 'identity' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value) && !/^(?:0|\+84)[0-9]{9}$/.test(value)) {
            message = 'Vui lòng nhập email hoặc số điện thoại Việt Nam hợp lệ.';
        }
        $(input).attr('aria-invalid', String(Boolean(message)));
        $('#' + input.id + '-error').text(message);
        return !message;
    }

    $('#login-form').on('submit', function (event) {
        const inputs = [document.getElementById('identity'), document.getElementById('password')];
        const validity = inputs.map(validateField);
        if (validity.includes(false)) {
            event.preventDefault();
            inputs[validity.indexOf(false)].focus();
            $('#login-notice').prop('hidden', true);
            return;
        }
        $('#identity').val($('#identity').val().trim());
        $(this).find('[type=submit]').prop('disabled', true).text('Đang xử lý…');
    });
    $('#login-form #identity, #login-form #password').on('input', function () {
        if ($(this).attr('aria-invalid') === 'true') validateField(this);
    });

    const dialog = document.getElementById('feature-dialog');
    $('[data-feature], [data-provider]').on('click', function () {
        const provider = $(this).attr('data-provider');
        const title = provider ? 'Đăng nhập bằng ' + provider : $(this).attr('data-feature');
        $('#dialog-title').text(title);
        $('#dialog-description').text(provider
            ? 'Đăng nhập bằng ' + provider + ' chưa khả dụng. Vui lòng quay lại sau.'
            : 'Tính năng ' + title.toLowerCase() + ' đang được hoàn thiện. Vui lòng quay lại sau.');
        dialog.showModal();
    });
    $(dialog).on('click', function (event) {
        if (event.target === dialog) {
            const bounds = dialog.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
        }
    });
    $(window).on('pageshow', function () {
        $('#login-form [type=submit]').prop('disabled', false).text('Đăng nhập');
        $('#register-form [type=submit]').prop('disabled', false).text('Tạo tài khoản');
    });

    function validateRegistration(input) {
        const value = input.type === 'password' ? input.value : input.value.trim();
        const required = {
            full_name: 'Vui lòng nhập họ và tên.',
            phone: 'Vui lòng nhập số điện thoại.',
            email: 'Vui lòng nhập email.',
            password: 'Vui lòng nhập mật khẩu.',
            password_confirmation: 'Vui lòng xác nhận mật khẩu.'
        };
        let message = '';
        if (input.id === 'terms') {
            if (!input.checked) message = 'Vui lòng đồng ý điều khoản sử dụng và chính sách bảo mật.';
        } else if (!value) {
            message = required[input.id];
        } else if (input.id === 'phone' && !/^(?:0|\+84)[0-9]{9}$/.test(value)) {
            message = 'Vui lòng nhập số điện thoại Việt Nam hợp lệ.';
        } else if (input.id === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            message = 'Vui lòng nhập địa chỉ email hợp lệ.';
        } else if (input.id === 'password' && value.length < 8) {
            message = 'Mật khẩu cần ít nhất 8 ký tự.';
        } else if (input.id === 'password_confirmation' && value !== $('#register-form #password').val()) {
            message = 'Mật khẩu xác nhận chưa trùng khớp.';
        }
        $(input).attr('aria-invalid', String(Boolean(message)));
        $('#' + input.id + '-error').text(message);
        return !message;
    }

    $('#register-form').on('submit', function (event) {
        const inputs = $(this).find('input:not([type=hidden])').get();
        const validity = inputs.map(validateRegistration);
        if (validity.includes(false)) {
            event.preventDefault();
            inputs[validity.indexOf(false)].focus();
            $(this).find('.login-notice').prop('hidden', true);
            return;
        }
        $(this).find('input[type=text], input[type=tel], input[type=email]').each(function () { this.value = this.value.trim(); });
        $(this).find('[type=submit]').prop('disabled', true).text('Đang xử lý…');
    });

    $('#register-form input').on('input change', function () {
        if ($(this).attr('aria-invalid') === 'true') validateRegistration(this);
        if (this.id === 'password' && $('#password_confirmation').val()) {
            validateRegistration(document.getElementById('password_confirmation'));
        }
    });
});
/* Quên mật khẩu – jQuery, không can thiệp form đăng nhập/đăng ký. */
jQuery(function ($) {
    const form = $('#forgot-form');
    if (!form.length) return;

    const contact = $('#recovery-contact');
    const method = $('#recovery-method');
    const error = $('#recovery-contact-error');
    const notice = $('#forgot-notice');

    function validateContact() {
        const value = contact.val().trim();
        const isPhone = method.val() === 'phone';
        let message = '';
        if (!value) {
            message = isPhone ? 'Vui lòng nhập số điện thoại.' : 'Vui lòng nhập email.';
        } else if (isPhone && !/^(?:0|\+84)[0-9]{9}$/.test(value)) {
            message = 'Vui lòng nhập số điện thoại Việt Nam hợp lệ.';
        } else if (!isPhone && (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value) || value.length > 254)) {
            message = 'Vui lòng nhập địa chỉ email hợp lệ.';
        }
        contact.attr('aria-invalid', String(Boolean(message)));
        error.text(message);
        return !message;
    }

    form.find('.recovery-option').on('click', function () {
        const selected = $(this).attr('data-method');
        if (selected === method.val()) return;
        const isPhone = selected === 'phone';
        method.val(selected);
        form.find('.recovery-option').attr('aria-pressed', 'false');
        $(this).attr('aria-pressed', 'true');
        $('#recovery-contact-label').text(isPhone ? 'Số điện thoại đã đăng ký' : 'Email đã đăng ký');
        $('#recovery-icon').attr('src', $(this).attr('data-icon'));
        contact.val('').attr({
            type: isPhone ? 'tel' : 'email',
            placeholder: isPhone ? 'Nhập số điện thoại' : 'Nhập địa chỉ email',
            autocomplete: isPhone ? 'tel' : 'email',
            maxlength: isPhone ? 12 : 254,
            'aria-invalid': 'false'
        });
        error.text('');
        notice.prop('hidden', true);
    });

    contact.on('input', function () {
        if (contact.attr('aria-invalid') === 'true') validateContact();
        notice.prop('hidden', true);
    });

    form.on('submit', function (event) {
        if (!validateContact()) {
            event.preventDefault();
            contact.trigger('focus');
            notice.prop('hidden', true);
            return;
        }
        contact.val(contact.val().trim());
        form.find('[type=submit]').prop('disabled', true).text('Đang xử lý…');
    });
    $(window).on('pageshow', function () {
        form.find('[type=submit]').prop('disabled', false).text('Gửi mã xác thực');
    });
});