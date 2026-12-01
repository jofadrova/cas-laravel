@extends('correspondencia.layouts.app')
@section('title', 'Nuevo tipo de documento')
@section('content')
<section class="page-heading"><div><p class="eyebrow">Configuración documental</p><h1>Nuevo tipo de documento</h1><p>Configura su identidad, numeración CITE y plantillas.</p></div></section><form novalidate class="panel entity-form document-type-form" method="POST" action="{{ route('correspondencia.admin.document-types.store') }}" enctype="multipart/form-data" data-process-busy="Guardando…" data-confirm-message="¿Guardar los cambios?">@csrf @include('correspondencia.admin.document-types._form')</form>
@endsection
