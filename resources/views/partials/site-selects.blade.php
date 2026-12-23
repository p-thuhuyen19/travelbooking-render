<script>window.TravelCalendarToday = @json(\App\Support\TravelClock::today()->toDateString());</script>
<link rel="stylesheet" href="{{ asset('css/site-selects.css') }}?v={{ filemtime(public_path('css/site-selects.css')) }}">
<script src="{{ asset('js/site-selects.js') }}?v={{ filemtime(public_path('js/site-selects.js')) }}" defer></script>

<link rel="stylesheet" href="{{ asset('css/site-dates.css') }}?v={{ filemtime(public_path('css/site-dates.css')) }}">
<script src="{{ asset('js/site-dates.js') }}?v={{ filemtime(public_path('js/site-dates.js')) }}" defer></script>
