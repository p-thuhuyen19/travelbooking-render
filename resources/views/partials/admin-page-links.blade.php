@php
    $last = $paginator->lastPage();
    $current = $paginator->currentPage();
    $numbers = $last <= 3 ? range(1, $last) : [1, max(2, min($current, $last - 1)), $last];
@endphp
@foreach($numbers as $i => $number)
    @if($i && $number > $numbers[$i - 1] + 1)
        <span aria-hidden="true">…</span>
    @endif
    <a class="page-btn {{ $current === $number ? 'current' : '' }}" href="{{ $paginator->url($number) }}"
       @if($current === $number) aria-current="page" @endif>{{ $number }}</a>
@endforeach
