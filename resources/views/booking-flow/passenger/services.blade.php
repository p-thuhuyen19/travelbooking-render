@php
    $options = \App\Support\PassengerExtras::catalog($legs[0]['trip']->LoaiPhuongTien);
    $chosen = (array)$value('extras',[]);
@endphp
@if($options)
<section class="booking-card extras-card">

                    <h2>Dịch vụ bổ sung</h2>

                    
<div class="extras-grid">
@foreach($options as $code=>[$title,$price,$name,$description])
<div class="extra-item" data-service="{{ $code }}">
    <span class="extra-icon"><x-icon :name="$code==='bag'?'bag':($code==='meal'?'train':'info')" :size="21"/></span>
    <div class="extra-info"><h3>{{ $title }}</h3><p>{{ $money($price) }} / khách / lượt</p></div>
    <div class="extra-actions">
        <button type="button" data-open-service>+ Thêm</button>
        <button type="button" data-remove-service hidden>Xóa</button>
    </div>
    <dialog class="trip-policy addon-panel" aria-labelledby="{{ $code }}-title">
        <button type="button" data-close-policy aria-label="Đóng">×</button>
        <h2 id="{{ $code }}-title">{{ $title }}</h2>
        <h3>{{ $name }} · {{ $money($price) }}</h3>
        <p>{{ $description }}</p>
        @foreach($summaries as $number=>$part)
        <fieldset>
            <legend>{{ $part['label'] }} · {{ $part['trip']->KyHieuChuyen }} · {{ $part['dep']->format('d/m') }}</legend>
            @foreach($part['selected']->values() as $idx=>$seat)
            @php($key = $code.':'.$number.':'.$idx)
            <label><input type="checkbox" name="extras[]" value="{{ $key }}" data-cost="{{ $price }}" @checked(in_array($key,$chosen,true))>
                Hành khách {{ $idx+1 }} · {{ str_starts_with($seat->LoaiGhe,'Sleeper')?'Giường':'Ghế' }} {{ $seat->KyHieuGhe }}</label>
            @endforeach
        </fieldset>
        @endforeach
        <p>Phí dịch vụ đã chọn <strong data-service-cost></strong></p>
        <div class="service-actions"><button type="button" data-cancel>Hủy</button><button type="button" data-confirm>Xác nhận</button></div>
    </dialog>
</div>
@endforeach
</div>
</section>
@endif
<section class="trip-reminder {{ $type==='xe-khach'?'bus-warning':($type==='tau-hoa'?'train-warning':'') }}">
<h2>{{ $type==='xe-khach'?'Lưu ý quan trọng':'Lưu ý trước khi tiếp tục' }}</h2>
<p>{{ ['xe-khach'=>'Vui lòng có mặt tại điểm đón trước ít nhất 30 phút để làm thủ tục lên xe.','tau-hoa'=>'Thông tin hành khách phải trùng khớp với CCCD / hộ chiếu dùng khi lên tàu.','may-bay'=>'Kiểm tra họ tên theo giấy tờ và hạn mức hành lý của từng lượt trước khi thanh toán.'][$type] }}</p>
<button type="button" data-help>Hỗ trợ TRAVELBOOKING</button>
<dialog class="trip-policy" id="trip-help" aria-label="Hỗ trợ TRAVELBOOKING">
<button type="button" data-close-policy aria-label="Đóng">×</button>
<h2>Hỗ trợ TRAVELBOOKING</h2>
<p>Chọn “Đổi ghế” để sửa chỗ ngồi. Thông tin đã nhập được giữ trong 30 phút.</p>
<p>Nếu cần hỗ trợ về vé hoặc thanh toán, hãy mở Trung tâm hỗ trợ trong tab mới để giữ nguyên biểu mẫu này.</p>
<a href="{{ route('support.index') }}" target="_blank" rel="noopener">Mở Trung tâm hỗ trợ ↗</a>
</dialog>
</section>
