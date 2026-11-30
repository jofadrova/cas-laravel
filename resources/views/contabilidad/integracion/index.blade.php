<x-app-layout>
    <x-slot name="header">Integración · Operaciones pendientes</x-slot>
    @include('contabilidad.gestiones.mensajes')
    <div class="d-flex flex-wrap justify-content-between gap-3 mb-3"><p class="mb-0">Genere y revise borradores sin repetir cobros ni desembolsos.</p>@can('contabilidad.integracion.configurar')<a wire:navigate class="btn btn-outline-primary" href="{{ route('contabilidad.integracion.configuracion', ['operacion' => $tipo]) }}"><i class="bi bi-gear me-1" aria-hidden="true"></i> Configurar cuentas</a>@endcan</div>
    <div class="alert alert-info">Se consultan operaciones confirmadas por fecha de registro (en préstamos, fecha de depósito). El asiento usa la fecha de depósito del pago cuando existe. Los registros históricos no se contabilizan automáticamente: revise que no estén incluidos en los saldos de apertura. Los pagos mensuales se integran individualmente, incluidos los de garantes.</div>
    <form data-conta-form data-conta-busy="Consultando información…" novalidate method="GET" class="row g-3 mb-4">
        <div class="col-md-4"><label for="operacion" class="form-label">Operación</label><select id="operacion" name="operacion" class="form-select">@foreach(\App\Services\IntegracionContableService::OPERACIONES as $codigo => $nombre)<option value="{{ $codigo }}" @selected($tipo === $codigo)>{{ $nombre }}</option>@endforeach</select></div>
        <div class="col-md-2"><label for="desde" class="form-label">Desde</label><input id="desde" name="desde" type="date" class="form-control" value="{{ $desde }}"></div>
        <div class="col-md-2"><label for="hasta" class="form-label">Hasta</label><input id="hasta" name="hasta" type="date" class="form-control" value="{{ $hasta }}"></div>
        <div class="col-md-2"><label for="origen_id" class="form-label">ID de origen</label><input id="origen_id" name="origen_id" class="form-control" value="{{ request('origen_id') }}" inputmode="numeric"></div>
        <div class="col-md-2"><label for="estado" class="form-label">Estado contable</label><select id="estado" name="estado" class="form-select">@foreach(['PENDIENTE' => 'Sin generar', 'BORRADOR' => 'Borrador', 'CONTABILIZADO' => 'Contabilizado', 'REVERTIDO' => 'Revertido', 'TODOS' => 'Todos'] as $codigo => $nombre)<option value="{{ $codigo }}" @selected($estado === $codigo)>{{ $nombre }}</option>@endforeach</select></div>
        <div class="col-12"><button class="btn btn-primary"><i class="bi bi-search me-1" aria-hidden="true"></i> Buscar operaciones</button></div>
    </form>
    <div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">{{ \App\Services\IntegracionContableService::OPERACIONES[$tipo] }}</h5></div><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Origen</th><th>Fecha</th><th class="text-end">Importe</th><th>Estado</th><th>Comprobante</th><th>Acciones</th></tr></thead><tbody>
        @forelse($registros as $fila)
            <tr><td>#{{ $fila->origen_id }}</td><td>{{ substr($fila->fecha, 0, 10) }}</td><td class="text-end text-nowrap">{{ $fila->moneda === 'U' ? '$us' : 'Bs' }} {{ number_format($fila->monto, 2, ',', '.') }}</td><td><span class="badge {{ $fila->estado === 'CONTABILIZADO' ? 'bg-success' : 'bg-secondary' }}">{{ $fila->estado ?? 'SIN GENERAR' }}</span></td>
                <td>@if($fila->comprobante_id)@can('contabilidad.comprobantes.ver')<a wire:navigate href="{{ route('contabilidad.comprobantes.show', $fila->comprobante_id) }}">{{ $fila->numero ?? 'Borrador #'.$fila->comprobante_id }}</a>@endcan @else — @endif</td>
                <td>@if($fila->estado !== 'CONTABILIZADO')@can('contabilidad.integracion.generar')@can('contabilidad.comprobantes.ver')
                    <form data-conta-form data-conta-busy="Generando comprobante…" data-conta-confirm="¿Generar o actualizar el borrador desde la operación de origen? Revise que no esté incluida en la apertura ni en un asiento manual. No se ejecutará un nuevo cobro." novalidate method="POST" action="{{ route('contabilidad.integracion.generar') }}" class="d-flex flex-wrap align-items-end gap-2">@csrf
                        <input type="hidden" name="operacion" value="{{ $tipo }}"><input type="hidden" name="origen_id" value="{{ $fila->origen_id }}">
                        @if($fila->moneda === 'U')<div><label for="cambio-{{ $fila->origen_id }}" class="form-label small">Cotización si falta en origen</label><input id="cambio-{{ $fila->origen_id }}" name="tipo_cambio" class="form-control form-control-sm" inputmode="decimal" placeholder="Bs por dólar"></div>@endif
                        <button class="btn btn-outline-success btn-sm"><i class="bi bi-save me-1" aria-hidden="true"></i> {{ $fila->estado === 'BORRADOR' ? 'Actualizar borrador' : 'Generar borrador' }}</button>
                    </form>
                @endcan @endcan @endif</td>
            </tr>
        @empty<tr><td colspan="6" class="text-center text-muted py-4">No hay operaciones para estos filtros.</td></tr>@endforelse
        </tbody></table></div><div class="card-footer">{{ $registros->links() }}</div></div>
</x-app-layout>
