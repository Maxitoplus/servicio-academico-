@if(session('exito'))<div class="ac-ok" role="status">{{ session('exito') }}</div>@endif
@if($errors->any())<div class="ac-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
