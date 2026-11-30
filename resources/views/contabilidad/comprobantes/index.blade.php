<x-app-layout>
<x-slot name="header">Comprobantes contables</x-slot>
@include('contabilidad.gestiones.mensajes')
<div class="d-flex flex-wrap justify-content-between gap-3 mb-3">
<form data-conta-form data-conta-busy="Consultando información…" novalidate class="d-flex flex-wrap gap-2" method="GET"><label for="buscar" class="visually-hidden">Buscar por número, glosa o respaldo</label><input id="buscar" name="buscar" class="form-control w-auto" value="{{ request('buscar') }}" placeholder="Número, glosa o respaldo"><button class="btn btn-primary"><i class="bi bi-search me-1" aria-hidden="true"></i> Buscar</button><a wire:navigate class="btn btn-secondary" href="{{ route('contabilidad.comprobantes.index') }}"><i class="bi bi-eraser me-1" aria-hidden="true"></i> Limpiar</a></form>
@can('contabilidad.comprobantes.editar')<a wire:navigate class="btn btn-success" href="{{ route('contabilidad.comprobantes.create') }}"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Nuevo comprobante</a>@endcan</div>
<div class="alert alert-info">Los borradores no afectan registros contables. Al contabilizar se asigna numeración definitiva por gestión y tipo.</div>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Número / borrador</th><th>Fecha</th><th>Tipo</th><th>Glosa</th><th>Respaldo</th><th>Moneda</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
@forelse($comprobantes as $c)<tr><td>{{ $c->numero ?? 'Borrador #'.$c->id }}</td><td>{{ $c->fecha->format('d/m/Y') }}</td><td>{{ $c->tipo }}</td><td>{{ $c->glosa }}</td><td>{{ $c->respaldo }}</td><td>{{ $c->moneda === 'B' ? 'Bs' : '$us' }}</td><td><span class="badge {{ $c->estado === 'CONTABILIZADO' ? 'bg-success' : ($c->estado === 'REVERTIDO' ? 'bg-warning text-dark' : 'bg-secondary') }}">{{ $c->estado }}</span></td><td><a wire:navigate class="btn btn-outline-primary btn-sm" href="{{ route('contabilidad.comprobantes.show',$c) }}"><i class="bi bi-eye me-1" aria-hidden="true"></i> Ver detalle</a></td></tr>
@empty<tr><td colspan="8" class="text-center text-muted py-4">No hay comprobantes registrados.</td></tr>@endforelse
</tbody></table></div><div class="card-footer">{{ $comprobantes->links() }}</div></div>
</x-app-layout>
