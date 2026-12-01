@extends('correspondencia.layouts.app')
@section('title', 'Editar '.$documentType->name)
@section('content')
<section class="page-heading"><div><p class="eyebrow">Tipos de documento</p><h1>Editar {{ $documentType->name }}</h1><p>Los cambios se aplicarán a nuevos documentos; los ya emitidos conservarán su trazabilidad.</p></div></section><form novalidate class="panel entity-form document-type-form" method="POST" action="{{ route('correspondencia.admin.document-types.update', $documentType) }}" enctype="multipart/form-data" data-process-busy="Guardando…" data-confirm-message="¿Guardar los cambios?">@csrf @method('PUT') @include('correspondencia.admin.document-types._form')</form>
@endsection
