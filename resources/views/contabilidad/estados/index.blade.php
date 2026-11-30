<x-app-layout>
    <x-slot name="header">{{ \App\Http\Controllers\ContaEstadoFinancieroController::REPORTES[$estado] }}</x-slot>
    @include('contabilidad.gestiones.mensajes')
    <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Estados financieros">
        @foreach(\App\Http\Controllers\ContaEstadoFinancieroController::REPORTES as $clave => $titulo)
            @can('contabilidad.estados.'.$clave)
                <a wire:navigate class="btn {{ $estado === $clave ? 'btn-success' : 'btn-outline-success' }}" href="{{ route('contabilidad.estados.'.$clave) }}" @if($estado === $clave) aria-current="page" @endif><i class="bi bi-journal-text me-1" aria-hidden="true"></i> {{ $titulo }}</a>
            @endcan
        @endforeach
    </nav>
    @if(!$gestion)
        <div class="alert alert-info">No hay gestiones contables registradas. Cree una gestión y contabilice los comprobantes para consultar los estados financieros.</div>
    @else
        <form data-conta-form data-conta-busy="Consultando información…" method="GET" novalidate class="card shadow-sm mb-4"><div class="card-body row g-3 align-items-end">
            <div class="col-md-3"><label for="gestion_id" class="form-label">Gestión</label><select id="gestion_id" name="gestion_id" class="form-select">@foreach($gestiones as $g)<option value="{{ $g->id }}" @selected(old('gestion_id', $gestion->id) == $g->id)>{{ $g->nombre }}</option>@endforeach</select></div>
            @if($estado === 'resultados')
                <div class="col-md-2"><label for="desde" class="form-label">Desde</label><input type="date" id="desde" name="desde" class="form-control @error('desde') is-invalid @enderror" value="{{ old('desde', $f['desde']) }}"></div>
            @endif
            <div class="col-md-2"><label for="hasta" class="form-label">{{ $estado === 'balance-general' ? 'Fecha de corte' : 'Hasta' }}</label><input type="date" id="hasta" name="hasta" class="form-control @error('hasta') is-invalid @enderror" value="{{ old('hasta', $f['hasta']) }}"></div>
            <div class="col-md-3"><label for="moneda" class="form-label">Presentación de importes</label><select id="moneda" name="moneda" class="form-select">@foreach(['BS' => 'Consolidado en Bs', 'B' => 'Original: bolivianos (Bs)', 'U' => 'Original: dólares ($us)'] as $codigo => $texto)<option value="{{ $codigo }}" @selected(old('moneda', $f['moneda']) === $codigo)>{{ $texto }}</option>@endforeach</select></div>
            <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-search me-1" aria-hidden="true"></i> Consultar</button></div>
            <div class="col-12"><small class="text-muted">Ajuste las fechas al cambiar de gestión.</small></div>
        </div></form>
        @php
            $simbolo = $f['moneda'] === 'U' ? '$us' : 'Bs';
            $importe = fn ($centavos) => number_format($centavos / 100, 2, ',', '.');
            $rubros = $estado === 'balance-general' ? ['ACTIVO', 'PASIVO', 'PATRIMONIO'] : ['INGRESO', 'GASTO'];
        @endphp
        <div class="mb-4"><h4>Cooperativa CAS R.L.</h4><p class="mb-1">{{ $gestion->nombre }} · {{ $estado === 'balance-general' ? 'Al '.$f['hasta'] : 'Del '.$f['desde'].' al '.$f['hasta'] }} · Importes en {{ $simbolo }}</p>
            <p class="text-muted small mb-0">Solo movimientos contabilizados; incluye originales revertidos y sus reversiones. Clasificación según el rubro actual del plan de cuentas. Los importes negativos conservan su signo. No se trasladan automáticamente saldos de otra gestión.</p>
        </div>
        @if($f['moneda'] !== 'BS')<div class="alert alert-info small">Vista parcial por moneda original. Para consultar la situación financiera consolidada seleccione “Consolidado en Bs”, que utiliza las conversiones guardadas al contabilizar, sin revaluar a una cotización actual.</div>@endif
        @if($reporte['sinMovimientos'])<div class="alert alert-secondary">No existen movimientos contabilizados para estos filtros. Los totales se muestran en cero; no representan un cierre aprobado.</div>@endif
        @if($reporte['incompletas'] || $reporte['sinClasificar']->isNotEmpty() || $reporte['descuadreAsientos'])
            <div class="alert alert-warning">Revise la integridad contable antes de utilizar este reporte: {{ $reporte['incompletas'] }} líneas sin importe completo, {{ $reporte['sinClasificar']->count() }} cuentas sin rubro reconocido. Diferencia Debe − Haber: {{ $simbolo }} {{ $importe($reporte['descuadreAsientos']) }}.</div>
        @endif
        <div class="card shadow-sm mb-4"><div class="card-header"><h5 class="mb-0">{{ \App\Http\Controllers\ContaEstadoFinancieroController::REPORTES[$estado] }}</h5></div>
            <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Código</th><th>Cuenta / concepto</th><th class="text-end">Importe {{ $simbolo }}</th></tr></thead><tbody>
                @foreach($rubros as $rubro)
                    <tr class="table-light"><th colspan="3">{{ \App\Services\EstadosFinancierosService::RUBROS[$rubro] }}</th></tr>
                    @forelse($reporte['grupos']->get($rubro, collect()) as $cuenta)
                        <tr><td>{{ $cuenta->codigo }}</td><td>@can('contabilidad.libros.mayor')<a wire:navigate href="{{ route('contabilidad.libros.mayor', array_merge($f, ['cuenta_id' => $cuenta->id])) }}">{{ $cuenta->nombre }}</a>@else {{ $cuenta->nombre }} @endcan</td><td class="text-end text-nowrap">{{ $importe($cuenta->centavos) }}</td></tr>
                    @empty<tr><td colspan="3" class="text-muted py-3">Sin movimientos en este rubro.</td></tr>@endforelse
                    <tr><th colspan="2">Total {{ strtolower(\App\Services\EstadosFinancierosService::RUBROS[$rubro]) }}</th><th class="text-end">{{ $importe($reporte['totales'][$rubro]) }}</th></tr>
                @endforeach
                <tr class="{{ $reporte['resultado'] < 0 ? 'table-warning' : 'table-success' }}"><th colspan="2">{{ $reporte['resultado'] < 0 ? 'Déficit' : 'Excedente' }} {{ $estado === 'balance-general' ? 'acumulado de la gestión (no distribuido)' : 'del período' }}</th><th class="text-end">{{ $importe($reporte['resultado']) }}</th></tr>
                @if($estado === 'balance-general')
                    <tr><th colspan="2">Patrimonio incluyendo resultado</th><th class="text-end">{{ $importe($reporte['totales']['PATRIMONIO'] + $reporte['resultado']) }}</th></tr>
                    <tr class="table-light"><th colspan="2">Total pasivo + patrimonio + resultado</th><th class="text-end">{{ $importe($reporte['pasivoPatrimonio']) }}</th></tr>
                @endif
            </tbody></table></div>
        </div>
        @if($estado === 'balance-general')
            <div class="alert {{ $reporte['diferencia'] === 0 && !$reporte['incompletas'] && $reporte['sinClasificar']->isEmpty() && !$reporte['sinMovimientos'] ? 'alert-success' : 'alert-warning' }}">Control: Activo − (Pasivo + Patrimonio + Resultado) = {{ $simbolo }} {{ $importe($reporte['diferencia']) }}. El resultado se presenta para conciliar el balance; no se crea un asiento de cierre ni una distribución de excedentes.</div>
        @else
            <p class="small text-muted">Resultado del período = ingresos − gastos. No implica aprobación ni distribución de excedentes.</p>
        @endif
        @if($reporte['grupos']->has('ORDEN'))
            <details class="card shadow-sm mb-3"><summary class="card-header">Cuentas de orden · Fuera del balance y del resultado</summary><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Cuenta</th><th class="text-end">Saldo deudor − acreedor {{ $simbolo }}</th></tr></thead><tbody>@foreach($reporte['grupos']['ORDEN'] as $cuenta)<tr><td>{{ $cuenta->codigo }} · {{ $cuenta->nombre }}</td><td class="text-end">{{ $importe($cuenta->centavos) }}</td></tr>@endforeach</tbody></table></div></details>
        @endif
        @if($reporte['sinClasificar']->isNotEmpty())<div class="alert alert-warning">Cuentas excluidas de los rubros: @foreach($reporte['sinClasificar'] as $cuenta) {{ $cuenta->codigo }} · {{ $cuenta->nombre }} ({{ $importe($cuenta->centavos) }}); @endforeach</div>@endif
    @endif
</x-app-layout>
