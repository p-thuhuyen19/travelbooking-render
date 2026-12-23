<div class="cg-panel cg-legend cg-shared-legend {{ $loai === 'may-bay' ? 'cg-air-legend' : '' }}">
    @foreach($loai === 'may-bay'
        ? ['dac-biet' => 'Ghế đặc biệt', 'phia-truoc' => 'Ghế phía trước', 'rong-chan' => 'Ghế rộng chân', 'tieu-chuan' => 'Ghế tiêu chuẩn', 'da-dat' => 'Đã đặt', 'dang-chon' => 'Đang chọn']
        : ['trong' => 'Ghế trống', 'da-dat' => 'Đã đặt', 'dang-chon' => 'Đang chọn'] as $state => $label)
        <span><img src="{{ $anh }}/ghe-{{ $loai === 'may-bay' ? 'bay' : 'tau' }}-{{ $state }}.svg" alt="">{{ $label }}</span>
    @endforeach
</div>
