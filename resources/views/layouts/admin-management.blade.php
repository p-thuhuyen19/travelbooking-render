@extends('layouts.admin')
@push('styles')
<link rel="stylesheet" href="{{ asset(request()->routeIs('admin.nha-cung-cap.*') ? 'css/nha-cung-cap.css' : 'css/khach-hang.css') }}">
@endpush
@push('scripts')

<script src="{{ asset('js/admin-management.js') }}?v={{ filemtime(public_path('js/admin-management.js')) }}"></script>
<div class="menu-scrim" id="menuScrim"></div>
<div class="user-menu" id="userMenu" hidden></div>
<div id="toastContainer" class="toast-container"></div>
@endpush
