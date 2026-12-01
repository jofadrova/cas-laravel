@isset($correspondenciaAdmin)
<section class="mt-4 mb-4" aria-labelledby="resumen-correspondencia">
    <h2 class="h4 text-success mb-3" id="resumen-correspondencia"><i class="bi bi-envelope-paper me-2" aria-hidden="true"></i>Correspondencia</h2>
    <div class="card"><div class="card-body">
        <dl class="row mb-3">@foreach($correspondenciaAdmin['metrics'] as $label => $value)<div class="col-6 col-md-3"><dt class="text-muted fw-normal">{{ $label }}</dt><dd class="h4">{{ number_format($value) }}</dd></div>@endforeach</dl>
        <div class="d-flex flex-wrap gap-2">
            @can('correspondencia.manage-offices')<a class="btn btn-outline-success btn-sm" href="{{ route('correspondencia.admin.organization') }}"><i class="bi bi-diagram-3 me-1" aria-hidden="true"></i>Organización</a>@endcan
            @can('correspondencia.manage-document-types')<a class="btn btn-outline-success btn-sm" href="{{ route('correspondencia.admin.document-types.index') }}"><i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>Tipos documentales</a>@endcan
            <a class="btn btn-outline-success btn-sm" href="{{ route('correspondencia.admin.audit') }}"><i class="bi bi-journal-check me-1" aria-hidden="true"></i>Auditoría de correspondencia</a>
        </div>
        <h3 class="h6 mt-4">Actividad reciente</h3>
        <ul class="list-group list-group-flush">@forelse($correspondenciaAdmin['activity'] as $event)<li class="list-group-item px-0"><strong>{{ $event->actor_name ?: 'Sistema' }}</strong><span class="d-block text-muted small">{{ $event->action }} · {{ \Carbon\Carbon::parse($event->created_at)->format('d/m/Y H:i') }}</span></li>@empty<li class="list-group-item px-0 text-muted">Sin operaciones registradas.</li>@endforelse</ul>
    </div></div>
</section>
@endisset
