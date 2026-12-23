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
   02. THANH ĐIỀU HƯỚNG
========================================== */

const mobileMenuBtn = $("#mobileMenuBtn");
const navbarContent = $("#navbarContent");

mobileMenuBtn.addEventListener("click", () => {
    const isOpen = navbarContent.classList.toggle("open");

    mobileMenuBtn.setAttribute("aria-expanded", String(isOpen));
});

const accountBtn = $("#accountBtn");
const accountDropdown = $("#accountDropdown");

function closeAccountMenu() {
    if (!accountBtn || !accountDropdown) return;

    accountDropdown.hidden = true;
    accountBtn.setAttribute("aria-expanded", "false");
}

if (accountBtn && accountDropdown) {
    accountBtn.addEventListener("click", () => {
        accountDropdown.hidden = !accountDropdown.hidden;

        accountBtn.setAttribute(
            "aria-expanded",
            String(!accountDropdown.hidden)
        );
    });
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
                previousPage.origin === window.location.origin &&
                previousPage.href !== window.location.href;
        } catch {
            canGoBack = false;
        }
    }

    if (canGoBack) {
        window.history.back();
    } else {
        window.location.href = "/";
    }
});

/* ==========================================
   04. DANH SÁCH CÂU HỎI
========================================== */

const questions = [
    // Câu hỏi chung
    {
        service: "common",
        question: "Tôi xem và quản lý đơn đặt ở đâu?",
        answer: "Đăng nhập và mở Đơn đặt của tôi để xem chi tiết chuyến đi, vé điện tử và trạng thái thanh toán. Bạn cũng có thể tìm đơn bằng mã trong email xác nhận.",
        keywords: "tra cứu đơn đặt quản lý đơn lịch sử đặt vé mã đơn"
    },
    {
        service: "common",
        question: "Tôi có thể đổi lịch hoặc hủy đơn đã đặt không?",
        answer: "Bạn có thể kiểm tra điều kiện đổi lịch hoặc hủy vé trong phần chi tiết đơn đặt. Khả năng thay đổi, thời hạn và mức phí phụ thuộc vào chính sách của từng nhà cung cấp.",
        keywords: "đổi lịch đổi ngày hủy đơn hủy vé thay đổi chuyến"
    },
    {
        service: "common",
        question: "Khi nào tôi nhận được khoản hoàn tiền?",
        answer: "Thời gian hoàn tiền phụ thuộc vào phương thức thanh toán và ngân hàng của bạn. Nếu đã quá thời hạn được thông báo, vui lòng gửi mã đơn đặt để được hỗ trợ kiểm tra.",
        keywords: "hoàn tiền hoàn phí nhận lại tiền refund"
    },
    {
        service: "common",
        question: "Tôi cần giấy tờ gì khi sử dụng dịch vụ?",
        answer: "Bạn cần chuẩn bị vé điện tử và giấy tờ tùy thân hợp lệ có thông tin trùng khớp với thông tin đặt vé. Đối với trẻ em và hành trình quốc tế, hãy kiểm tra thêm quy định của nhà cung cấp.",
        keywords: "giấy tờ căn cước công dân hộ chiếu cccd trẻ em"
    },
    {
        service: "common",
        question: "Vì sao thanh toán của tôi chưa được xác nhận?",
        answer: "Giao dịch có thể đang trong quá trình đối soát. Bạn hãy kiểm tra trạng thái đơn đặt và lịch sử giao dịch ngân hàng. Nếu đã bị trừ tiền, không nên thanh toán lại trước khi được kiểm tra.",
        keywords: "thanh toán chuyển khoản chưa xác nhận trừ tiền giao dịch"
    },

    // Máy bay
    {
        service: "maybay",
        question: "Các loại ghế trên máy bay có gì khác nhau?",
        answer: "Các hạng ghế có thể khác nhau về không gian chỗ ngồi, hành lý, suất ăn, dịch vụ ưu tiên và điều kiện đổi hoặc hủy vé. Bạn có thể xem quyền lợi cụ thể khi lựa chọn hạng vé.",
        keywords: "máy bay ghế phổ thông thương gia hạng vé"
    },
    {
        service: "maybay",
        question: "Tôi được mang bao nhiêu hành lý khi đi máy bay?",
        answer: "Hạn mức hành lý xách tay và hành lý ký gửi phụ thuộc vào hãng hàng không và hạng vé. Vui lòng kiểm tra thông tin hành lý trên vé điện tử trước khi ra sân bay.",
        keywords: "hành lý máy bay ký gửi xách tay vali cân nặng"
    },
    {
        service: "maybay",
        question: "Tôi có thể làm thủ tục trực tuyến không?",
        answer: "Nếu hãng hàng không hỗ trợ, bạn có thể truy cập website hoặc ứng dụng của hãng và sử dụng mã đặt chỗ cùng thông tin hành khách để làm thủ tục trực tuyến.",
        keywords: "check in máy bay trực tuyến làm thủ tục online"
    },
    {
        service: "maybay",
        question: "Tôi cần có mặt tại sân bay trước bao lâu?",
        answer: "Bạn nên kiểm tra thời gian làm thủ tục được hãng hàng không thông báo và đến sân bay đủ sớm để hoàn tất thủ tục, gửi hành lý và kiểm tra an ninh.",
        keywords: "máy bay thời gian sân bay giờ khởi hành"
    },
    {
        service: "maybay",
        question: "Tôi có thể thay đổi ngày bay không?",
        answer: "Việc thay đổi ngày bay phụ thuộc vào điều kiện hạng vé và chính sách của hãng. Bạn hãy kiểm tra chi tiết vé, phí thay đổi và chênh lệch giá trước khi xác nhận.",
        keywords: "đổi chuyến bay đổi ngày bay thay đổi lịch bay"
    },

    // Xe khách
    {
        service: "xekhach",
        question: "Tôi tìm vé xe đã đặt ở đâu?",
        answer: "Bạn có thể mở Đơn đặt của tôi hoặc kiểm tra email xác nhận để xem thông tin vé xe, nhà xe, giờ khởi hành và vị trí ghế.",
        keywords: "xe khách vé xe tìm vé nhà xe"
    },
    {
        service: "xekhach",
        question: "Tôi xem địa điểm đón xe khách ở đâu?",
        answer: "Thông tin điểm đón, điểm trả, giờ khởi hành và thông tin nhà xe được hiển thị trong chi tiết vé xe khách của bạn.",
        keywords: "xe khách điểm đón điểm trả địa điểm nhà xe"
    },
    {
        service: "xekhach",
        question: "Tôi có thể mang hành lý cồng kềnh lên xe không?",
        answer: "Bạn nên liên hệ với nhà xe trước chuyến đi để xác nhận kích thước hành lý được phép mang theo và các khoản phụ phí nếu có.",
        keywords: "xe khách hành lý hàng hóa cồng kềnh"
    },
    {
        service: "xekhach",
        question: "Tôi có thể chọn ghế hoặc giường nằm không?",
        answer: "Bạn có thể chọn ghế hoặc giường còn trống trên sơ đồ chỗ ngồi trong quá trình đặt vé nếu nhà xe hỗ trợ lựa chọn vị trí.",
        keywords: "xe khách chọn ghế giường nằm vị trí ghế"
    },
    {
        service: "xekhach",
        question: "Tôi phải làm gì khi xe chưa đến điểm đón?",
        answer: "Bạn hãy kiểm tra lại thời gian và địa chỉ điểm đón, sau đó liên hệ số điện thoại nhà xe trên vé để được thông báo tình trạng chuyến đi.",
        keywords: "xe khách đến muộn trễ giờ chưa đến điểm đón"
    },

    // Tàu hỏa
    {
        service: "tauhoa",
        question: "Tôi xem số toa và số ghế ở đâu?",
        answer: "Số toa, số ghế, loại chỗ và thông tin hành trình được hiển thị trên vé tàu điện tử và trong phần chi tiết đơn đặt.",
        keywords: "tàu hỏa số toa số ghế vị trí chỗ ngồi"
    },
    {
        service: "tauhoa",
        question: "Tôi có thể đổi ngày đi tàu không?",
        answer: "Bạn cần kiểm tra điều kiện đổi vé và thời hạn áp dụng cho chuyến tàu đã đặt. Phí đổi vé có thể khác nhau tùy thời gian và loại vé.",
        keywords: "tàu hỏa đổi vé đổi ngày tàu đổi lịch"
    },
    {
        service: "tauhoa",
        question: "Tôi cần giấy tờ gì khi lên tàu?",
        answer: "Bạn cần chuẩn bị vé tàu và giấy tờ tùy thân hợp lệ trùng khớp với thông tin hành khách. Với vé ưu đãi, hãy mang theo giấy tờ chứng minh đối tượng được hưởng ưu đãi.",
        keywords: "tàu hỏa giấy tờ căn cước vé tàu"
    },
    {
        service: "tauhoa",
        question: "Tôi có thể mang xe đạp lên tàu không?",
        answer: "Bạn nên liên hệ ga khởi hành để kiểm tra dịch vụ ký gửi xe đạp, chi phí vận chuyển và thời gian tiếp nhận hành lý.",
        keywords: "tàu hỏa xe đạp ký gửi hành lý vận chuyển"
    },
    {
        service: "tauhoa",
        question: "Tôi phải làm gì nếu lỡ chuyến tàu?",
        answer: "Bạn hãy liên hệ quầy vé tại ga hoặc đơn vị bán vé để kiểm tra phương án xử lý theo điều kiện của vé đã mua.",
        keywords: "tàu hỏa lỡ chuyến trễ tàu muộn giờ"
    }
];

questions.push(...[
  {
    "service": "taxi",
    "question": "Tôi xem lại điểm đón taxi ở đâu?",
    "answer": "Mở Đơn đặt của tôi và chọn chuyến taxi để xem địa chỉ đón, điểm đến và thời gian đón đã đặt.",
    "keywords": "taxi"
  },
  {
    "service": "taxi",
    "question": "Tôi có thể thay đổi điểm đón không?",
    "answer": "Mở chi tiết chuyến và kiểm tra tùy chọn đổi điểm đón. Nếu đã có tài xế, hãy liên hệ để xác nhận địa chỉ mới và giá cước.",
    "keywords": "taxi"
  },
  {
    "service": "taxi",
    "question": "Làm sao để liên hệ với tài xế?",
    "answer": "Khi có thông tin tài xế, mở chi tiết chuyến taxi và chọn số điện thoại hiển thị để gọi.",
    "keywords": "taxi"
  },
  {
    "service": "taxi",
    "question": "Tôi phải làm gì nếu tài xế chưa đến?",
    "answer": "Kiểm tra lại giờ và điểm đón, sau đó gọi cho tài xế. Nếu không liên lạc được, gửi mã chuyến cho bộ phận hỗ trợ.",
    "keywords": "taxi"
  },
  {
    "service": "taxi",
    "question": "Vì sao giá cước thực tế khác giá dự kiến?",
    "answer": "Giá có thể thay đổi theo lộ trình, thời gian chờ hoặc phí cầu đường. Đối chiếu chi tiết cước trên hóa đơn của chuyến đi.",
    "keywords": "taxi"
  },
  {
    "service": "khachsan",
    "question": "Tôi xem giờ nhận và trả phòng ở đâu?",
    "answer": "Mở Đơn đặt của tôi, chọn khách sạn đã đặt và xem giờ nhận phòng, trả phòng trong phần thông tin lưu trú.",
    "keywords": "khách sạn"
  },
  {
    "service": "khachsan",
    "question": "Tôi có thể yêu cầu nhận phòng sớm không?",
    "answer": "Liên hệ khách sạn trước ngày đến để hỏi tình trạng phòng và phụ phí nhận phòng sớm.",
    "keywords": "khách sạn"
  },
  {
    "service": "khachsan",
    "question": "Làm sao để thay đổi ngày lưu trú?",
    "answer": "Kiểm tra điều kiện đổi ngày trong chi tiết đơn. Liên hệ khách sạn để xác nhận phòng trống và chênh lệch giá cho ngày mới.",
    "keywords": "khách sạn"
  },
  {
    "service": "khachsan",
    "question": "Tôi có thể hủy phòng miễn phí đến khi nào?",
    "answer": "Xem hạn hủy miễn phí và múi giờ trong điều kiện đặt phòng. Một số hạng phòng áp dụng phí hủy ngay khi đặt.",
    "keywords": "khách sạn"
  },
  {
    "service": "khachsan",
    "question": "Giá phòng đã bao gồm bữa sáng chưa?",
    "answer": "Xem mục quyền lợi của hạng phòng trong email xác nhận. Nếu có bữa sáng, kiểm tra số khách được áp dụng.",
    "keywords": "khách sạn"
  }
]);

const serviceNames = {
    taxi: "Câu hỏi về taxi",
    khachsan: "Câu hỏi về khách sạn",
    maybay: "Câu hỏi về máy bay",
    xekhach: "Câu hỏi về xe khách",
    tauhoa: "Câu hỏi về tàu hỏa"
};

let selectedService = "common";

/* ==========================================
   05. XỬ LÝ TIẾNG VIỆT
========================================== */

function normalizeText(text) {
    return String(text)
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .replace(/đ/g, "d")
        .replace(/[^\p{L}\p{N}\s]/gu, " ")
        .replace(/\s+/g, " ")
        .trim();
}

function findQuestions(keyword, service = selectedService) {
    const normalized = normalizeText(keyword);

    if (!normalized) {
        return questions.filter((item) => item.service === service);
    }

    const words = normalized.split(" ");

    const source = service === "common"
        ? questions
        : questions.filter((item) => item.service === service);

    return source.filter((item) => {
        const content = normalizeText(
            item.question + " " + item.answer + " " + item.keywords
        );

        return words.every((word) => content.includes(word));
    });
}

/* ==========================================
   06. HIỂN THỊ CÂU HỎI THƯỜNG GẶP
========================================== */

const faqList = $("#faqList");
const faqTitle = $("#faqTitle");
const emptyResult = $("#emptyResult");
const viewAllBtn = $("#viewAllBtn");

function renderQuestions(items, openFirst = true) {
    faqList.replaceChildren();

    emptyResult.hidden = items.length > 0;

    items.forEach((item, index) => {
        const article = document.createElement("article");
        article.className = "faq-item";

        const button = document.createElement("button");
        button.type = "button";
        button.className = "faq-question";

        const title = document.createElement("span");
        title.textContent = item.question;

        const icon = document.createElement("i");
        icon.setAttribute("data-lucide", "chevron-down");

        const answer = document.createElement("div");
        answer.className = "faq-answer";
        answer.id = "faq-answer-" + index;
        answer.textContent = item.answer;

        const isOpen = openFirst && index === 0;

        article.classList.toggle("open", isOpen);
        answer.hidden = !isOpen;

        button.setAttribute("aria-expanded", String(isOpen));
        button.setAttribute("aria-controls", answer.id);

        button.append(title, icon);
        article.append(button, answer);
        faqList.appendChild(article);

        button.addEventListener("click", () => {
            const wasOpen = article.classList.contains("open");

            // Đóng những câu hỏi khác
            faqList.querySelectorAll(".faq-item").forEach((faq) => {
                faq.classList.remove("open");

                faq.querySelector(".faq-answer").hidden = true;

                faq.querySelector(".faq-question")
                    .setAttribute("aria-expanded", "false");
            });

            // Mở câu hỏi vừa chọn
            if (!wasOpen) {
                article.classList.add("open");
                answer.hidden = false;
                button.setAttribute("aria-expanded", "true");
            }
        });
    });

    refreshIcons();
}

function updateFAQ() {
    const keyword = searchInput.value.trim();
    const results = findQuestions(keyword);

    if (keyword) {
        faqTitle.textContent = "Kết quả tìm kiếm";
    } else {
        faqTitle.textContent =
            serviceNames[selectedService] || "Câu hỏi thường gặp";
    }

    viewAllBtn.hidden =
        selectedService === "common" && keyword === "";

    renderQuestions(results);
}

/* ==========================================
   07. LỰA CHỌN PHƯƠNG TIỆN
========================================== */

const serviceButtons = $$(".service-btn");

function updateServiceButtons() {
    serviceButtons.forEach((button) => {
        const active = button.dataset.service === selectedService;

        button.classList.toggle("active", active);
        button.setAttribute("aria-pressed", String(active));
    });
}

serviceButtons.forEach((button) => {
    button.addEventListener("click", () => {
        const service = button.dataset.service;

        selectedService =
            selectedService === service ? "common" : service;

        searchInput.value = "";
        clearSearch.hidden = true;

        hideSuggestions();
        updateServiceButtons();
        updateFAQ();
    });
});

/* ==========================================
   08. TÌM KIẾM VÀ GỢI Ý
========================================== */

const searchForm = $("#searchForm");
const searchInput = $("#searchInput");
const clearSearch = $("#clearSearch");
const searchSuggestions = $("#searchSuggestions");

function hideSuggestions() {
    searchSuggestions.hidden = true;
    searchSuggestions.replaceChildren();
}

function showSuggestions() {
    const keyword = searchInput.value.trim();

    if (!keyword) {
        hideSuggestions();
        return;
    }

    const results = findQuestions(keyword).slice(0, 5);

    searchSuggestions.replaceChildren();

    if (results.length === 0) {
        hideSuggestions();
        return;
    }

    results.forEach((item) => {
        const button = document.createElement("button");
        button.type = "button";
        button.className = "suggestion-item";

        const icon = document.createElement("i");
        icon.setAttribute("data-lucide", "search");

        const label = document.createElement("span");
        label.textContent = item.question;

        button.append(icon, label);

        button.addEventListener("click", () => {
            searchInput.value = item.question;
            clearSearch.hidden = false;

            hideSuggestions();
            updateFAQ();
        });

        searchSuggestions.appendChild(button);
    });

    searchSuggestions.hidden = false;
    refreshIcons();
}

searchInput.addEventListener("input", () => {
    clearSearch.hidden = searchInput.value.length === 0;

    showSuggestions();
    updateFAQ();
});

searchInput.addEventListener("focus", () => {
    if (searchInput.value.trim()) {
        showSuggestions();
    }
});

searchForm.addEventListener("submit", (event) => {
    event.preventDefault();

    hideSuggestions();
    updateFAQ();

    if (window.innerWidth <= 768) {
        $("#faqSection").scrollIntoView({
            behavior: "smooth",
            block: "start"
        });
    }
});

clearSearch.addEventListener("click", () => {
    searchInput.value = "";
    clearSearch.hidden = true;

    hideSuggestions();
    updateFAQ();
    searchInput.focus();
});

function resetSearch() {
    selectedService = "common";
    searchInput.value = "";
    clearSearch.hidden = true;

    hideSuggestions();
    updateServiceButtons();
    updateFAQ();
}

viewAllBtn.addEventListener("click", resetSearch);

$("#resetSearchBtn").addEventListener("click", resetSearch);

document.addEventListener("click", (event) => {
    if (!event.target.closest(".search-container")) {
        hideSuggestions();
    }
});

// Điều hướng gợi ý bằng bàn phím
searchForm.parentElement.addEventListener("keydown", (event) => {
    const buttons = Array.from(
        searchSuggestions.querySelectorAll(".suggestion-item")
    );

    if (searchSuggestions.hidden || buttons.length === 0) return;

    const currentIndex = buttons.indexOf(document.activeElement);

    if (event.key === "ArrowDown") {
        event.preventDefault();

        const nextIndex = (currentIndex + 1) % buttons.length;
        buttons[nextIndex].focus();
    }

    if (event.key === "ArrowUp") {
        event.preventDefault();

        if (currentIndex <= 0) {
            searchInput.focus();
        } else {
            buttons[currentIndex - 1].focus();
        }
    }
});

// Hiển thị câu hỏi ban đầu
updateFAQ();

/* ==========================================
   09. KIỂM TRA FORM HỖ TRỢ
========================================== */

const supportForm = $("#supportForm");
const supportTopic = $("#supportTopic");
const bookingCode = $("#bookingCode");
const contactEmail = $("#contactEmail");
const supportMessage = $("#supportMessage");

function setFieldError(input, errorId, message) {
    const error = document.getElementById(errorId);

    error.textContent = message;

    input.classList.toggle("is-invalid", Boolean(message));
    input.setAttribute("aria-invalid", String(Boolean(message)));
    input.setAttribute("aria-describedby", errorId);
}

function validateSupportForm() {
    let isValid = true;

    const topic = supportTopic.value;
    const code = bookingCode.value.trim();
    const email = contactEmail.value.trim();
    const message = supportMessage.value.trim();

    // Kiểm tra chủ đề
    if (!topic) {
        setFieldError(
            supportTopic,
            "topicError",
            "Vui lòng chọn vấn đề cần hỗ trợ."
        );

        isValid = false;
    } else {
        setFieldError(supportTopic, "topicError", "");
    }

    // Kiểm tra mã đơn nếu có nhập
    if (code && !/^[a-zA-Z0-9_-]+$/.test(code)) {
        setFieldError(
            bookingCode,
            "bookingError",
            "Mã đơn chỉ được chứa chữ, số, dấu gạch ngang hoặc gạch dưới."
        );

        isValid = false;
    } else {
        setFieldError(bookingCode, "bookingError", "");
    }

    // Kiểm tra email
    if (!email) {
        setFieldError(
            contactEmail,
            "emailError",
            "Vui lòng nhập email liên hệ."
        );

        isValid = false;
    } else if (
        !contactEmail.validity.valid ||
        !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)
    ) {
        setFieldError(
            contactEmail,
            "emailError",
            "Địa chỉ email không hợp lệ."
        );

        isValid = false;
    } else {
        setFieldError(contactEmail, "emailError", "");
    }

    // Kiểm tra mô tả
    if (!message) {
        setFieldError(
            supportMessage,
            "messageError",
            "Vui lòng mô tả vấn đề cần hỗ trợ."
        );

        isValid = false;
    } else if (message.length < 5) {
        setFieldError(
            supportMessage,
            "messageError",
            "Mô tả cần có ít nhất 5 ký tự."
        );

        isValid = false;
    } else {
        setFieldError(supportMessage, "messageError", "");
    }

    if (!isValid) {
        const firstInvalid = supportForm.querySelector(".is-invalid");

        if (firstInvalid) {
            firstInvalid.focus();
        }
    }

    return isValid;
}

supportTopic.addEventListener("change", () => {
    setFieldError(supportTopic, "topicError", "");
});

bookingCode.addEventListener("input", () => {
    setFieldError(bookingCode, "bookingError", "");
});

contactEmail.addEventListener("input", () => {
    setFieldError(contactEmail, "emailError", "");
});

supportMessage.addEventListener("input", () => {
    setFieldError(supportMessage, "messageError", "");
});

/* ==========================================
   10. POPUP GỬI YÊU CẦU
========================================== */

const successPopup = $("#successPopup");
const submitBtn = $("#submitBtn");

supportForm.addEventListener("submit", (event) => {
    event.preventDefault();

    if (!validateSupportForm()) return;

    /*
     * Giai đoạn frontend:
     * Kiểm tra biểu mẫu và hiển thị popup.
     *
     * Khi tích hợp backend, thay phần này bằng
     * yêu cầu gửi dữ liệu đến Laravel Controller.
     */

    successPopup.showModal();
});

function closeSuccessPopup() {
    successPopup.close();
}

$("#closeSuccess").addEventListener("click", closeSuccessPopup);

$("#confirmSuccess").addEventListener("click", closeSuccessPopup);

successPopup.addEventListener("click", (event) => {
    const rect = successPopup.getBoundingClientRect();

    const outside =
        event.clientX < rect.left ||
        event.clientX > rect.right ||
        event.clientY < rect.top ||
        event.clientY > rect.bottom;

    if (outside) {
        closeSuccessPopup();
    }
});

successPopup.addEventListener("close", () => {
    submitBtn.focus();
});

/* ==========================================
   11. KHỞI TẠO CHAT HỖ TRỢ
========================================== */

const chatWindow = $("#chatWindow");
const chatBody = $("#chatBody");
const chatForm = $("#chatForm");
const chatInput = $("#chatInput");

const startChatBtn = $("#startChatBtn");
const minimizeChat = $("#minimizeChat");
const closeChat = $("#closeChat");
const chatFloatingBtn = $("#chatFloatingBtn");

const attachmentBtn = $("#attachmentBtn");
const chatAttachment = $("#chatAttachment");

function getCurrentTime() {
    return new Date().toLocaleTimeString("vi-VN", {
        hour: "2-digit",
        minute: "2-digit",
        hour12: false
    });
}

$("#welcomeTime").textContent = getCurrentTime();

function scrollChatToBottom() {
    chatBody.scrollTop = chatBody.scrollHeight;
}

function openChatWindow() {
    chatWindow.hidden = false;
    chatFloatingBtn.hidden = true;

    chatInput.focus();
    scrollChatToBottom();
}

function minimizeChatWindow() {
    chatWindow.hidden = true;
    chatFloatingBtn.hidden = false;
}

function closeChatWindow() {
    chatWindow.hidden = true;
    chatFloatingBtn.hidden = true;
}

startChatBtn.addEventListener("click", openChatWindow);

$("#footerSupport").addEventListener("click", openChatWindow);

chatFloatingBtn.addEventListener("click", openChatWindow);

minimizeChat.addEventListener("click", minimizeChatWindow);

closeChat.addEventListener("click", closeChatWindow);

/* ==========================================
   12. TẠO TIN NHẮN
========================================== */

function createMessage(text, sender = "bot", imageUrl = null) {
    const message = document.createElement("div");

    message.className =
        sender === "user"
            ? "message user-message"
            : "message bot-message";

    if (sender === "bot") {
        const avatar = document.createElement("span");
        avatar.className = "bot-avatar";

        const icon = document.createElement("i");
        icon.setAttribute("data-lucide", "headset");

        avatar.appendChild(icon);
        message.appendChild(avatar);
    }

    const content = document.createElement("div");
    content.className = "message-content";

    const bubble = document.createElement("div");
    bubble.className = "message-bubble";

    if (imageUrl) {
        const image = document.createElement("img");

        image.src = imageUrl;
        image.alt = "Ảnh đính kèm";
        image.className = "chat-image";

        image.addEventListener("load", scrollChatToBottom);

        bubble.appendChild(image);
    }

    const textElement = document.createElement("span");
    textElement.textContent = text;

    const time = document.createElement("span");
    time.className = "message-time";
    time.textContent = getCurrentTime();

    bubble.appendChild(textElement);
    content.append(bubble, time);
    message.appendChild(content);

    chatBody.appendChild(message);

    refreshIcons();
    scrollChatToBottom();
}

/* ==========================================
   13. TRẢ LỜI TỰ ĐỘNG
========================================== */

function getAutoReply(message) {
    const text = normalizeText(message);

    if (/^(xin chao|chao|hello|hi|alo)\b/.test(text)) {
        return "Xin chào! Bạn cần hỗ trợ về đặt vé, thanh toán, hoàn tiền hay hành trình của mình?";
    }

    if (
        text.includes("hoan tien") ||
        text.includes("hoan phi") ||
        text.includes("nhan lai tien")
    ) {
        return questions[2].answer;
    }

    if (
        text.includes("thanh toan") ||
        text.includes("tru tien") ||
        text.includes("chuyen khoan")
    ) {
        return questions[4].answer;
    }

    if (
        text.includes("huy ve") ||
        text.includes("huy don") ||
        text.includes("doi lich") ||
        text.includes("doi ve") ||
        text.includes("doi hoac huy")
    ) {
        return questions[1].answer;
    }

    if (
        text.includes("tra cuu") ||
        text.includes("don dat") ||
        text.includes("ma don")
    ) {
        return questions[0].answer;
    }

    if (
        text.includes("giay to") ||
        text.includes("cccd") ||
        text.includes("can cuoc")
    ) {
        return questions[3].answer;
    }

    if (text.includes("hanh ly")) {
        return "Quy định hành lý phụ thuộc vào phương tiện và nhà cung cấp. Bạn hãy cho biết mình đang đi máy bay, xe khách hay tàu hỏa để xem hướng dẫn phù hợp.";
    }

    if (text.includes("may bay")) {
        return "Bạn có thể chọn mục Máy bay tại phần Hỗ trợ theo dịch vụ để xem quy định hành lý, thủ tục và điều kiện thay đổi chuyến bay.";
    }

    if (text.includes("xe khach")) {
        return "Thông tin điểm đón, điểm trả, nhà xe và vị trí ghế được hiển thị trong chi tiết vé xe khách của bạn.";
    }

    if (
        text.includes("tau hoa") ||
        text.includes("ve tau")
    ) {
        return "Bạn có thể xem số toa, số ghế và thông tin hành trình trên vé tàu điện tử hoặc trong chi tiết đơn đặt.";
    }

    if (
        text.includes("tai khoan") ||
        text.includes("mat khau")
    ) {
        return "Bạn có thể vào Hồ sơ & bảo mật để cập nhật thông tin cá nhân hoặc đổi mật khẩu. Nếu quên mật khẩu, hãy sử dụng chức năng Quên mật khẩu trên trang đăng nhập.";
    }

    if (text.includes("cam on")) {
        return "Rất vui được hỗ trợ bạn. Chúc bạn có một hành trình thuận lợi!";
    }

    return "Bạn có thể mô tả cụ thể hơn vấn đề đang gặp hoặc sử dụng biểu mẫu Gửi yêu cầu hỗ trợ. Vui lòng không cung cấp mật khẩu hay mã OTP trong cuộc trò chuyện.";
}

function sendMessage(text) {
    const message = text.trim();

    if (!message) return;

    createMessage(message, "user");

    chatInput.value = "";

    window.setTimeout(() => {
        const reply = getAutoReply(message);
        createMessage(reply, "bot");
    }, 450);
}

chatForm.addEventListener("submit", (event) => {
    event.preventDefault();
    sendMessage(chatInput.value);
});

$$(".chat-options button").forEach((button) => {
    button.addEventListener("click", () => {
        const message = button.textContent.trim();

        sendMessage(message);
    });
});

/* ==========================================
   14. ĐÍNH KÈM ẢNH XEM TRƯỚC
========================================== */

attachmentBtn.addEventListener("click", () => {
    chatAttachment.click();
});

chatAttachment.addEventListener("change", () => {
    const file = chatAttachment.files[0];

    if (!file) return;

    const allowedTypes = [
        "image/jpeg",
        "image/png",
        "image/webp"
    ];

    if (!allowedTypes.includes(file.type)) {
        createMessage(
            "Vui lòng chọn hình ảnh có định dạng JPG, PNG hoặc WEBP.",
            "bot"
        );

        chatAttachment.value = "";
        return;
    }

    const maxSize = 2 * 1024 * 1024;

    if (file.size > maxSize) {
        createMessage(
            "Dung lượng ảnh không được vượt quá 2 MB.",
            "bot"
        );

        chatAttachment.value = "";
        return;
    }

    const reader = new FileReader();

    reader.addEventListener("load", () => {
        createMessage(file.name, "user", reader.result);

        window.setTimeout(() => {
            createMessage(
                "Ảnh đang được xem trước trên thiết bị của bạn. Bạn cần hỗ trợ gì về đơn này?",
                "bot"
            );
        }, 450);
    });

    reader.addEventListener("error", () => {
        createMessage(
            "Không thể đọc hình ảnh. Bạn vui lòng chọn ảnh khác.",
            "bot"
        );
    });

    reader.readAsDataURL(file);
    chatAttachment.value = "";
});

/* ==========================================
   15. ĐÓNG MENU, POPUP BẰNG PHÍM ESC
========================================== */

document.addEventListener("keydown", (event) => {
    if (event.key !== "Escape") return;

    if (successPopup.open) {
        return;
    }

    if (!searchSuggestions.hidden) {
        hideSuggestions();
        return;
    }

    if (accountDropdown && !accountDropdown.hidden) {
        closeAccountMenu();
        accountBtn.focus();
        return;
    }

    if (!chatWindow.hidden) {
        minimizeChatWindow();
        chatFloatingBtn.focus();
        return;
    }

    if (navbarContent.classList.contains("open")) {
        navbarContent.classList.remove("open");
        mobileMenuBtn.setAttribute("aria-expanded", "false");
        mobileMenuBtn.focus();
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
