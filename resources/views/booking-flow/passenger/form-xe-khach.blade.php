@for($i=0;$i<$flow['count'];$i++)
<section class="booking-card bus-passenger-card" data-passenger-card>
<h2 class="bus-section-title">
    <x-icon name="user" :size="18" />
    Hành khách {{ $i+1 }}

@if($flow['count'] > 1)
<button type="button" class="pax-toggle" aria-controls="pax-fields-{{ $i }}" aria-expanded="true" aria-label="Thu gọn hành khách {{ $i+1 }}"></button>
@endif
</h2>
<div id="pax-fields-{{ $i }}" class="pax-fields">
<!-- Họ và tên -->
<div class="form-grid two-columns">
<div class="form-group">
        <label for="HoTen-{{ $i ?? 0 }}">
            Họ và tên người đi xe <span>*</span>
        </label>
        <div class="input-box">
            <x-icon name="user" :size="16" />
            <input
                type="text"
                name="passengers[{{ $i }}][name]"
                id="HoTen-{{ $i ?? 0 }}"
                placeholder="Nhập họ và tên"
                value="{{ $value('passengers.'.$i.'.name') }}"
                autocomplete="name"
                maxlength="100"
                required
                >
        </div>
        <small class="field-error" hidden></small></div>
<div class="form-group"><label for="passenger-{{ $i }}-2">Ngày sinh <span aria-hidden="true">*</span></label><input id="passenger-{{ $i }}-2" name="passengers[{{ $i }}][birth_date]" type="date" required max="{{ \App\Support\TravelClock::today()->toDateString() }}" value="{{ $value('passengers.'.$i.'.birth_date') }}"></div>
</div>
<div class="form-grid two-columns">
<div class="form-group"><label for="passenger-{{ $i }}-3">Quốc tịch <span aria-hidden="true">*</span></label><div class="input-box"><input id="passenger-{{ $i }}-3" name="passengers[{{ $i }}][nationality]" required maxlength="50" value="{{ $value('passengers.'.$i.'.nationality','Việt Nam') }}"></div></div>
<div class="form-group"><label for="passenger-{{ $i }}-4">Loại giấy tờ <span aria-hidden="true">*</span></label><select id="passenger-{{ $i }}-4" required name="passengers[{{ $i }}][document_type]">
        @foreach(['CCCD'=>'CCCD','Passport'=>'Hộ chiếu'] as $code=>$title)
        <option value="{{ $code }}" @selected($value('passengers.'.$i.'.document_type','CCCD')===$code)>{{ $title }}</option>
        @endforeach
    </select></div>
</div>
<div class="form-group"><label for="passenger-{{ $i }}-5">Số giấy tờ <span aria-hidden="true">*</span></label><div class="input-box"><input id="passenger-{{ $i }}-5" name="passengers[{{ $i }}][document]" required minlength="6" maxlength="50" autocomplete="off" placeholder="Nhập số giấy tờ" value="{{ $value('passengers.'.$i.'.document') }}"></div></div>
</div>
</section>
@endfor
<section class="booking-card bus-passenger-card">
<h2>Thông tin liên hệ</h2>
<div class="form-group"><label for="contact-6">Họ tên <span aria-hidden="true">*</span></label><div class="input-box"><input id="contact-6" name="contact_name" required maxlength="100" autocomplete="name" placeholder="Nhập họ và tên" value="{{ $value('contact_name',auth()->user()?->HoTen) }}"></div></div><div class="form-grid two-columns">
<div class="form-group">
        <label for="Email-{{ $i ?? 0 }}">
            Email nhận vé <span>*</span>
        </label>
        <div class="input-box">
            <input
                type="email"
                name="contact_email"
                id="Email-{{ $i ?? 0 }}"
                placeholder="Nhập email nhận vé"
                value="{{ $value('contact_email',auth()->user()?->Email) }}"
                autocomplete="email"
                maxlength="150"
                required
                >
        </div>
        <small class="field-error" hidden></small></div>
<div class="form-group">
        <label for="SoDienThoai-{{ $i ?? 0 }}">
            Số điện thoại liên hệ <span>*</span>
        </label>
        <div class="input-box">
            <input
                type="tel"
                id="SoDienThoai-{{ $i ?? 0 }}"
                name="contact_phone"
                placeholder="Nhập số điện thoại"
                value="{{ $value('contact_phone',auth()->user()?->SoDienThoai) }}"
                autocomplete="tel-national"
                inputmode="numeric"
                maxlength="16"
                required
                >
        </div>
        <small class="field-error" hidden></small></div>
</div>
<p class="form-note">Vé điện tử sẽ được gửi tới email liên hệ.</p>
</section>
