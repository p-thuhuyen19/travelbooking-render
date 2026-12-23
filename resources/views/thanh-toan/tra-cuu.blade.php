@extends('layouts.booking')
@section('title', 'Tra cứu đơn')
@section('content')
@include('components.booking-back', ['backUrl' => url('/'), 'backClass' => 'tt-back tt-result-back'])
<main class="tt-result-main"><h1 class="tt-result-title">Tra cứu đơn đặt</h1><p class="tt-result-description">Tra cứu đơn demo đã tạo trong phiên trình duyệt này.</p><form class="tt-panel tt-lookup" method="GET" action="{{ route('thanh-toan.tra-cuu') }}"><div class="tt-field"><label for="lookup-code">Mã đặt chỗ</label><div class="tt-input-wrap"><input id="lookup-code" name="ma" value="{{ $ma }}" maxlength="30" pattern="[A-Za-z0-9]+" placeholder="Nhập mã bắt đầu bằng TB" required></div></div>@if($ma !== '')<p class="tt-field-error" role="alert">Không tìm thấy đơn trong phiên này. Kiểm tra lại mã hoặc trình duyệt đã đặt vé.</p>@endif<button class="tt-pay-button" type="submit">Tra cứu</button></form></main>
@endsection
