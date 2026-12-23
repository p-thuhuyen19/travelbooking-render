@push('styles')
<link rel="stylesheet" href="{{ asset('css/order-lookup.css') }}?v={{ filemtime(public_path('css/order-lookup.css')) }}">
@endpush
@push('scripts')
<script defer src="{{ asset('vendor/lookup-qr.js') }}"></script>
<script defer src="{{ asset('js/order-lookup.js') }}?v={{ filemtime(public_path('js/order-lookup.js')) }}"></script>
@endpush