@for($i=0;$i<$flow['count'];$i++)
<section class="booking-card passenger-card" data-passenger-card>
<h2>{{ $flow['count'] > 1 ? 'Hành khách '.($i+1) : 'Thông tin hành khách' }}
@if($flow['count'] > 1)
<button type="button" class="pax-toggle" aria-controls="pax-fields-{{ $i }}" aria-expanded="true" aria-label="Thu gọn hành khách {{ $i+1 }}"></button>
@endif
</h2>
<div id="pax-fields-{{ $i }}" class="pax-fields">

<div class="form-grid two-columns">
<div class="form-group">
        <label for="Ho-{{ $i ?? 0 }}">
            Họ <span>*</span>
        </label>
        <div class="input-box">
            <input
                type="text"
                id="Ho-{{ $i ?? 0 }}"
                name="passengers[{{ $i }}][family_name]"
                placeholder="Nhập họ"
                value="{{ $value('passengers.'.$i.'.family_name') }}"
                maxlength="50"
                autocomplete="family-name"
                required
                >
        </div>
        <small class="field-error" hidden></small></div>
<div class="form-group">
        <label for="TenDemVaTen-{{ $i ?? 0 }}">
            Tên đệm và tên <span>*</span>
        </label>
        <div class="input-box">
            <input
                type="text"
                name="passengers[{{ $i }}][given_name]"
                id="TenDemVaTen-{{ $i ?? 0 }}"
                placeholder="Nhập tên đệm và tên"
                value="{{ $value('passengers.'.$i.'.given_name') }}"
                maxlength="100"
                autocomplete="given-name"
                required
                >
        </div>
        <small class="field-error" hidden></small></div>
</div>
<div class="form-grid three-columns">
<div class="form-group"><label for="passenger-{{ $i }}-2">Ngày sinh (từ 14 tuổi) <span aria-hidden="true">*</span></label><input id="passenger-{{ $i }}-2" name="passengers[{{ $i }}][birth_date]" type="date" required max="{{ \App\Services\BookingService::latestBirthDate($legs[0]['trip']->ThoiGianKhoiHanh) }}" value="{{ $value('passengers.'.$i.'.birth_date') }}"></div>
<div class="form-group"><label for="gender-{{ $i }}">Giới tính</label>
<select id="gender-{{ $i }}" name="passengers[{{ $i }}][gender]">
<option value="">Chọn giới tính</option>
@foreach(['Nam','Nữ','Khác'] as $gender)
<option @selected($value('passengers.'.$i.'.gender')===$gender)>{{ $gender }}</option>
@endforeach
</select></div>
<div class="form-group"><label for="passenger-{{ $i }}-3">Quốc tịch <span aria-hidden="true">*</span></label><div class="input-box"><input id="passenger-{{ $i }}-3" name="passengers[{{ $i }}][nationality]" required maxlength="50" value="{{ $value('passengers.'.$i.'.nationality','Việt Nam') }}"></div></div>
</div>
<div class="form-grid two-columns">
<div class="form-group"><label for="passenger-{{ $i }}-4">Loại giấy tờ <span aria-hidden="true">*</span></label><select id="passenger-{{ $i }}-4" required name="passengers[{{ $i }}][document_type]">
        @foreach(['CCCD'=>'CCCD','Passport'=>'Hộ chiếu'] as $code=>$title)
        <option value="{{ $code }}" @selected($value('passengers.'.$i.'.document_type','CCCD')===$code)>{{ $title }}</option>
        @endforeach
    </select></div>
<div class="form-group"><label for="passenger-{{ $i }}-5">Số giấy tờ <span aria-hidden="true">*</span></label><div class="input-box"><input id="passenger-{{ $i }}-5" name="passengers[{{ $i }}][document]" required minlength="6" maxlength="50" autocomplete="off" placeholder="Nhập số giấy tờ" value="{{ $value('passengers.'.$i.'.document') }}"></div></div>
</div>
<div class="form-note">
    <x-icon name="info" :size="16" />
    Nhập họ tên đúng như giấy tờ tùy thân.
</div>
</div>
</section>
@endfor
<section class="booking-card contact-card">
<h2>Thông tin liên hệ</h2>
<div class="form-group"><label for="contact-6">Họ tên <span aria-hidden="true">*</span></label><div class="input-box"><input id="contact-6" name="contact_name" required maxlength="100" autocomplete="name" placeholder="Nhập họ và tên" value="{{ $value('contact_name',auth()->user()?->HoTen) }}"></div></div><div class="form-grid two-columns">
<div class="form-group">
        <label for="Email-{{ $i ?? 0 }}">
            Email <span>*</span>
        </label>
        <div class="input-box">
            <input
                type="email"
                name="contact_email"
                id="Email-{{ $i ?? 0 }}"
                placeholder="Nhập email nhận vé"
                value="{{ $value('contact_email',auth()->user()?->Email) }}"
                maxlength="150"
                autocomplete="email"
                required
                >
        </div>
        <small class="field-error" hidden></small></div>
<div class="form-group">
        <label for="SoDienThoai-{{ $i ?? 0 }}">
            Số điện thoại <span>*</span>
        </label>
        <div class="input-box">
            <input
                type="tel"
                name="contact_phone"
                id="SoDienThoai-{{ $i ?? 0 }}"
                placeholder="Nhập số điện thoại"
                value="{{ $value('contact_phone',auth()->user()?->SoDienThoai) }}"
                maxlength="16"
                autocomplete="tel-national"
                inputmode="numeric"
                required
                >
        </div>
        <small class="field-error" hidden></small></div>
</div>
<p class="form-note">Vé điện tử sẽ được gửi tới email liên hệ.</p>
</section>
