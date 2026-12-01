@extends('correspondencia.layouts.app')
@section('title', 'Nueva oficina')
@section('content')
    <section class="page-heading"><div><p class="eyebrow">{{ $institution->name }} / Oficinas</p><h1>Nueva oficina</h1><p>{{ $hasRoot ? 'Añade una dependencia y establece claramente su superior jerárquico.' : 'Registra la cabeza que iniciará el organigrama institucional.' }}</p></div></section>
    <form novalidate class="panel entity-form institution-form" method="POST" action="{{ route('correspondencia.admin.offices.store', $institution) }}" data-process-busy="Guardando…" data-confirm-message="¿Guardar los cambios?">@csrf @include('correspondencia.admin.offices._form')</form>
@endsection
