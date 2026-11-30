@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())
    <div id="conta-errores" class="alert alert-danger" role="alert" tabindex="-1"><strong>No se pudo completar la operación. Revise estos datos:</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<div id="conta-cargando" class="alert alert-info shadow position-fixed bottom-0 end-0 m-3 d-none" style="z-index:1080" role="status" aria-live="polite"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span><span data-conta-status>Procesando…</span></div>
