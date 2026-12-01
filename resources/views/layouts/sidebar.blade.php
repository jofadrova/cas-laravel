@php
    $configuracionActiva = request()->routeIs('usuarios.*', 'roles.*', 'permisos.*', 'correspondencia.admin.audit*', 'correspondencia.admin.settings*', 'correspondencia.admin.institutions.*', 'correspondencia.admin.organization', 'correspondencia.admin.offices.*', 'correspondencia.admin.document-types.*');
    $sociosActiva = request()->routeIs('socios.*');
    $prestamosActiva = request()->routeIs('prestamos.*');
    $procesamientoActivo = request()->routeIs('procesamiento-mensual.*');
    $contabilidadActiva = request()->routeIs('contabilidad.*');
@endphp

<div id="sidebarMenu" class="sidebar-menu scas-page-header text-white h-100 p-3">
    <div class="sidebar-header">
        <img src="{{ asset('images/cas_sidebar.png') }}" alt="CAS" class="sidebar-logo d-block mx-auto mb-3">
        <button type="button" id="sidebarToggle" class="sidebar-toggle btn btn-light btn-sm"
            aria-label="Contraer menú lateral" aria-controls="sidebarMenu" aria-expanded="true" title="Contraer menú">
            <i class="bi bi-chevron-left" aria-hidden="true"></i>
        </button>
    </div>
    <hr>

    <ul class="nav flex-column sidebar-navigation">
        <li class="nav-item">
            <a wire:navigate href="{{ route('dashboard') }}"
                class="nav-link text-white {{ request()->routeIs('dashboard') ? 'active-menu' : '' }}">
                <i class="bi bi-speedometer2 me-2"></i>
                <span><strong>Dashboard</strong></span>
            </a>
        </li>

        <li class="nav-item mt-2">
            <button class="nav-link sidebar-section-toggle text-white w-100 {{ $configuracionActiva ? 'active-section' : 'collapsed' }}"
                type="button" data-bs-toggle="collapse" data-bs-target="#sidebarConfiguracion"
                aria-expanded="{{ $configuracionActiva ? 'true' : 'false' }}" aria-controls="sidebarConfiguracion">
                <i class="bi bi-gear me-2"></i>
                <span><strong>Configuración</strong></span>
                <i class="bi bi-chevron-down sidebar-section-chevron ms-auto"></i>
            </button>
            <div id="sidebarConfiguracion" class="collapse {{ $configuracionActiva ? 'show' : '' }}">
                <ul class="nav flex-column sidebar-submenu">
                    @can('usuarios.ver')
                        <li class="nav-item">
                            <a wire:navigate href="{{ route('usuarios.index') }}"
                                class="nav-link text-white {{ request()->routeIs('usuarios.*') ? 'active-menu' : '' }}">
                                <i class="bi bi-people-fill me-2"></i><span>Usuarios</span>
                            </a>
                        </li>
                    @endcan
                    @canany(['correspondencia.administrar', 'correspondencia.admin.access'])
                        @php
                            $correspondenciaConfiguracionRuta = 'correspondencia.admin.audit';
                            foreach (['document-types.manage' => 'document-types.index', 'offices.manage' => 'organization', 'institutions.manage' => 'institutions.index'] as $permiso => $destino) {
                                if (auth()->user()->canAny(['correspondencia.administrar', 'correspondencia.'.$permiso])) {
                                    $correspondenciaConfiguracionRuta = 'correspondencia.admin.'.$destino;
                                    break;
                                }
                            }
                        @endphp
                        <li class="nav-item">
                            <a href="{{ route($correspondenciaConfiguracionRuta) }}" class="nav-link text-white {{ request()->routeIs('correspondencia.admin.*') ? 'active-menu' : '' }}">
                                <i class="bi bi-envelope-paper me-2" aria-hidden="true"></i><span>Correspondencia</span>
                            </a>
                        </li>
                    @endcanany
                    @can('roles.ver')
                        <li class="nav-item">
                            <a wire:navigate href="{{ route('roles.index') }}"
                                class="nav-link text-white {{ request()->routeIs('roles.*') ? 'active-menu' : '' }}">
                                <i class="bi bi-person-badge-fill me-2"></i><span>Roles</span>
                            </a>
                        </li>
                    @endcan
                    @can('permisos.ver')
                        <li class="nav-item">
                            <a wire:navigate href="{{ route('permisos.index') }}"
                                class="nav-link text-white {{ request()->routeIs('permisos.*') ? 'active-menu' : '' }}">
                                <i class="bi bi-shield-lock-fill me-2"></i><span>Permisos</span>
                            </a>
                        </li>
                    @endcan
                </ul>
            </div>
        </li>

        <li class="nav-item mt-2">
            <button class="nav-link sidebar-section-toggle text-white w-100 {{ $sociosActiva ? 'active-section' : 'collapsed' }}"
                type="button" data-bs-toggle="collapse" data-bs-target="#sidebarSocios"
                aria-expanded="{{ $sociosActiva ? 'true' : 'false' }}" aria-controls="sidebarSocios">
                <i class="bi bi-people me-2"></i>
                <span><strong>Socios</strong></span>
                <i class="bi bi-chevron-down sidebar-section-chevron ms-auto"></i>
            </button>
            <div id="sidebarSocios" class="collapse {{ $sociosActiva ? 'show' : '' }}">
                <ul class="nav flex-column sidebar-submenu">
                    @can('socios.ver')
                        <li class="nav-item">
                            <a wire:navigate href="{{ route('socios.index') }}"
                                class="nav-link text-white {{ request()->routeIs('socios.index', 'socios.create', 'socios.store', 'socios.show', 'socios.edit', 'socios.update') ? 'active-menu' : '' }}">
                                <i class="bi bi-people me-2"></i><span>Gestión de Socios</span>
                            </a>
                        </li>
                    @endcan
                    @can('socios.reportes')
                        <li class="nav-item">
                            <a wire:navigate href="{{ route('socios.reportes') }}"
                                class="nav-link text-white {{ request()->routeIs('socios.reportes') ? 'active-menu' : '' }}">
                                <i class="bi bi-file-earmark-bar-graph me-2"></i><span>Reporte Socios</span>
                            </a>
                        </li>
                    @endcan
                </ul>
            </div>
        </li>
        <li class="nav-item mt-2">
            <button class="nav-link sidebar-section-toggle text-white w-100 {{ $prestamosActiva ? 'active-section' : 'collapsed' }}"
                type="button" data-bs-toggle="collapse" data-bs-target="#sidebarPrestamos"
                aria-expanded="{{ $prestamosActiva ? 'true' : 'false' }}" aria-controls="sidebarPrestamos">
                <i class="bi bi-cash-stack me-2"></i>
                <span><strong>Préstamos</strong></span>
                <i class="bi bi-chevron-down sidebar-section-chevron ms-auto"></i>
            </button>
            <div id="sidebarPrestamos" class="collapse {{ $prestamosActiva ? 'show' : '' }}">
                <ul class="nav flex-column sidebar-submenu">
                    <li class="nav-item">
                        <a wire:navigate href="{{ route('prestamos.index') }}"
                            class="nav-link text-white {{ request()->routeIs('prestamos.index', 'prestamos.create', 'prestamos.store', 'prestamos.edit', 'prestamos.update', 'prestamos.detalle', 'prestamos.pagos', 'prestamos.pagos.*', 'prestamos.refinanciamiento', 'prestamos.refinanciamiento.*', 'prestamos.amortizacion-capital', 'prestamos.amortizacion-capital.*') ? 'active-menu' : '' }}">
                            <i class="bi bi-cash-coin me-2"></i><span>Gestión de Préstamos</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a wire:navigate href="{{ route('prestamos.tipos.index') }}"
                            class="nav-link text-white {{ request()->routeIs('prestamos.tipos.*') ? 'active-menu' : '' }}">
                            <i class="bi bi-tags me-2"></i><span>Tipo de Préstamos</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a wire:navigate href="{{ route('prestamos.proyeccion') }}"
                            class="nav-link text-white {{ request()->routeIs('prestamos.proyeccion*') ? 'active-menu' : '' }}">
                            <i class="bi bi-graph-up-arrow me-2"></i><span>Proyección de Préstamos</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a wire:navigate href="{{ route('prestamos.depositos') }}"
                            class="nav-link text-white {{ request()->routeIs('prestamos.depositos') ? 'active-menu' : '' }}">
                            <i class="bi bi-piggy-bank me-2"></i><span>Registro de Depósitos</span>
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <li class="nav-item mt-2">
            <button class="nav-link sidebar-section-toggle text-white w-100 {{ $procesamientoActivo ? 'active-section' : 'collapsed' }}"
                type="button" data-bs-toggle="collapse" data-bs-target="#sidebarProcesamiento"
                aria-expanded="{{ $procesamientoActivo ? 'true' : 'false' }}" aria-controls="sidebarProcesamiento">
                <i class="bi bi-calendar2-check me-2"></i>
                <span><strong>Procesamiento mensual</strong></span>
                <i class="bi bi-chevron-down sidebar-section-chevron ms-auto"></i>
            </button>
            <div id="sidebarProcesamiento" class="collapse {{ $procesamientoActivo ? 'show' : '' }}">
                <ul class="nav flex-column sidebar-submenu">
                    <li class="nav-item">
                        <a wire:navigate href="{{ route('procesamiento-mensual.lotes.index') }}"
                            class="nav-link text-white {{ request()->routeIs('procesamiento-mensual.lotes.*') ? 'active-menu' : '' }}">
                            <i class="bi bi-calendar2-check me-2"></i><span>Recepción Mensual</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a wire:navigate href="{{ route('procesamiento-mensual.envios-mensuales.index') }}"
                            class="nav-link text-white {{ request()->routeIs('procesamiento-mensual.envios-mensuales.*') ? 'active-menu' : '' }}">
                            <i class="bi bi-send me-2"></i><span>Envíos mensuales</span>
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <li class="nav-item mt-2">
            <button class="nav-link sidebar-section-toggle text-white w-100 {{ $contabilidadActiva ? 'active-section' : 'collapsed' }}"
                type="button" data-bs-toggle="collapse" data-bs-target="#sidebarContabilidad"
                aria-expanded="{{ $contabilidadActiva ? 'true' : 'false' }}" aria-controls="sidebarContabilidad">
                <i class="bi bi-journal-text me-2"></i>
                <span><strong>Contabilidad</strong></span>
                <i class="bi bi-chevron-down sidebar-section-chevron ms-auto"></i>
            </button>
            <div id="sidebarContabilidad" class="collapse {{ $contabilidadActiva ? 'show' : '' }}">
                <ul class="nav flex-column sidebar-submenu">
                    <li class="nav-item">
                        <a wire:navigate href="{{ route('contabilidad.cuentas.index') }}"
                            class="nav-link text-white {{ request()->routeIs('contabilidad.cuentas.*') ? 'active-menu' : '' }}">
                            <i class="bi bi-diagram-3 me-2"></i><span>Nomenclatura de cuentas</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a wire:navigate href="{{ route('contabilidad.gestiones.index') }}" class="nav-link text-white {{ request()->routeIs('contabilidad.gestiones.*') ? 'active-menu' : '' }}">
                            <i class="bi bi-calendar3 me-2"></i><span>Gestiones y períodos</span>
                        </a>
                    </li>
                    @can('contabilidad.integracion.configurar')
                    <li class="nav-item"><a wire:navigate href="{{ route('contabilidad.integracion.configuracion') }}" class="nav-link text-white {{ request()->routeIs('contabilidad.integracion.configuracion') ? 'active-menu' : '' }}"><i class="bi bi-gear me-2"></i><span>Configuración de integración</span></a></li>
                    @endcan
                    @can('contabilidad.integracion.ver')
                    <li class="nav-item"><a wire:navigate href="{{ route('contabilidad.integracion.index') }}" class="nav-link text-white {{ request()->routeIs('contabilidad.integracion.index') ? 'active-menu' : '' }}"><i class="bi bi-arrow-left-right me-2"></i><span>Operaciones pendientes</span></a></li>
                    @endcan
                    @can('contabilidad.comprobantes.ver')
                    <li class="nav-item"><a wire:navigate href="{{ route('contabilidad.comprobantes.index') }}" class="nav-link text-white {{ request()->routeIs('contabilidad.comprobantes.*') ? 'active-menu' : '' }}"><i class="bi bi-journal-text me-2"></i><span>Comprobantes</span></a></li>
                    @endcan
                    @foreach(\App\Http\Controllers\ContaLibroController::REPORTES as $libro => $titulo)
                        @can('contabilidad.libros.'.$libro)
                            <li class="nav-item"><a wire:navigate href="{{ route('contabilidad.libros.'.$libro) }}" class="nav-link text-white {{ request()->routeIs('contabilidad.libros.'.$libro) ? 'active-menu' : '' }}"><i class="bi bi-journal-bookmark me-2"></i><span>{{ $titulo }}</span></a></li>
                        @endcan
                    @endforeach
                    @foreach(\App\Http\Controllers\ContaEstadoFinancieroController::REPORTES as $estadoFinanciero => $titulo)
                        @can('contabilidad.estados.'.$estadoFinanciero)
                            <li class="nav-item"><a wire:navigate href="{{ route('contabilidad.estados.'.$estadoFinanciero) }}" class="nav-link text-white {{ request()->routeIs('contabilidad.estados.'.$estadoFinanciero) ? 'active-menu' : '' }}"><i class="bi bi-file-earmark-bar-graph me-2"></i><span>{{ $titulo }}</span></a></li>
                        @endcan
                    @endforeach
                </ul>
            </div>
        </li>
        <li class="nav-item mt-2"><a href="{{ route('correspondencia.documents.index') }}" class="nav-link text-white {{ request()->routeIs('correspondencia.*') && !request()->routeIs('correspondencia.admin.*') ? 'active-menu' : '' }}"><i class="bi bi-envelope-paper me-2"></i><span><strong>Correspondencia</strong></span></a></li>
    </ul>
</div>
