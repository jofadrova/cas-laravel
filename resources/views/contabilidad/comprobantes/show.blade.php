<x-app-layout>
    <x-slot name="header">Comprobante {{ $comprobante->numero ?? 'borrador #'.$comprobante->id }}</x-slot>
    @include('contabilidad.gestiones.mensajes')
    @if($comprobante->cierre_id)<div class="alert alert-info">Asiento automático del cierre #{{ $comprobante->cierre_id }}. Conserva saldos históricos y no admite reversión individual.</div>@endif
    @if($comprobante->integracion_id)
        <div class="alert alert-info">Integrado desde {{ $comprobante->respaldo }}. El borrador se actualiza desde la bandeja y no admite edición manual.
            @can('contabilidad.integracion.ver')<a wire:navigate href="{{ route('contabilidad.integracion.index', ['operacion' => $comprobante->origen_datos['tipo'], 'origen_id' => $comprobante->origen_datos['id'], 'desde' => $comprobante->fecha->toDateString(), 'hasta' => $comprobante->fecha->toDateString(), 'estado' => 'TODOS']) }}">Ver operación de origen</a>@endcan
            La reversión contable no anula el pago ni modifica el saldo del préstamo.
        </div>
    @endif
    <div class="d-flex justify-content-between gap-2 mb-3">
        <span class="badge align-self-center {{ $comprobante->estado === 'CONTABILIZADO' ? 'bg-success' : 'bg-secondary' }}">{{ $comprobante->estado }}</span>
        <a wire:navigate class="btn btn-outline-secondary" href="{{ route('contabilidad.comprobantes.index') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Volver</a>
    </div>
    <div class="card shadow-sm mb-4"><div class="card-header"><h5 class="mb-0">Datos del comprobante</h5></div><div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Fecha / tipo</dt><dd class="col-sm-9">{{ $comprobante->fecha->format('d/m/Y') }} · {{ $comprobante->tipo }}</dd>
            <dt class="col-sm-3">Glosa</dt><dd class="col-sm-9">{{ $comprobante->glosa }}</dd>
            <dt class="col-sm-3">Respaldo</dt><dd class="col-sm-9">{{ $comprobante->respaldo }}</dd>
            <dt class="col-sm-3">Moneda / cambio</dt><dd class="col-sm-9">{{ $comprobante->moneda === 'B' ? 'Bolivianos' : 'Dólares' }} · {{ $comprobante->tipo_cambio }}</dd>
            @if($comprobante->original)<dt class="col-sm-3">Revierte a</dt><dd class="col-sm-9"><a wire:navigate href="{{ route('contabilidad.comprobantes.show', $comprobante->original) }}">{{ $comprobante->original->numero }}</a></dd>@endif
            @if($comprobante->reversion)<dt class="col-sm-3">Reversión</dt><dd class="col-sm-9"><a wire:navigate href="{{ route('contabilidad.comprobantes.show', $comprobante->reversion) }}">{{ $comprobante->reversion->numero }}</a></dd>@endif
        </dl>
    </div></div>
    <div class="card shadow-sm mb-4"><div class="card-header"><h5 class="mb-0">Detalle · {{ $comprobante->moneda === 'B' ? 'Bs' : '$us' }}</h5></div>
        <div class="table-responsive"><table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Cuenta</th><th>Glosa</th><th>Debe</th><th>Haber</th><th>Debe Bs</th><th>Haber Bs</th></tr></thead>
            <tbody>@foreach($comprobante->detalles as $d)<tr><td>{{ $d->cuenta_codigo ?? $d->cuenta->codigo }} · {{ $d->cuenta_nombre ?? $d->cuenta->nombre }}</td><td>{{ $d->glosa }}</td><td>{{ number_format($d->debe, 2) }}</td><td>{{ number_format($d->haber, 2) }}</td><td>{{ $d->debe_bs === null ? '—' : number_format($d->debe_bs, 2) }}</td><td>{{ $d->haber_bs === null ? '—' : number_format($d->haber_bs, 2) }}</td></tr>@endforeach</tbody>
            <tfoot><tr><th colspan="2">Totales</th>@foreach(['debe','haber','debe_bs','haber_bs'] as $campo)<th>{{ str_ends_with($campo, '_bs') && !$comprobante->contabilizado_at ? '—' : number_format($comprobante->detalles->sum($campo), 2) }}</th>@endforeach</tr></tfoot>
        </table></div>
    </div>
    @if($comprobante->detalles->whereNotNull('socio_id')->isNotEmpty())
        <div class="alert alert-info small">Asociados por línea: @foreach($comprobante->detalles as $indice => $detalle) @if($detalle->socio_id) Línea {{ $indice + 1 }}: asociado ID {{ $detalle->socio_id }}. @endif @endforeach</div>
    @endif
    @if($comprobante->estado === 'BORRADOR')
        <div class="d-flex flex-wrap gap-2 mb-4">
            @if(!$comprobante->integracion_id)
                @can('contabilidad.comprobantes.editar')
                    <a wire:navigate class="btn btn-outline-primary" href="{{ route('contabilidad.comprobantes.edit', $comprobante) }}"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Editar borrador</a>
                @endcan
            @endif
            @can('contabilidad.comprobantes.contabilizar')
                <form data-conta-form data-conta-busy="Contabilizando comprobante…" data-conta-confirm="¿Contabilizar definitivamente este comprobante? Se asignará su número y afectará los libros; ya no podrá editarse." novalidate method="POST" action="{{ route('contabilidad.comprobantes.contabilizar', $comprobante) }}">@csrf<button class="btn btn-success"><i class="bi bi-check-circle me-1" aria-hidden="true"></i> Contabilizar comprobante</button></form>
            @endcan
        </div>
    @elseif($comprobante->estado === 'CONTABILIZADO' && !$comprobante->reversion_de_id && !$comprobante->cierre_id)
        @can('contabilidad.comprobantes.revertir')
            <div class="card shadow-sm mb-4"><div class="card-header"><h5 class="mb-0">Revertir comprobante</h5></div><div class="card-body">
                <p>Se creará un traspaso con los importes invertidos y el tipo de cambio original. Seleccione una fecha en un período habilitado.</p>
                <form data-conta-form data-conta-busy="Contabilizando reversión…" data-conta-confirm="¿Revertir este comprobante? Se creará un asiento con los importes invertidos, conservando el original y el motivo para trazabilidad." novalidate method="POST" class="row g-3 align-items-start" action="{{ route('contabilidad.comprobantes.revertir', $comprobante) }}">
                    @csrf
                    <div class="col-md-3"><label for="fecha" class="form-label">Fecha de reversión</label><input id="fecha" name="fecha" type="date" class="form-control" value="{{ old('fecha', now()->toDateString()) }}"></div>
                    <div class="col-md-6"><label for="motivo" class="form-label">Motivo obligatorio</label><textarea id="motivo" name="motivo" class="form-control" rows="2">{{ old('motivo') }}</textarea></div>
                    <div class="col-md-3"><button class="btn btn-outline-danger"><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i> Confirmar reversión</button></div>
                </form>
            </div></div>
        @endcan
    @endif
    <div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">Trazabilidad</h5></div><div class="table-responsive"><table class="table mb-0">
        <thead class="table-light"><tr><th>Fecha y hora</th><th>Usuario</th><th>Acción</th><th>Detalle / motivo</th></tr></thead>
        <tbody>@forelse($eventos as $evento)<tr><td>{{ $evento->created_at }}</td><td>{{ $evento->name }}</td><td>{{ $evento->accion }}</td><td>{{ $evento->motivo }}</td></tr>@empty<tr><td colspan="4" class="text-center text-muted py-4">Sin eventos de contabilización.</td></tr>@endforelse</tbody>
    </table></div></div>
</x-app-layout>
