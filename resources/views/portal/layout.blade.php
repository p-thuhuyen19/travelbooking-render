@extends('layouts.app')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/portal.css') }}?v={{ filemtime(public_path('css/portal.css')) }}">
<link rel="stylesheet" href="{{ asset('css/database.css') }}?v={{ filemtime(public_path('css/database.css')) }}">
@endpush
@push('scripts')
<script src="{{ asset('js/portal.js') }}?v={{ filemtime(public_path('js/portal.js')) }}" defer></script>
<script src="{{ asset('js/offer-popup.js') }}?v={{ filemtime(public_path('js/offer-popup.js')) }}" defer></script>
<script src="{{ asset('js/database-live.js') }}?v={{ filemtime(public_path('js/database-live.js')) }}" defer></script>
@endpush
@section('content')
<main id="main-content" class="portal-page" data-catalog-endpoint="{{ route('portal.live') }}">
    @yield('portal-content')
</main>
@endsection
