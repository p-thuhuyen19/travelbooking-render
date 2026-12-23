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
