@extends('correspondencia.layouts.app')
@section('title', 'Editar oficina')
@section('content')
    <section class="page-heading"><div><p class="eyebrow">{{ $institution->name }} / Oficinas</p><h1>Editar oficina</h1><p>Actualiza la información o reubica la dependencia sin romper la jerarquía.</p></div></section>
    <form novalidate class="panel entity-form institution-form" method="POST" action="{{ route('correspondencia.admin.offices.update', [$institution, $office]) }}" data-process-busy="Guardando…" data-confirm-message="¿Guardar los cambios?">@csrf @method('PUT') @include('correspondencia.admin.offices._form')</form>
@endsection
