/* global jQuery */
jQuery(function ($) {
    'use strict';
    const $contact = $('#recovery-contact');
    const $contactError = $('#recovery-contact-error');
    function fieldError($input, $error, message) {
        $input.attr('aria-invalid', String(Boolean(message)));
        $error.text(message);
        return !message;
    }
    function validateContact() {
        const phone = $('#recovery-method').val() === 'phone';
        const value = $contact.val().trim();
        let message = '';
        if (!value) message = phone ? 'Vui lòng nhập số điện thoại.' : 'Vui lòng nhập email.';
        else if (phone ? !/^(?:0|\+84)[0-9]{9}$/.test(value) : !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) message = phone ? 'Vui lòng nhập số điện thoại Việt Nam hợp lệ.' : 'Vui lòng nhập địa chỉ email hợp lệ.';
        return fieldError($contact, $contactError, message);
    }
    $('.recovery-option').on('click', function () {
        const method = $(this).attr('data-method');
        if (method === $('#recovery-method').val()) return;
        const phone = method === 'phone';
        $('.recovery-option').attr('aria-pressed', 'false');
        $(this).attr('aria-pressed', 'true');
        $('#recovery-method').val(method);
        $('#contact-label').text(phone ? 'Số điện thoại đã đăng ký' : 'Email đã đăng ký');
        $('#contact-icon').attr('src', $(this).attr('data-icon'));
        $contact.attr({type: phone ? 'tel' : 'email', autocomplete: phone ? 'tel' : 'email', maxlength: phone ? 12 : 254, placeholder: phone ? 'Nhập số điện thoại' : 'Nhập địa chỉ email'}).val('');
        fieldError($contact, $contactError, '');
    });
    $('#recovery-contact-form').on('submit', function (e) {
        if (!validateContact()) { e.preventDefault(); $contact.trigger('focus'); }
        else $contact.val($contact.val().trim());
    });
    $contact.on('input', function () { if ($(this).attr('aria-invalid') === 'true') validateContact(); });

    const $digits = $('.otp-digit');
    function fillDigits(index, value) {
        const numbers = value.replace(/\D/g, '').slice(0, 6 - index);
        if (!numbers) { $digits.eq(index).val(''); return; }
        [...numbers].forEach((digit, i) => $digits.eq(index + i).val(digit));
        $digits.eq(Math.min(index + numbers.length, 5)).trigger('focus').trigger('select');
        if ($digits.toArray().every(el => /^[0-9]$/.test(el.value))) fieldError($digits, $('#otp-error'), '');
    }
    $digits.on('input', function () { fillDigits($digits.index(this), this.value); });
    $digits.on('paste', function (e) {
        e.preventDefault();
        const pasted = e.originalEvent.clipboardData.getData('text').replace(/\D/g, '');
        fillDigits(pasted.length === 6 ? 0 : $digits.index(this), pasted);
    });
    $digits.on('keydown', function (e) {
        const index = $digits.index(this);
        if (e.key === 'Backspace' && !this.value && index > 0) { e.preventDefault(); $digits.eq(index - 1).val('').trigger('focus'); }
        if (e.key === 'ArrowLeft' && index > 0) $digits.eq(index - 1).trigger('focus');
        if (e.key === 'ArrowRight' && index < 5) $digits.eq(index + 1).trigger('focus');
    }).on('focus', function () { this.select(); });
    $('#recovery-otp-form').on('submit', function (e) {
        const missing = $digits.toArray().find(el => !/^[0-9]$/.test(el.value));
        if (missing) { e.preventDefault(); fieldError($digits, $('#otp-error'), 'Vui lòng nhập đủ 6 chữ số.'); missing.focus(); }
    });
    const $resend = $('#resend-code');
    if ($resend.length) {
        const deadline = Date.now() + Number($resend.data('seconds')) * 1000;
        function tick() {
            const remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
            $resend.prop('disabled', remaining > 0).text(remaining ? 'Gửi lại mã (' + remaining + 's)' : 'Gửi lại mã');
            if (remaining) window.setTimeout(tick, 250);
        }
        tick();
    }
    const $password = $('#recovery-reset-form #password');
    const $confirmation = $('#recovery-reset-form #password_confirmation');
    function rules(value) { return {length: [...value].length >= 8, upper: /[A-Z]/.test(value), lower: /[a-z]/.test(value), digit: /[0-9]/.test(value)}; }
    function paintRules() { const result = rules($password.val()); Object.keys(result).forEach(key => $('[data-rule="' + key + '"]').toggleClass('is-met', result[key])); return result; }
    function validatePassword() {
        const value = $password.val();
        let message = '';
        if (!value) message = 'Vui lòng nhập mật khẩu mới.';
        else if (!Object.values(paintRules()).every(Boolean)) message = 'Mật khẩu chưa đáp ứng đủ yêu cầu.';
        return fieldError($password, $('#password-error'), message);
    }
    function validateConfirmation() {
        const value = $confirmation.val();
        return fieldError($confirmation, $('#password_confirmation-error'), !value ? 'Vui lòng xác nhận mật khẩu mới.' : value !== $password.val() ? 'Mật khẩu xác nhận chưa trùng khớp.' : '');
    }
    $password.on('input', function () {
        paintRules();
        if ($password.attr('aria-invalid') === 'true') validatePassword();
        if ($confirmation.val() || $confirmation.attr('aria-invalid') === 'true') validateConfirmation();
    });
    $confirmation.on('input', function () { if ($confirmation.attr('aria-invalid') === 'true') validateConfirmation(); });
    $('#recovery-reset-form').on('submit', function (e) {
        const validPassword = validatePassword();
        const validConfirmation = validateConfirmation();
        if (!validPassword || !validConfirmation) { e.preventDefault(); (validPassword ? $confirmation : $password).trigger('focus'); }
    });
});
