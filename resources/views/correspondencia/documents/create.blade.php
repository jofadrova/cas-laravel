@extends('correspondencia.layouts.app')
@section('title', 'Nuevo documento')
@section('content')
<section class="page-heading document-heading">
    <div><p class="eyebrow">Correspondencia institucional</p><h1>Crear nuevo documento</h1><p>Registre los datos esenciales; el sistema asignará el CITE de forma segura según el tipo documental.</p></div>
    <span class="step-badge">Paso 1 de 2 · Registro</span>
</section>

@if($responseDerivation)
<section class="panel response-context"><div><p class="eyebrow">Documento de respuesta</p><h2>Respuesta a {{ $responseDerivation->document->cite }}</h2><p>{{ $responseDerivation->document->reference }}</p></div><a href="{{ route('correspondencia.documents.show', $responseDerivation->document) }}#atencion">Volver al trámite</a></section>
@endif

<form novalidate class="document-create" method="POST" action="{{ route('correspondencia.documents.store') }}" data-process-busy="Guardando…" data-confirm-message="¿Guardar los cambios?">
    @csrf
    @if($responseDerivation)<input type="hidden" name="response_derivation_id" value="{{ $responseDerivation->id }}">@endif
    @if($errors->any())<div class="form-error-summary" role="alert"><strong>No se pudo continuar</strong><p>Revise los siguientes campos:</p><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="document-main">
        <section class="panel document-section">
            <div class="section-heading"><span>01</span><div><h2>Identificación</h2><p>Seleccione el documento y confirme la fecha de emisión.</p></div></div>
            <div class="form-grid">
                <div class="form-field form-span-2"><label for="document_type_id">Tipo de documento *</label><select id="document_type_id" name="document_type_id">
                    <option value="">Seleccione un tipo documental</option>
                    @foreach($types as $type)<option value="{{ $type->id }}" @selected(old('document_type_id') == $type->id) data-own-cite="{{ $type->has_own_cite ? '1' : '0' }}" data-preview="{{ $type->has_own_cite ? 'CITE proporcionado por el usuario' : $type->citePreview() }}">{{ $type->name }} ({{ $type->abbreviation }})</option>@endforeach
                </select>@if($types->isEmpty())<p class="field-error">No tiene tipos documentales autorizados. Solicite acceso al administrador.</p>@endif @error('document_type_id')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="form-field"><label for="document_date">Fecha del documento *</label><input id="document_date" type="date" name="document_date" value="{{ old('document_date', now()->toDateString()) }}">@error('document_date')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="form-field"><label>CITE</label><div class="generated-cite" id="generated-cite">Se asignará al guardar</div></div>
                <div class="form-field form-span-2 own-cite-field" id="own-cite-field" hidden><label for="own_cite">CITE propio *</label><input id="own_cite" name="own_cite" value="{{ old('own_cite') }}" placeholder="Ingrese el CITE que ya posee el documento">@error('own_cite')<p class="field-error">{{ $message }}</p>@enderror</div>
            </div>
        </section>

        <section class="panel document-section">
            <div class="section-heading"><span>02</span><div><h2>Destinatario y vía</h2><p>La vía es opcional y solo debe registrarse cuando corresponda.</p></div></div>
            <div class="form-grid">
                <div class="form-field"><label for="recipient_user_id">Destinatario *</label><select id="recipient_user_id" name="recipient_user_id"><option value="">Seleccione un usuario activo</option>@foreach($recipients as $recipient)<option value="{{ $recipient->id }}" data-job-title="{{ $recipient->job_title }}" @selected((string)old('recipient_user_id', $responseDerivation?->created_by) === (string)$recipient->id)>{{ $recipient->name }}{{ $recipient->office ? ' · '.$recipient->office->name : '' }}</option>@endforeach</select>@error('recipient_user_id')<p class="field-error">{{ $message }}</p>@enderror @if($recipients->isEmpty())<p class="field-warning">No existen usuarios activos disponibles como destinatarios.</p>@endif</div>
                <div class="form-field"><label for="recipient_job_title_display">Cargo del destinatario</label><input id="recipient_job_title_display" value="" readonly placeholder="Se completará al seleccionar el destinatario"><small>El cargo proviene del perfil del usuario.</small></div>
                <div class="form-field"><label for="via_user_id">Vía</label><select id="via_user_id" name="via_user_id"><option value="">Sin vía</option>@foreach($recipients as $worker)<option value="{{ $worker->id }}" data-job-title="{{ $worker->job_title }}" @selected((string)old('via_user_id') === (string)$worker->id)>{{ $worker->name }}{{ $worker->office ? ' · '.$worker->office->name : '' }}</option>@endforeach</select>@error('via_user_id')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="form-field"><label for="via_job_title_display">Cargo vía</label><input id="via_job_title_display" value="" readonly placeholder="Se completará al seleccionar la vía"><small>El cargo proviene del perfil del trabajador.</small></div>
                <div class="form-span-2 add-via-row"><button type="button" id="add-second-via" aria-expanded="{{ old('via2_user_id') ? 'true' : 'false' }}"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i><span data-via-label>{{ old('via2_user_id') ? 'Quitar segunda vía' : 'Agregar otra vía' }}</span></button></div>
                <div class="form-field second-via-field" @if(!old('via2_user_id')) hidden @endif><label for="via2_user_id">Vía 2</label><select id="via2_user_id" name="via2_user_id"><option value="">Seleccione la segunda vía</option>@foreach($recipients as $worker)<option value="{{ $worker->id }}" data-job-title="{{ $worker->job_title }}" @selected((string)old('via2_user_id') === (string)$worker->id)>{{ $worker->name }}{{ $worker->office ? ' · '.$worker->office->name : '' }}</option>@endforeach</select>@error('via2_user_id')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="form-field second-via-field" @if(!old('via2_user_id')) hidden @endif><label for="via2_job_title_display">Cargo vía 2</label><input id="via2_job_title_display" value="" readonly placeholder="Se completará al seleccionar la segunda vía"><small>El cargo proviene del perfil del trabajador.</small></div>
            </div>
        </section>

        <section class="panel document-section">
            <div class="section-heading"><span>03</span><div><h2>Contenido y anexos</h2><p>Use una referencia breve y descriptiva para facilitar búsquedas posteriores.</p></div></div>
            <div class="form-grid">
                <div class="form-field form-span-2"><label for="reference">Referencia *</label><textarea id="reference" name="reference" rows="3" placeholder="Asunto principal del documento">{{ old('reference', $responseDerivation ? 'Respuesta a '.$responseDerivation->document->cite.': '.$responseDerivation->document->reference : '') }}</textarea><small><span id="reference-count">0</span>/500 caracteres</small>@error('reference')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="form-field"><label for="attachment_description">Adjuntos físicos</label><input id="attachment_description" name="attachment_description" value="{{ old('attachment_description') }}" placeholder="Ej. Informe técnico y 2 planillas">@error('attachment_description')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="form-field"><label for="page_count">Número de hojas</label><input id="page_count" type="number" name="page_count" value="{{ old('page_count') }}" placeholder="Ej. 3">@error('page_count')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="form-field form-span-2"><label for="copy_to">Con copia a</label><textarea id="copy_to" name="copy_to" rows="2" placeholder="Una persona o unidad por línea">{{ old('copy_to') }}</textarea>@error('copy_to')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="form-field form-span-2"><label for="notes">Observaciones internas</label><textarea id="notes" name="notes" rows="2" placeholder="No formarán parte del CITE">{{ old('notes') }}</textarea>@error('notes')<p class="field-error">{{ $message }}</p>@enderror</div>
            </div>
        </section>
    </div>

    <aside class="document-aside">
        <section class="panel sender-card"><p class="eyebrow">Remitente</p><div class="sender-person"><span>{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span><div><strong>{{ $user->name }}</strong><small>{{ $user->job_title ?: 'Cargo no registrado' }}</small></div></div><dl><div><dt>Oficina</dt><dd>{{ $user->office->name }}</dd></div><div><dt>Código</dt><dd>{{ $user->office->document_code }}</dd></div><div><dt>Rúbrica</dt><dd>{{ $user->rubric ?: '—' }}</dd></div></dl></section>
        <section class="panel creation-summary"><h2>Siguiente paso</h2><ul><li>El CITE automático se reserva una sola vez.</li><li>Redactará el contenido en el editor avanzado.</li><li>Podrá cargar el respaldo y crear la hoja de ruta.</li></ul><button class="primary-action" type="submit"><i class="bi bi-arrow-right me-1" aria-hidden="true"></i>Continuar a elaboración <span>→</span></button><a href="{{ route('correspondencia.dashboard') }}">Cancelar</a></section>
    </aside>
</form>
@if($responseDerivation)<style>.response-context{max-width:1400px;margin:0 auto 1rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;border-left:4px solid var(--teal)}.response-context h2,.response-context p{margin:0}.response-context>div>p:last-child{margin-top:.3rem;color:var(--muted);font-size:.72rem}.response-context>a{color:var(--blue);font-size:.72rem;font-weight:800}</style>@endif
@endsection
