<x-app-layout>
<x-slot name="header">{{ $comprobante->exists ? 'Editar borrador #'.$comprobante->id : 'Nuevo comprobante' }}</x-slot>
@include('contabilidad.gestiones.mensajes')
<div class="alert alert-info">Para saldos iniciales seleccione APERTURA, use la fecha de inicio de la gestión y registre el saldo de cada cuenta en Debe o Haber. Solo se admiten activo, pasivo y patrimonio, sin cuentas repetidas. Se permite una apertura vigente por moneda y gestión. El documento de respaldo debe identificar el balance inicial aprobado.</div>
<form data-conta-form data-conta-busy="Guardando borrador…" data-conta-confirm="¿Guardar los datos y líneas de este comprobante como borrador? No afectará saldos hasta su contabilización." novalidate method="POST" action="{{ $comprobante->exists ? route('contabilidad.comprobantes.update',$comprobante) : route('contabilidad.comprobantes.store') }}">
@csrf @if($comprobante->exists) @method('PUT') @endif
<div class="card shadow-sm mb-3"><div class="card-header"><h5 class="mb-0">Datos del comprobante</h5></div><div class="card-body row g-3">
<div class="col-md-3"><label for="fecha" class="form-label">Fecha contable</label><input type="date" id="fecha" name="fecha" class="form-control" value="{{ old('fecha',$comprobante->fecha?->format('Y-m-d') ?? now()->toDateString()) }}"></div>
<div class="col-md-3"><label for="tipo" class="form-label">Tipo</label><select id="tipo" name="tipo" class="form-select">@foreach(['INGRESO','EGRESO','TRASPASO','APERTURA'] as $tipo)<option @selected(old('tipo',$comprobante->tipo)===$tipo)>{{ $tipo }}</option>@endforeach</select></div>
<div class="col-md-3"><label for="moneda" class="form-label">Moneda</label><select id="moneda" name="moneda" class="form-select">@foreach(['B'=>'Bolivianos (Bs)','U'=>'Dólares ($us)'] as $valor=>$texto)<option value="{{ $valor }}" @selected(old('moneda',$comprobante->moneda)===$valor)>{{ $texto }}</option>@endforeach</select></div>
<div class="col-md-3"><label for="tipo_cambio" class="form-label">Tipo de cambio (Bs por dólar)</label><input id="tipo_cambio" name="tipo_cambio" class="form-control" value="{{ old('tipo_cambio',$comprobante->tipo_cambio ?? 1) }}"><small>Para bolivianos se guardará 1.</small></div>
<div class="col-md-6"><label for="glosa" class="form-label">Glosa</label><textarea id="glosa" name="glosa" class="form-control">{{ old('glosa',$comprobante->glosa) }}</textarea></div>
<div class="col-md-6"><label for="respaldo" class="form-label">Documento de respaldo / referencia</label><input id="respaldo" name="respaldo" class="form-control" value="{{ old('respaldo',$comprobante->respaldo) }}"><small>Indique número de recibo, factura, depósito u otro documento.</small></div>
</div></div>
<div class="card shadow-sm mb-3"><div class="card-header d-flex justify-content-between"><h5 class="mb-0">Detalle en la moneda seleccionada</h5><button type="button" id="agregar" class="btn btn-outline-primary btn-sm"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Agregar línea</button></div><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Cuenta</th><th>Glosa de línea</th><th>ID asociado (opcional)</th><th>Debe</th><th>Haber</th><th>Acciones</th></tr></thead><tbody id="lineas">
@foreach(old('detalles',$comprobante->exists ? $comprobante->detalles->toArray() : [[],[]]) as $i=>$fila)
<tr><td><select aria-label="Cuenta" name="detalles[{{ $i }}][cuenta_id]" class="form-select"><option value="">Seleccione</option>@foreach($cuentas as $cuenta)<option value="{{ $cuenta->id }}" @selected(($fila['cuenta_id'] ?? '')==$cuenta->id)>{{ $cuenta->codigo }} · {{ $cuenta->nombre }}</option>@endforeach</select></td><td><input aria-label="Glosa de línea" class="form-control" name="detalles[{{ $i }}][glosa]" value="{{ $fila['glosa'] ?? '' }}"></td><td><input aria-label="ID asociado (opcional)" class="form-control" inputmode="numeric" name="detalles[{{ $i }}][socio_id]" value="{{ $fila['socio_id'] ?? '' }}"></td>@foreach(['debe','haber'] as $lado)<td><input aria-label="{{ ucfirst($lado) }}" class="form-control importe" name="detalles[{{ $i }}][{{ $lado }}]" value="{{ $fila[$lado] ?? 0 }}" inputmode="decimal"></td>@endforeach<td><button type="button" class="btn btn-outline-danger btn-sm quitar"><i class="bi bi-trash me-1" aria-hidden="true"></i> Quitar</button></td></tr>
@endforeach
</tbody></table></div><div class="card-footer" id="totales" aria-live="polite"></div></div>
<div class="d-flex gap-2"><button class="btn btn-success"><i class="bi bi-save me-1" aria-hidden="true"></i> Guardar borrador</button><a wire:navigate class="btn btn-secondary" href="{{ route('contabilidad.comprobantes.index') }}"><i class="bi bi-x-lg me-1" aria-hidden="true"></i> Cancelar</a></div>
</form>
@push('scripts')<script>
(() => {
const onPageReady = callback => document.addEventListener('livewire:navigated', callback, { once: true });
onPageReady(()=>{
const lineas=document.getElementById('lineas'); const plantilla=lineas.firstElementChild.cloneNode(true);
let siguiente=lineas.children.length;
function totales(){let d=0,h=0; lineas.querySelectorAll('tr').forEach(tr=>{const valores=tr.querySelectorAll('.importe');d+=Math.round((Number(valores[0].value)||0)*100);h+=Math.round((Number(valores[1].value)||0)*100);});document.getElementById('totales').textContent=`Debe: ${(d/100).toFixed(2)} · Haber: ${(h/100).toFixed(2)} · Diferencia: ${((d-h)/100).toFixed(2)}`;}
document.getElementById('agregar').addEventListener('click',()=>{const fila=plantilla.cloneNode(true);fila.querySelectorAll('[name]').forEach(input=>{input.name=input.name.replace(/\[\d+\]/,`[${siguiente}]`);input.value=input.classList.contains('importe')?'0':'';});siguiente++;lineas.appendChild(fila);totales();});
lineas.addEventListener('click',e=>{const boton=e.target.closest('.quitar');if(boton&&lineas.children.length>2){boton.closest('tr').remove();totales();}});lineas.addEventListener('input',totales);totales();
});

})();
</script>@endpush
</x-app-layout>
