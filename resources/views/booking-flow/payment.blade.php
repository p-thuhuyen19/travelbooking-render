@extends('layouts.booking')
@section('title', $ve['tieuDe'])
@section('body-class','real-booking real-payment')
@section('content')
@php($money = fn($v) => number_format($v, 0, ',', '.').' đ')
@include('thanh-toan.partials.banner', ['step' => 3, 'heading' => $ve['tieuDe'], 'backUrl' => route('booking.show',['id'=>$order->MaDon,'review'=>1])])
<main class="tt-container tt-main">
    @if(session('error'))<div class="tt-alert" role="alert">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="tt-alert" role="alert"><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
    <form id="payment-form" method="POST" action="{{ route('booking.payment.store',$order->MaDon) }}" class="tt-layout" novalidate data-expires="{{ $expiresAt }}" data-bank="{{ config('services.sepay.key') || config('services.vnpay.hash_secret') ? 1 : 0 }}" data-vnpay="{{ config('services.vnpay.hash_secret') ? 1 : 0 }}" data-momo="{{ config('services.momo.secret_key') ? 1 : 0 }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="phuong_thuc" id="payment-method" value="{{ old('phuong_thuc', 'card') }}">
        <input type="hidden" name="otp_demo" id="otp-value">
        <div class="tt-left">
            <section class="tt-panel tt-payment-panel">
                <h2 class="tt-section-title">Phương thức thanh toán</h2>
                <div class="tt-methods" role="group" aria-label="Chọn phương thức thanh toán">
                    @foreach(['card' => ['method-card', 'Thẻ ngân hàng / ATM'], 'wallet' => ['wallet', 'Ví điện tử'], 'bank' => ['bank', 'Chuyển khoản']] as $method => [$icon, $label])
                        <button type="button" class="tt-method" data-method="{{ $method }}" aria-pressed="false" aria-controls="panel-{{ $method }}"><x-payment-icon :name="$icon"/>{{ $label }}</button>
                    @endforeach
                </div>
                <div class="tt-method-content" data-panel="card" id="panel-card">
                    @if(config('services.vnpay.hash_secret'))
                    <h3>Chọn loại thẻ</h3>
                    <div class="tt-wallet-list">
                        @foreach(['noi-dia' => 'Thẻ ATM nội địa', 'quoc-te' => 'Thẻ quốc tế (Visa, Mastercard, JCB)'] as $code => $label)
                            <label class="tt-wallet-option"><input type="radio" name="loai_the" value="{{ $code }}" @checked(old('loai_the', 'noi-dia') === $code)><x-payment-icon name="card"/>{{ $label }}</label>
                        @endforeach
                    </div>
                    <p class="tt-verification"><x-payment-icon name="lock"/>Bạn nhập thẻ và OTP trên trang VNPay. TravelBooking không nhận và không lưu thông tin thẻ.</p>
                    @else
                    <div class="tt-field">
                        <label for="card-number">Số thẻ <span>*</span></label>
                        <div class="tt-input-wrap"><x-payment-icon name="card"/><input id="card-number" type="text" inputmode="numeric" autocomplete="off" maxlength="23" placeholder="Nhập số thẻ thử nghiệm" aria-describedby="card-number-error"></div>
                        <p class="tt-field-error" id="card-number-error" role="alert" hidden></p>
                    </div>
                    <div class="tt-field">
                        <label for="card-name">Tên chủ thẻ <span>*</span></label>
                        <div class="tt-input-wrap"><x-payment-icon name="user"/><input id="card-name" type="text" autocomplete="off" maxlength="100" placeholder="Họ và tên in trên thẻ" aria-describedby="card-name-error"></div>
                        <p class="tt-field-error" id="card-name-error" role="alert" hidden></p>
                    </div>
                    <div class="tt-field-grid">
                        <div class="tt-field"><label for="card-expiry">Ngày hết hạn <span>*</span></label><div class="tt-input-wrap"><x-payment-icon name="calendar"/><input id="card-expiry" type="text" inputmode="numeric" maxlength="7" autocomplete="off" placeholder="MM / YY" aria-describedby="card-expiry-error"></div><p class="tt-field-error" id="card-expiry-error" role="alert" hidden></p></div>
                        <div class="tt-field"><label for="card-cvv">Mã bảo mật (CVV) <span>*</span></label><div class="tt-input-wrap"><x-payment-icon name="lock"/><input id="card-cvv" type="password" inputmode="numeric" maxlength="3" autocomplete="off" placeholder="CVV / CVC" aria-describedby="card-cvv-error"><button type="button" class="tt-info-button" data-open-dialog="cvv-dialog" aria-label="Thông tin CVV"><x-payment-icon name="info"/></button></div><p class="tt-field-error" id="card-cvv-error" role="alert" hidden></p></div>
                    </div>
                    <p class="tt-verification"><x-payment-icon name="lock"/>Bạn có thể cần xác thực với ngân hàng để hoàn tất giao dịch.</p>
                    <details class="tt-demo-help"><summary>Dữ liệu thử nghiệm · Không dùng thẻ thật</summary><p>Thẻ: <strong>4242 4242 4242 4242</strong> · Hạn: <strong>12 / 35</strong> · CVV: <strong>123</strong>. Nhập tên chủ thẻ bất kỳ. Các ô thẻ không được gửi tới server.</p></details>
                    @endif
                </div>
                <div class="tt-method-content" data-panel="wallet" id="panel-wallet" hidden>
                    @php($cong = array_intersect_key(\App\Support\DatVeDemo::WALLETS, array_filter(['momo' => config('services.momo.secret_key'), 'vnpay' => config('services.vnpay.hash_secret')])))
                    <h3>Chọn ví điện tử</h3>
                    <div class="tt-wallet-list">
                        @foreach(\App\Support\DatVeDemo::WALLETS as $code => $label)
                            <label class="tt-wallet-option"><input type="radio" name="vi_demo" value="{{ $code }}" @checked(old('vi_demo', 'momo') === $code)><x-payment-icon name="wallet"/>{{ $label }}</label>
                        @endforeach
                    </div>
                    <p class="tt-verification">{{ $cong ? implode(' và ', $cong).' dùng cổng thanh toán thử nghiệm, không trừ tiền thật.'.(($moPhong = array_diff(\App\Support\DatVeDemo::WALLETS, $cong)) ? ' '.implode(' và ', $moPhong).' là mô phỏng.' : '') : 'QR mô phỏng sẽ xuất hiện khi bạn nhấn Thanh toán. Không trừ tiền.' }}</p>
                </div>
                <div class="tt-method-content" data-panel="bank" id="panel-bank" hidden>
                    <h3>{{ !config('services.sepay.key') && config('services.vnpay.hash_secret') ? 'Thanh toán qua ngân hàng (VNPay)' : 'Chuyển khoản qua VietQR' }}</h3>
                    <div class="tt-bank-details"><div><span>Đơn vị nhận</span><strong>{{ config('services.sepay.key') ? 'TRAVELBOOKING' : 'TRAVELBOOKING · Demo' }}</strong></div><div><span>Mã đặt chỗ</span><strong>{{ $maDatCho }}</strong></div><div><span>Số tiền</span><strong>{{ $money($ve['tongTien']) }}</strong></div></div>
                    <p class="tt-verification">{{ config('services.sepay.key') ? 'Mã VietQR ở bước tiếp theo là chuyển khoản thật.' : (config('services.vnpay.hash_secret') ? 'Bước tiếp theo mở trang chọn ngân hàng của VNPay.' : 'Dùng QR mô phỏng ở bước tiếp theo. Không chuyển tiền thật.') }}</p>
                </div>
            </section>
            <section class="tt-safety"><x-payment-icon name="shield"/><div><h3>Thanh toán an toàn</h3><ul><li>Thông tin thanh toán cần được bảo vệ.</li><li>Không chia sẻ mã OTP, mật khẩu ngân hàng hoặc mã CVV cho bất kỳ ai.</li></ul></div></section>
        </div>
        <aside class="tt-panel tt-summary" aria-label="Kiểm tra đơn đặt vé">
            @include('thanh-toan.partials.summary')
            <div class="tt-agreement"><input type="checkbox" name="dong_y" value="1" id="agree" @checked(old('dong_y')) aria-describedby="agreement-error"><div><label for="agree">Tôi đã đọc và đồng ý</label> <button type="button" data-open-dialog="terms-dialog">Điều kiện đặt vé</button> và <button type="button" data-open-dialog="privacy-dialog">Chính sách bảo mật.</button></div></div>
            <p class="tt-field-error" id="agreement-error" role="alert" hidden></p>
            <button type="submit" class="tt-pay-button" id="pay-button">Thanh toán {{ $money($ve['tongTien']) }}</button>
            <p class="tt-payment-reminder">Chỉ thanh toán sau khi kiểm tra đúng thông tin và số tiền.</p>
            <p class="tt-session-note" id="payment-expiry" role="status"></p>
            <a class="tt-edit-link" id="payment-renew" href="{{ route('booking.payment',$order->MaDon) }}" hidden>Kiểm tra và tải lại phiên thanh toán</a>
            <div class="pay-more">
                <span>Mã đặt chỗ <strong>{{ $order->MaTraCuu }}</strong></span>
                @if($editable)<span class="pay-links"><button type="submit" form="edit-order" name="to" value="info">Sửa thông tin</button><button type="submit" form="edit-order" name="to" value="seats">Đổi ghế</button><a href="{{ route('booking.show',['id'=>$order->MaDon,'review'=>1]) }}">Xem hoặc hủy đơn</a></span>@endif
            </div>
        </aside>
    </form>
    @if($editable)<form id="edit-order" method="POST" action="{{ route('booking.payment.edit',$order->MaDon) }}">@csrf</form>@endif
</main>
<dialog class="tt-dialog tt-auth-dialog" id="otp-dialog" aria-labelledby="otp-title">
    <div class="tt-dialog-header"><h2 id="otp-title">Xác thực thẻ ngân hàng</h2><button type="button" data-close-dialog aria-label="Đóng"><x-payment-icon name="close"/></button></div>
    <strong class="tt-modal-total">{{ $money($ve['tongTien']) }}</strong><p class="tt-modal-code">{{ $maDatCho }}</p>
    <p class="tt-otp-label">Nhập mã OTP gồm 6 chữ số</p>
    <div class="tt-otp-inputs" role="group" aria-label="Mã OTP mô phỏng">
        @for($i=1;$i<=6;$i++)<input type="text" inputmode="numeric" maxlength="1" data-otp aria-label="Chữ số OTP {{ $i }}" autocomplete="off">@endfor
    </div>
    <button type="button" class="tt-resend" id="resend-otp">Gửi lại mã</button>
    <p class="tt-otp-help" id="otp-help" aria-live="polite">Mô phỏng xác thực · Sử dụng mã 123456</p>
    <p class="tt-field-error" id="otp-error" role="alert" hidden></p>
    <button type="button" class="tt-pay-button" id="confirm-otp" disabled>Xác nhận thanh toán</button>
</dialog>
<dialog class="tt-dialog tt-auth-dialog" id="qr-dialog" aria-labelledby="qr-title">
    <div class="tt-dialog-header"><h2 id="qr-title">Thanh toán qua ví MoMo</h2><button type="button" data-close-dialog aria-label="Đóng"><x-payment-icon name="close"/></button></div>
    <strong class="tt-modal-total">{{ $money($ve['tongTien']) }}</strong>
    <div class="tt-qr-frame"><img src="{{ asset('images/thanh-toan/qr-wallet.svg') }}" data-qr="wallet" alt="QR ví điện tử mô phỏng"><img src="{{ asset('images/thanh-toan/qr-bank.svg') }}" data-qr="bank" alt="VietQR mô phỏng" hidden></div>
    <p class="tt-qr-instruction" id="qr-instruction">Quét mã bằng ứng dụng MoMo</p><p class="tt-modal-code">TRAVELBOOKING · Mã đơn<br><strong>{{ $maDatCho }}</strong></p>
    <p class="tt-qr-status" id="qr-status" aria-live="polite">QR mô phỏng · Tự chuyển sau 5 giây · Không trừ tiền</p>
    <button type="button" class="tt-resend" data-close-dialog>Hủy thanh toán</button>
</dialog>
@endsection
