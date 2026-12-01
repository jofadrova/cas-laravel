@extends('correspondencia.layouts.app')
@section('title', $document->cite)
@section('content')
@php($isExternal = (bool)$document->externalCorrespondence)
@php($statusLabel = $isExternal ? ($document->externalCorrespondence->status === 'sent' ? 'Externo enviado' : 'Externo pendiente') : match($document->status) {'routed' => 'Derivado', 'composed' => 'Elaborado', default => 'Borrador'})

<section class="page-heading">
    <div><p class="eyebrow">Resumen del documento</p><h1>{{ $document->type->name }}</h1><p>{{ $document->reference }}</p></div>
    <div class="heading-actions">@if($document->type->template_path)<a href="{{ route('correspondencia.documents.word', $document) }}">Generar Word</a>@endif @if($isExternal)@can('correspondencia.manage-external-correspondence')<a href="{{ route('correspondencia.external.show', $document->externalCorrespondence) }}">Ver recepción</a>@endcan<span>Datos gestionados por Ventanilla</span>@elseif($document->status !== 'routed')<a href="{{ route('correspondencia.documents.metadata.edit', $document) }}">Editar datos</a><a href="{{ route('correspondencia.documents.compose', $document) }}">Editar contenido</a>@else<span title="Cancele la derivación oficial para habilitar la edición">Edición bloqueada</span>@endif<a href="{{ route('correspondencia.documents.create') }}">Crear otro</a><span class="status-pill status-active">{{ $statusLabel }}</span></div>
</section>

@if($isExternal)
<section class="panel external-document-banner"><div><p class="eyebrow">Correspondencia externa</p><h2>{{ $document->externalCorrespondence->external_cite ?: 'Documento sin CITE externo' }}</h2><p><strong>{{ $document->externalCorrespondence->sender_name }}</strong> · {{ $document->externalCorrespondence->sender_organization }} · {{ $document->externalCorrespondence->origin }}</p></div><dl><div><dt>Recepción</dt><dd>{{ $document->externalCorrespondence->received_at->format('d/m/Y H:i') }}</dd></div><div><dt>Registro interno</dt><dd>{{ $document->cite }}</dd></div></dl></section>
@endif

<section class="document-summary-strip">
    <article><span>Estado</span><strong>{{ $statusLabel }}</strong></article>
    <article><span>CITE</span><strong>{{ $document->cite }}</strong></article>
    <article><span>{{ $document->routeSheet?->kind === 'external' ? 'NUR · Hoja externa' : 'NURI · Hoja interna' }}</span><strong>{{ $document->routeSheet?->route_number ?: 'Sin asignar' }}</strong>@foreach($document->routeSheet?->identifiers ?? [] as $identifier)<small class="table-subline">{{ $identifier->kind }} histórico: {{ $identifier->identifier }}</small>@endforeach</article>
    <article><span>Respaldo digital</span><strong>{{ $document->files->count() }} {{ $document->files->count() === 1 ? 'archivo' : 'archivos' }}</strong></article>
</section>

@if(($archiveRecord || $canArchive) && (!$isExternal || $pendingArchiveDerivation || $archiveRecord))
<section class="panel document-archive-bar">
    <div><p class="eyebrow">Archivo personal</p><h2>{{ $archiveRecord ? 'Documento archivado' : ($pendingArchiveDerivation ? 'Archivar trámite concluido' : 'Organizar documento') }}</h2><p>{{ $archiveRecord ? 'Este documento ya se encuentra en su archivo personal.' : ($pendingArchiveDerivation ? 'La atención ya concluyó y puede conservarse en su archivo.' : 'Puede conservar este documento dentro de una carpeta personal.') }}</p></div>
    @if($archiveRecord)
        <a class="primary-action" href="{{ route('correspondencia.archive') }}">Ver en archivo</a>
    @else
        <form novalidate method="POST" action="{{ route('correspondencia.archive.store', $document) }}" onsubmit="return confirm('{{ $pendingArchiveDerivation ? '¿Archivar esta derivación concluida?' : '¿Archivar este documento?' }}')" data-process-busy="Guardando…" data-process-confirmation="custom">@csrf
            @if($pendingArchiveDerivation)<input type="hidden" name="derivation_id" value="{{ $pendingArchiveDerivation->id }}">@endif
            <select name="folder_id" aria-label="Carpeta de archivo"><option value="">Sin carpeta</option>@foreach($archiveFolders as $folder)<option value="{{ $folder->id }}">{{ $folder->name }}</option>@endforeach</select>
            <button class="primary-action" type="submit"><i class="bi bi-archive me-1" aria-hidden="true"></i>Archivar</button>
        </form>
    @endif
</section>
@endif

<section class="document-detail-grid document-detail-balanced">
    <article class="panel document-record">
        <div class="cite-hero"><span>CITE asignado</span><strong>{{ $document->cite }}</strong><small>{{ $document->document_date->format('d/m/Y') }} · {{ $document->office->name }}</small>@if($document->routeSheet)<em>Hoja de ruta {{ $document->routeSheet->route_number }}</em>@endif</div>
        <dl class="detail-list"><div><dt>Destinatario documental</dt><dd>{{ $document->recipient_name }}</dd></div><div><dt>Cargo</dt><dd>{{ $document->recipient_job_title ?: '—' }}</dd></div>@if($document->via_name)<div><dt>Vía</dt><dd>{{ $document->via_name }}{{ $document->via_job_title ? ' · '.$document->via_job_title : '' }}</dd></div>@endif @if($document->via2_name)<div><dt>Vía 2</dt><dd>{{ $document->via2_name }}{{ $document->via2_job_title ? ' · '.$document->via2_job_title : '' }}</dd></div>@endif<div><dt>Referencia</dt><dd>{{ $document->reference }}</dd></div><div><dt>Adjunto físico</dt><dd>{{ $document->attachment_description ?: '—' }}</dd></div><div><dt>N.º de hojas</dt><dd>{{ $document->page_count ?: '—' }}</dd></div></dl>
    </article>
    <article class="panel document-content">
        <div class="panel-header"><div><p class="eyebrow">Contenido</p><h2>{{ $document->type->name }}</h2></div></div>
        @if($document->content_html)
            <div class="document-body">{!! $document->content_html !!}</div>
        @else
            <p class="empty-state">Todavía no se registró el contenido del documento.</p>
        @endif
    </article>
    <aside class="panel files-panel files-panel-wide">
        <div class="panel-header"><div><p class="eyebrow">Expediente digital</p><h2>Archivos adjuntos</h2></div><span class="file-count">{{ $document->files->count() }}</span></div>
        <div class="files-panel-body"><div class="file-list">@forelse($document->files as $file)<a href="{{ route('correspondencia.documents.files.download', [$document, $file->id]) }}"><span>{{ str_starts_with($file->mime_type, 'image/') ? 'IMG' : 'PDF' }}</span><div><strong>{{ $file->original_name }}</strong><small>{{ number_format($file->size / 1024, 1) }} KB · {{ $file->created_at->format('d/m/Y H:i') }}</small></div><b>Descargar</b></a>@empty<p class="empty-state">Todavía no se cargó el respaldo digital.</p>@endforelse</div>@if(!$isExternal && $document->status !== 'routed')<a class="primary-action files-compose-action" href="{{ route('correspondencia.documents.compose', $document) }}">Editar contenido y respaldo</a>@else<span class="status-pill status-inactive">Expediente bloqueado</span>@endif</div>
    </aside>
</section>

@if($document->responseOrigin)
<section class="panel response-origin-card"><div><p class="eyebrow">Documento relacionado</p><h2>Respuesta a {{ $document->responseOrigin->document->cite }}</h2><p>{{ $document->responseOrigin->document->reference }}</p></div><a href="{{ route('correspondencia.documents.show', $document->responseOrigin->document) }}#atencion">Ver trámite original</a></section>
@endif

@if($workflowDerivation)
<section class="panel attention-panel" id="atencion">
    <div class="attention-heading"><div><p class="eyebrow">Atención del trámite</p><h2>{{ match($workflowDerivation->status){'in_progress'=>'En atención','responded'=>'Respuesta registrada','concluded'=>'Trámite concluido','archived'=>'Trámite archivado',default=>'Pendiente de atención'} }}</h2><p>Derivación recibida de {{ $workflowDerivation->sender_display_name }} · {{ $workflowDerivation->sender_display_office }}</p></div><span class="workflow-state workflow-{{ $workflowDerivation->status }}">{{ match($workflowDerivation->status){'in_progress'=>'En atención','responded'=>'Respondido','concluded'=>'Concluido','archived'=>'Archivado',default=>'Pendiente'} }}</span></div>
    @error('workflow')<div class="form-error-summary attention-error" role="alert">{{ $message }}</div>@enderror
    @if($workflowDerivation->status === 'pending')
        <div class="attention-action"><p>Confirme que inicia el tratamiento de este documento. La fecha y el responsable quedarán registrados.</p><form novalidate method="POST" action="{{ route('correspondencia.documents.derivations.attend', [$document, $workflowDerivation]) }}" data-process-busy="Guardando…" data-confirm-message="¿Iniciar la atención de este trámite?">@csrf<button class="primary-action" type="submit"><i class="bi bi-play-circle me-1" aria-hidden="true"></i>Iniciar atención</button></form></div>
    @elseif($workflowDerivation->status === 'in_progress')
        <div class="attention-response-grid">
            <form novalidate method="POST" action="{{ route('correspondencia.documents.derivations.respond', [$document, $workflowDerivation]) }}" data-process-busy="Guardando…" data-confirm-message="¿Registrar la respuesta?">@csrf @method('PATCH')<label for="final_response">Respuesta o proveído final *</label><textarea id="final_response" name="final_response" rows="5" placeholder="Describa el resultado de la atención, decisión adoptada o respuesta final">{{ old('final_response') }}</textarea>@error('final_response')<p class="field-error">{{ $message }}</p>@enderror<button class="primary-action" type="submit"><i class="bi bi-reply me-1" aria-hidden="true"></i>Registrar respuesta</button></form>
            <aside><p class="eyebrow">Respuesta formal</p><h3>{{ $workflowDerivation->responseDocument ? 'Documento relacionado' : 'Crear documento de respuesta' }}</h3><p>{{ $workflowDerivation->responseDocument ? 'La respuesta formal ya fue vinculada a este trámite.' : 'Genere un nuevo CITE y redacte la respuesta utilizando el flujo habitual.' }}</p>@if($workflowDerivation->responseDocument)<a class="secondary-action" href="{{ $workflowDerivation->responseDocument->status === 'routed' ? route('correspondencia.documents.show', $workflowDerivation->responseDocument) : route('correspondencia.documents.compose', $workflowDerivation->responseDocument) }}">{{ $workflowDerivation->responseDocument->cite }}</a>@else<a class="secondary-action" href="{{ route('correspondencia.documents.create', ['response_to' => $workflowDerivation->id]) }}">Generar respuesta</a>@endif</aside>
        </div>
    @elseif($workflowDerivation->status === 'responded')
        <div class="final-response"><span>Respuesta final</span><p>{{ $workflowDerivation->final_response }}</p>@if($workflowDerivation->responseDocument)<a href="{{ route('correspondencia.documents.show', $workflowDerivation->responseDocument) }}">Ver documento {{ $workflowDerivation->responseDocument->cite }}</a>@endif</div><form novalidate class="conclude-form" method="POST" action="{{ route('correspondencia.documents.derivations.conclude', [$document, $workflowDerivation]) }}" onsubmit="return confirm('¿Concluir definitivamente la atención de este trámite?')" data-process-busy="Guardando…" data-process-confirmation="custom">@csrf<button class="primary-action" type="submit"><i class="bi bi-check-circle me-1" aria-hidden="true"></i>Marcar como concluido</button></form>
    @elseif(in_array($workflowDerivation->status, ['concluded', 'archived'], true))
        <div class="final-response"><span>Respuesta final</span><p>{{ $workflowDerivation->final_response ?: 'Respuesta formal vinculada al documento relacionado.' }}</p>@if($workflowDerivation->responseDocument)<a href="{{ route('correspondencia.documents.show', $workflowDerivation->responseDocument) }}">Ver documento {{ $workflowDerivation->responseDocument->cite }}</a>@endif<small>Concluido el {{ $workflowDerivation->concluded_at?->format('d/m/Y H:i') }}</small></div>
    @endif
</section>
@endif

<style>
.derivation-panel .derivation-grid{gap:1rem 1.25rem}
.derivation-panel .form-field>label{display:block;margin-bottom:.5rem;font-size:.76rem;font-weight:800;line-height:1.2}
.derivation-panel .derivation-grid select,.derivation-panel .derivation-grid input[type="date"]{height:52px;min-height:52px;padding:.7rem .85rem;font-size:.78rem;line-height:1.2}
.derivation-panel .derivation-grid textarea{padding:.85rem;font-size:.78rem;line-height:1.5}
.derivation-panel .derivation-grid .form-field>small{min-height:1rem;margin-top:.4rem;font-size:.64rem;line-height:1.4}
.derivation-panel .urgent-check{min-height:76px;align-items:flex-start;padding:1rem}
.derivation-panel .urgent-check strong{font-size:.76rem;line-height:1.2}
.derivation-panel .urgent-check small{font-size:.64rem;line-height:1.4}
.derivation-panel .derivation-actions{gap:.75rem}
.derivation-panel .derivation-actions button,.derivation-panel .derivation-actions button.primary-action{display:inline-flex;min-width:175px;min-height:52px;align-items:center;justify-content:center;margin:0;padding:.75rem 1.1rem;border-radius:10px;font-size:.78rem;font-weight:800;line-height:1;background:#fff;color:var(--blue);box-shadow:none}
.derivation-panel .derivation-actions button.primary-action{border-color:var(--blue);background:var(--blue);color:#fff;box-shadow:0 7px 18px rgba(23,107,157,.2)}
.derivation-panel .derivation-actions button.primary-action:disabled{background:#9db8c9;border-color:#9db8c9;color:#fff;opacity:.72}
.route-print-actions{display:flex;align-items:center;gap:.7rem}.route-print-actions .primary-action{padding:.58rem .8rem;font-size:.68rem}
.document-archive-bar{max-width:1400px;margin:0 auto 1rem;display:flex;align-items:center;justify-content:space-between;gap:1rem}.document-archive-bar h2,.document-archive-bar p{margin:0}.document-archive-bar>div>p:last-child{margin-top:.3rem;color:var(--muted);font-size:.7rem}.document-archive-bar form{display:flex;align-items:center;gap:.65rem}.document-archive-bar select{min-width:180px;padding:.72rem;border:1px solid #ccd6de;border-radius:9px;background:#fff}.document-archive-bar .primary-action{white-space:nowrap;cursor:pointer}@media(max-width:720px){.document-archive-bar,.document-archive-bar form{align-items:stretch;flex-direction:column}.document-archive-bar select{width:100%}}
.external-document-banner{max-width:1400px;margin:0 auto 1rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;border-left:4px solid var(--blue)}.external-document-banner h2,.external-document-banner p{margin:0}.external-document-banner>div>p:last-child{margin-top:.35rem;color:var(--muted);font-size:.72rem}.external-document-banner dl{display:flex;gap:1.5rem;margin:0}.external-document-banner dt{color:var(--muted);font-size:.6rem}.external-document-banner dd{margin:.2rem 0 0;font-family:ui-monospace,monospace;font-size:.72rem;font-weight:800}@media(max-width:650px){.external-document-banner,.external-document-banner dl{align-items:flex-start;flex-direction:column}}
.response-origin-card,.attention-panel{max-width:1400px;margin:1rem auto 0}.response-origin-card{display:flex;align-items:center;justify-content:space-between;border-left:4px solid var(--teal)}.response-origin-card h2,.response-origin-card p{margin:0}.response-origin-card>div>p:last-child{margin-top:.3rem;color:var(--muted);font-size:.7rem}.response-origin-card>a{color:var(--blue);font-size:.72rem;font-weight:800}.attention-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;padding-bottom:1rem;border-bottom:1px solid var(--line)}.attention-heading h2,.attention-heading p{margin:0}.attention-heading>div>p:last-child{margin-top:.35rem;color:var(--muted);font-size:.7rem}.workflow-state{padding:.38rem .65rem;border-radius:999px;background:#edf1f4;color:#536174;font-size:.65rem;font-weight:800}.workflow-in_progress{background:#fff2d9;color:#93601b}.workflow-responded{background:#e4f1f9;color:#17658e}.workflow-concluded{background:#e7f6ef;color:#177158}.workflow-archived{background:#edf0f5;color:#45546a}.attention-action{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding-top:1rem}.attention-action p{margin:0;color:var(--muted);font-size:.75rem}.attention-action .primary-action,.attention-response-grid .primary-action,.conclude-form .primary-action{cursor:pointer}.attention-response-grid{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(260px,.5fr);gap:1rem;padding-top:1rem}.attention-response-grid form{display:flex;flex-direction:column;align-items:flex-start}.attention-response-grid label{margin-bottom:.45rem;font-size:.75rem;font-weight:800}.attention-response-grid textarea{width:100%;padding:.8rem;border:1px solid #ccd6de;border-radius:9px;resize:vertical;font:inherit}.attention-response-grid form .primary-action{margin-top:.75rem}.attention-response-grid aside{padding:1rem;border:1px solid var(--line);border-radius:11px;background:#f8fafb}.attention-response-grid aside h3,.attention-response-grid aside p{margin:0}.attention-response-grid aside>p:not(.eyebrow){margin:.4rem 0 1rem;color:var(--muted);font-size:.7rem;line-height:1.5}.attention-response-grid .secondary-action{display:inline-flex;align-items:center;justify-content:center;padding:.7rem .85rem;border:1px solid var(--teal);border-radius:9px;background:#fff;color:var(--teal);font-size:.7rem;font-weight:800}.final-response{margin-top:1rem;padding:1rem;border-radius:10px;background:#f7fafb}.final-response>span{color:var(--muted);font-size:.62rem;font-weight:800;text-transform:uppercase}.final-response p{margin:.4rem 0;white-space:pre-wrap;font-size:.78rem;line-height:1.6}.final-response a{color:var(--blue);font-size:.7rem;font-weight:800}.final-response small{display:block;margin-top:.5rem;color:var(--muted);font-size:.65rem}.conclude-form{display:flex;justify-content:flex-end;margin-top:1rem}@media(max-width:720px){.response-origin-card,.attention-heading,.attention-action{align-items:stretch;flex-direction:column}.attention-response-grid{grid-template-columns:1fr}.conclude-form .primary-action{width:100%}}
@media(max-width:800px){.derivation-panel .derivation-actions button,.derivation-panel .derivation-actions button.primary-action{width:100%}}
</style>

<section class="panel derivation-panel" id="derivacion">
    <div class="derivation-heading"><div><p class="eyebrow">Flujo de correspondencia</p><h2>Derivar hoja de ruta</h2><p>La persona receptora de esta derivación es independiente del destinatario escrito en el documento.</p></div>@if($document->routeSheet)<div class="derivation-route"><span>Hoja de ruta</span><strong>{{ $document->routeSheet->route_number }}</strong></div>@endif</div>
    @if($errors->hasAny(['derivation','derived_to','type','action','instructions','response_due_at']))<div class="form-error-summary derivation-errors" role="alert"><strong>No se pudo guardar la derivación</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if($isExternal && $document->externalCorrespondence->status === 'pending')
        <div class="derivation-empty"><strong>Recepción pendiente de despacho.</strong><p>La primera derivación debe realizarse desde Ventanilla para mantener sincronizada la bandeja externa.</p>@can('correspondencia.manage-external-correspondence')<a class="primary-action" href="{{ route('correspondencia.external.show', $document->externalCorrespondence) }}#despacho">Ir a despacho</a>@endcan</div>
    @elseif(!$document->routeSheet)
        <div class="derivation-empty"><strong>El documento todavía no tiene hoja de ruta.</strong><p>Créela desde la elaboración antes de iniciar una derivación.</p><a class="primary-action" href="{{ route('correspondencia.documents.compose', $document) }}">Crear hoja de ruta</a></div>
    @elseif(!$canDerive)
        @if($workflowDerivation && in_array($workflowDerivation->status, ['responded', 'concluded', 'archived'], true))<div class="derivation-empty"><strong>La atención ya no admite nuevas derivaciones.</strong><p>El trámite fue respondido o concluido. Consulte la sección de atención para revisar su resultado.</p></div>@else<div class="derivation-empty"><strong>Primero debe recibir el documento.</strong><p>Use “Recibir y derivar” desde su bandeja de entrada para continuar el flujo.</p><a class="primary-action" href="{{ route('correspondencia.inbox') }}">Ir a bandeja de entrada</a></div>@endif
    @else
        @php($hasOfficial = $document->derivations->contains(fn($item) => $item->type === 'official' && $item->status === 'sent'))
        <form novalidate class="derivation-form" method="POST" action="{{ route('correspondencia.documents.derivations.store', $document) }}" id="derivation-form" data-process-busy="Guardando…" data-process-confirmation="custom">@csrf<input type="hidden" name="type" id="derivation-type" value="{{ old('type') }}">
            <div class="derivation-grid">
                <div class="form-field derivation-target">
                    <label for="derived_to">Derivar a *</label>
                    <select id="derived_to" name="derived_to">
                        <option value="">Seleccione un trabajador</option>
                        @foreach($derivationTargets as $target)
                            <option value="{{ $target->id }}" data-office="{{ $target->office?->name }}" data-job-title="{{ $target->job_title }}" @selected((string)old('derived_to') === (string)$target->id)>{{ $target->name }} · {{ $target->office?->name }}</option>
                        @endforeach
                    </select>
                    <small id="derivation-target-detail">Seleccione a la persona que recibirá la hoja de ruta.</small>
                    @error('derived_to')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>
                <label class="urgent-check">
                    <input type="hidden" name="urgent" value="0">
                    <input type="checkbox" name="urgent" value="1" @checked(old('urgent'))><span><strong>Urgente</strong><small>Destaca la derivación para atención prioritaria.</small></span>
                </label>
                <div class="form-field derivation-instructions">
                    <label for="instructions">Proveído o instrucciones *</label>
                    <textarea style="resize:none; field-sizing:content" id="instructions" name="instructions" rows="2" placeholder="Indique claramente qué debe realizar el receptor">{{ old('instructions') }}</textarea>
                    <small><span id="instructions-count">0</span>/2000 caracteres</small>@error('instructions')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="form-field"><label for="action">Acción solicitada *</label><select id="action" name="action"><option value="">Seleccione una acción</option>@foreach($derivationActions as $action)<option value="{{ $action }}" @selected(old('action') === $action)>{{ $action }}</option>@endforeach</select>@error('action')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="form-field">
                    <label for="response_due_at">Fecha máxima de respuesta</label><input id="response_due_at" type="date" name="response_due_at" value="{{ old('response_due_at') }}">
                @error('response_due_at')<p class="field-error">{{ $message }}</p>@enderror</div>
            </div>
            <div class="derivation-actions"><button class="primary-action" type="button" data-derive-as="official" @disabled($hasOfficial)><i class="bi bi-send me-1" aria-hidden="true"></i>Derivar oficial</button><button type="button" data-derive-as="copy"><i class="bi bi-send me-1" aria-hidden="true"></i>Derivar copia</button>@if($hasOfficial)<small>Ya existe una derivación oficial activa.</small>@endif</div>
        </form>
    @endif
</section>

<section class="panel derivation-history">
    <div class="panel-header"><div><p class="eyebrow">Trazabilidad</p><h2>Historial de derivaciones</h2></div><div class="route-print-actions">@if($document->routeSheet && $document->derivations->isNotEmpty())<a class="primary-action" href="{{ route('correspondencia.documents.route-sheet.print', $document) }}" target="_blank" rel="noopener">Imprimir hoja de ruta</a>@endif<span class="file-count">{{ $document->derivations->count() }}</span></div></div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>Tipo</th><th>Derivado a</th><th>Acción</th><th>Fecha límite</th><th>Estado</th><th>Enviado</th><th>Opciones</th></tr></thead><tbody>@forelse($document->derivations->sortByDesc('created_at') as $derivation)<tr><td><span class="derivation-type {{ $derivation->type === 'official' ? 'official' : 'copy' }}">{{ $derivation->type === 'official' ? 'Oficial' : 'Copia' }}</span>@if($derivation->urgent)<small class="urgent-label">Urgente</small>@endif</td><td><strong>{{ $derivation->recipient_display_name }}</strong><small class="table-subline">{{ $derivation->recipient_display_office }} · {{ $derivation->recipient_display_job_title }}</small></td><td><strong>{{ $derivation->action }}</strong><small class="table-subline">{{ $derivation->instructions }}</small></td><td>{{ $derivation->response_due_at?->format('d/m/Y') ?: 'Sin fecha' }}</td><td><span class="status-pill {{ in_array($derivation->status, ['sent','responded','concluded'], true) ? 'status-active' : 'status-inactive' }}">{{ match($derivation->status){'sent'=>'Enviada','pending'=>'Pendiente','in_progress'=>'En atención','responded'=>'Respondida','concluded'=>'Concluida','forwarded'=>'Derivada nuevamente','archived'=>'Concluida y archivada','cancelled'=>'Cancelada',default=>'Procesada'} }}</span>@if($derivation->cancelled_at)<small class="table-subline">{{ $derivation->cancelled_at->format('d/m/Y H:i') }}</small>@endif</td><td>{{ $derivation->created_at->format('d/m/Y H:i') }}<small class="table-subline">Por {{ $derivation->sender_display_name }} · {{ $derivation->sender_display_job_title }} · {{ $derivation->sender_display_office }}</small></td><td class="actions-cell">@if($derivation->status === 'sent' && (auth('correspondencia')->user()->is_admin || $derivation->created_by === auth('correspondencia')->id()))<form novalidate method="POST" action="{{ route('correspondencia.documents.derivations.cancel', [$document, $derivation]) }}" onsubmit="return confirm('¿Cancelar esta derivación?')" data-process-busy="Guardando…" data-process-confirmation="custom">@csrf @method('DELETE')<button><i class="bi bi-x-lg me-1" aria-hidden="true"></i>Cancelar</button></form>@else<span class="table-subline">Sin acciones</span>@endif</td></tr>@empty<tr><td colspan="7" class="empty-table">El documento todavía no fue derivado.</td></tr>@endforelse</tbody></table></div>
</section>

<dialog class="app-modal derivation-confirm-modal" id="derivation-confirm-modal" aria-labelledby="derivation-confirm-title"><div class="modal-card"><div class="modal-header"><div><p class="eyebrow">Confirmar envío</p><h2 id="derivation-confirm-title">Confirmar derivación</h2></div><button class="modal-close" type="button" data-close-derivation-modal><i class="bi bi-x-lg me-1" aria-hidden="true"></i>Cerrar</button></div><p class="modal-intro">Revise los datos antes de enviar la hoja de ruta. Esta operación quedará registrada.</p><dl class="confirmation-details"><div><dt>Tipo</dt><dd id="confirm-derivation-type">—</dd></div><div><dt>Derivar a</dt><dd id="confirm-derivation-target">—</dd></div><div><dt>Acción</dt><dd id="confirm-derivation-action">—</dd></div><div><dt>Prioridad</dt><dd id="confirm-derivation-priority">Normal</dd></div><div><dt>Fecha límite</dt><dd id="confirm-derivation-due">Sin fecha</dd></div><div class="confirmation-wide"><dt>Proveído</dt><dd id="confirm-derivation-instructions">—</dd></div></dl><div class="form-actions"><button class="modal-cancel" type="button" data-close-derivation-modal><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Volver y revisar</button><button class="primary-action" type="button" id="confirm-derivation-submit"><i class="bi bi-send me-1" aria-hidden="true"></i>Confirmar y derivar</button></div></div></dialog>
@endsection
