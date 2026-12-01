@extends('correspondencia.layouts.app')
@section('title', 'Organigrama de '.$institution->name)
@section('content')
    <section class="page-heading"><div><p class="eyebrow">{{ $institution->name }}</p><h1>Organigrama institucional</h1><p>Representación jerárquica de las oficinas y dependencias registradas.</p></div><div class="heading-actions"><a href="{{ route('correspondencia.admin.offices.index', $institution) }}">Administrar oficinas</a></div></section>
    <section class="panel org-chart-wrap">@if($tree->isEmpty())<p class="empty-state">No hay oficinas registradas.</p>@else<div class="org-chart"><ul>@foreach($tree as $office)<li>@include('correspondencia.admin.offices._chart_node', ['office' => $office])</li>@endforeach</ul></div>@endif</section>
@endsection
