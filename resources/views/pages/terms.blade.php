@extends('layouts.app')
@section('title','Điều khoản sử dụng')
@section('content')
<main class="portal-wrap portal-inner"><h1>Điều khoản sử dụng</h1><p>TRAVELBOOKING hiện là website đồ án dùng để thử nghiệm quy trình đặt vé.</p><h2>Đặt và giữ ghế</h2><p>Chuyến, số ghế và giá được kiểm tra tại server. Ghế được giữ 10 phút từ lúc chọn ghế đầu tiên và được giữ thêm khi mở mã thanh toán, tối đa 30 phút. Vui lòng nhập thông tin hành khách đúng giấy tờ.</p><h2>Thanh toán và hủy đơn</h2><p>Thanh toán hiện là giao dịch thử local, không thu tiền và không phát hành vé sử dụng với nhà vận chuyển thật. Có thể hủy đơn chưa thanh toán; đơn đã xác nhận chưa hỗ trợ hoàn tiền tự động.</p><p><a href="{{ route('support.index') }}">Liên hệ hỗ trợ</a> · <a href="{{ route('home') }}">Về trang chủ</a></p></main>
@endsection
