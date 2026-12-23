"use strict";

// The live form submits all passengers together via the Laravel booking flow.
{
const validName = value => /^\p{L}[\p{L}\p{M}]*(?:[ '’\-]\p{L}[\p{L}\p{M}]*)*$/u.test(value);
const livePassengerForm = document.querySelector('[data-passenger-form]');
if (livePassengerForm) {
    livePassengerForm.validPassengerName = validName;
} else {

/* ==========================================
   01. KHỞI TẠO
========================================== */

document.addEventListener("DOMContentLoaded", () => {

    const $ = (selector, parent = document) =>
        parent.querySelector(selector);

    const $$ = (selector, parent = document) =>
        [...parent.querySelectorAll(selector)];

    const form = $("#passengerForm");

    const csrfToken = $(
        'meta[name="csrf-token"]'
    ).content;

    const prices = {
        base: Number(form.dataset.basePrice),
        discount: Number(form.dataset.discount)
    };

    const booking = {
        promo: form.dataset.promo || ""
    };

    function renderIcons() {

        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    function money(value) {

        return new Intl.NumberFormat("vi-VN").format(
            value
        ) + " đ";
    }

    renderIcons();

    /* ==========================================
       02. THANH ĐIỀU HƯỚNG
    ========================================== */

    const navbar = $(".navbar");

    const mobileMenuBtn = $("#mobileMenuBtn");

    mobileMenuBtn.addEventListener("click", () => {

        const opened = navbar.classList.toggle(
            "menu-open"
        );

        mobileMenuBtn.setAttribute(
            "aria-expanded",
            String(opened)
        );

        mobileMenuBtn.innerHTML = opened
            ? '<i data-lucide="x"></i>'
            : '<i data-lucide="menu"></i>';

        renderIcons();
    });

    /* ==========================================
       03. NÚT QUAY LẠI
    ========================================== */

    $("#backBtn").addEventListener("click", (event) => {

        const fallback = event.currentTarget.dataset.fallback;

        if (document.referrer) {

            const previous = new URL(document.referrer);

            if (previous.origin === location.origin) {

                history.back();

                return;
            }
        }

        window.location.href = fallback;
    });

    /* ==========================================
       04. POPUP CHÍNH SÁCH NHÀ XE
    ========================================== */

    function openModal(id) {

        const modal = document.getElementById(id);

        if (!modal || modal.open) return;

        modal.showModal();

        modal.scrollTop = 0;
    }

    $$("[data-open]").forEach((button) => {

        button.addEventListener("click", () => {

            openModal(button.dataset.open);
        });
    });

    $$("[data-close]").forEach((button) => {

        button.addEventListener("click", () => {

            button.closest("dialog")?.close();
        });
    });

    $$("dialog").forEach((modal) => {

        modal.addEventListener("click", (event) => {

            if (event.target !== modal) return;

            const rect = modal.getBoundingClientRect();

            const outside =
                event.clientX < rect.left
                || event.clientX > rect.right
                || event.clientY < rect.top
                || event.clientY > rect.bottom;

            if (outside) {
                modal.close();
            }
        });
    });

    /* ==========================================
       05. TỔNG THANH TOÁN
    ========================================== */

    function calculateTotal() {

        let total = prices.base;

        if (booking.promo === "XEVUI") {

            total -= prices.discount;
        }

        return total;
    }

    function renderBooking() {

        const hasDiscount = booking.promo === "XEVUI";

        $("#discountRow").hidden = !hasDiscount;

        $("#discountPrice").textContent =
            "−" + money(prices.discount);

        $("#totalPrice").textContent = money(
            calculateTotal()
        );

        $("#submitMessage").hidden = true;
    }

    /* ==========================================
       06. MÃ KHUYẾN MÃI
    ========================================== */

    const promoCode = $("#promoCode");

    const promoMessage = $("#promoMessage");

    const applyPromoBtn = $("#applyPromoBtn");

    function showPromoMessage(message, success = false) {

        promoMessage.textContent = message;

        promoMessage.classList.toggle(
            "success",
            success
        );

        promoMessage.hidden = false;
    }

    function applyPromotion() {

        const code = promoCode.value
            .trim()
            .toUpperCase();

        promoCode.value = code;

        if (!code) {

            booking.promo = "";

            showPromoMessage(
                "Vui lòng nhập mã ưu đãi."
            );

            renderBooking();

            return;
        }

        if (code !== "XEVUI") {

            booking.promo = "";

            showPromoMessage(
                "Mã ưu đãi không hợp lệ."
            );

            renderBooking();

            return;
        }

        booking.promo = "XEVUI";

        showPromoMessage(
            "Đã áp dụng mã XEVUI.",
            true
        );

        renderBooking();
    }

    applyPromoBtn.addEventListener(
        "click",
        applyPromotion
    );

    promoCode.addEventListener("keydown", (event) => {

        if (event.key === "Enter") {

            event.preventDefault();

            applyPromotion();
        }
    });

    promoCode.addEventListener("input", () => {

        promoMessage.hidden = true;

        const currentCode = promoCode.value
            .trim()
            .toUpperCase();

        if (
            booking.promo
            && currentCode !== booking.promo
        ) {

            booking.promo = "";

            renderBooking();
        }
    });

    /* ==========================================
       07. KIỂM TRA THÔNG TIN HÀNH KHÁCH
    ========================================== */

    const requiredFields = {

        HoTen:
            "Vui lòng nhập họ và tên người đi xe.",

        SoDienThoai:
            "Vui lòng nhập số điện thoại.",

        Email:
            "Vui lòng nhập email nhận vé."
    };

    function setFieldError(field, message) {

        const input = document.getElementById(field);

        if (!input) return;

        const group = input.closest(".form-group");

        const error = $(".field-error", group);

        group.classList.add("invalid");

        input.setAttribute("aria-invalid", "true");

        error.textContent = message;

        error.hidden = false;
    }

    function clearFieldError(field) {

        const input = document.getElementById(field);

        if (!input) return;

        const group = input.closest(".form-group");

        const error = $(".field-error", group);

        group.classList.remove("invalid");

        input.removeAttribute("aria-invalid");

        error.textContent = "";

        error.hidden = true;
    }

    function validateField(field) {

        const input = document.getElementById(field);

        const value = input.value.trim();

        clearFieldError(field);

        if (value && ["Ho", "TenDemVaTen", "HoTen"].includes(field) && !validName(value)) {
            setFieldError(field, "Họ tên chỉ gồm chữ, khoảng trắng, dấu nối và dấu nháy.");
            return false;
        }
        if (field === "Email" && value && (value.length > 150 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value))) {
            setFieldError(field, "Email không hợp lệ hoặc quá 150 ký tự.");
            return false;
        }
        if (!value) {

            setFieldError(
                field,
                requiredFields[field]
            );

            return false;
        }

        if (
            field === "HoTen"
            && value.length > 100
        ) {

            setFieldError(
                field,
                "Họ và tên không được vượt quá 100 ký tự."
            );

            return false;
        }

        if (
            field === "SoDienThoai"
            && !/^0[35789][0-9]{8}$/.test(value)
        ) {

            setFieldError(
                field,
                "Nhập 10 chữ số với đầu 03, 05, 07, 08 hoặc 09."
            );

            return false;
        }

        if (
            field === "Email"
            && !input.validity.valid
        ) {

            setFieldError(
                field,
                "Địa chỉ email không hợp lệ."
            );

            return false;
        }

        return true;
    }

    function validateForm() {

        let valid = true;

        Object.keys(requiredFields).forEach((field) => {

            if (!validateField(field)) {
                valid = false;
            }
        });

        return valid;
    }

    function focusFirstError() {

        const firstError = $(".form-group.invalid");

        if (!firstError) return;

        firstError.scrollIntoView({
            behavior: "smooth",
            block: "center"
        });

        $("input", firstError)?.focus({
            preventScroll: true
        });
    }

    /* ==========================================
       08. XỬ LÝ KHI NHẬP DỮ LIỆU
    ========================================== */

    Object.keys(requiredFields).forEach((field) => {

        const input = document.getElementById(field);

        input.addEventListener("input", () => {

            clearFieldError(field);

            $("#submitMessage").hidden = true;
        });
    });

    $("#SoDienThoai").addEventListener("input", (event) => {

        event.target.value = event.target.value
            .replace(/\D/g, "")
            .slice(0, 10);
    });

    /* ==========================================
       09. NÚT TIẾP TỤC
    ========================================== */

    const continueBtn = $("#continueBtn");

    const submitMessage = $("#submitMessage");

    function showSubmitMessage(message, success = false) {

        submitMessage.textContent = message;

        submitMessage.classList.toggle(
            "success",
            success
        );

        submitMessage.hidden = false;
    }

    form.addEventListener("submit", async (event) => {

        event.preventDefault();

        submitMessage.hidden = true;

        if (!validateForm()) {

            focusFirstError();

            return;
        }

        const data = {

            HoTen: $("#HoTen").value
                .trim()
                .replace(/\s+/g, " "),

            SoDienThoai: $("#SoDienThoai").value.trim(),

            Email: $("#Email").value.trim(),

            MaKhuyenMai: booking.promo || null
        };

        continueBtn.disabled = true;

        try {

            const response = await fetch(form.action, {

                method: "POST",

                credentials: "same-origin",

                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": csrfToken
                },

                body: JSON.stringify(data)
            });

            const result = await response.json().catch(
                () => null
            );

            if (response.status === 422 && result?.errors) {

                Object.entries(result.errors).forEach(
                    ([field, messages]) => {

                        if (requiredFields[field]) {

                            setFieldError(
                                field,
                                messages[0]
                            );

                        } else {

                            showSubmitMessage(
                                messages[0]
                            );
                        }
                    }
                );

                focusFirstError();

                return;
            }

            if (response.status === 419) {

                throw new Error(
                    "Phiên làm việc đã hết hạn. Vui lòng tải lại trang."
                );
            }

            if (!response.ok || !result?.success) {

                throw new Error(
                    "Không thể lưu thông tin. Vui lòng thử lại."
                );
            }

            $("#totalPrice").textContent = money(
                result.total
            );

            if (result.redirect) {

                window.location.href = result.redirect;

                return;
            }

            // Tạm thời khi chưa kết nối trang thanh toán

            showSubmitMessage(
                "Đã lưu thông tin. Trang thanh toán chưa được kết nối.",
                true
            );

        } catch (error) {

            showSubmitMessage(error.message);

        } finally {

            continueBtn.disabled = false;
        }
    });

    /* ==========================================
       10. POPUP CHAT HỖ TRỢ
    ========================================== */

    const chatWindow = $("#chatWindow");

    const chatFloatingBtn = $("#chatFloatingBtn");

    const chatForm = $("#chatForm");

    const chatBody = $("#chatBody");

    const chatInput = $("#chatInput");

    const chatFile = $("#chatFile");

    function currentTime() {

        return new Date().toLocaleTimeString("vi-VN", {
            hour: "2-digit",
            minute: "2-digit"
        });
    }

    $("#chatTime").textContent = currentTime();

    function openChat() {

        chatWindow.hidden = false;

        chatFloatingBtn.hidden = true;

        chatInput.focus();
    }

    function closeChat() {

        chatWindow.hidden = true;

        chatFloatingBtn.hidden = true;
    }

    $("#openChat").addEventListener(
        "click",
        openChat
    );

    chatFloatingBtn.addEventListener(
        "click",
        openChat
    );

    $("#closeChat").addEventListener(
        "click",
        closeChat
    );

    $("#minimizeChat").addEventListener("click", () => {

        chatWindow.hidden = true;

        chatFloatingBtn.hidden = false;
    });

    /* ==========================================
       11. TIN NHẮN HỖ TRỢ
    ========================================== */

    function addChatMessage(text, isUser = false) {

        const row = document.createElement("div");

        row.className = isUser
            ? "chat-message user"
            : "chat-message";

        if (!isUser) {

            const avatar = document.createElement("span");

            avatar.className = "chat-avatar";

            avatar.innerHTML =
                '<i data-lucide="headset"></i>';

            row.appendChild(avatar);
        }

        const content = document.createElement("div");

        const message = document.createElement("p");

        const time = document.createElement("small");

        message.textContent = text;

        time.textContent = currentTime();

        content.append(message, time);

        row.appendChild(content);

        chatBody.appendChild(row);

        renderIcons();

        chatBody.scrollTop = chatBody.scrollHeight;
    }

    function automaticReply(text) {

        const message = text.toLocaleLowerCase("vi-VN");

        if (
            message.includes("tra cứu")
            || message.includes("đơn đặt")
        ) {

            return "Bạn có thể tra cứu đơn đặt bằng mã đơn trong email xác nhận hoặc mở mục Đơn đặt của tôi.";
        }

        if (
            message.includes("đổi")
            || message.includes("hủy")
        ) {

            return "Bạn có thể kiểm tra điều kiện đổi, hủy vé trong mục Chính sách nhà xe.";
        }

        if (message.includes("thanh toán")) {

            return "Bạn vui lòng kiểm tra trạng thái giao dịch và email xác nhận thanh toán.";
        }

        return "Bạn có thể gửi yêu cầu chi tiết tại Trung tâm hỗ trợ để được hướng dẫn thêm.";
    }

    function sendChat(text) {

        const message = text.trim();

        if (!message) return;

        addChatMessage(message, true);

        chatInput.value = "";

        setTimeout(() => {

            addChatMessage(
                automaticReply(message)
            );

        }, 500);
    }

    chatForm.addEventListener("submit", (event) => {

        event.preventDefault();

        sendChat(chatInput.value);
    });

    $$("#quickReplies button").forEach((button) => {

        button.addEventListener("click", () => {

            sendChat(button.textContent);
        });
    });

    $("#attachChat").addEventListener("click", () => {

        chatFile.click();
    });

    chatFile.addEventListener("change", () => {

        const file = chatFile.files[0];

        if (!file) return;

        addChatMessage(
            `Tệp đính kèm: ${file.name}`,
            true
        );

        chatFile.value = "";
    });

    /* ==========================================
       12. HIỂN THỊ DỮ LIỆU BAN ĐẦU
    ========================================== */

    renderBooking();

    if (booking.promo === "XEVUI") {

        showPromoMessage(
            "Đã áp dụng mã XEVUI.",
            true
        );
    }
});
document.addEventListener("keydown", event => {
    if (event.key === "Escape" && !document.querySelector("dialog[open], [role=dialog]:not([hidden])")) {
        document.querySelector("#chatWindow:not([hidden]) #minimizeChat")?.click();
    }
});

// Chỉ thông báo khi trang đích chưa có route GET.
(() => {
    let timer;
    const status = document.createElement("div");
    status.className = "route-notice";
    status.setAttribute("role", "status");
    status.hidden = true;
    document.body.append(status);
    document.querySelectorAll('a[aria-disabled="true"]:not([href])').forEach(link => {
        link.removeAttribute("aria-disabled");
        link.classList.add("pending-route");
        link.tabIndex = 0;
        link.setAttribute("role", "button");
        link.addEventListener("click", () => {
            status.hidden = false;
            status.textContent = link.textContent.trim() + " chưa được kết nối.";
            clearTimeout(timer);
            timer = setTimeout(() => status.hidden = true, 3000);
        });
        link.addEventListener("keydown", event => {
            if (["Enter", " "].includes(event.key)) {
                event.preventDefault();
                link.click();
            }
        });
    });
})();
}

}
