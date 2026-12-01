@extends('correspondencia.layouts.app')
@section('title', 'Elaborar '.$document->type->name)
@section('content')
<section class="page-heading document-heading"><div><p class="eyebrow">{{ $document->cite }}</p><h1>Elaborar contenido</h1><p>{{ $document->recipient_name }} · {{ $document->reference }}</p></div><span class="step-badge">Paso 2 de 2 · Elaboración</span></section>

<form novalidate class="compose-layout" method="POST" action="{{ route('correspondencia.documents.compose.update', $document) }}" enctype="multipart/form-data" id="compose-form" data-process-busy="Guardando…" data-confirm-message="¿Guardar los cambios?">@csrf @method('PUT')
    <main class="compose-main">
        <section class="panel editor-panel">
            <div class="section-heading"><span>01</span><div><h2>Contenido del {{ mb_strtolower($document->type->name) }}</h2><p>Redacte y aplique formato al documento institucional.</p></div></div>
            <div class="rich-editor" data-rich-editor>
                <div class="editor-toolbar" role="toolbar" aria-label="Formato del contenido">
                    <select data-editor-block aria-label="Estilo de párrafo"><option value="p">Párrafo</option><option value="h2">Título</option><option value="h3">Subtítulo</option><option value="blockquote">Cita</option></select>
                    <span class="toolbar-divider"></span>
                    <button type="button" data-editor-command="bold"><i class="bi bi-type-bold me-1" aria-hidden="true"></i><strong>Negrita</strong></button><button type="button" data-editor-command="italic"><i class="bi bi-type-italic me-1" aria-hidden="true"></i><em>Cursiva</em></button><button type="button" data-editor-command="underline"><i class="bi bi-type-underline me-1" aria-hidden="true"></i><u>Subrayado</u></button>
                    <span class="toolbar-divider"></span>
                    <button type="button" data-editor-command="insertUnorderedList"><i class="bi bi-list-ul me-1" aria-hidden="true"></i>Viñetas</button><button type="button" data-editor-command="insertOrderedList"><i class="bi bi-list-ol me-1" aria-hidden="true"></i>Numeración</button>
                    <button type="button" data-editor-command="justifyLeft"><i class="bi bi-text-left me-1" aria-hidden="true"></i>Izquierda</button><button type="button" data-editor-command="justifyCenter"><i class="bi bi-text-center me-1" aria-hidden="true"></i>Centrar</button><button type="button" data-editor-command="justifyRight"><i class="bi bi-text-right me-1" aria-hidden="true"></i>Derecha</button>
                    <button type="button" data-editor-link><i class="bi bi-link-45deg me-1" aria-hidden="true"></i>Enlace</button><button type="button" data-editor-table><i class="bi bi-table me-1" aria-hidden="true"></i>Tabla</button><button type="button" data-editor-command="removeFormat"><i class="bi bi-eraser me-1" aria-hidden="true"></i>Limpiar formato</button>
                </div>
                <div class="editor-canvas" contenteditable="true" data-editor-canvas data-placeholder="Escriba aquí el contenido del informe..." aria-label="Contenido del documento">{!! $document->content_html !!}</div>
                <textarea class="sr-only" name="content_html" data-editor-input>{{ $document->content_html }}</textarea>
            </div>
            @error('content_html')<p class="field-error editor-error">{{ $message }}</p>@enderror
        </section>
    </main>
    <aside class="compose-aside">
        <section class="panel compose-summary"><p class="eyebrow">Documento</p><dl><div><dt>CITE</dt><dd>{{ $document->cite }}</dd></div><div><dt>Destinatario</dt><dd>{{ $document->recipient_name }}</dd></div><div><dt>Cargo</dt><dd>{{ $document->recipient_job_title ?: 'Sin cargo' }}</dd></div><div><dt>Referencia</dt><dd>{{ $document->reference }}</dd></div></dl><a class="text-action compose-edit-metadata" href="{{ route('correspondencia.documents.metadata.edit', $document) }}">Editar datos iniciales</a></section>
        <section class="panel digital-upload"><p class="eyebrow">Respaldo digital</p><h2>Adjuntar PDF o imagen</h2><p>Incorpore la versión firmada o escaneada. Máximo 15 MB.</p><input class="file-input" id="digital_file" type="file" name="digital_file" accept=".pdf,.jpg,.jpeg,.png,.webp"><label class="drop-file" for="digital_file"><span>↑</span><strong>Seleccionar archivo</strong><small id="digital-file-name">PDF, JPG, PNG o WEBP</small></label>@error('digital_file')<p class="field-error">{{ $message }}</p>@enderror</section>
        <section class="panel route-option"><p class="eyebrow">Seguimiento</p><h2>Hoja de ruta</h2>@if($document->routeSheet)<input type="hidden" name="create_route" value="0"><div class="route-created"><span>Hoja de ruta creada</span><strong>{{ $document->routeSheet->route_number }}</strong></div>@else<label class="route-toggle"><input type="hidden" name="create_route" value="0"><input type="checkbox" name="create_route" value="1" @checked((string)old('create_route', '1') === '1')><span><strong>Crear hoja de ruta</strong><small>Se asignará el correlativo institucional de {{ $document->document_date->year }} y quedará vinculada al documento.</small></span></label>@endif</section>
        <section class="panel compose-actions"><button class="primary-action" type="submit"><i class="bi bi-save me-1" aria-hidden="true"></i>Guardar elaboración</button><a href="{{ route('correspondencia.documents.show', $document) }}">Guardar después</a></section>
    </aside>
</form>
@endsection
