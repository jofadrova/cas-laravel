<input type="hidden" id="urlValidarSolicitud" value="{{ route('prestamos.validarSolicitud') }}">
<input type="hidden" id="urlSimular" value="{{ route('prestamos.simular') }}">
<input type="hidden" id="cronograma" name="cronograma">
<input type="hidden" id="garante1Restaurar" value="{{ old('id_garante1', $prestamo->id_garante1 ?? '') }}">
<input type="hidden" id="garante2Restaurar" value="{{ old('id_garante2', $prestamo->id_garante2 ?? '') }}">
<p class="text-muted">Seleccione el tipo de préstamo y el solicitante. El cronograma se actualizará al completar los datos financieros.</p>
<div class="row g-4">
    <div class="col-xl-8">
        {{-- Datos del préstamo --}}
        <div class="card shadow-sm mb-4">
            <div class="card-header">
                Datos del préstamo
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-md-6 col-xl-4">
                        <label for="tipoPrestamo" class="form-label">Tipo de préstamo</label>
                        <select id="tipoPrestamo" name="tipo_prestamo" class="form-select @error('tipo_prestamo') is-invalid @enderror">
                            <option value="">-- Seleccione --</option>
                            @foreach($tipos as $tipo)
                                <option
                                    value="{{ $tipo->id_tasa }}"
                                   @selected(old('tipo_prestamo', $prestamo->tipo_prestamo ?? '') == $tipo->id_tasa)
                                    data-garante="{{ $tipo->garante }}"
                                    data-plazo="{{ $tipo->plazo_max }}"
                                    data-monto="{{ $tipo->monto_max }}"
                                    data-interes="{{ $tipo->porcentaje }}"
                                    data-moneda="{{ $tipo->tipo_moneda }}"
                                    data-mindefensa="{{ $tipo->min_defensa }}"
                                    data-itf="{{ $tipo->itf }}"
                                    data-papeleria="{{ $tipo->papeleria }}">
                                    {{ $tipo->descripcion_tasa }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 col-xl-5">
                        <x-scas.papeleta-search name="id_socio" label="Solicitante" :show-errors="false" :value="old('id_socio', $prestamo->socio->id ?? '')" />
                    </div>
                     <div class="col-md-6 col-xl-3">
                        <label for="fechaPrestamo" class="form-label">Fecha Depósito</label>
                        <input type="date" id="fechaPrestamo" name="fechaPrestamo" class="form-control @error('fechaPrestamo') is-invalid @enderror"
                        value="{{ old('fechaPrestamo',
                            isset($prestamo)
                                ? \Carbon\Carbon::parse($prestamo->fecha_deposito)->format('Y-m-d')
                                : now()->format('Y-m-d')
                        ) }}">
                    </div>

                </div>
            </div>
        </div>
        {{-- Garantes --}}
        <div id="cardGarantes" class="card shadow-sm mb-4 d-none">
            <div class="card-header">Garantes</div>
            <div class="card-body">
                <div id="garantesContainer" class="row g-4">
                </div>
            </div>
        </div>
        {{-- Datos financieros --}}
        <div class="card shadow-sm mb-4">
    <div class="card-header">
        Datos financieros
    </div>
    <div class="card-body">
        <div class="row g-4">
            <div class="col-md-6 col-xxl-3">
                <label for="monto" class="form-label">Monto</label>
                <input id="monto" aria-describedby="maxMonto" name="monto" type="text" inputmode="decimal" class="form-control @error('monto') is-invalid @enderror" value="{{ old('monto', $prestamo->monto ?? '') }}">
            </div>
             <div class="col-md-3">
                <label for="tipo_cambio" class="form-label">Tipo de Cambio</label>
                <div class="input-group">
                    <input type="text" inputmode="decimal" class="form-control @error('tipo_cambio') is-invalid @enderror"
                        id="tipo_cambio" aria-describedby="mensajeTipoCambio"
                        name="tipo_cambio"
                        value="{{ old('tipo_cambio', $prestamo->tipo_cambio ?? '') }}">
                    <button type="button" class="btn btn-outline-secondary" id="btnActualizarTipoCambio" title="Consultar cotización oficial" aria-label="Consultar cotización oficial">
                        <i class="bi bi-arrow-clockwise"></i>
                    </button>
                </div>
            </div>
            <div class="col-md-6 col-xxl-3">
                <label for="plazo" class="form-label">Plazo (meses)</label>
                <input id="plazo" aria-describedby="maxPlazo" name="plazo" type="text" inputmode="numeric" class="form-control @error('plazo') is-invalid @enderror" value="{{ old('plazo', $prestamo->periodo ?? '') }}">
            </div>
            <div class="col-md-6 col-xxl-3">
                <label for="asiento" class="form-label">Nro. Asiento</label>
                @if(isset($egresos))
                    <select id="asiento" name="asiento" class="form-select @error('asiento') is-invalid @enderror" aria-describedby="ayudaAsiento">
                        <option value="">Seleccione un egreso</option>
                        @foreach($egresos as $egreso)
                            <option value="{{ $egreso->id }}" @selected(old('asiento') == $egreso->id)>{{ $egreso->numero }} · {{ $egreso->fecha->format('d/m/Y') }} · {{ $egreso->moneda === 'U' ? '$us' : 'Bs' }} {{ number_format($egreso->importe, 2) }}</option>
                        @endforeach
                    </select>
                @else
                <div class="input-group">
                    <span class="input-group-text">
                        EG-
                    </span>
                    <input id="asiento" inputmode="numeric" name="asiento" class="form-control @error('asiento') is-invalid @enderror" value="{{ old('asiento', $prestamo->asiento ?? '') }}">
                </div>
                @endif
            </div>
            <div class="col-12">
                <label for="motivo" class="form-label">Motivo</label>
                <textarea id="motivo" name="motivo" rows="3" class="form-control @error('motivo') is-invalid @enderror">{{ old('motivo', $prestamo->motivo ?? '') }}</textarea>
            </div>
        </div>
    </div>
</div>
<div class="card shadow-sm mt-4">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span>Cronograma de pagos</span>
        <button type="button" id="btnReintentarSimulacion" class="btn btn-sm btn-outline-primary d-none"><i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i> Reintentar cálculo</button>
    </div>
    <p id="estadoSimulacion" class="px-3 pt-3 text-muted" role="status" aria-live="polite">Complete tipo, monto, plazo y fecha para calcular.</p>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Fecha</th>
                        <th class="text-end">Capital</th>
                        <th class="text-end">Interés</th>
                        <th class="text-end">Min. Defensa</th>
                        <th class="text-end">ITF</th>
                        <th class="text-end">Interés días</th>
                        <th class="text-end">Reposición</th>
                        <th class="text-end">Cuota</th>
                        <th class="text-end">Saldo</th>
                    </tr>
                </thead>
                <tbody id="cronogramaBody">
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">
                            Complete los datos del préstamo...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div><br>
  <div class="d-flex gap-2">
    @if(isset($prestamo))
    <button type="submit" id="btnGuardarPrestamo" class="btn btn-success">
        <i class="bi bi-check-circle"></i>
        Actualizar Préstamo
    </button>
    @else
    <button type="submit" id="btnGuardarPrestamo" class="btn btn-success"> 
        <i class="bi bi-check-circle"></i>
        Guardar Préstamo
    </button>
    @endif
    <a wire:navigate href="{{ route('prestamos.index') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i>
        Cancelar
    </a>
</div>
</div>
    <!-- =======================
          RESUMEN
    ======================== -->
    <div class="col-xl-4">
        <div id="erroresPrestamo" class="card border-danger bg-danger-subtle mb-3 {{ $errors->any() ? '' : 'd-none' }}" tabindex="-1" role="alert" aria-live="polite">
            <div class="card-body"><h6 class="text-danger-emphasis">Revise estos datos</h6><ul id="listaErroresPrestamo" class="small text-danger-emphasis mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        </div>
        <div class="card border-info bg-info-subtle mb-3">
            <div class="card-body small"><h6 class="text-info-emphasis">Información para el registro</h6>
                <p id="maxMonto" class="mb-2"></p><p id="maxPlazo" class="mb-2"></p>
                <p id="mensajeTipoCambio" class="mb-2" role="status" aria-live="polite">Seleccione una fecha para obtener la cotización oficial.</p>
                @if(isset($egresos))
                    <p id="ayudaAsiento" class="mb-0">Seleccione un egreso contabilizado con la misma moneda e importe del préstamo.</p>
                @endif
            </div>
        </div>
        @if(isset($egresos) && $egresos->isEmpty())
            <div class="card border-warning bg-warning-subtle mb-3"><div class="card-body small text-warning-emphasis"><h6>Egreso pendiente</h6>No hay egresos disponibles. Registre y contabilice el egreso en Contabilidad antes de continuar.</div></div>
        @endif
        <div class="card shadow-sm prestamo-resumen">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-clipboard-data me-2"></i>
                Resumen del préstamo
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <div class="d-flex justify-content-between">
                        <strong>Estado</strong>
                        <span id="rEstado" class="badge bg-secondary">
                            En captura
                        </span>
                    </div>
                </div>
                <hr>
                <div class="mb-3">
                    <small class="text-muted">Tipo</small>
                    <div id="rTipo"class="fw-bold">
                        -
                    </div>
                </div>
                <div class="mb-3">
                    <small class="text-muted">Moneda</small>
                    <div id="rMoneda" class="fw-bold">
                        -
                    </div>
                </div>
                <div class="mb-3">
                    <small class="text-muted">Interés</small>
                    <div id="rInteres"class="fw-bold">
                        -
                    </div>
                </div>
                <div class="mb-3">
                    <small class="text-muted">Garantes</small>
                    <div id="rGarantes" class="fw-bold">
                        -
                    </div>
                </div>
                <hr>
                <div class="mb-3">
                    <small class="text-muted">Monto máximo</small>
                    <h5 id="rMontoMax" class="text-success mt-1">
                        -
                    </h5>
                </div>
                <div>
                    <small class="text-muted">Plazo máximo</small>
                    <h5 id="rPlazoMax"class="text-primary mt-1">
                        -
                    </h5>
                </div>
                <hr>
                <small class="text-muted">Solicitante</small>
                <div id="rSolicitante">
                    <span class="text-muted">Sin seleccionar</span>
                </div>
                <hr>
                <div class="mb-3">
                    <small class="text-muted">Monto solicitado</small>
                    <div id="rMonto" class="fw-bold">
                        -
                    </div>
                </div>
                <div class="mb-3">
                    <small class="text-muted">Plazo solicitado</small>
                    <div id="rPlazo" class="fw-bold">
                        -
                    </div>
                </div>
                <div class="mb-3">
                    <small class="text-muted">Garantes registrados</small>
                    <div id="rGarantesActuales" class="fw-bold">
                        0
                    </div>
                </div>
                <hr>
                <div class="mb-2">
                    <small class="text-muted">ITF</small>
                    <div id="rItf" class="fw-bold">-</div>
                </div>
                <div class="mb-2">
                    <small class="text-muted">Papelería</small>
                    <div id="rPapeleria" class="fw-bold">-</div>
                </div>
                <div class="mb-2">
                    <small class="text-muted">Monto líquido</small>
                    <div id="rLiquido" class="fw-bold text-success">-</div>
                </div>
                <div>
                    <small class="text-muted">Cuota mensual estimada</small>
                    <div id="rCuota" class="fw-bold">-</div>
                </div>
                <div>
                    <small class="text-muted">Interés total</small>
                    <div id="rInteresCalculado" class="fw-bold">-</div>
                </div>
                <div>
                    <small class="text-muted">Total a pagar</small>
                    <div id="rTotalPagado" class="fw-bold">0.00</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!----              -->
<div class="modal fade" id="modalConfirmarConsolidacion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow">

            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">
                    <i class="bi bi-check-circle me-2"></i>
                    Confirmar consolidación
                </h5>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <p class="mb-3">
                    @if(isset($prestamo))
                        ¿Desea actualizar este préstamo?
                    @else
                        ¿Desea guardar este préstamo?
                    @endif
                </p>
                <div class="alert alert-warning mb-0">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    @if(isset($prestamo))
                        Se actualizarán los datos del préstamo y, si corresponde, se regenerará el cronograma de pagos.
                    @else
                        El préstamo será registrado en el sistema y se generará el cronograma de pagos correspondiente.
                    @endif
                    <strong>Posteriormente podrá bloquear la edición desde el menú de acciones cuando verifique que la información es correcta.</strong>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1" aria-hidden="true"></i> Cancelar</button>
                <button type="button" class="btn btn-success"  id="btnConfirmarConsolidacion"> 
                    <i class="bi bi-check-circle me-1"></i>
                    Continuar
                </button>
            </div>
        </div>
    </div>
</div>
<script>
(() => {

const rutaTipoCambio = "{{ route('prestamos.tipo-cambio', ['fecha' => '__FECHA__']) }}";
const fechaPrestamo = document.getElementById('fechaPrestamo');
const tipoCambio = document.getElementById('tipo_cambio');
const mensaje = document.getElementById('mensajeTipoCambio');
const btnActualizar = document.getElementById('btnActualizarTipoCambio');
let consultaVersion = 0;

async function cargarTipoCambio() {

    const version = ++consultaVersion;
    const fecha = fechaPrestamo.value;

    if (!fecha) {
        return;
    }

    btnActualizar.disabled = true;

    try {

        const url = rutaTipoCambio.replace('__FECHA__', fecha);

        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error();

        const data = await response.json();
        if (version !== consultaVersion || !fechaPrestamo.isConnected || fechaPrestamo.value !== fecha) return;

        if (data.ok) {

            tipoCambio.value = Number(data.tipo_cambio).toFixed(2);
            tipoCambio.classList.remove('is-invalid');
            tipoCambio.classList.add('is-valid');
            mensaje.className = 'form-text text-success';

            mensaje.innerHTML =
                '<i class="bi bi-check-circle-fill me-1"></i>' +
                'Cotización oficial cargada correctamente.';

        } else {
            tipoCambio.value = "";
            tipoCambio.classList.remove('is-valid');
            tipoCambio.classList.remove('is-invalid');
            mensaje.className = 'form-text text-warning';
            mensaje.innerHTML =
                '<i class="bi bi-exclamation-triangle-fill me-1"></i>' +
                'No existe una cotización registrada para la fecha seleccionada. Puede ingresar el tipo de cambio manualmente.';

        }

    } catch (e) {
        if (version !== consultaVersion || !fechaPrestamo.isConnected) return;

        mensaje.className = 'form-text text-danger';

        mensaje.innerHTML =
            '<i class="bi bi-x-circle-fill me-1"></i>' +
            'No fue posible obtener la cotización.';

    } finally {

        btnActualizar.disabled = false;

    }

}
fechaPrestamo.addEventListener('change', cargarTipoCambio);
btnActualizar.addEventListener('click', cargarTipoCambio);
tipoCambio.addEventListener('input', function () {

    consultaVersion++;
    tipoCambio.classList.remove('is-valid');
    tipoCambio.classList.remove('is-invalid');

    mensaje.className = 'form-text text-primary';

    mensaje.innerHTML =
        '<i class="bi bi-pencil-square me-1"></i>' +
        'Tipo de cambio modificado manualmente.';

});

})();
</script>
