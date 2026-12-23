@php
    $showBeds = !$train && !$plane && ($round
        ? collect($legs)->contains(fn($part) => $part['seats']->contains('LoaiGhe','Sleeper'))
        : $sleeper);
    $showChairs = !$showBeds || ($round && collect($legs)->contains(fn($part) => $part['seats']->contains(fn($s) => $s->LoaiGhe !== 'Sleeper')));
@endphp
<div class="real-legend" aria-label="Chú giải ghế">
    @if(!$round && !$train && !$plane)<strong>Chú giải</strong>@endif
    @foreach($symbols as $key=>$label)
        <span>
            @if($showChairs)<img src="{{ $img }}/ghe-{{ $icon }}-{{ $key }}.svg" alt="">@endif
            @if($showBeds)<i class="berth-symbol {{ $key }}" aria-hidden="true"></i>@endif
            {{ $key==='trong' && !$plane && !$train ? ($round?'Chỗ trống':($sleeper?'Giường trống':'Ghế trống')) : $label }}</span>
    @endforeach
</div>
