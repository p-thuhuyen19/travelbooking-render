@extends('layouts.app')
@section('title','Chính sách bảo mật')
@section('content')
<main class="portal-wrap portal-inner"><h1>Chính sách bảo mật</h1><p>Website đồ án lưu thông tin tài khoản, liên hệ và hành khách để thực hiện quy trình đặt vé thử nghiệm.</p><p>Mật khẩu được băm; số giấy tờ hành khách được mã hóa khi lưu. Các đơn đặt vé chỉ được truy cập từ tài khoản sở hữu hoặc phiên trình duyệt đã tạo đơn khách vãng lai.</p><p>Không nhập dữ liệu thẻ ngân hàng thật. Phiên thử local không thực hiện giao dịch thu tiền.</p><p>Bạn có thể cập nhật hồ sơ sau khi đăng nhập. Nếu cần hỗ trợ về thông tin đã cung cấp, hãy truy cập <a href="{{ route('support.index') }}">trung tâm hỗ trợ</a>.</p></main>
@endsection
