@extends('correspondencia.layouts.app')

@section('title', 'Inicio')

@section('content')
    <section class="page-heading dashboard-heading">
        <div class="dashboard-welcome">
            <p class="eyebrow">{{ now()->translatedFormat('l, d \d\e F \d\e Y') }}</p>
            <h1>Buenos días, {{ Str::before(auth('correspondencia')->user()->name, ' ') }}</h1>
            <p>{{ $isAdministrator ? 'Supervisa el acceso y la configuración general de CICE.' : 'Gestiona tu correspondencia desde un solo lugar.' }}</p>
        </div>
        <div class="dashboard-heading-tools">
            @if($institution)
                <aside class="dashboard-institution" aria-label="Institución de pertenencia">
                    <div class="dashboard-institution-logo">
                        @if($institution->logo_path)
                            <img src="{{ Storage::url($institution->logo_path) }}" alt="Logo de {{ $institution->name }}">
                        @else
                            <span aria-hidden="true">{{ mb_strtoupper(mb_substr($institution->full_acronym ?: $institution->name, 0, 2)) }}</span>
                        @endif
                    </div>
                    <div class="dashboard-institution-copy">
                        <strong>{{ $institution->name }}</strong>
                        <small>{{ auth('correspondencia')->user()->office->name }}</small>
                    </div>
                </aside>
            @endif
            @unless($isAdministrator)
                <a class="primary-action" href="{{ route('correspondencia.documents.create') }}"><x-correspondencia.ui-icon name="file-plus" /> Nuevo documento</a>
            @endunless
        </div>
    </section>

    <section class="metric-grid" aria-label="Resumen">
        @foreach($metrics as $metric)
            <a class="metric-card tone-{{ $metric['tone'] }}" href="{{ $metric['href'] }}" aria-label="Ir a {{ $metric['label'] }}">
                <span>{{ $metric['label'] }}</span>
                <strong>{{ number_format($metric['value']) }}</strong>
                <small>Información actual</small>
            </a>
        @endforeach
    </section>

    @if(array_sum($deadlineSummary) > 0)
        <a class="deadline-dashboard-alert" href="{{ route('correspondencia.alerts.index') }}"><span>!</span><div><strong>{{ $deadlineSummary['overdue'] }} vencidos · {{ $deadlineSummary['due_soon'] }} próximos a vencer · {{ $deadlineSummary['urgent'] }} urgentes</strong><small>Revise las fechas máximas de respuesta y priorice la atención.</small></div><b>Ver alertas</b></a>
    @endif

    <section class="dashboard-grid">
        <article class="panel panel-wide">
            <div class="panel-header">
                <div><p class="eyebrow">Accesos directos</p><h2>{{ $isAdministrator ? 'Administrar el sistema' : 'Trabajo frecuente' }}</h2></div>
            </div>
            <div class="quick-grid">
                @if($isAdministrator)
                    <a href="{{ route('correspondencia.admin.organization') }}"><span>O</span><strong>Organización</strong><small>Oficinas y estructura</small></a>
                @else
                    <a href="{{ route('correspondencia.inbox') }}"><span>↓</span><strong>Revisar entrada</strong><small>Correspondencia recibida</small></a>
                    <a href="{{ route('correspondencia.pending') }}"><span>◷</span><strong>Ver pendientes</strong><small>Documentos por atender</small></a>
                    <a href="{{ route('correspondencia.archive') }}"><span>□</span><strong>Consultar archivo</strong><small>Historial documental</small></a>
                @endif
            </div>
        </article>

        <article class="panel">
            <div class="panel-header"><div><p class="eyebrow">Estado</p><h2>{{ $isAdministrator ? 'Actividad reciente' : 'Tu cuenta' }}</h2></div></div>
            @if($isAdministrator)
                <div class="activity-list">
                    @forelse($recentEvents as $event)
                        <div><span class="activity-dot"></span><p><strong>{{ $event->name ?? 'Usuario no identificado' }}</strong><small>{{ match($event->event) { 'login_succeeded' => 'Ingresó al sistema', 'login_failed' => 'Intento de acceso fallido', 'logout' => 'Cerró la sesión', default => $event->event } }} · {{ \Carbon\Carbon::parse($event->created_at)->diffForHumans() }}</small></p></div>
                    @empty
                        <p class="empty-state">Todavía no hay actividad registrada.</p>
                    @endforelse
                </div>
            @else
                <dl class="account-details"><div><dt>Usuario</dt><dd>{{ auth('correspondencia')->user()->username }}</dd></div><div><dt>Último acceso</dt><dd>{{ auth('correspondencia')->user()->last_login_at?->diffForHumans() ?? 'Primer acceso' }}</dd></div><div><dt>Estado</dt><dd><span class="success-pill">Activa</span></dd></div></dl>
            @endif
        </article>
    </section>
@endsection
