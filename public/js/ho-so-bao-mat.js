"use strict";

/* ==========================================
   01. KHỞI TẠO
========================================== */

const $ = (selector) => document.querySelector(selector);
const $$ = (selector) => document.querySelectorAll(selector);

function refreshIcons() {
    if (window.lucide) {
        window.lucide.createIcons();
    }
}

refreshIcons();

/* ==========================================
   02. NAVBAR VÀ MENU TÀI KHOẢN
========================================== */

const mobileMenuBtn = $("#mobileMenuBtn");
const navbarContent = $("#navbarContent");
const accountBtn = $("#accountBtn");
const accountDropdown = $("#accountDropdown");

mobileMenuBtn.addEventListener("click", () => {
    const isOpen = navbarContent.classList.toggle("open");

    mobileMenuBtn.setAttribute("aria-expanded", String(isOpen));
});

accountBtn.addEventListener("click", () => {
    accountDropdown.hidden = !accountDropdown.hidden;

    accountBtn.setAttribute(
        "aria-expanded",
        String(!accountDropdown.hidden)
    );
});

function closeAccountMenu() {
    accountDropdown.hidden = true;
    accountBtn.setAttribute("aria-expanded", "false");
}

document.addEventListener("click", (event) => {
    if (!event.target.closest(".account-menu")) {
        closeAccountMenu();
    }

    if (!event.target.closest(".navbar")) {
        navbarContent.classList.remove("open");
        mobileMenuBtn.setAttribute("aria-expanded", "false");
    }
});

/* ==========================================
   03. NÚT QUAY LẠI
========================================== */

$("#backBtn").addEventListener("click", () => {
    let canGoBack = false;

    if (document.referrer) {
        try {
            const previousPage = new URL(document.referrer);

            canGoBack =
                previousPage.origin === location.origin &&
                previousPage.href !== location.href;

        } catch {
            canGoBack = false;
        }
    }

    if (canGoBack) {
        history.back();
    } else {
        location.href = "/";
    }
});

/* ==========================================
   04. ĐÓNG MỞ POPUP
========================================== */

function openModal(id) {
    const modal = document.getElementById(id);

    if (!modal || modal.open) return;

    closeAccountMenu();
    modal.showModal();
}

function closeModal(modal) {
    if (modal && modal.open) {
        modal.close();
    }
}

$$("[data-open]").forEach((button) => {
    button.addEventListener("click", () => {
        openModal(button.dataset.open);
    });
});

$$("[data-close]").forEach((button) => {
    button.addEventListener("click", () => {
        closeModal(button.closest("dialog"));
    });
});

$$(".modal").forEach((modal) => {
    modal.addEventListener("click", (event) => {
        const rect = modal.getBoundingClientRect();

        const outside =
            event.clientX < rect.left ||
            event.clientX > rect.right ||
            event.clientY < rect.top ||
            event.clientY > rect.bottom;

        if (event.target === modal && outside) {
            modal.close();
        }
    });
});

document.addEventListener("keydown", (event) => {
    if (event.key !== "Escape") return;

    if ($("dialog[open]")) return;

    closeAccountMenu();
    hideCountries();

    navbarContent.classList.remove("open");
    mobileMenuBtn.setAttribute("aria-expanded", "false");
});

/* ==========================================
   05. DỮ LIỆU HỒ SƠ
========================================== */

const profileForm = $("#profileForm");

const fullName = $("#fullName");
const birthDate = $("#birthDate");
const email = $("#email");
const phone = $("#phone");
const gender = $("#gender");
const country = $("#country");

const saveBtn = $("#saveBtn");
const undoBtn = $("#undoBtn");
const saveStatus = $("#saveStatus");

const profileFields = {
    HoTen: fullName,
    NgaySinh: birthDate,
    Email: email,
    SoDienThoai: phone,
    GioiTinh: gender,
    QuocTich: country
};

let isSaving = false;
let statusTimer;

function getProfileData() {
    return {
        HoTen: fullName.value.trim(),
        NgaySinh: birthDate.value,
        Email: email.value.trim(),
        SoDienThoai: phone.value.trim(),
        GioiTinh: gender.value,
        QuocTich: country.value.trim()
    };
}

let originalData = getProfileData();

function updateSaveButton() {
    const currentData = getProfileData();

    const hasChanges = Object.keys(originalData).some((key) => {
        return currentData[key] !== originalData[key];
    });

    saveBtn.disabled = !hasChanges || isSaving;
    undoBtn.hidden = !hasChanges;
    undoBtn.disabled = isSaving;
}

function showSaveStatus(message, error = false) {
    clearTimeout(statusTimer);

    saveStatus.textContent = message;
    saveStatus.classList.toggle("error", error);

    if (!error) {
        statusTimer = setTimeout(() => {
            saveStatus.textContent = "";
        }, 3000);
    }
}

function setProfileError(key, message = "") {
    const error = document.querySelector(`[data-error="${key}"]`);
    const input = profileFields[key];

    if (!error || !input) return;

    error.textContent = message;

    const box = input.closest(".input-box") ||
        input.parentElement.querySelector(".input-box");

    if (box) {
        box.classList.toggle("invalid", Boolean(message));
    }

    input.setAttribute("aria-invalid", String(Boolean(message)));
}

function clearProfileErrors() {
    Object.keys(profileFields).forEach((key) => {
        setProfileError(key);
    });
}

function restoreProfile(data) {
    Object.entries(profileFields).forEach(([key, input]) => {
        input.value = data[key] ?? "";
    });

    updateBirthDateText();
    clearProfileErrors();
    updateSaveButton();
}

Object.entries(profileFields).forEach(([key, input]) => {
    input.addEventListener("input", () => {
        setProfileError(key);
        updateSaveButton();
        saveStatus.textContent = "";
    });

    input.addEventListener("change", () => {
        setProfileError(key);
        updateSaveButton();
    });
});

phone.addEventListener("input", () => {
    phone.value = phone.value.replace(/\D/g, "").slice(0, 10);
    updateSaveButton();
});

undoBtn.addEventListener("click", () => {
    restoreProfile(originalData);
    hideCountries();
    saveStatus.textContent = "";
});

/* ==========================================
   06. KIỂM TRA VÀ LƯU HỒ SƠ
========================================== */

function validateProfile() {
    clearProfileErrors();

    const data = getProfileData();
    let valid = true;

    if (!data.HoTen) {
        setProfileError("HoTen", "Vui lòng nhập họ và tên.");
        valid = false;
    }

    if (data.HoTen && !/^\p{L}[\p{L}\p{M}]*(?:[ '’\-]\p{L}[\p{L}\p{M}]*)*$/u.test(data.HoTen)) {
        setProfileError("HoTen", "Họ tên chỉ gồm chữ, khoảng trắng, dấu nối và dấu nháy.");
        valid = false;
    }

    if (data.HoTen.length > 100) {
        setProfileError("HoTen", "Họ và tên tối đa 100 ký tự.");
        valid = false;
    }

    if (
        data.SoDienThoai &&
        !/^0[35789][0-9]{8}$/.test(data.SoDienThoai)
    ) {
        setProfileError(
            "SoDienThoai",
            "Nhập 10 chữ số với đầu 03, 05, 07, 08 hoặc 09."
        );

        valid = false;
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.Email)) {
        setProfileError("Email", "Email không hợp lệ.");
        valid = false;
    }

    if (data.QuocTich.length > 50) {
        setProfileError("QuocTich", "Quốc tịch tối đa 50 ký tự.");
        valid = false;
    }

    return valid;
}

profileForm.addEventListener("submit", async (event) => {
    event.preventDefault();

    if (isSaving || saveBtn.disabled) return;
    if (!validateProfile()) return;

    const submittedData = getProfileData();

    isSaving = true;
    updateSaveButton();

    saveBtn.textContent = "Đang lưu...";
    saveStatus.textContent = "";

    try {
        const response = await fetch(profileForm.action, {
            method: "POST",
            headers: {
                "Accept": "application/json",
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').content
            },
            body: JSON.stringify(submittedData)
        });

        if (response.status === 419) {
            showSaveStatus(
                "Phiên làm việc đã hết hạn. Vui lòng tải lại trang.",
                true
            );

            return;
        }

        const result = await response.json();

        if (response.status === 422) {
            Object.entries(result.errors || {}).forEach(([key, errors]) => {
                setProfileError(key, errors[0]);
            });

            return;
        }

        if (!response.ok || !result.success) {
            throw new Error("Không thể lưu hồ sơ.");
        }

        originalData = {};

        Object.keys(profileFields).forEach((key) => {
            originalData[key] = result.data[key] ?? "";
        });

        // Cập nhật tên trên navbar và sidebar
        $$(".js-customer-name").forEach((element) => {
            element.textContent = originalData.HoTen;
        });

        showSaveStatus("Đã lưu hồ sơ vào hệ thống.");

    } catch {
        showSaveStatus(
            "Không thể lưu thay đổi. Vui lòng thử lại.",
            true
        );

    } finally {
        isSaving = false;

        saveBtn.innerHTML = `
            <i data-lucide="save"></i>
            Lưu thay đổi
        `;

        refreshIcons();
        updateSaveButton();
    }
});

/* ==========================================
   08. POPUP NGÀY SINH
========================================== */

const birthdayModal = $("#birthdayModal");
const calendarMonth = $("#calendarMonth");
const calendarYear = $("#calendarYear");
const calendarDays = $("#calendarDays");

const previousMonth = $("#previousMonth");
const nextMonth = $("#nextMonth");
const confirmBirthday = $("#confirmBirthday");

const today = new Date();
today.setHours(0, 0, 0, 0);

let selectedDate = null;
let displayedMonth = today.getMonth();
let displayedYear = today.getFullYear();

function padNumber(value) {
    return String(value).padStart(2, "0");
}

function formatDateForInput(date) {
    return [
        date.getFullYear(),
        padNumber(date.getMonth() + 1),
        padNumber(date.getDate())
    ].join("-");
}

function updateBirthDateText() {
    const text = $("#birthDateText");

    if (!birthDate.value) {
        text.textContent = "Chưa cập nhật";
        text.style.color = "#768ca4";
        return;
    }

    const [year, month, day] = birthDate.value.split("-");

    text.textContent = `${day}/${month}/${year}`;
    text.style.color = "";
}

// Danh sách tháng
for (let month = 0; month < 12; month++) {
    const option = document.createElement("option");

    option.value = month;
    option.textContent = `Tháng ${padNumber(month + 1)}`;

    calendarMonth.appendChild(option);
}

// Danh sách năm
for (let year = today.getFullYear(); year >= 1900; year--) {
    const option = document.createElement("option");

    option.value = year;
    option.textContent = year;

    calendarYear.appendChild(option);
}

function renderCalendar() {
    calendarMonth.value = displayedMonth;
    calendarYear.value = displayedYear;

    calendarDays.replaceChildren();

    const firstDay = new Date(displayedYear, displayedMonth, 1);

    const totalDays = new Date(
        displayedYear,
        displayedMonth + 1,
        0
    ).getDate();

    // Thứ hai là ngày đầu tuần
    const startIndex = (firstDay.getDay() + 6) % 7;

    for (let i = 0; i < startIndex; i++) {
        const empty = document.createElement("span");
        calendarDays.appendChild(empty);
    }

    for (let day = 1; day <= totalDays; day++) {
        const date = new Date(displayedYear, displayedMonth, day);

        const button = document.createElement("button");

        button.type = "button";
        button.className = "calendar-day";
        button.textContent = day;

        button.setAttribute(
            "aria-label",
            `${day}/${displayedMonth + 1}/${displayedYear}`
        );

        button.disabled = date > today;

        const isSelected =
            selectedDate &&
            formatDateForInput(date) === formatDateForInput(selectedDate);

        button.classList.toggle("selected", Boolean(isSelected));

        button.setAttribute("aria-pressed", String(Boolean(isSelected)));

        if (date.getTime() === today.getTime()) {
            button.classList.add("today");
        }

        button.addEventListener("click", () => {
            selectedDate = date;
            renderCalendar();
        });

        calendarDays.appendChild(button);
    }

    previousMonth.disabled =
        displayedYear === 1900 && displayedMonth === 0;

    nextMonth.disabled =
        new Date(displayedYear, displayedMonth + 1, 1) > today;

    confirmBirthday.disabled =
        !selectedDate ||
        selectedDate > today ||
        selectedDate.getMonth() !== displayedMonth ||
        selectedDate.getFullYear() !== displayedYear;

    Array.from(calendarMonth.options).forEach((option) => {
        option.disabled =
            displayedYear === today.getFullYear() &&
            Number(option.value) > today.getMonth();
    });
}

function changeCalendarView(year, month) {
    const date = new Date(year, month, 1);

    if (date.getFullYear() < 1900 || date > today) return;

    displayedYear = date.getFullYear();
    displayedMonth = date.getMonth();

    renderCalendar();
}

$("#birthdayBtn").addEventListener("click", () => {
    if (birthDate.value) {
        const [year, month, day] = birthDate.value
            .split("-")
            .map(Number);

        selectedDate = new Date(year, month - 1, day);

        displayedYear = year;
        displayedMonth = month - 1;

    } else {
        selectedDate = null;
        displayedYear = today.getFullYear() - 20;
        displayedMonth = today.getMonth();
    }

    renderCalendar();
    openModal("birthdayModal");
});

previousMonth.addEventListener("click", () => {
    changeCalendarView(displayedYear, displayedMonth - 1);
});

nextMonth.addEventListener("click", () => {
    changeCalendarView(displayedYear, displayedMonth + 1);
});

calendarMonth.addEventListener("change", () => {
    changeCalendarView(displayedYear, Number(calendarMonth.value));
});

calendarYear.addEventListener("change", () => {
    const year = Number(calendarYear.value);

    const month = year === today.getFullYear()
        ? Math.min(displayedMonth, today.getMonth())
        : displayedMonth;

    changeCalendarView(year, month);
});

confirmBirthday.addEventListener("click", () => {
    if (!selectedDate || selectedDate > today) return;

    birthDate.value = formatDateForInput(selectedDate);

    updateBirthDateText();
    setProfileError("NgaySinh");
    updateSaveButton();

    birthdayModal.close();
});

updateBirthDateText();

/* ==========================================
   09. QUỐC TỊCH - NHẬP VÀ GỢI Ý
========================================== */

const countryList = $("#countryList");
const countryToggle = $("#countryToggle");

const countryCodes = `
    VN US GB FR DE JP KR CN TH SG
    MY ID PH LA KH MM AU CA IN NZ
    AF AL DZ AD AO AG AR AM AT AZ
    BS BH BD BB BY BE BZ BJ BT BO
    BA BW BR BN BG BF BI CV CM CF
    TD CL CO KM CG CD CR CI HR CU
    CY CZ DK DJ DM DO EC EG SV GQ
    ER EE SZ ET FJ FI GA GM GE GH
    GR GD GT GN GW GY HT HN HU IS
    IR IQ IE IL IT JM JO KZ KE KI
    KP KW KG LV LB LS LR LY LI LT
    LU MG MW MV ML MT MH MR MU MX
    FM MD MC MN ME MA MZ NA NR NP
    NL NI NE NG MK NO OM PK PW PA
    PG PY PE PL PT QA RO RU RW KN
    LC VC WS SM ST SA SN RS SC SL
    SK SI SB SO ZA SS ES LK SD SR
    SE CH SY TJ TZ TL TG TO TT TN
    TR TM TV UG UA AE UY UZ VU VA
    VE YE ZM ZW PS TW HK MO
`.trim().split(/\s+/);

const regionNames = new Intl.DisplayNames(
    ["vi"],
    { type: "region" }
);

const countries = [...new Set(
    countryCodes.map((code) => regionNames.of(code))
)];

let highlightedCountry = -1;

function normalizeText(value) {
    return String(value)
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .replace(/đ/g, "d")
        .trim();
}

function hideCountries() {
    countryList.hidden = true;
    country.setAttribute("aria-expanded", "false");
    highlightedCountry = -1;
}

function selectCountry(value) {
    country.value = value;

    setProfileError("QuocTich");
    updateSaveButton();
    hideCountries();
}

function renderCountries(keyword = "") {
    const search = normalizeText(keyword);

    const filtered = countries.filter((name) => {
        return normalizeText(name).includes(search);
    });

    countryList.replaceChildren();
    highlightedCountry = -1;

    if (filtered.length === 0) {
        const message = document.createElement("div");

        message.className = "country-empty";
        message.textContent = "Không tìm thấy quốc tịch phù hợp.";

        countryList.appendChild(message);
    }

    filtered.forEach((name) => {
        const button = document.createElement("button");

        button.type = "button";
        button.className = "country-option";
        button.setAttribute("role", "option");

        const label = document.createElement("span");
        label.textContent = name;

        button.appendChild(label);

        const selected = name === country.value;

        button.setAttribute("aria-selected", String(selected));

        if (selected) {
            button.classList.add("selected");

            const icon = document.createElement("i");
            icon.setAttribute("data-lucide", "check");

            button.appendChild(icon);
        }

        button.addEventListener("click", () => {
            selectCountry(name);
        });

        countryList.appendChild(button);
    });

    countryList.hidden = false;
    country.setAttribute("aria-expanded", "true");

    refreshIcons();
}

country.addEventListener("focus", () => {
    renderCountries();
});

country.addEventListener("input", () => {
    renderCountries(country.value);
});

countryToggle.addEventListener("click", () => {
    if (countryList.hidden) {
        renderCountries();
    } else {
        hideCountries();
    }
});

country.addEventListener("keydown", (event) => {
    if (countryList.hidden) return;

    const options = Array.from(
        countryList.querySelectorAll(".country-option")
    );

    if (event.key === "Escape") {
        hideCountries();
        return;
    }

    if (!options.length) return;

    if (event.key === "ArrowDown") {
        event.preventDefault();

        highlightedCountry =
            (highlightedCountry + 1) % options.length;

    } else if (event.key === "ArrowUp") {
        event.preventDefault();

        highlightedCountry =
            highlightedCountry <= 0
                ? options.length - 1
                : highlightedCountry - 1;

    } else if (event.key === "Enter" && highlightedCountry >= 0) {
        event.preventDefault();

        options[highlightedCountry].click();
        return;

    } else {
        return;
    }

    options.forEach((option, index) => {
        option.classList.toggle(
            "highlighted",
            index === highlightedCountry
        );
    });

    options[highlightedCountry].scrollIntoView({
        block: "nearest"
    });
});

document.addEventListener("click", (event) => {
    if (!event.target.closest(".country-group")) {
        hideCountries();
    }
});

$(".country-group").addEventListener("focusout", (event) => {
    if (!event.currentTarget.contains(event.relatedTarget)) {
        hideCountries();
    }
});

/* ==========================================
   10. POPUP CẬP NHẬT EMAIL
========================================== */

const emailModal = $("#emailModal");
const emailForm = $("#emailForm");
const newEmail = $("#newEmail");
const emailOtp = $("#emailOtp");
const sendOtpBtn = $("#sendOtpBtn");

let otpTimer = null;
let otpAddress = "";
let otpExpiration = 0;

// Mã mô phỏng phục vụ giao diện local
const demoOtp = "123456";

$("#editEmailBtn").addEventListener("click", () => {
    emailForm.reset();

    $("#newEmailError").textContent = "";
    $("#otpError").textContent = "";

    openModal("emailModal");
    newEmail.focus();
});

function validateNewEmail() {
    const value = newEmail.value.trim();

    $("#newEmailError").textContent = "";

    if (!value) {
        $("#newEmailError").textContent =
            "Vui lòng nhập địa chỉ email mới.";

        return false;
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
        $("#newEmailError").textContent =
            "Địa chỉ email không hợp lệ.";

        return false;
    }

    if (value.toLowerCase() === email.value.toLowerCase()) {
        $("#newEmailError").textContent =
            "Email mới phải khác email hiện tại.";

        return false;
    }

    return true;
}

function resetOtpTimer() {
    clearInterval(otpTimer);

    sendOtpBtn.disabled = false;
    sendOtpBtn.textContent = "Gửi mã";
}

sendOtpBtn.addEventListener("click", () => {
    if (!validateNewEmail()) return;

    resetOtpTimer();

    otpAddress = newEmail.value.trim().toLowerCase();
    otpExpiration = Date.now() + 5 * 60 * 1000;

    $("#otpError").textContent = "";

    $("#otpNote").textContent =
        "Mã thử nghiệm: 123456. Chưa gửi email thật.";

    let seconds = 30;

    sendOtpBtn.disabled = true;
    sendOtpBtn.textContent = `${seconds}s`;

    otpTimer = setInterval(() => {
        seconds--;

        if (seconds <= 0) {
            resetOtpTimer();
            sendOtpBtn.textContent = "Gửi lại";
            return;
        }

        sendOtpBtn.textContent = `${seconds}s`;

    }, 1000);

    emailOtp.focus();
});

newEmail.addEventListener("input", () => {
    $("#newEmailError").textContent = "";

    if (otpAddress && newEmail.value.trim().toLowerCase() !== otpAddress) {
        otpAddress = "";
        otpExpiration = 0;

        resetOtpTimer();

        $("#otpNote").textContent =
            "Vui lòng gửi mã cho địa chỉ email mới.";
    }
});

emailOtp.addEventListener("input", () => {
    emailOtp.value = emailOtp.value.replace(/\D/g, "").slice(0, 6);

    $("#otpError").textContent = "";
});

emailForm.addEventListener("submit", (event) => {
    event.preventDefault();

    if (!validateNewEmail()) return;

    const address = newEmail.value.trim().toLowerCase();

    if (!otpAddress || address !== otpAddress) {
        $("#otpError").textContent =
            "Vui lòng nhấn Gửi mã trước.";

        return;
    }

    if (Date.now() >= otpExpiration) {
        $("#otpError").textContent =
            "Mã đã hết hạn. Vui lòng gửi lại mã.";

        return;
    }

    if (emailOtp.value !== demoOtp) {
        $("#otpError").textContent =
            "Mã xác thực không chính xác.";

        return;
    }

    email.value = newEmail.value.trim();

    setProfileError("Email");
    updateSaveButton();

    emailModal.close();
});

emailModal.addEventListener("close", () => {
    resetOtpTimer();

    otpAddress = "";
    otpExpiration = 0;

    emailForm.reset();

    $("#otpNote").textContent =
        "Chọn email mới để nhận mã xác thực.";
});

/* ==========================================
   11. HIỆN VÀ ẨN MẬT KHẨU
========================================== */

const passwordModal = $("#passwordModal");
const passwordForm = $("#passwordForm");

const currentPassword = $("#currentPassword");
const newPassword = $("#newPassword");
const confirmPassword = $("#confirmPassword");

$$(".password-toggle").forEach((button) => {
    button.addEventListener("click", () => {
        const input = document.getElementById(button.dataset.target);

        const visible = input.type === "text";

        input.type = visible ? "password" : "text";

        button.innerHTML = visible
            ? '<i data-lucide="eye"></i>'
            : '<i data-lucide="eye-off"></i>';

        button.setAttribute(
            "aria-label",
            visible ? "Hiện mật khẩu" : "Ẩn mật khẩu"
        );

        refreshIcons();
    });
});

/* ==========================================
   12. KIỂM TRA ĐỔI MẬT KHẨU
========================================== */

function checkPasswordRules() {
    const password = newPassword.value;

    const lengthValid =
        password.length >= 8 && password.length <= 16;

    const characterValid =
        /[A-Z]/.test(password) && /[0-9]/.test(password);

    $("#lengthRule").classList.toggle("valid", lengthValid);

    $("#characterRule").classList.toggle("valid", characterValid);

    return lengthValid && characterValid;
}

newPassword.addEventListener("input", () => {
    checkPasswordRules();
    $("#newPasswordError").textContent = "";
});

currentPassword.addEventListener("input", () => {
    $("#currentPasswordError").textContent = "";
});

confirmPassword.addEventListener("input", () => {
    $("#confirmPasswordError").textContent = "";
});

passwordForm.addEventListener("submit", (event) => {
    event.preventDefault();

    let valid = true;

    $("#currentPasswordError").textContent = "";
    $("#newPasswordError").textContent = "";
    $("#confirmPasswordError").textContent = "";

    if (!currentPassword.value) {
        $("#currentPasswordError").textContent =
            "Vui lòng nhập mật khẩu hiện tại.";

        valid = false;
    }

    if (!checkPasswordRules()) {
        $("#newPasswordError").textContent =
            "Mật khẩu cần 8–16 ký tự, có chữ hoa và chữ số.";

        valid = false;

    } else if (currentPassword.value === newPassword.value) {
        $("#newPasswordError").textContent =
            "Mật khẩu mới phải khác mật khẩu hiện tại.";

        valid = false;
    }

    if (!confirmPassword.value) {
        $("#confirmPasswordError").textContent =
            "Vui lòng xác nhận mật khẩu mới.";

        valid = false;

    } else if (newPassword.value !== confirmPassword.value) {
        $("#confirmPasswordError").textContent =
            "Mật khẩu xác nhận không trùng khớp.";

        valid = false;
    }

    if (!valid) return;

    // Chỉ mô phỏng kiểm tra giao diện
    // Không lưu mật khẩu vào trình duyệt hoặc database

    passwordForm.reset();
    checkPasswordRules();

    $("#passwordNote").textContent =
        "Định dạng hợp lệ. Mật khẩu thật chưa được thay đổi.";
});

passwordModal.addEventListener("close", () => {
    passwordForm.reset();

    $("#currentPasswordError").textContent = "";
    $("#newPasswordError").textContent = "";
    $("#confirmPasswordError").textContent = "";

    $("#passwordNote").textContent =
        "Nhập mật khẩu hiện tại để đổi mật khẩu tài khoản.";

    $$(".password-toggle").forEach((button) => {
        const input = document.getElementById(button.dataset.target);

        input.type = "password";

        button.innerHTML = '<i data-lucide="eye"></i>';

        button.setAttribute("aria-label", "Hiện mật khẩu");
    });

    checkPasswordRules();
    refreshIcons();
});

/* ==========================================
   13. QUẢN LÝ THIẾT BỊ
========================================== */

// Thiết bị minh họa theo Figma
let devices = [
    {
        id: 1,
        icon: "smartphone",
        name: "iPhone · Safari",
        location: "TP. Hồ Chí Minh, Việt Nam",
        time: "Hoạt động 2 giờ trước"
    },
    {
        id: 2,
        icon: "laptop",
        name: "macOS · Chrome",
        location: "Đà Nẵng, Việt Nam",
        time: "Hoạt động 3 ngày trước"
    }
];

function renderDevices() {
    const deviceList = $("#deviceList");

    deviceList.replaceChildren();

    $("#otherDeviceTitle").textContent =
        `Các thiết bị khác (${devices.length})`;

    $("#logoutAllDevices").disabled = devices.length === 0;

    if (devices.length === 0) {
        const empty = document.createElement("p");

        empty.className = "empty-device";
        empty.textContent = "Không có thiết bị khác đang đăng nhập.";

        deviceList.appendChild(empty);
        return;
    }

    devices.forEach((device) => {
        const item = document.createElement("div");
        item.className = "device-item";

        const icon = document.createElement("i");
        icon.setAttribute("data-lucide", device.icon);

        const info = document.createElement("div");
        info.className = "device-info";

        const name = document.createElement("strong");
        name.textContent = device.name;

        const location = document.createElement("span");
        location.textContent = device.location;

        const time = document.createElement("span");
        time.textContent = device.time;

        info.append(name, location, time);

        const logoutBtn = document.createElement("button");

        logoutBtn.type = "button";
        logoutBtn.className = "device-logout";
        logoutBtn.textContent = "Đăng xuất";

        logoutBtn.addEventListener("click", () => {
            devices = devices.filter((item) => item.id !== device.id);

            renderDevices();
        });

        item.append(icon, info, logoutBtn);
        deviceList.appendChild(item);
    });

    refreshIcons();
}

$("#logoutAllDevices").addEventListener("click", () => {
    devices = [];
    renderDevices();
});

/* ==========================================
   14. KHỞI TẠO TRANG
========================================== */

renderDevices();
updateSaveButton();
refreshIcons();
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

birthDate.addEventListener('change', () => { updateBirthDateText(); setProfileError('NgaySinh'); updateSaveButton(); });
