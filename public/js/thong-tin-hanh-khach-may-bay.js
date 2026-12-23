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
        baggage: Number(form.dataset.baggagePrice),
        insurance: Number(form.dataset.insurancePrice),
        discount: Number(form.dataset.discount)
    };

    const booking = {
        baggage: Number(form.dataset.baggage) === 1 ? 1 : 0,
        insurance: form.dataset.insurance === "1",
        promo: form.dataset.promo || ""
    };

    let draftBaggage = 0;
    let draftInsurance = false;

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

        const opened = navbar.classList.toggle("menu-open");

        mobileMenuBtn.setAttribute(
            "aria-expanded",
            String(opened)
        );

        mobileMenuBtn.innerHTML = opened
            ? '<i data-lucide="x"></i>'
            : '<i data-lucide="menu"></i>';

        renderIcons();
    });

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
       03. DANH SÁCH QUỐC TỊCH
    ========================================== */

    const nationality = $("#QuocTich");

    const countryCodes = `
        VN AF AL DZ AD AO AG AR AM AU AT AZ
        BS BH BD BB BY BE BZ BJ BT BO BA BW
        BR BN BG BF BI CV KH CM CA CF TD CL
        CN CO KM CG CD CR CI HR CU CY CZ DK
        DJ DM DO EC EG SV GQ ER EE SZ ET FJ
        FI FR GA GM GE DE GH GR GD GT GN GW
        GY HT HN HU IS IN ID IR IQ IE IL IT
        JM JP JO KZ KE KI KP KR KW KG LA LV
        LB LS LR LY LI LT LU MG MW MY MV ML
        MT MH MR MU MX FM MD MC MN ME MA MZ
        MM NA NR NP NL NZ NI NE NG MK NO OM
        PK PW PS PA PG PY PE PH PL PT QA RO
        RU RW KN LC VC WS SM ST SA SN RS SC
        SL SG SK SI SB SO ZA SS ES LK SD SR
        SE CH SY TW TJ TZ TH TL TG TO TT TN
        TR TM TV UG UA AE GB US UY UZ VU VA
        VE YE ZM ZW HK MO
    `.trim().split(/\s+/);

    const countryNames = new Intl.DisplayNames(
        ["vi"],
        { type: "region" }
    );

    const countries = countryCodes
        .map(code => countryNames.of(code))
        .filter(Boolean);

    const uniqueCountries = [...new Set(countries)];

    uniqueCountries.sort((a, b) => {

        if (a === "Việt Nam") return -1;

        if (b === "Việt Nam") return 1;

        return a.localeCompare(b, "vi");
    });

    uniqueCountries.forEach((country) => {

        const option = new Option(country, country);

        nationality.add(option);
    });

    const selectedCountry = nationality.dataset.selected;

    if (selectedCountry) {

        if (!uniqueCountries.includes(selectedCountry)) {

            nationality.add(
                new Option(selectedCountry, selectedCountry)
            );
        }

        nationality.value = selectedCountry;
    }

    /* ==========================================
       04. ĐÓNG MỞ POPUP
    ========================================== */

    function openModal(id) {

        const modal = document.getElementById(id);

        if (!modal || modal.open) return;

        if (id === "baggageModal") {

            draftBaggage = booking.baggage;

            renderBaggageModal();
        }

        if (id === "insuranceModal") {

            draftInsurance = booking.insurance;

            renderInsuranceModal();
        }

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
       05. POPUP HÀNH LÝ KÝ GỬI
    ========================================== */

    const baggageModal = $("#baggageModal");

    const minusBaggage = $("#minusBaggage");
    const plusBaggage = $("#plusBaggage");

    function renderBaggageModal() {

        $("#baggageQuantity").textContent = draftBaggage;

        minusBaggage.disabled = draftBaggage === 0;

        plusBaggage.disabled = draftBaggage === 1;

        $("#baggageOption").classList.toggle(
            "selected",
            draftBaggage === 1
        );

        $("#baggageTotalLabel").textContent =
            `Tổng ký gửi · ${1 + draftBaggage} kiện × 23 kg`;

        $("#baggageModalPrice").textContent = money(
            draftBaggage * prices.baggage
        );
    }

    minusBaggage.addEventListener("click", () => {

        draftBaggage = Math.max(0, draftBaggage - 1);

        renderBaggageModal();
    });

    plusBaggage.addEventListener("click", () => {

        draftBaggage = Math.min(1, draftBaggage + 1);

        renderBaggageModal();
    });

    $("#confirmBaggage").addEventListener("click", () => {

        booking.baggage = draftBaggage;

        renderBooking();

        baggageModal.close();
    });

    $("#removeBaggage").addEventListener("click", () => {

        booking.baggage = 0;

        renderBooking();
    });

    /* ==========================================
       06. POPUP BẢO HIỂM
    ========================================== */

    const insuranceModal = $("#insuranceModal");

    const chooseInsurance = $("#chooseInsurance");

    function renderInsuranceModal() {

        chooseInsurance.setAttribute(
            "aria-pressed",
            String(draftInsurance)
        );

        chooseInsurance.textContent = draftInsurance
            ? "✓ Đã chọn"
            : "Chọn gói";

        $("#insuranceOption").classList.toggle(
            "selected",
            draftInsurance
        );

        $("#insuranceModalPrice").textContent = money(
            draftInsurance ? prices.insurance : 0
        );
    }

    chooseInsurance.addEventListener("click", () => {

        draftInsurance = !draftInsurance;

        renderInsuranceModal();
    });

    $("#confirmInsurance").addEventListener("click", () => {

        booking.insurance = draftInsurance;

        renderBooking();

        insuranceModal.close();
    });

    $("#removeInsurance").addEventListener("click", () => {

        booking.insurance = false;

        renderBooking();
    });

    /* ==========================================
       07. TÍNH TỔNG THANH TOÁN
    ========================================== */

    function calculateTotal() {

        let total = prices.base;

        total += booking.baggage * prices.baggage;

        if (booking.insurance) {
            total += prices.insurance;
        }

        if (booking.promo === "BAYMOI") {
            total -= prices.discount;
        }

        return total;
    }

    function renderBooking() {

        const hasBaggage = booking.baggage === 1;

        const hasInsurance = booking.insurance;

        const hasDiscount = booking.promo === "BAYMOI";

        // Hành lý

        $("#baggageCard").classList.toggle(
            "selected",
            hasBaggage
        );

        $("#editBaggage").textContent = hasBaggage
            ? "Sửa"
            : "+ Thêm";

        $("#removeBaggage").hidden = !hasBaggage;

        $("#baggageDescription").textContent = hasBaggage
            ? "Thêm 1 kiện 23 kg"
            : "Mua thêm hành lý ký gửi";

        $("#baggagePriceRow").hidden = !hasBaggage;

        $("#baggagePrice").textContent = money(
            booking.baggage * prices.baggage
        );

        $("#includedBaggage").textContent = hasBaggage
            ? "2 kiện × 23 kg ký gửi"
            : "23 kg ký gửi";

        // Bảo hiểm

        $("#insuranceCard").classList.toggle(
            "selected",
            hasInsurance
        );

        $("#editInsurance").textContent = hasInsurance
            ? "Sửa"
            : "+ Thêm";

        $("#removeInsurance").hidden = !hasInsurance;

        $("#insuranceDescription").textContent = hasInsurance
            ? "Bảo hiểm cơ bản · 1 người"
            : "Mua thêm bảo hiểm chuyến đi";

        $("#insurancePriceRow").hidden = !hasInsurance;

        $("#insurancePrice").textContent = money(
            prices.insurance
        );

        // Khuyến mãi

        $("#discountRow").hidden = !hasDiscount;

        $("#discountPrice").textContent =
            "−" + money(prices.discount);

        // Tổng thanh toán

        $("#totalPrice").textContent = money(
            calculateTotal()
        );

        $("#submitMessage").hidden = true;
    }

    /* ==========================================
       08. ÁP DỤNG MÃ KHUYẾN MÃI
    ========================================== */

    const promoCode = $("#promoCode");
    const promoMessage = $("#promoMessage");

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

        if (code !== "BAYMOI") {

            booking.promo = "";

            showPromoMessage(
                "Mã ưu đãi không hợp lệ."
            );

            renderBooking();

            return;
        }

        booking.promo = "BAYMOI";

        showPromoMessage(
            "Đã áp dụng mã BAYMOI.",
            true
        );

        renderBooking();
    }

    $("#applyPromoBtn").addEventListener(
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

        if (
            booking.promo
            && promoCode.value.trim().toUpperCase()
                !== booking.promo
        ) {
            booking.promo = "";

            renderBooking();
        }
    });

    /* ==========================================
       09. KIỂM TRA DỮ LIỆU NHẬP
    ========================================== */

    const requiredFields = {
        Ho: "Vui lòng nhập họ.",
        TenDemVaTen: "Vui lòng nhập tên đệm và tên.",
        NgaySinh: "Vui lòng chọn ngày sinh.",
        GioiTinh: "Vui lòng chọn giới tính.",
        QuocTich: "Vui lòng chọn quốc tịch.",
        Email: "Vui lòng nhập email nhận vé.",
        SoDienThoai: "Vui lòng nhập số điện thoại."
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

        if (field === "Email" && !input.validity.valid) {

            setFieldError(
                field,
                "Địa chỉ email không hợp lệ."
            );

            return false;
        }

        if (
            field === "SoDienThoai"
            && !/^0?[35789][0-9]{8}$/.test(value)
        ) {

            setFieldError(
                field,
                "Số điện thoại không hợp lệ."
            );

            return false;
        }

        if (field === "NgaySinh" && !input.validity.valid) {

            setFieldError(
                field,
                "Ngày sinh không hợp lệ."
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

    Object.keys(requiredFields).forEach((field) => {

        const input = document.getElementById(field);

        input.addEventListener("input", () => {

            clearFieldError(field);

            $("#submitMessage").hidden = true;
        });

        input.addEventListener("change", () => {

            clearFieldError(field);

            $("#submitMessage").hidden = true;
        });
    });

    $("#SoDienThoai").addEventListener("input", (event) => {

        event.target.value = event.target.value
            .replace(/\D/g, "")
            .slice(0, 10);
    });

    function focusFirstError() {

        const firstError = $(".form-group.invalid");

        if (!firstError) return;

        firstError.scrollIntoView({
            behavior: "smooth",
            block: "center"
        });

        $("input, select", firstError)?.focus({
            preventScroll: true
        });
    }

    /* ==========================================
       10. NÚT TIẾP TỤC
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
            Ho: $("#Ho").value.trim(),

            TenDemVaTen: $("#TenDemVaTen").value.trim(),

            NgaySinh: $("#NgaySinh").value,

            GioiTinh: $("#GioiTinh").value,

            QuocTich: $("#QuocTich").value,

            Email: $("#Email").value.trim(),

            SoDienThoai: $("#SoDienThoai").value.trim(),

            HanhLyThem: booking.baggage,

            BaoHiem: booking.insurance,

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

                            showSubmitMessage(messages[0]);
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

            // Chỉ dùng khi chưa có trang thanh toán của nhóm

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
       11. CHAT HỖ TRỢ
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

    function addChatMessage(text, isUser = false) {

        const row = document.createElement("div");

        row.className = isUser
            ? "chat-message user"
            : "chat-message";

        if (!isUser) {

            const avatar = document.createElement("span");

            avatar.className = "chat-avatar";

            avatar.innerHTML = '<i data-lucide="headset"></i>';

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

            return "Bạn có thể kiểm tra điều kiện đổi, hủy vé trong mục Chính sách hãng bay.";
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

    if (booking.promo === "BAYMOI") {

        showPromoMessage(
            "Đã áp dụng mã BAYMOI.",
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
