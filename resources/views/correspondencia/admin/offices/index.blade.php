@extends('correspondencia.layouts.app')
@section('title', 'Oficinas de '.$institution->name)
@section('content')
    <section class="page-heading"><div><p class="eyebrow">{{ $institution->name }}</p><h1>Oficinas y dependencias</h1><p>Administra la jerarquía institucional que alimentará el organigrama y los flujos documentales.</p></div><div class="heading-actions">@if($offices->isNotEmpty())<a href="{{ route('correspondencia.admin.offices.chart', $institution) }}">Ver organigrama</a>@endif<a class="primary-action" href="{{ route('correspondencia.admin.offices.create', $institution) }}">＋ Nueva oficina</a></div></section>
    @if($offices->isEmpty())
        <article class="panel empty-structure"><span>CABEZA</span><h2>Comienza por la máxima autoridad</h2><p>Crea la primera oficina sin dependencia superior, por ejemplo Presidencia, Dirección Ejecutiva o Gerencia General.</p><a class="primary-action" href="{{ route('correspondencia.admin.offices.create', $institution) }}">Crear cabeza institucional</a></article>
    @else
        <section class="panel hierarchy-panel"><div class="hierarchy-legend"><span><i class="legend-root"></i>Cabeza institucional</span><span><i class="legend-child"></i>Dependencia subordinada</span><span>{{ $offices->count() }} oficinas</span></div><div class="hierarchy-list">@foreach($tree as $office)@include('correspondencia.admin.offices._tree_row', ['office' => $office, 'depth' => 0])@endforeach</div></section>
    @endif
@endsection
