<x-app-layout>
    <x-slot name="header">Correspondencia · @yield('title', 'Inicio')</x-slot>
    @push('styles')<link rel="stylesheet" href="{{ asset('correspondencia/css/cice.css') }}">@endpush
    @push('scripts')<script src="{{ asset('correspondencia/js/cice.js') }}" defer></script>@endpush
    <div class="correspondencia">
    @php($isAdministrator = auth('correspondencia')->user()->can('correspondencia.access-admin'))
    @php($moreActive = request()->routeIs('correspondencia.search', 'correspondencia.digital-files.*', 'correspondencia.alerts.*', 'correspondencia.external.*', 'correspondencia.reports.*'))
        <nav class="primary-nav" id="primary-navigation" aria-label="Navegación principal">
        <div class="primary-nav-track {{ $isAdministrator ? 'admin-primary-nav-track' : '' }}">
            @if(request()->routeIs('correspondencia.admin.*'))
                @can('correspondencia.access-admin')
                    @can('correspondencia.manage-document-types')
                    <a class="nav-item {{ request()->routeIs('correspondencia.admin.document-types.*') ? 'active' : '' }}" href="{{ route('correspondencia.admin.document-types.index') }}"><x-correspondencia.ui-icon name="document-types" /><span>Tipos de documento</span></a>
                    @endcan
                    @can('correspondencia.manage-offices')
                    <a class="nav-item {{ request()->routeIs('correspondencia.admin.organization', 'correspondencia.admin.offices.*') ? 'active' : '' }}" href="{{ route('correspondencia.admin.organization') }}"><x-correspondencia.ui-icon name="organization" /><span>Organización</span></a>
                    @endcan
                    @can('correspondencia.manage-institutions')
                    <a class="nav-item {{ request()->routeIs('correspondencia.admin.institutions.*') ? 'active' : '' }}" href="{{ route('correspondencia.admin.institutions.index') }}"><x-correspondencia.ui-icon name="institution" /><span>Instituciones</span></a>
                    @endcan
                    <a class="nav-item {{ request()->routeIs('correspondencia.admin.audit*') ? 'active' : '' }}" href="{{ route('correspondencia.admin.audit') }}"><x-correspondencia.ui-icon name="audit" /><span>Auditoría de correspondencia</span></a>
                    <a class="nav-item {{ request()->routeIs('correspondencia.admin.settings*') ? 'active' : '' }}" href="{{ route('correspondencia.admin.settings') }}"><x-correspondencia.ui-icon name="settings" /><span>Parámetros de correspondencia</span></a>
                @endcan
            @else
            <a class="nav-item {{ request()->routeIs('correspondencia.documents.create') ? 'active' : '' }}" href="{{ route('correspondencia.documents.create') }}"><x-correspondencia.ui-icon name="file-plus" /><span>Nuevo documento</span></a>
            <a class="nav-item {{ request()->routeIs('correspondencia.documents.index', 'correspondencia.documents.show', 'correspondencia.documents.compose*', 'correspondencia.documents.metadata.*') ? 'active' : '' }}" href="{{ route('correspondencia.documents.index') }}"><x-correspondencia.ui-icon name="documents" /><span>Mis documentos</span></a>
            <a class="nav-item {{ request()->routeIs('correspondencia.inbox') ? 'active' : '' }}" href="{{ route('correspondencia.inbox') }}"><x-correspondencia.ui-icon name="inbox" /><span>Entrada</span>@if(($navCounts['inbox'] ?? 0) > 0)<b class="nav-count">{{ min($navCounts['inbox'], 99) }}</b>@endif</a>
            <a class="nav-item {{ request()->routeIs('correspondencia.pending') ? 'active' : '' }}" href="{{ route('correspondencia.pending') }}"><x-correspondencia.ui-icon name="clock" /><span>Pendientes</span>@if(($navCounts['pending'] ?? 0) > 0)<b class="nav-count">{{ min($navCounts['pending'], 99) }}</b>@endif</a>
            <a class="nav-item {{ request()->routeIs('correspondencia.sent') ? 'active' : '' }}" href="{{ route('correspondencia.sent') }}"><x-correspondencia.ui-icon name="send" /><span>Enviados</span></a>
            <a class="nav-item {{ request()->routeIs('correspondencia.tracking.*') ? 'active' : '' }}" href="{{ route('correspondencia.tracking.index') }}"><x-correspondencia.ui-icon name="tracking" /><span>Seguimiento</span></a>
            <a class="nav-item {{ request()->routeIs('correspondencia.archive', 'correspondencia.archive.*') ? 'active' : '' }}" href="{{ route('correspondencia.archive') }}"><x-correspondencia.ui-icon name="archive" /><span>Archivo</span></a>
            <details class="nav-more {{ $moreActive ? 'active' : '' }}">
                <summary><x-correspondencia.ui-icon name="grid" /><span>Más</span></summary>
                <div class="nav-more-menu">
                    <section><strong>Consultas</strong>
                        <a class="{{ request()->routeIs('correspondencia.search') ? 'active' : '' }}" href="{{ route('correspondencia.search') }}"><x-correspondencia.ui-icon name="file-search" /><span>Búsqueda avanzada</span></a>
                        <a class="{{ request()->routeIs('correspondencia.digital-files.*') ? 'active' : '' }}" href="{{ route('correspondencia.digital-files.index') }}"><x-correspondencia.ui-icon name="files" /><span>Archivos digitales</span></a>
                        <a class="{{ request()->routeIs('correspondencia.alerts.*') ? 'active' : '' }}" href="{{ route('correspondencia.alerts.index') }}"><x-correspondencia.ui-icon name="alert" /><span>Alertas y vencimientos</span></a>
                        @can('correspondencia.view-reports')<a class="{{ request()->routeIs('correspondencia.reports.*') ? 'active' : '' }}" href="{{ route('correspondencia.reports.index') }}"><x-correspondencia.ui-icon name="reports" /><span>Reportes</span></a>@endcan
                    </section>
                    @can('correspondencia.manage-external-correspondence')<section><strong>Ventanilla</strong>
                        <a href="{{ route('correspondencia.external.create') }}"><x-correspondencia.ui-icon name="external" /><span>Registrar recepción</span></a><a href="{{ route('correspondencia.external.pending') }}"><x-correspondencia.ui-icon name="clock" /><span>Pendientes de despacho</span></a><a href="{{ route('correspondencia.external.received') }}"><x-correspondencia.ui-icon name="inbox" /><span>Correspondencia recibida</span></a><a href="{{ route('correspondencia.external.sent') }}"><x-correspondencia.ui-icon name="send" /><span>Correspondencia enviada</span></a>
                    </section>@endcan
                </div>
            </details>
            @endif
        </div>
    </nav>

            @if(session('success'))
            <div class="flash flash-success" role="status" aria-live="polite">
                <span class="flash-icon"><x-correspondencia.ui-icon name="check" /></span>
                <span class="flash-content"><strong>Operación completada</strong><span>{{ session('success') }}</span></span>
            </div>
        @endif
        @if(session('error'))
            <div class="flash flash-error" role="alert" aria-live="assertive">
                <span class="flash-icon"><x-correspondencia.ui-icon name="alert" /></span>
                <span class="flash-content"><strong>Acción no disponible</strong><span>{{ session('error') }}</span></span>
            </div>
        @endif

    @if($errors->any())<div class="form-error-summary" role="alert"><strong>Revise los datos del formulario</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @yield('content')
    </div>
</x-app-layout>
