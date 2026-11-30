<x-app-layout>
    <x-slot name="header">Gestiones y períodos contables</x-slot>
    @include('contabilidad.gestiones.mensajes')
    <div class="card shadow-sm mb-4">
        <div class="card-header"><h5 class="mb-0"><i class="bi bi-calendar-plus me-2"></i>Nueva gestión contable</h5></div>
        <div class="card-body">
            <p class="text-muted">Defina las fechas de la gestión. Se generarán períodos mensuales inicialmente bloqueados, incluyendo meses parciales si corresponde.</p>
            <form data-conta-form data-conta-busy="Creando gestión…" data-conta-confirm="¿Crear la gestión y sus períodos mensuales? Los períodos se crearán bloqueados." novalidate method="POST" action="{{ route('contabilidad.gestiones.store') }}" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-4"><label for="nombre" class="form-label">Nombre de la gestión</label><input id="nombre" name="nombre" class="form-control" value="{{ old('nombre', 'Gestión '.now()->year) }}"></div>
                <div class="col-md-3"><label for="inicio" class="form-label">Fecha de inicio</label><input id="inicio" name="inicio" type="date" class="form-control" value="{{ old('inicio', now()->startOfYear()->toDateString()) }}"></div>
                <div class="col-md-3"><label for="fin" class="form-label">Fecha de fin</label><input id="fin" name="fin" type="date" class="form-control" value="{{ old('fin', now()->endOfYear()->toDateString()) }}"></div>
                <div class="col-md-2"><button class="btn btn-success w-100"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Crear gestión</button></div>
            </form>
        </div>
    </div>
    <div class="card shadow-sm">
        <div class="card-header"><h5 class="mb-0">Gestiones registradas</h5></div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Gestión</th><th>Inicio</th><th>Fin</th><th>Períodos</th><th>Acciones</th></tr></thead>
            <tbody>@forelse($gestiones as $gestion)
                <tr><td>{{ $gestion->nombre }}</td><td>{{ $gestion->inicio->format('d/m/Y') }}</td><td>{{ $gestion->fin->format('d/m/Y') }}</td><td>{{ $gestion->periodos_count }}</td><td><a wire:navigate class="btn btn-outline-primary btn-sm" href="{{ route('contabilidad.gestiones.show', $gestion) }}"><i class="bi bi-calendar3 me-1" aria-hidden="true"></i> Gestionar períodos</a></td></tr>
            @empty<tr><td colspan="5" class="text-center text-muted py-4">No existen gestiones. Cree la primera con el formulario superior.</td></tr>@endforelse</tbody>
        </table></div>
        <div class="card-footer">{{ $gestiones->links() }}</div>
    </div>
</x-app-layout>
