<x-app-layout>
    <x-slot name="header">{{ \App\Http\Controllers\ContaLibroController::REPORTES[$libro] }}</x-slot>
    @include('contabilidad.gestiones.mensajes')
    <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Libros contables">
        @foreach(\App\Http\Controllers\ContaLibroController::REPORTES as $clave => $titulo)
            @can('contabilidad.libros.'.$clave)
                <a wire:navigate class="btn {{ $libro === $clave ? 'btn-success' : 'btn-outline-success' }}" href="{{ route('contabilidad.libros.'.$clave) }}" @if($libro === $clave) aria-current="page" @endif><i class="bi bi-journal-text me-1" aria-hidden="true"></i> {{ $titulo }}</a>
            @endcan
        @endforeach
    </nav>
    @if(!$gestion)
        <div class="alert alert-info">No existen gestiones contables. Registre una gestión y contabilice sus comprobantes para consultar los libros.</div>
    @else
        <form data-conta-form data-conta-busy="Consultando información…" novalidate method="GET" class="card shadow-sm mb-4"><div class="card-body row g-3 align-items-end">
            <div class="col-md-3"><label for="gestion_id" class="form-label">Gestión</label><select id="gestion_id" name="gestion_id" class="form-select">@foreach($gestiones as $g)<option value="{{ $g->id }}" @selected($g->id == $gestion->id)>{{ $g->nombre }}</option>@endforeach</select></div>
            <div class="col-md-2"><label for="desde" class="form-label">Desde</label><input type="date" id="desde" name="desde" class="form-control" value="{{ $f['desde'] }}"></div>
            <div class="col-md-2"><label for="hasta" class="form-label">Hasta</label><input type="date" id="hasta" name="hasta" class="form-control" value="{{ $f['hasta'] }}"></div>
            <div class="col-md-3"><label for="moneda" class="form-label">Presentación de importes</label><select id="moneda" name="moneda" class="form-select">@foreach(['BS' => 'Consolidado en Bs', 'B' => 'Original: bolivianos (Bs)', 'U' => 'Original: dólares ($us)'] as $codigo => $texto)<option value="{{ $codigo }}" @selected($f['moneda'] === $codigo)>{{ $texto }}</option>@endforeach</select></div>
            <div class="col-md-6"><label for="cuenta_id" class="form-label">Cuenta {{ in_array($libro, ['mayor', 'auxiliares']) ? '(seleccione una)' : '(opcional)' }}</label><select id="cuenta_id" name="cuenta_id" class="form-select"><option value="">{{ in_array($libro, ['mayor', 'auxiliares']) ? 'Seleccione una cuenta' : 'Todas las cuentas' }}</option>@foreach($cuentas as $cuenta)<option value="{{ $cuenta->id }}" @selected($f['cuenta_id'] == $cuenta->id)>{{ $cuenta->codigo }} · {{ $cuenta->nombre }}</option>@endforeach</select></div>
            @if($libro === 'auxiliares')
                <div class="col-12"><x-scas.papeleta-search name="socio_id" label="Asociado (buscar por papeleta)" :value="$f['socio_id']" /></div>
                <div class="col-md-4"><div class="form-check mb-2"><input type="checkbox" class="form-check-input" name="sin_asociado" id="sin_asociado" value="1" @checked($f['sin_asociado'])><label class="form-check-label" for="sin_asociado">Consultar movimientos sin asociado</label></div></div>
            @endif
            <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-search me-1" aria-hidden="true"></i> Consultar</button></div>
            <div class="col-12"><small class="text-muted">Al cambiar gestión, ajuste también las fechas.</small></div>
        </div></form>
        <p class="text-muted small">Solo comprobantes contabilizados. El original revertido y su reversión se incluyen en sus respectivas fechas. El saldo anterior comprende movimientos desde el inicio de la gestión hasta el día anterior al rango; no se arrastra automáticamente otra gestión.</p>
        @if($libro === 'auxiliares')
            <div class="alert alert-info small">Los auxiliares muestran movimientos de la cuenta seleccionada, no el saldo operativo del préstamo. Se identifica al titular de préstamos y cobros; en comprobantes manuales se utiliza el asociado de cada línea. Los lotes agregados de certificados y FVS sin desglose individual permanecen en “sin asociado”: no se atribuye el total del lote a una persona.</div>
            @if($socio)<p><strong>Asociado:</strong> {{ $socio->paterno }} {{ $socio->materno }} {{ $socio->nombres }} · ID {{ $socio->id }}</p>@endif
        @endif
        @if($pendienteSeleccion)
            <div class="alert alert-secondary">{{ $libro === 'mayor' ? 'Seleccione una cuenta para consultar sus movimientos y saldos.' : 'Seleccione una cuenta y un asociado, o marque movimientos sin asociado.' }}</div>
        @elseif($registros)
            @php
                $simbolo = $f['moneda'] === 'U' ? '$us' : 'Bs';
                $importe = fn ($v) => number_format((float) $v, 2, ',', '.');
                $saldoTexto = fn ($v) => $importe(abs((float) $v)).((float) $v > 0 ? ' D' : ((float) $v < 0 ? ' A' : ''));
            @endphp
            @if($libro === 'balance')
                <div class="alert {{ (int) round(($totales->debe - $totales->haber) * 100) === 0 && (int) round(($totales->deudor - $totales->acreedor) * 100) === 0 ? 'alert-success' : 'alert-warning' }}">
                    {{ $f['cuenta_id'] ? 'Totales de la cuenta filtrada; no representan el cuadre general.' : 'Control de cuadre del balance' }} · Diferencia de movimientos: {{ $simbolo }} {{ $importe($totales->debe - $totales->haber) }} · Diferencia de saldos: {{ $simbolo }} {{ $importe($totales->deudor - $totales->acreedor) }}
                </div>
            @elseif($libro !== 'diario')
                <p><strong>Saldo anterior:</strong> {{ $simbolo }} {{ $saldoTexto($totales->inicial) }} · <strong>Saldo al corte:</strong> {{ $simbolo }} {{ $saldoTexto($totales->inicial + $totales->debe - $totales->haber) }}</p>
            @endif
            <div class="card shadow-sm"><div class="card-header d-flex flex-wrap justify-content-between gap-2"><h5 class="mb-0">{{ \App\Http\Controllers\ContaLibroController::REPORTES[$libro] }}</h5><span>Importes en {{ $simbolo }} · {{ number_format($registros->total()) }} {{ $libro === 'balance' ? 'cuentas' : 'movimientos' }}</span></div>
                <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                    @if($libro === 'balance')
                        <thead class="table-light"><tr><th>Cuenta</th><th class="text-end">Anterior deudor</th><th class="text-end">Anterior acreedor</th><th class="text-end">Debe</th><th class="text-end">Haber</th><th class="text-end">Saldo deudor</th><th class="text-end">Saldo acreedor</th></tr></thead>
                        <tbody>@forelse($registros as $r)<tr><td>{{ $r->codigo }} · {{ $r->cuenta }}</td><td class="text-end">{{ $importe(max(0, $r->inicial)) }}</td><td class="text-end">{{ $importe(max(0, -$r->inicial)) }}</td><td class="text-end">{{ $importe($r->debe) }}</td><td class="text-end">{{ $importe($r->haber) }}</td><td class="text-end">{{ $importe(max(0, $r->saldo)) }}</td><td class="text-end">{{ $importe(max(0, -$r->saldo)) }}</td></tr>@empty<tr><td colspan="7" class="text-center py-4 text-muted">Sin movimientos contabilizados para estos filtros.</td></tr>@endforelse</tbody>
                        <tfoot><tr><th>Totales de todas las páginas</th>@foreach(['inicial_deudor', 'inicial_acreedor', 'debe', 'haber', 'deudor', 'acreedor'] as $campo)<th class="text-end">{{ $importe($totales->{$campo}) }}</th>@endforeach</tr></tfoot>
                    @else
                        <thead class="table-light"><tr><th>Fecha</th><th>Comprobante</th><th>Cuenta / asociado</th><th>Glosa</th><th class="text-end">Debe</th><th class="text-end">Haber</th>@if($libro !== 'diario')<th class="text-end">Saldo</th>@endif</tr></thead>
                        <tbody>@forelse($registros as $r)<tr><td class="text-nowrap">{{ $r->fecha }}</td><td>@can('contabilidad.comprobantes.ver')<a wire:navigate href="{{ route('contabilidad.comprobantes.show', $r->comprobante_id) }}">{{ $r->numero }}</a>@else {{ $r->numero }} @endcan<small class="d-block text-muted">{{ $r->tipo }} · {{ $r->moneda === 'U' ? '$us' : 'Bs' }}{{ $r->reversion_de_id ? ' · Reversión' : '' }}</small></td><td>{{ $r->codigo }} · {{ $r->cuenta }}<small class="d-block text-muted">{{ $r->socio_id ? trim($r->paterno.' '.$r->materno.' '.$r->nombres).' · ID '.$r->socio_id : 'Sin asociado' }}</small></td><td>{{ $r->glosa }}</td><td class="text-end text-nowrap">{{ $importe($r->debe) }}</td><td class="text-end text-nowrap">{{ $importe($r->haber) }}</td>@if($libro !== 'diario')<td class="text-end text-nowrap">{{ $saldoTexto($r->saldo) }}</td>@endif</tr>@empty<tr><td colspan="{{ $libro === 'diario' ? 6 : 7 }}" class="text-center py-4 text-muted">Sin movimientos contabilizados para estos filtros.</td></tr>@endforelse</tbody>
                        <tfoot><tr><th colspan="4">Movimientos de todo el rango</th><th class="text-end">{{ $importe($totales->debe) }}</th><th class="text-end">{{ $importe($totales->haber) }}</th>@if($libro !== 'diario')<th class="text-end">{{ $saldoTexto($totales->inicial + $totales->debe - $totales->haber) }}</th>@endif</tr></tfoot>
                    @endif
                </table></div><div class="card-footer">{{ $registros->links() }}<small class="text-muted">D: deudor · A: acreedor. Los totales corresponden a todo el filtro, no solo a la página visible.</small></div>
            </div>
        @endif
    @endif
</x-app-layout>
