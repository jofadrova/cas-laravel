<x-app-layout>
    <x-slot name="header">{{ $gestion->nombre }} · Períodos contables</x-slot>
    @include('contabilidad.gestiones.mensajes')
    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
        <span class="badge {{ $gestion->cerrada_at ? 'bg-secondary' : 'bg-success' }}">{{ $gestion->cerrada_at ? 'GESTIÓN CERRADA' : 'GESTIÓN ABIERTA' }}</span>
        @can('contabilidad.cierres.ver')<a wire:navigate class="btn btn-outline-success" href="{{ route('contabilidad.cierres.show', $gestion) }}"><i class="bi bi-arrow-right me-1" aria-hidden="true"></i> {{ $gestion->cerrada_at ? 'Ver cierre y apertura' : 'Cierre y siguiente gestión' }}</a>@endcan
    </div>
    @can('contabilidad.comprobantes.ver')
    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between gap-2 align-items-center">
            <h5 class="mb-0">Saldos iniciales y apertura</h5>
            @if(!$gestion->cerrada_at)
                @can('contabilidad.comprobantes.editar')<a wire:navigate class="btn btn-success btn-sm" href="{{ route('contabilidad.gestiones.apertura', $gestion) }}"><i class="bi bi-save me-1" aria-hidden="true"></i> Registrar saldos iniciales</a>@endcan
            @endif
        </div>
        <div class="card-body"><p class="mb-0">Fecha de apertura: {{ $gestion->inicio->format('d/m/Y') }}. Las aperturas manuales requieren habilitar el primer período y admiten una por moneda. Las aperturas automáticas del cierre anterior se separan por moneda y cotización histórica, y ya están contabilizadas.</p></div>
        <div class="table-responsive"><table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Comprobante</th><th>Moneda</th><th class="text-end">Debe inicial</th><th class="text-end">Haber inicial</th><th class="text-end">Equivalente Debe Bs</th><th>Estado</th></tr></thead>
            <tbody>@forelse($aperturas as $apertura)<tr>
                <td><a wire:navigate href="{{ route('contabilidad.comprobantes.show', $apertura) }}">{{ $apertura->numero ?? 'Borrador #'.$apertura->id }}</a></td>
                <td>{{ $apertura->moneda === 'B' ? 'Bs' : '$us' }}</td>
                <td class="text-end">{{ number_format($apertura->detalles_sum_debe, 2) }}</td><td class="text-end">{{ number_format($apertura->detalles_sum_haber, 2) }}</td>
                <td class="text-end">{{ $apertura->contabilizado_at ? number_format($apertura->detalles_sum_debe_bs, 2) : 'Pendiente' }}</td>
                <td><span class="badge {{ $apertura->estado === 'CONTABILIZADO' ? 'bg-success' : 'bg-secondary' }}">{{ $apertura->estado }}</span></td>
            </tr>@empty<tr><td colspan="6" class="text-center text-muted py-4">No se han registrado saldos iniciales para esta gestión.</td></tr>@endforelse</tbody>
        </table></div>
    </div>
    @endcan
    <div class="d-flex flex-wrap justify-content-between gap-3 mb-3">
        <p class="mb-0">Vigencia: {{ $gestion->inicio->format('d/m/Y') }} al {{ $gestion->fin->format('d/m/Y') }}.<br><span class="text-muted">Habilite los períodos para admitir registros contables. Cada cambio requiere un motivo.</span></p>
        <a wire:navigate href="{{ route('contabilidad.gestiones.index') }}" class="btn btn-outline-secondary align-self-start"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Volver a gestiones</a>
    </div>
    <div class="alert alert-info">El bloqueo de períodos es administrativo. No ejecuta el cierre contable ni genera asientos.</div>
    <div class="card shadow-sm mb-4"><div class="card-header"><h5 class="mb-0">Períodos mensuales</h5></div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Período</th><th>Desde / Hasta</th><th>Estado</th><th>Cambiar estado</th></tr></thead>
            <tbody>@foreach($gestion->periodos as $periodo)
                <tr>
                    <td>{{ $periodo->inicio->locale('es')->translatedFormat('F Y') }}</td>
                    <td>{{ $periodo->inicio->format('d/m/Y') }} — {{ $periodo->fin->format('d/m/Y') }}</td>
                    <td><span class="badge {{ $periodo->habilitado ? 'bg-success' : 'bg-secondary' }}">{{ $periodo->habilitado ? 'HABILITADO' : 'BLOQUEADO' }}</span></td>
                    <td>@if($gestion->cerrada_at) Cerrado por cierre contable @else <form data-conta-form data-conta-busy="Actualizando período…" data-conta-confirm="¿Cambiar la habilitación de este período? Se registrará el motivo y se permitirá o bloqueará el registro contable; esto no ejecuta el cierre de gestión." method="POST" novalidate action="{{ route('contabilidad.gestiones.periodos.estado', [$gestion, $periodo]) }}" class="d-flex flex-wrap gap-2">
                        @csrf @method('PATCH')
                        <input type="hidden" name="habilitado" value="{{ $periodo->habilitado ? 0 : 1 }}">
                        <label class="visually-hidden" for="motivo-{{ $periodo->id }}">Motivo del cambio para {{ $periodo->inicio->format('m/Y') }}</label>
                        <input id="motivo-{{ $periodo->id }}" name="motivo" class="form-control w-auto" placeholder="Motivo del cambio">
                        <button class="btn btn-sm {{ $periodo->habilitado ? 'btn-outline-danger' : 'btn-outline-success' }}"><i class="bi bi-lock me-1" aria-hidden="true"></i> {{ $periodo->habilitado ? 'Bloquear' : 'Habilitar' }}</button>
                    </form>@endif</td>
                </tr>
            @endforeach</tbody>
        </table></div>
    </div>
    <div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Historial de cambios</h5></div>
        <div class="table-responsive"><table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Fecha</th><th>Período</th><th>Estado aplicado</th><th>Motivo</th><th>Usuario</th></tr></thead>
            <tbody>@forelse($cambios as $cambio)
                <tr><td>{{ $cambio->created_at }}</td><td>{{ \Carbon\Carbon::parse($cambio->inicio)->format('m/Y') }}</td><td>{{ $cambio->habilitado ? 'Habilitado' : 'Bloqueado' }}</td><td>{{ $cambio->motivo }}</td><td>{{ $cambio->name }}</td></tr>
            @empty<tr><td colspan="5" class="text-center text-muted py-4">Todavía no hay cambios de estado.</td></tr>@endforelse</tbody>
        </table></div><div class="card-footer">{{ $cambios->links() }}</div>
    </div>
</x-app-layout>
