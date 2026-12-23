@php
    $physicalSeats=$leg['seats']->values()->map(function($seat,$index) use($type){
        $seat=clone $seat;
        if(empty($seat->SoHang)||empty($seat->KyHieuCot)){
            if($type==='may-bay'&&preg_match('/^(\d+)([A-F])$/',$seat->KyHieuGhe,$match)){
                $seat->SoHang=(int)$match[1];$seat->KyHieuCot=$match[2];
            }else{
                $number=ctype_digit((string)$seat->KyHieuGhe)?max(1,(int)$seat->KyHieuGhe):$index+1;
                $seat->SoHang=(int)ceil($number/4);$seat->KyHieuCot='ABCD'[($number-1)%4];
            }
        }
        return $seat;
    });
    $bus = !$plane && !$train;
    $kind = $bus ? ($physicalSeats->first()->LoaiGhe ?? 'Standard') : null;
    $sleeper = $kind === 'Sleeper';
    $mapTitle = match ($kind) {
        'Sleeper' => 'Sơ đồ giường nằm',
        'Limousine' => 'Sơ đồ ghế Limousine',
        default => 'Sơ đồ ghế ngồi',
    };
    $flightLegend = [];
    $coaches=$physicalSeats->groupBy(fn($s)=>(string)($s->KhoangToa ?? ''));
    $selected=$leg['mine'] ?? old($leg['field'],$flow['selected'][$leg['field']]??[]);
    $active=(int)$coaches->values()->search(fn($group)=>$group->pluck('MaGhe')->intersect($selected)->isNotEmpty());
@endphp
<article class="cg-panel real-map" @if($bus) data-bus="{{ $kind }}" @endif>
    <div class="map-title">
        <h2>{{ $train?'Chọn toa':($plane?'Sơ đồ ghế':$mapTitle) }}</h2>
        @if($plane && $physicalSeats->isNotEmpty())
            <span>Khoang {{ $leg['className'] }} · Hàng {{ $physicalSeats->min('SoHang') }}–{{ $physicalSeats->max('SoHang') }}</span>
        @endif
        @if($round && !$plane)
            <b class="leg-tag">{{ $leg['label'] }}</b>
        @else
            <small>Sơ đồ minh họa</small>
        @endif
    </div>
    @if(!$plane && !$train)
        <p class="bus-hint">Chọn {{ $flow['count'] }} {{ $sleeper?'giường':'ghế' }} cho {{ $round?mb_strtolower($leg['label']):$flow['count'].' hành khách' }}.</p>
    @endif
    @if($coaches->count()>1 || ($train && $coaches->count()))
    <div class="real-coach-tabs" role="group" aria-label="Chọn toa hoặc khoang cho {{ $leg['label'] }}">
    @foreach($coaches as $coach=>$seats)
        <button type="button" style="order:{{ $loop->remaining }}" data-coach-target="{{ $loop->index }}" aria-pressed="{{ $loop->index===$active?'true':'false' }}"><i class="coach-art" aria-hidden="true"></i><span>{{ $type==='tau-hoa'?'Toa':'Khoang' }} {{ $coach ?: $loop->iteration }}</span><small data-free>{{ $seats->filter(fn($s)=>$s->MoBan&&!$s->occupied)->count() }} chỗ trống</small></button>
    @endforeach
    @if($train)<img class="engine" src="{{ $img }}/dau-tau.svg" alt="Đầu tàu">@endif
    </div>
    @endif
    @if($train)
        <div class="coach-key"><span>Còn chỗ</span><span>Đang xem</span><span>Hết chỗ</span></div>
    @endif
    @if($bus)<div class="bus-cabins">@endif
    @forelse($coaches as $coach=>$seats)
    @php
        $ordered=$seats->sortBy(fn($s)=>sprintf('%05d%s',(int)($s->SoHang??0),$s->KyHieuCot??$s->KyHieuGhe));
        if ($bus) $ordered = $seats->sortBy('KyHieuGhe', SORT_NATURAL);
        $rows=$ordered->map(fn($s)=>(int)($s->SoHang??0))->unique()->sort()->values();

        $columns=$ordered->pluck('KyHieuCot')->filter()->unique()->sort()->values();
    @endphp
    <section class="flow-coach real-coach" data-coach-panel="{{ $loop->index }}" @if($loop->index!==$active) hidden @endif>
        @if($train)
            <h3><strong>Sơ đồ khoang</strong> · Toa {{ $coach ?: $loop->iteration }} · {{ $seats->count() }} chỗ · {{ $seats->pluck('LoaiGhe')->unique()->map(fn($kind)=>\App\Support\SeatClassLabels::label($kind))->join(', ') }}</h3>
        @endif
        <div class="real-vehicle cabin real-vehicle-{{ $type }} {{ $kind==='Limousine' && $ordered->count()===9 ? 'limo-nine' : '' }} {{ $train && str_starts_with($seats->first()->LoaiGhe,'Sleeper') ? 'has-berths' : '' }}">
            @if($plane)
                <b class="wc aft">WC</b><b class="wc fore">WC</b>
            @else
                <div class="real-vehicle-front">
                    @if($train)Hướng di chuyển →@else<img src="{{ $img }}/vo-lang.svg" alt="Vô lăng"> Đầu xe
                    @endif
                </div>
            @endif
            <div class="flow-seat-grid real-seat-grid" style="--rows:{{ $rows->count() }};--columns:{{ $columns->count() }}">
            @if($plane)
                @foreach($rows as $number)
                    <b class="row-no" style="--mobile:{{ $loop->iteration+1 }} / 4;grid-area:4 / {{ $loop->remaining+1 }}">{{ $number }}</b>
                @endforeach
                @foreach(str_split('ABCDEF') as $letter)
                    <b class="row-no" style="--mobile:1 / {{ $loop->iteration+($loop->index>=3?1:0) }};grid-area:{{ $loop->iteration+($loop->index>=3?1:0) }} / {{ $rows->count()+1 }}">{{ $letter }}</b>
                @endforeach
            @endif
            @if($train)
                <span class="rail-aisle">Lối đi</span>
            @endif
            @if($kind==='Limousine' && $ordered->count()===9)
                <div class="limo-driver"><img src="{{ $img }}/vo-lang.svg" alt="Tài xế"></div>
            @endif
            @if($sleeper && $coaches->count() === 1)
                <b class="deck-label">Tầng dưới</b><b class="deck-label">Tầng trên</b>
            @endif
            @foreach($ordered as $seat)
                @php
                    $available=$seat->MoBan&&!$seat->occupied;
                    $row=$rows->search((int)($seat->SoHang??0));$col=$columns->search($seat->KyHieuCot);
                    $axis=$col+1+($columns->count()<=4 && $col>=2?1:0);
                    if($plane){
                        $letter=strpos('ABCDEF',$seat->KyHieuCot);
                        $position='grid-area:'.($letter+1+($letter>=3?1:0)).' / '.($rows->count()-$row);
                    }elseif($train){
                        $position='grid-area:'.$axis.' / '.($rows->count()-$row);
                    }else{
                        $i = $loop->index;
                        $deck = '';
                        if ($sleeper) {
                            // Minh họa hai tầng khi nhà xe chưa cung cấp thông tin khoang.
                            $split = $coaches->count() === 1;
                            $capacity = $split ? (int)ceil($loop->count/2) : $loop->count;
                            $upper = $i >= $capacity;
                            $slot = $i % $capacity;
                            $line = intdiv($slot,3) + ($split ? 2 : 1);
                            $axis = 1 + ($slot%3) + ($upper ? 4 : 0);
                            if ($split) $deck = $upper ? 'Tầng trên · ' : 'Tầng dưới · ';
                        }elseif ($kind === 'Limousine' && $loop->count === 9) {
                            $line = [1,1,2,2,3,3,4,4,4][$i];
                            $axis = [2,3,1,3,1,3,1,2,3][$i];
                        }elseif ($kind === 'Limousine') {
                            $line = intdiv($i,3)+1;
                            $axis = [1,2,4][$i%3];
                        }else{
                            // Xe 45 chỗ có 10 hàng đôi và 5 ghế liền ở hàng cuối.
                            $tail = $loop->count >= 5 && $loop->count%4 === 1 && $loop->remaining < 5;
                            $line = $tail ? intdiv($loop->count-5,4)+1 : intdiv($i,4)+1;
                            $axis = $tail ? 5-$loop->remaining : [1,2,4,5][$i%4];
                        }
                        $position = 'grid-area:'.$line.' / '.$axis;
                    }
                    $category=$plane?match(true){
                        $seat->LoaiGhe==='Business'=>'thuong-gia',
                        $seat->LoaiGhe==='PremiumEconomy'=>'pho-thong-db',
                        $seat->SoHang<=6=>'dac-biet',
                        $seat->SoHang<=9=>'phia-truoc',
                        $seat->SoHang<=11=>'rong-chan',
                        default=>'tieu-chuan',
                    }:'trong';
                    $classLabel=\App\Support\SeatClassLabels::label($seat->LoaiGhe);
                    if ($plane) $flightLegend[$category] = $symbols[$category] ?? $classLabel;
                    $seatName=(!$plane && $coach!==''?($train?'Toa ':'Khoang ').$coach.' · ':'').($sleeper?$deck.'Giường ':($train && str_starts_with($seat->LoaiGhe,'Sleeper')?'Giường ':'Ghế ')).$seat->KyHieuGhe;
                    if($plane) $seatName.=' · '.($seat->LoaiGhe==='Economy'?$symbols[$category]:$classLabel);
                    $seatDescription=$seatName.($plane && $seat->LoaiGhe!=='Economy'?'':' · '.$classLabel);

                @endphp
                <label class="flow-seat seat-{{ $category }} {{ !$available?'is-unavailable':'' }}" style="{{ $position }};--mobile:{{ $plane?$row+2:$row+1 }} / {{ $plane?$letter+1+($letter>=3?1:0):$axis }}" data-seat="{{ $seat->MaGhe }}" title="{{ $seatDescription }} · +{{ number_format($seat->PhuThu,0,',','.') }} đ">
                    <input type="checkbox" name="{{ $leg['field'] }}[]" value="{{ $seat->MaGhe }}"
                           data-kind="{{ $plane && $seat->LoaiGhe==='Economy'?$symbols[$category]:$classLabel }}" data-category="{{ $category }}" data-extra="{{ $seat->PhuThu }}" data-label="{{ $seatName }}" data-description="{{ $seatDescription }}"
                           @disabled(!$available) @checked($available && in_array($seat->MaGhe,$selected))
                           aria-label="{{ $seatDescription }} · {{ $available?number_format($seat->PhuThu,0,',','.').' đ':'Không khả dụng' }}">
                    <span><strong>{{ $seat->KyHieuGhe }}</strong></span>
                </label>
            @endforeach
            </div>
        </div>
    </section>
    @empty<p role="status">Chuyến này chưa có ghế phù hợp. <a href="{{ $flow['searchUrl'] }}">Đổi chuyến hoặc hạng ghế</a>.</p>@endforelse
    @if($bus)</div>@endif
    @if($bus && !$round)
        <aside class="bus-key">
            @include('booking-flow.seat-legend')
        </aside>
    @endif
    @if($plane)
        <div class="seat-states" aria-label="Chú giải ghế {{ $leg['label'] }}">
            @foreach($flightLegend as $key=>$text)
                <span><img src="{{ $img }}/ghe-bay-{{ $key }}.svg" alt="">{{ $text }}</span>
            @endforeach
            @foreach(['da-dat','dang-chon'] as $state)
                <span><img src="{{ $img }}/ghe-bay-{{ $state }}.svg" alt="">{{ $symbols[$state] }}</span>
            @endforeach
        </div>
    @elseif(!$round && !$bus)
        @include('booking-flow.seat-legend')
    @endif
    @if($plane && !$round)
        <strong class="seat-choice" data-choice>Chưa chọn ghế</strong>
    @endif
    <p class="flow-seat-note" role="status" data-seat-message>Bấm vào {{ $sleeper?'giường':'ghế' }} trống trên sơ đồ để chọn chỗ.</p>
</article>
