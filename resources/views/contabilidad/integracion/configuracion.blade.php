<x-app-layout>
    <x-slot name="header">Configuración de integración contable</x-slot>
    @include('contabilidad.gestiones.mensajes')
    <p>Seleccione las cuentas aprobadas por el responsable contable. No se asignan cuentas automáticamente por su nombre.</p>
    <form data-conta-form data-conta-busy="Consultando información…" novalidate method="GET" class="row g-3 mb-4">
        <div class="col-md-6"><label for="operacion" class="form-label">Operación</label><select id="operacion" name="operacion" class="form-select">@foreach(\App\Services\IntegracionContableService::OPERACIONES as $codigo => $nombre)<option value="{{ $codigo }}" @selected($tipo === $codigo)>{{ $nombre }}</option>@endforeach</select></div>
        <div class="col-md-3"><label for="moneda" class="form-label">Moneda del comprobante</label><select id="moneda" name="moneda" class="form-select"><option value="B" @selected($moneda === 'B')>Bolivianos (Bs)</option><option value="U" @selected($moneda === 'U')>Dólares ($us)</option></select></div>
        <div class="col-md-3 align-self-end"><button class="btn btn-primary"><i class="bi bi-search me-1" aria-hidden="true"></i> Consultar configuración</button></div>
    </form>
    <div class="card shadow-sm"><div class="card-header"><h5 class="mb-0">{{ \App\Services\IntegracionContableService::OPERACIONES[$tipo] }} · {{ $moneda === 'B' ? 'Bs' : '$us' }}</h5></div><div class="card-body">
        <p>Los conceptos con importe cero no requieren cuenta. Una cuenta pendiente impedirá generar operaciones que la necesiten. En cobros mensuales, configure la contrapartida de MinDef que corresponda; no suponga un ingreso bancario aún no recibido.</p>
        <form data-conta-form data-conta-busy="Guardando configuración…" data-conta-confirm="¿Guardar la configuración de cuentas para esta operación y moneda? Se utilizará al generar o actualizar borradores, sin modificar los ya contabilizados." novalidate method="POST" action="{{ route('contabilidad.integracion.guardar') }}">
            @csrf @method('PUT')
            <input type="hidden" name="operacion" value="{{ $tipo }}"><input type="hidden" name="moneda" value="{{ $moneda }}">
            @foreach($conceptos as $concepto => $nombre)
                <div class="mb-3"><label for="cuenta-{{ $concepto }}" class="form-label">{{ $nombre }}</label><select id="cuenta-{{ $concepto }}" name="cuentas[{{ $concepto }}]" class="form-select"><option value="">Sin configurar</option>@foreach($cuentas as $cuenta)<option value="{{ $cuenta->id }}" @selected(old('cuentas.'.$concepto, $configuracion[$concepto] ?? '') == $cuenta->id)>{{ $cuenta->codigo }} · {{ $cuenta->nombre }}</option>@endforeach</select></div>
            @endforeach
            <div class="d-flex flex-wrap gap-2"><button class="btn btn-success"><i class="bi bi-save me-1" aria-hidden="true"></i> Guardar configuración</button>@can('contabilidad.integracion.ver')<a wire:navigate class="btn btn-outline-secondary" href="{{ route('contabilidad.integracion.index') }}"><i class="bi bi-hourglass-split me-1" aria-hidden="true"></i> Operaciones pendientes</a>@endcan</div>
        </form>
    </div></div>
</x-app-layout>
