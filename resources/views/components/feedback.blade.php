@if(session('success'))<div class="flash" role="status">{{ session('success') }}</div>@endif
@if(session('error'))<div class="validation" role="alert">{{ session('error') }}</div>@endif
@if(session('status'))<div class="flash" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="validation" role="alert" tabindex="-1"><strong>No se pudo guardar. Revisa los siguientes campos:</strong><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
