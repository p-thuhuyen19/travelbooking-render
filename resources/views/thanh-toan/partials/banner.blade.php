<section class="tt-banner">
    @include('components.booking-back')
    <div class="tt-container">
        <ol class="tt-steps" aria-label="Tiến trình đặt vé">
            @foreach(['Chọn ghế', 'Điền thông tin', 'Thanh toán'] as $label)
                @if(!$loop->first)<li class="tt-step-line" aria-hidden="true"></li>@endif
                <li class="tt-step {{ $loop->iteration < $step ? 'tt-step-completed' : ($loop->iteration === $step ? 'tt-step-active' : '') }}" @if($loop->iteration === $step) aria-current="step" @endif>
                    <span class="tt-step-circle">@if($loop->iteration < $step)<x-payment-icon name="check"/>@else{{ $loop->iteration }}@endif</span><span>{{ $label }}</span>
                </li>
            @endforeach
        </ol>
        <div class="tt-page-heading"><div><h1>{{ $heading }}</h1><p>{{ $subtitle ?? 'Kiểm tra lần cuối thông tin và tổng tiền trước khi xác nhận.' }}</p></div>
            @isset($ve)<button type="button" class="tt-policy-link" data-open-dialog="policy-dialog">{{ $ve['chinhSach'] }}</button>@endisset
        </div>
    </div>
</section>
