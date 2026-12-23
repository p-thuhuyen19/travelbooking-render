"use strict";

/* ==========================================
   01. KHỞI TẠO
========================================== */

document.addEventListener("DOMContentLoaded", () => {

    const $ = (selector, parent = document) =>
        parent.querySelector(selector);

    const $$ = (selector, parent = document) =>
        [...parent.querySelectorAll(selector)];

    const updateUrl = $(".ap-root").dataset.updateUrl;

    const csrfToken = $(
        'meta[name="csrf-token"]'
    ).content;



    const toast = $("#adminToast");
    const toastMessage = $("#toastMessage");




    let toastTimer;

    let savedName = $(".js-admin-name").textContent.trim();

    function renderIcons() {
        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    renderIcons();

    /* ==========================================
       02. THÔNG BÁO
    ========================================== */

    function hideToast() {
        clearTimeout(toastTimer);
        toast.hidden = true;
    }

    function showToast(message, isError = false) {
        clearTimeout(toastTimer);

        toastMessage.textContent = message;

        toast.classList.toggle("is-error", isError);

        const icon = document.createElement("i");

        icon.dataset.lucide = isError
            ? "info"
            : "check";

        toast.firstElementChild.replaceWith(icon);

        toast.hidden = false;

        renderIcons();

        toastTimer = setTimeout(hideToast, 3000);
    }

    $("#closeToast").addEventListener("click", hideToast);

    /* ==========================================
       03. MENU TÀI KHOẢN
    ========================================== */

    $$("[data-pending]").forEach(link => {
        link.addEventListener("click", event => {
            event.preventDefault();
            showToast(link.textContent.trim() + " đang được phát triển.");
        });
    });

    /* ==========================================
       04. ĐÓNG MỞ POPUP
    ========================================== */

    function clearError(form) {

        const error = $(".form-error", form);

        if (!error) return;

        error.hidden = true;
        error.textContent = "";
    }

    function showError(form, message) {

        const error = $(".form-error", form);

        if (!error) return;

        error.textContent = message;
        error.hidden = false;
    }

    function resetPasswordFields(dialog) {

        $$(".eye-btn", dialog).forEach((button) => {

            const input = $("input", button.closest(".input-box"));

            if (!input) return;

            input.type = "password";

            button.setAttribute(
                "aria-label",
                "Hiện mật khẩu"
            );

            button.innerHTML = '<i data-lucide="eye"></i>';
        });
    }

    function openModal(id) {

        const dialog = document.getElementById(id);

        if (!dialog || dialog.open) return;

        hideToast();

        const form = $("form", dialog);

        if (form) {
            form.reset();
            clearError(form);
        }

        resetPasswordFields(dialog);

        if (id === "profileModal") {
            $("#editName").value = savedName;
        }

        dialog.showModal();

        renderIcons();

        const firstInput = $("input:not([type='hidden'])", dialog);

        if (firstInput) {
            firstInput.focus();
        }
    }

    $$(".ap-root [data-open]").forEach((button) => {

        button.addEventListener("click", () => {
            openModal(button.dataset.open);
        });
    });

    $$("[data-close]").forEach((button) => {

        button.addEventListener("click", () => {
            button.closest("dialog")?.close();
        });
    });

    $$(".ap-root dialog").forEach((dialog) => {

        dialog.addEventListener("click", (event) => {

            if (event.target !== dialog) return;

            const rect = dialog.getBoundingClientRect();

            const outside =
                event.clientX < rect.left
                || event.clientX > rect.right
                || event.clientY < rect.top
                || event.clientY > rect.bottom;

            if (outside) {
                dialog.close();
            }
        });

        dialog.addEventListener("close", () => {

            const form = $("form", dialog);

            if (form) {
                clearError(form);
            }

            $$(".eye-btn", dialog).forEach((button) => {

                const input = $("input", button.closest(".input-box"));

                if (input) {
                    input.value = "";
                    input.type = "password";
                }
            });
        });
    });

    /* ==========================================
       05. CẬP NHẬT TÀI KHOẢN
    ========================================== */

    async function saveData(data) {

        const response = await fetch(updateUrl, {
            method: "POST",
            credentials: "same-origin",

            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json",
                "X-CSRF-TOKEN": csrfToken
            },

            body: JSON.stringify({action: Object.keys(data)[0], ...data})
        });

        const result = await response.json().catch(() => null);

        if (response.status === 419) {
            throw new Error(
                "Phiên làm việc đã hết hạn. Vui lòng tải lại trang."
            );
        }

        if (response.status === 422 && result?.errors) {

            const message = Object.values(
                result.errors
            ).flat()[0];

            throw new Error(message);
        }

        if (!response.ok || !result?.success) {
            throw new Error(
                "Không thể lưu thay đổi. Vui lòng thử lại."
            );
        }

        return result.data;
    }

    function setLoading(form, loading) {

        const button = $('button[type="submit"]', form);

        if (button) {
            button.disabled = loading;
        }
    }

    function updateText(selector, value) {

        $$(selector).forEach((element) => {
            element.textContent = value;
        });
    }

    /* ==========================================
       06. HIỆN / ẨN MẬT KHẨU
    ========================================== */

    $$(".eye-btn").forEach((button) => {

        button.addEventListener("click", () => {

            const input = $("input", button.closest(".input-box"));

            if (!input) return;

            const isHidden = input.type === "password";

            input.type = isHidden ? "text" : "password";

            button.innerHTML = isHidden
                ? '<i data-lucide="eye-off"></i>'
                : '<i data-lucide="eye"></i>';

            button.setAttribute(
                "aria-label",
                isHidden ? "Ẩn mật khẩu" : "Hiện mật khẩu"
            );

            renderIcons();
        });
    });

    /* ==========================================
       07. CHỈNH SỬA HỌ TÊN
    ========================================== */

    const profileForm = $("#profileForm");
    const editName = $("#editName");

    function getInitials(name) {

        const parts = name.trim().split(/\s+/);

        const first = parts[0]?.charAt(0) || "";

        const last = parts.length > 1
            ? parts[parts.length - 1].charAt(0)
            : "";

        return (first + last).toLocaleUpperCase("vi-VN");
    }

    $("#restoreNameBtn").addEventListener("click", () => {

        editName.value = savedName;

        clearError(profileForm);

        editName.focus();
    });



    profileForm.addEventListener("submit", async (event) => {

        event.preventDefault();

        clearError(profileForm);

        const name = editName.value.trim().replace(/\s+/g, " ");

        if (name === savedName) {
            showError(profileForm, "Họ tên chưa thay đổi.");
            return;
        }
        if (name && !/^\p{L}[\p{L}\p{M}]*(?:[ ’'\-]\p{L}[\p{L}\p{M}]*)*$/u.test(name)) {
            showError(profileForm, "Họ tên chỉ gồm chữ, khoảng trắng, dấu nối và dấu nháy.");
            return;
        }
        if (!name) {

            showError(
                profileForm,
                "Vui lòng nhập họ và tên."
            );

            editName.focus();

            return;
        }

        setLoading(profileForm, true);

        try {

            const data = await saveData({
                HoTen: name, currentPassword: $("#namePassword").value
            });

            savedName = data.HoTen;

            updateText(".js-admin-name", savedName);

            $("#accountBtn strong").title = savedName;
            $("#adminAvatar").textContent = getInitials(savedName);

            $("#profileModal").close();

            showToast("Đã lưu thay đổi hồ sơ.");

        } catch (error) {

            showError(profileForm, error.message);

        } finally {

            setLoading(profileForm, false);
        }
    });

    /* ==========================================
       08. ĐỔI MẬT KHẨU THỬ NGHIỆM
    ========================================== */

    const passwordForm = $("#passwordForm");

    passwordForm.addEventListener("submit", async event => {
        event.preventDefault();
        clearError(passwordForm);
        const currentPassword = $("#currentPassword").value;
        const newPassword = $("#newPassword").value;
        const confirm = $("#confirmPassword").value;
        if (!currentPassword.trim()) {
            return showError(passwordForm, "Nhập mật khẩu hiện tại.");
        }
        if (!/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[\p{P}\p{S}])[^\s\p{C}]{8,16}$/u.test(newPassword)) {
            return showError(passwordForm, "Dùng 8–16 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt, không có khoảng trắng.");
        }
        if (currentPassword === newPassword) {
            return showError(passwordForm, "Mật khẩu mới phải khác mật khẩu hiện tại.");
        }
        if (confirm !== newPassword) {
            return showError(passwordForm, "Mật khẩu xác nhận chưa khớp.");
        }
        setLoading(passwordForm, true);
        try {
            await saveData({newPassword, currentPassword, newPassword_confirmation: confirm});
            passwordForm.reset();
            $("#passwordModal").close();
            showToast("Đã đổi mật khẩu.");
        } catch (error) {
            showError(passwordForm, error.message);
        } finally {
            setLoading(passwordForm, false);
        }
    });

    // Cập nhật email
    const emailForm = $("#emailForm");

    emailForm.addEventListener("submit", async (event) => {

        event.preventDefault();

        clearError(emailForm);

        const email = $("#newEmail").value.trim();

        const password = $("#emailPassword").value;

        if (email.toLowerCase() === $(".js-admin-email").textContent.trim().toLowerCase()) {
            return showError(emailForm, "Email chưa thay đổi.");
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            return showError(emailForm, "Email không hợp lệ.");
        }


        if (!password.trim()) {

            showError(
                emailForm,
                "Vui lòng nhập mật khẩu hiện tại."
            );

            return;
        }

        setLoading(emailForm, true);

        try {

            // Chỉ lưu email vào phiên thử nghiệm.


            const data = await saveData({
                Email: email, currentPassword: password
            });

            updateText(".js-admin-email", data.Email);

            $("#emailVerified").hidden = false;

            $("#emailModal").close();

            emailForm.reset();

            showToast("Đã cập nhật email.");

        } catch (error) {

            showError(emailForm, error.message);

        } finally {

            setLoading(emailForm, false);
        }
    });

    /* ==========================================
       10. CẬP NHẬT SỐ ĐIỆN THOẠI
    ========================================== */

    const phoneForm = $("#phoneForm");
    const newPhone = $("#newPhone");

    function formatPhone(value) {

        return value.replace(
            /^(\d{4})(\d{3})(\d{3})$/,
            "$1 $2 $3"
        );
    }

    $$(".js-admin-phone").forEach((element) => {

        const phone = element.textContent.trim();

        element.textContent = formatPhone(phone);
    });

    phoneForm.addEventListener("submit", async (event) => {

        event.preventDefault();

        clearError(phoneForm);

        const phone = newPhone.value.trim();

        const password = $("#phonePassword").value;

        if (phone && phone === $(".js-admin-phone").textContent.replace(/\D/g, "")) {
            return showError(phoneForm, "Số điện thoại chưa thay đổi.");
        }
        if (!/^0[35789][0-9]{8}$/.test(phone)) {

            showError(
                phoneForm,
                "Nhập 10 chữ số với đầu 03, 05, 07, 08 hoặc 09."
            );

            return;
        }

        if (!password.trim()) {

            showError(
                phoneForm,
                "Vui lòng nhập mật khẩu hiện tại."
            );

            return;
        }

        setLoading(phoneForm, true);

        try {

            // Chỉ lưu số điện thoại.

            const data = await saveData({
                SoDienThoai: phone, currentPassword: password
            });

            updateText(
                ".js-admin-phone",
                formatPhone(data.SoDienThoai)
            );

            $("#phoneVerified").hidden = false;

            $("#phoneModal").close();

            phoneForm.reset();

            showToast(
                "Đã cập nhật số điện thoại."
            );

        } catch (error) {

            showError(phoneForm, error.message);

        } finally {

            setLoading(phoneForm, false);
        }
    });

    /* ==========================================
       11. THIẾT BỊ ĐĂNG NHẬP
    ========================================== */

    /* ==========================================
       13. XÓA LỖI KHI NHẬP LẠI
    ========================================== */

    $$(".modal form").forEach((form) => {

        form.addEventListener("input", () => {
            clearError(form);
        });
    });
});
