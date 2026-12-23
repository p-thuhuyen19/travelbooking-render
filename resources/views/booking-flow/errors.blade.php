@if($errors->any())<div class="tt-alert" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if(session('status'))<div class="tt-alert" role="status">{{ session('status') }}</div>@endif
