@extends('portal.layout')
@section('title', 'Tìm chuyến – TRAVELBOOKING')
@section('portal-content')
<div class="portal-wrap portal-inner"><h1>Kết quả tìm chuyến</h1><section class="portal-preview"><h2>{{ $query['from'] }} → {{ $query['to'] }}</h2><p>{{ $query['depart'] }} @if($query['trip']==='roundtrip') – {{ $query['return'] }} @endif · {{ $query['passengers'] }} hành khách · {{ $query['seat'] }}</p>
<p class="db-live-status" data-live-status role="status">Tự cập nhật chuyến, giá và số ghế mỗi 5 giây.</p>
@if($errors->any())<div class="db-error">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<form method="get" action="{{ route('booking.choose') }}">
<input type="hidden" name="trip" value="{{ $query['trip'] }}"><input type="hidden" name="passengers" value="{{ $query['passengers'] }}"><input type="hidden" name="seat" value="{{ $query['seat'] }}">
<div data-live-region="trips">@include('portal.live-trips')</div>
<button class="portal-primary" type="submit" @disabled($trips->isEmpty() || ($query['trip']==='roundtrip' && $returnTrips->isEmpty()))>Tiếp tục chọn ghế và hành khách</button></form>
<a href="{{ route('home') }}">Đổi thông tin tìm kiếm</a></section></div>
@endsection
