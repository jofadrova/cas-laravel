@extends('correspondencia.layouts.app')
@section('title', 'Editar recepción externa')
@section('content')
<section class="page-heading"><div><p class="eyebrow">Ventanilla · corrección controlada</p><h1>Editar recepción</h1><p>{{ $external->document->routeSheet->route_number }} · {{ $external->document->reference }}</p></div><span class="status-pill status-inactive">Pendiente de despacho</span></section>
<form novalidate method="POST" action="{{ route('correspondencia.external.update', $external) }}" enctype="multipart/form-data" data-process-busy="Guardando…" data-confirm-message="¿Guardar los cambios?">@csrf @method('PUT') @include('correspondencia.external._form')</form>
@endsection
