@extends('correspondencia.layouts.app')
@section('title', 'Oficinas')
@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">Administración</p>
            <h1>Oficinas y dependencias</h1>
            <p>Selecciona una institución para administrar su estructura organizacional.</p>
        </div>
        @can('correspondencia.manage-institutions')
            <a class="primary-action" href="{{ route('correspondencia.admin.institutions.create') }}">＋ Nueva institución</a>
        @endcan
    </section>

    @if($institutions->isEmpty())
        <article class="panel empty-structure">
            <span>PASO 1</span>
            <h2>Primero registra una institución</h2>
            <p>Las oficinas pertenecen a una institución. Una vez creada podrás registrar la cabeza institucional y todas sus dependencias.</p>
            @can('correspondencia.manage-institutions')
                <a class="primary-action" href="{{ route('correspondencia.admin.institutions.create') }}">Crear institución</a>
            @else
                <p class="field-warning">Solicita a un administrador que registre la institución.</p>
            @endcan
        </article>
    @else
        <section class="organization-grid">
            @foreach($institutions as $institution)
                <article class="panel organization-card">
                    <div class="organization-card-head">
                        @if($institution->logo_path)
                            <img src="{{ Storage::url($institution->logo_path) }}" alt="">
                        @else
                            <span>{{ mb_strtoupper(mb_substr($institution->full_acronym ?: $institution->name, 0, 2)) }}</span>
                        @endif
                        <div>
                            <h2>{{ $institution->name }}</h2>
                            <p>{{ $institution->full_acronym ?: 'Sin sigla' }} · Código {{ $institution->route_code }}</p>
                        </div>
                        <span class="status-pill {{ $institution->active ? 'status-active' : 'status-inactive' }}">{{ $institution->active ? 'Activa' : 'Inactiva' }}</span>
                    </div>
                    <div class="organization-stats">
                        <div><strong>{{ $institution->offices_count }}</strong><small>Oficinas registradas</small></div>
                        <div><strong>{{ $institution->active_offices_count }}</strong><small>Oficinas activas</small></div>
                    </div>
                    <div class="organization-actions">
                        <a class="primary-action" href="{{ route('correspondencia.admin.offices.index', $institution) }}">Administrar oficinas</a>
                        <a href="{{ route('correspondencia.admin.offices.create', $institution) }}">＋ Nueva oficina</a>
                        @if($institution->offices_count)<a href="{{ route('correspondencia.admin.offices.chart', $institution) }}">Ver organigrama</a>@endif
                    </div>
                </article>
            @endforeach
        </section>
    @endif
@endsection
