@extends('correspondencia.layouts.app')
@section('title', 'Editar institución')
@section('content')
    <section class="page-heading"><div><p class="eyebrow">Administración / Instituciones</p><h1>Editar institución</h1><p>Actualiza los datos institucionales y su identidad visual.</p></div></section>
    <form novalidate class="panel entity-form institution-form" method="POST" action="{{ route('correspondencia.admin.institutions.update', $institution) }}" enctype="multipart/form-data" data-process-busy="Guardando…" data-confirm-message="¿Guardar los cambios?">@csrf @method('PUT') @include('correspondencia.admin.institutions._form')</form>
@endsection
