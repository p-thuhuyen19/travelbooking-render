@extends('layouts.app')
@section('title', $pageTitle . ' – TRAVELBOOKING')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/recovery.css') }}?v={{ filemtime(public_path('css/recovery.css')) }}">
@endpush
@push('scripts')
<script src="{{ asset('js/recovery.js') }}?v={{ filemtime(public_path('js/recovery.js')) }}" defer></script>
@endpush
@section('content')
<main id="main-content" class="login-page recovery-page">
    @include('partials.auth-journey')
    <section class="login-card recovery-card @yield('card-class')" aria-labelledby="recovery-title">
        @yield('recovery-content')
    </section>
</main>
@endsection
