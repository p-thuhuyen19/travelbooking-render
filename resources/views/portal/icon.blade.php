@php($iconPath = 'assets/portal/'.$icon)
@if(is_file(public_path($iconPath)))
    <img class="portal-icon" src="{{ asset($iconPath) }}" alt="">
@endif
