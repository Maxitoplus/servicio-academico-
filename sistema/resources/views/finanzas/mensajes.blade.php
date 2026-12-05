@if(session('exito'))<div class="fin-ok" role="status">{{ session('exito') }}</div>@endif
@if($errors->any())<div class="fin-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
