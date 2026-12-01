@extends('correspondencia.layouts.app')
@section('title', 'Instituciones')
@section('content')
    <section class="page-heading">
        <div><p class="eyebrow">Administración</p><h1>Instituciones</h1><p>Configura las instituciones que participan en la gestión documental.</p></div>
        <a class="primary-action" href="{{ route('correspondencia.admin.institutions.create') }}">＋ Nueva institución</a>
    </section>

    <section class="panel users-panel">
        <form novalidate class="filter-bar" method="GET" action="{{ route('correspondencia.admin.institutions.index') }}" data-process-busy="Consultando…">
            <label class="search-field"><span class="sr-only">Buscar instituciones</span><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Buscar por nombre o sigla"></label>
            <select name="status" aria-label="Filtrar por estado"><option value="">Todos los estados</option><option value="active" @selected(($filters['status'] ?? '') === 'active')>Activas</option><option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactivas</option></select>
            <button type="submit"><i class="bi bi-funnel me-1" aria-hidden="true"></i>Filtrar</button>
            @if(array_filter($filters))<a href="{{ route('correspondencia.admin.institutions.index') }}">Limpiar</a>@endif
        </form>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Institución</th><th>Sigla</th><th>Código de ruta</th><th>Teléfonos</th><th>Estado</th><th><span class="sr-only">Acciones</span></th></tr></thead>
                <tbody>
                @forelse($institutions as $institution)
                    <tr>
                        <td><div class="table-user">@if($institution->logo_path)<img class="table-logo" src="{{ Storage::url($institution->logo_path) }}" alt="">@else<span class="avatar">{{ mb_strtoupper(mb_substr($institution->name, 0, 1)) }}</span>@endif<span><strong>{{ $institution->name }}</strong><small>{{ $institution->address ?: 'Sin dirección registrada' }}</small></span></div></td>
                        <td>{{ $institution->full_acronym ?: '—' }}</td><td><span class="route-code">{{ $institution->route_code }}</span></td><td>{{ $institution->phones ?: '—' }}</td>
                        <td><span class="status-pill {{ $institution->active ? 'status-active' : 'status-inactive' }}">{{ $institution->active ? 'Activa' : 'Inactiva' }}</span></td>
                        <td class="actions-cell"><a href="{{ route('correspondencia.admin.offices.index', $institution) }}">Oficinas</a><a href="{{ route('correspondencia.admin.institutions.show', $institution) }}">Ver</a><a href="{{ route('correspondencia.admin.institutions.edit', $institution) }}">Editar</a></td>
                    </tr>
                @empty<tr><td colspan="6" class="empty-table">No se encontraron instituciones.</td></tr>@endforelse
                </tbody>
            </table>
        </div>
        @if($institutions->hasPages())<div class="pagination">{{ $institutions->links() }}</div>@endif
    </section>
@endsection
