{{-- Các nút đăng nhập mạng xã hội, tách riêng để dễ bảo trì và review. --}}
<div class="social-buttons" aria-label="Đăng nhập qua mạng xã hội">

    {{-- Google: lưu URL do Laravel tạo từ tên route. --}}
    {{-- Khi bấm, trình duyệt mở URL này để bắt đầu đăng nhập Google. --}}
    {{-- Không dùng data-provider để tránh bật thông báo demo cũ. --}}
    <button
        type="button"
        data-login-url="{{ route('social.google.redirect') }}"
        onclick="window.location.assign(this.dataset.loginUrl)"
    >
        <img
            src="{{ asset('assets/login/105b400e318f23ec.svg') }}"
            width="38"
            height="38"
            alt=""
        >
        <span>Google</span>
    </button>

    {{-- Facebook: lấy URL từ route Laravel đã khai báo. --}}
    {{-- Khi bấm, trình duyệt mở URL này để bắt đầu đăng nhập Facebook. --}}
    {{-- Bỏ data-provider để không kích hoạt thông báo demo cũ. --}}
    <button
        type="button"
        data-login-url="{{ route('social.facebook.redirect') }}"
        onclick="window.location.assign(this.dataset.loginUrl)"
    >
        <img
            src="{{ asset('assets/login/752fc47d90bb61cf.svg') }}"
            width="38"
            height="38"
            alt=""
        >
        <span>Facebook</span>
    </button>

</div>