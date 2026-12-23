@props(['name'])
@php
    $icons = [
        'card' => 'card', 'user' => 'user', 'calendar' => 'calendar', 'calendar-small' => 'calendar-small',
        'lock' => 'lock', 'info' => 'info', 'shield' => 'shield', 'plane' => 'plane', 'train' => 'train',
        'seat' => 'seat', 'fee' => 'fee', 'check' => 'step-check', 'copy' => 'copy',
        'wallet' => 'method-wallet', 'bank' => 'method-bank', 'method-card' => 'method-card',
        'success' => 'success', 'pending' => 'pending', 'failed' => 'failed',
        'status-success' => 'status-success', 'status-pending' => 'status-pending', 'status-failed' => 'status-failed',
        'result-card' => 'result-card', 'result-wallet' => 'result-wallet', 'result-bank' => 'result-bank',
        'mail' => 'mail', 'support' => 'support', 'secure' => 'secure-result', 'close' => 'close',
        'warning' => 'warning', 'warning-failed' => 'warning-failed', 'phone' => 'phone',
    ];
@endphp
<img {{ $attributes->class(['tt-icon', 'tt-icon-'.$name]) }} src="{{ asset('images/thanh-toan/'.$icons[$name].'.svg') }}" alt="" aria-hidden="true">
