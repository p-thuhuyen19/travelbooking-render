@php
    $dialogs = [
        'terms-dialog' => ['Điều kiện đặt vé', 'Kiểm tra hành trình, họ tên hành khách và tổng tiền trước khi xác nhận. Phiên bản này mô phỏng đặt vé; chưa phát hành vé hoặc giữ chỗ với nhà cung cấp.'],
        'privacy-dialog' => ['Chính sách bảo mật', 'Đơn đặt vé được lưu theo quy trình của từng trang; luồng đặt vé từ tìm chuyến lưu vào hệ thống. Không nhập thông tin thẻ, OTP hoặc tài khoản ngân hàng thật.'],
        'support-dialog' => ['Hỗ trợ TravelBooking', 'Đây là phiên bản mô phỏng hỗ trợ. Bạn có thể kiểm tra lại đơn trong mục Tra cứu đơn trên trình duyệt này; chưa có nhân viên nhận tin nhắn.'],
        'fee-dialog' => ['Phí dịch vụ', 'Phí xử lý, xác nhận đặt chỗ và gửi vé điện tử được liệt kê trong bảng giá. Tổng tiền đã bao gồm phí dịch vụ của cả hai lượt nếu đặt khứ hồi.'],
        'cvv-dialog' => ['Mã bảo mật CVV', 'Sử dụng CVV thử nghiệm 123 cho bản demo. Thông tin thẻ chỉ được kiểm tra trong trình duyệt, không gửi tới server.'],
    ];
    if (isset($ve) || request()->routeIs('chon-ghe.index','dien-thong-tin.index')) $dialogs['policy-dialog'] = [$ve['chinhSach'] ?? 'Điều kiện vé', match($dichVu ?? request()->route('phuongTien')) {
        default => 'Vui lòng kiểm tra điều kiện vé của nhà cung cấp.',
        'xe-khach' => 'Kiểm tra bến xe, giờ khởi hành và ghế đã chọn. Có mặt trước giờ xe chạy 30 phút. Điều kiện đổi, trả vé phụ thuộc loại vé và thời điểm yêu cầu.',
        'tau-hoa' => 'Kiểm tra đúng ga, ngày đi, số tàu, toa và ghế. Họ tên hành khách phải khớp giấy tờ tùy thân. Điều kiện đổi, trả vé áp dụng theo loại vé.',
        'may-bay' => 'Kiểm tra ngày bay, hành trình và họ tên hành khách. Thông tin hành lý, hoàn và đổi vé cần đối chiếu điều kiện hạng vé trước khi đặt.',
    }];
@endphp
@foreach($dialogs as $id => [$title, $description])
    <dialog class="tt-dialog" id="{{ $id }}" aria-labelledby="{{ $id }}-title">
        <div class="tt-dialog-header"><h2 id="{{ $id }}-title">{{ $title }}</h2><button type="button" data-close-dialog aria-label="Đóng"><x-payment-icon name="close"/></button></div>
        <p>{{ $description }}</p><button type="button" class="tt-pay-button" data-close-dialog>Đã hiểu</button>
    </dialog>
@endforeach
