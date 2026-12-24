<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Trung tâm hỗ trợ | TRAVELBOOKING</title>

    <!-- LOGO WEBSITE -->
    <link rel="icon" href="{{ asset('images/logoweb.png') }}">

    <!-- FONT CHỮ ARIMO -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Arimo:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <!-- CSS TRUNG TÂM HỖ TRỢ -->
    <link rel="stylesheet" href="{{ asset('css/trung-tam-ho-tro.css') }}">

    <!-- ICON LUCIDE -->
    <script defer src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>

    <!-- JAVASCRIPT TRUNG TÂM HỖ TRỢ -->
    <script defer src="{{ asset('js/trung-tam-ho-tro.js') }}"></script>
@include('partials.site-selects')
    <link rel="stylesheet" href="{{ asset('css/customer-navigation.css') }}?v={{ filemtime(public_path('css/customer-navigation.css')) }}">
</head>

<body>

    <!-- ======================================
         01. THANH ĐIỀU HƯỚNG
    ======================================= -->

    @include('partials.header')

    <!-- ======================================
         02. BANNER TRUNG TÂM HỖ TRỢ
    ======================================= -->

    <section class="page-banner">

        <!-- NÚT QUAY LẠI -->

        <button
            type="button"
            class="back-btn"
            id="backBtn"
        >
            <i data-lucide="arrow-left"></i>
            <span>Quay lại</span>
        </button>

        <!-- TIÊU ĐỀ TRANG -->

        <div class="page-container banner-content">

            <h1>Trung tâm hỗ trợ</h1>

            <p>
                Tìm câu trả lời hoặc liên hệ về đơn đặt và hành trình của bạn.
            </p>

        </div>

    </section>

    <!-- ======================================
         03. NỘI DUNG CHÍNH
    ======================================= -->

    <main class="page-container support-main">

        <!-- ==================================
             04. KHUNG TÌM KIẾM
        =================================== -->

        <section class="search-section">

            <h2>Bạn cần hỗ trợ điều gì?</h2>

            <p>
                Tìm hướng dẫn về đơn đặt, thanh toán và các dịch vụ.
            </p>

            <div class="search-container">

                <form
                    class="search-box"
                    id="searchForm"
                    role="search"
                >

                    <i data-lucide="search"></i>

                    <input
                        type="search"
                        id="searchInput"
                        placeholder="Tìm theo từ khóa: đổi lịch, hủy đơn, hoàn tiền, hành lý..."
                        autocomplete="off"
                        aria-label="Tìm kiếm câu hỏi"
                        aria-controls="searchSuggestions"
                    >

                    <!-- XÓA NỘI DUNG TÌM KIẾM -->

                    <button
                        type="button"
                        class="clear-search"
                        id="clearSearch"
                        aria-label="Xóa nội dung tìm kiếm"
                        hidden
                    >
                        <i data-lucide="x"></i>
                    </button>

                    <!-- NÚT TÌM KIẾM -->

                    <button
                        type="submit"
                        class="primary-btn search-btn"
                    >
                        Tìm kiếm
                    </button>

                </form>

                <!-- DANH SÁCH GỢI Ý TÌM KIẾM -->

                <div
                    class="search-suggestions"
                    id="searchSuggestions"
                    hidden
                ></div>

            </div>

        </section>

        <!-- ==================================
             05. HỖ TRỢ THEO DỊCH VỤ
        =================================== -->

        <section class="service-section">

            <h3>Hỗ trợ theo dịch vụ</h3>

            <div class="service-list">

                <!-- MÁY BAY -->

                <button
                    type="button"
                    class="service-btn"
                    data-service="maybay"
                    aria-pressed="false"
                >

                    <span class="service-icon">
                        <i data-lucide="plane"></i>
                    </span>

                    <span>Máy bay</span>

                </button>

                <!-- XE KHÁCH -->

                <button
                    type="button"
                    class="service-btn"
                    data-service="xekhach"
                    aria-pressed="false"
                >

                    <span class="service-icon">
                        <i data-lucide="bus-front"></i>
                    </span>

                    <span>Xe khách</span>

                </button>

                <!-- TÀU HỎA -->

                <button
                    type="button"
                    class="service-btn"
                    data-service="tauhoa"
                    aria-pressed="false"
                >

                    <span class="service-icon">
                        <i data-lucide="train-front"></i>
                    </span>

                    <span>Tàu hỏa</span>

                </button>

            </div>

        </section>

        <!-- ==================================
             06. BỐ CỤC HAI CỘT
        =================================== -->

        <div class="support-grid">

            <!-- ==============================
                 CỘT TRÁI - CÂU HỎI THƯỜNG GẶP
            =============================== -->

            <section class="faq-section" id="faqSection">

                <div class="faq-heading">

                    <h2 id="faqTitle">
                        Câu hỏi thường gặp
                    </h2>

                    <button
                        type="button"
                        class="view-all-btn"
                        id="viewAllBtn"
                        hidden
                    >
                        Xem tất cả
                    </button>

                </div>

                <!--
                    Danh sách câu hỏi được tạo bằng
                    file trung-tam-ho-tro.js
                -->

                <div class="faq-list" id="faqList"></div>

                <!-- KHÔNG TÌM THẤY KẾT QUẢ -->

                <div
                    class="empty-result"
                    id="emptyResult"
                    hidden
                >

                    <i data-lucide="search-x"></i>

                    <h3>Không tìm thấy kết quả</h3>

                    <p>
                        Hãy thử từ khóa khác hoặc gửi yêu cầu hỗ trợ.
                    </p>

                    <button
                        type="button"
                        class="outline-btn"
                        id="resetSearchBtn"
                    >
                        Xem câu hỏi thường gặp
                    </button>

                </div>

            </section>

            <!-- ==============================
                 CỘT PHẢI - GỬI YÊU CẦU HỖ TRỢ
            =============================== -->

            <section class="support-card" id="supportCard">

                <div class="card-heading">

                    <i data-lucide="message-square-text"></i>

                    <h3>Gửi yêu cầu hỗ trợ</h3>

                </div>

                <p class="card-description">
                    Điền thông tin để đội hỗ trợ phản hồi qua email.
                </p>

                <form id="supportForm" novalidate>

                    <!-- VẤN ĐỀ CẦN HỖ TRỢ -->

                    <div class="form-group">

                        <label for="supportTopic">

                            Vấn đề cần hỗ trợ

                            <span class="required">*</span>

                        </label>

                        <div class="select-wrapper">

                            <select
                                name="topic"
                                id="supportTopic"
                                required
                            >

                                <option value="">
                                    Chọn chủ đề
                                </option>

                                <option value="booking">
                                    Tra cứu đơn đặt
                                </option>

                                <option value="change">
                                    Đổi lịch hoặc hủy vé
                                </option>

                                <option value="payment">
                                    Vấn đề thanh toán
                                </option>

                                <option value="refund">
                                    Hoàn tiền
                                </option>

                                <option value="luggage">
                                    Hành lý
                                </option>

                                <option value="account">
                                    Tài khoản và bảo mật
                                </option>

                                <option value="other">
                                    Hỗ trợ khác
                                </option>

                            </select>

                            <i data-lucide="chevron-down"></i>

                        </div>

                        <small
                            class="field-error"
                            id="topicError"
                        ></small>

                    </div>

                    <!-- MÃ ĐƠN ĐẶT -->

                    <div class="form-group">

                        <label for="bookingCode">
                            Mã đơn đặt
                        </label>

                        <input
                            type="text"
                            name="booking_code"
                            id="bookingCode"
                            placeholder="Nhập mã đơn (nếu có)"
                            maxlength="50"
                            autocomplete="off"
                        >

                        <small
                            class="field-error"
                            id="bookingError"
                        ></small>

                    </div>

                    <!-- EMAIL LIÊN HỆ -->

                    <div class="form-group">

                        <label for="contactEmail">

                            Email liên hệ

                            <span class="required">*</span>

                        </label>

                        <input
                            type="email"
                            name="email"
                            id="contactEmail"
                            placeholder="Nhập email để nhận phản hồi"
                            value="{{ auth()->user()?->Email ?? auth()->user()?->email ?? '' }}"
                            autocomplete="email"
                            maxlength="150"
                            required
                        >

                        <small
                            class="field-error"
                            id="emailError"
                        ></small>

                    </div>

                    <!-- MÔ TẢ VẤN ĐỀ -->

                    <div class="form-group">

                        <label for="supportMessage">

                            Mô tả vấn đề

                            <span class="required">*</span>

                        </label>

                        <textarea
                            name="message"
                            id="supportMessage"
                            placeholder="Cho biết bạn cần hỗ trợ về việc gì..."
                            rows="3"
                            maxlength="2000"
                            required
                        ></textarea>

                        <small
                            class="field-error"
                            id="messageError"
                        ></small>

                    </div>

                    <!-- NÚT GỬI YÊU CẦU -->

                    <button
                        type="submit"
                        class="primary-btn submit-btn"
                        id="submitBtn"
                    >
                        Gửi yêu cầu
                    </button>

                    <!-- GHI CHÚ BẢO MẬT -->

                    <div class="privacy-note">

                        <i data-lucide="shield-check"></i>

                        <span>
                            Thông tin chỉ dùng để xử lý yêu cầu hỗ trợ.
                        </span>

                    </div>

                </form>

            </section>

        </div>

        <!-- ==================================
             07. KHUNG HỖ TRỢ MÀU VÀNG
        =================================== -->

        <section class="quick-support">

            <div class="quick-support-left">

                <span class="quick-support-icon">
                    <i data-lucide="headset"></i>
                </span>

                <div>

                    <h3>Cần hỗ trợ ngay cho chuyến đi?</h3>

                    <p>
                        Trò chuyện với đội hỗ trợ về đơn đặt và hành trình của bạn.
                    </p>

                </div>

            </div>

            <button
                type="button"
                class="primary-btn start-chat-btn"
                id="startChatBtn"
            >
                Bắt đầu trò chuyện
            </button>

        </section>

    </main>

    <!-- ======================================
         08. FOOTER
    ======================================= -->

    <footer class="footer page-container">

        <p>
            © 2026 TRAVELBOOKING · Đi muôn nơi, đặt thật dễ
        </p>

        <div class="footer-links">

            <a href="{{ url('/dieu-khoan-su-dung') }}">
                Điều khoản sử dụng
            </a>

            <a href="{{ url('/chinh-sach-bao-mat') }}">
                Chính sách bảo mật
            </a>

            <button type="button" id="footerSupport">
                Hỗ trợ 24/7
            </button>

        </div>

    </footer>

    <!-- ======================================
         09. POPUP GỬI YÊU CẦU THÀNH CÔNG
    ======================================= -->

    <dialog
        class="success-popup"
        id="successPopup"
        aria-labelledby="successTitle"
    >

        <!-- NÚT ĐÓNG -->

        <button
            type="button"
            class="popup-close"
            id="closeSuccess"
            aria-label="Đóng"
        >
            <i data-lucide="x"></i>
        </button>

        <!-- ICON THÀNH CÔNG -->

        <div class="success-icon">
            <i data-lucide="circle-check"></i>
        </div>

        <h2 id="successTitle">
            Gửi yêu cầu thành công!
        </h2>

        <p>
            Yêu cầu hỗ trợ đã được kiểm tra hợp lệ.
        </p>

        <p class="success-description">
            Đây là bản thử nghiệm. Yêu cầu chưa được gửi đến hệ thống hỗ trợ.
        </p>

        <button
            type="button"
            class="primary-btn success-btn"
            id="confirmSuccess"
        >
            Đã hiểu
        </button>

    </dialog>

    <!-- ======================================
         10. KHUNG CHAT HỖ TRỢ
    ======================================= -->

    <aside
        class="chat-window"
        id="chatWindow"
        aria-label="Hỗ trợ TravelBooking"
        hidden
    >

        <!-- THANH TIÊU ĐỀ CHAT -->

        <div class="chat-header">

            <div class="chat-header-info">

                <span class="chat-header-icon">
                    <i data-lucide="headset"></i>
                </span>

                <div>

                    <h3>Hỗ trợ TRAVELBOOKING</h3>

                    <span class="chat-status">

                        <span class="status-dot"></span>

                        Trợ lý tự động · Trực tuyến

                    </span>

                </div>

            </div>

            <!-- THU NHỎ VÀ ĐÓNG -->

            <div class="chat-header-actions">

                <button
                    type="button"
                    id="minimizeChat"
                    aria-label="Thu nhỏ"
                    title="Thu nhỏ"
                >
                    <i data-lucide="minus"></i>
                </button>

                <button
                    type="button"
                    id="closeChat"
                    aria-label="Đóng trò chuyện"
                    title="Đóng trò chuyện"
                >
                    <i data-lucide="x"></i>
                </button>

            </div>

        </div>

        <!-- NỘI DUNG CUỘC TRÒ CHUYỆN -->

        <div
            class="chat-body"
            id="chatBody"
            role="log"
            aria-live="polite"
        >

            <div class="chat-date">
                <span>Hôm nay</span>
            </div>

            <!-- TIN NHẮN CHÀO MỪNG -->

            <div class="message bot-message">

                <span class="bot-avatar">
                    <i data-lucide="headset"></i>
                </span>

                <div class="message-content">

                    <div class="message-bubble">Xin chào! Mình có thể hỗ trợ gì cho bạn hôm nay?</div>

                    <span
                        class="message-time"
                        id="welcomeTime"
                    ></span>

                </div>

            </div>

            <!-- CÁC LỰA CHỌN NHANH -->

            <div class="chat-options">

                <button type="button" data-chat="booking">
                    Tra cứu đơn đặt
                </button>

                <button type="button" data-chat="change">
                    Đổi hoặc hủy vé
                </button>

                <button type="button" data-chat="payment">
                    Vấn đề thanh toán
                </button>

                <button type="button" data-chat="other">
                    Hỗ trợ khác
                </button>

            </div>

        </div>

        <!-- ==================================
             11. THANH NHẬP TIN NHẮN
        =================================== -->

        <form class="chat-input-area" id="chatForm">

            <!-- CHỌN ẢNH -->

            <input
                type="file"
                id="chatAttachment"
                accept="image/png,image/jpeg,image/webp"
                hidden
            >

            <button
                type="button"
                class="attachment-btn"
                id="attachmentBtn"
                aria-label="Đính kèm ảnh"
                title="Đính kèm ảnh"
            >
                <i data-lucide="paperclip"></i>
            </button>

            <!-- NHẬP TIN NHẮN -->

            <input
                type="text"
                id="chatInput"
                placeholder="Nhập tin nhắn..."
                autocomplete="off"
                maxlength="1000"
                aria-label="Nhập tin nhắn"
            >

            <!-- GỬI TIN NHẮN -->

            <button
                type="submit"
                class="send-chat-btn"
                aria-label="Gửi tin nhắn"
                title="Gửi tin nhắn"
            >
                <i data-lucide="send"></i>
            </button>

        </form>

    </aside>

    <!-- ======================================
         12. NÚT MỞ LẠI CHAT KHI THU NHỎ
    ======================================= -->
<!-- Nút mở chat & nhúng khung chat ở trung tâm hỗ trợ -->
    <button
        type="button"
        class="chat-floating-btn"
        id="chatFloatingBtn"
        aria-label="Mở lại trò chuyện"
        title="Mở lại trò chuyện"
        hidden
    >
        <i data-lucide="headset"></i>
    </button>

@include('chatbot')
</body>
</html>