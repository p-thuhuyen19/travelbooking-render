@php($file = 'assets/portal/'.$image)
@if(is_file(public_path($file)))
    <img class="portal-image" src="{{ asset($file) }}" alt="{{ $alt ?? '' }}" loading="{{ $loading ?? 'lazy' }}">
@else
    <span class="portal-image-missing" role="img" aria-label="{{ $alt ?? 'Ảnh minh họa' }}">{{ $alt ?? 'Ảnh minh họa' }}</span>
@endif
