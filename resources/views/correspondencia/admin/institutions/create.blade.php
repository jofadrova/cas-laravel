@extends('correspondencia.layouts.app')
@section('title', 'Nueva institución')
@section('content')
    <section class="page-heading"><div><p class="eyebrow">Administración / Instituciones</p><h1>Crear institución</h1><p>Registra la organización que formará parte del gestor documental.</p></div></section>
    <form novalidate class="panel entity-form institution-form" method="POST" action="{{ route('correspondencia.admin.institutions.store') }}" enctype="multipart/form-data" data-process-busy="Guardando…" data-confirm-message="¿Guardar los cambios?">@csrf @include('correspondencia.admin.institutions._form')</form>
@endsection
