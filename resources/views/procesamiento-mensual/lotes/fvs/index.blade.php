<x-app-layout>
    <x-slot name="header">
        Gestionar FVS · {{ $lote->periodo }}
    </x-slot>

    <div class="container-fluid py-4">
        @foreach(['success' => 'success', 'info' => 'info', 'error' => 'danger'] as $sesion => $clase)
            @if(session($sesion))
                <div class="alert alert-{{ $clase }} alert-dismissible fade show" role="alert">
                    <i class="bi bi-{{ $clase === 'success' ? 'check-circle-fill' : 'exclamation-circle-fill' }} me-2"></i>
                    {{ session($sesion) }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
        @endforeach

        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <div class="fw-semibold mb-2">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    No fue posible importar los archivos FVS
                </div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h4 class="mb-1">FVS del lote {{ $lote->periodo }}</h4>
                <div class="text-muted">
                    Código {{ $lote->codigo_periodo }}
                    <span class="mx-1">·</span>
                    <span class="badge rounded-pill {{ $lote->clase_estado }}">
                        {{ $lote->estado }}
                    </span>
                </div>
            </div>
            <a
                href="{{ route('procesamiento-mensual.lotes.show', $lote) }}"
                class="btn btn-outline-secondary"
            >
                <i class="bi bi-arrow-left me-1"></i>
                Volver al lote
            </a>
        </div>

        @if($procesamientoFvs)
            <div class="alert alert-warning border-warning shadow-sm mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <i class="bi bi-lock-fill me-2"></i>
                        <strong>FVS FINALIZADO · PENDIENTE PARA CONTABILIDAD</strong>
                        <div class="small mt-1">
                            Monto pendiente: Bs {{ number_format((float) $procesamientoFvs->monto_total, 2, ',', '.') }}.
                            Las cargas y eliminaciones de archivos FVS están bloqueadas.
                        </div>
                    </div>
                    <a wire:navigate href="{{ route('procesamiento-mensual.lotes.fvs.comparacion.index', $lote) }}" class="btn btn-outline-dark btn-sm">
                        <i class="bi bi-eye me-1"></i>Consultar procesamiento
                    </a>
                </div>
            </div>
        @endif

        @if((int) $resumen->filas > 0)
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h5 class="mb-1">
                            <i class="bi bi-person-check-fill text-success me-2"></i>
                            Validación de asociados
                        </h5>
                        <div class="text-muted small">
                            Compara CODIGO_PERSONAL del consolidado con socio_institucion.papeleta.
                            @if($registrosComparados > 0)
                                {{ number_format($registrosComparados) }} registro(s) ya tienen resultado.
                            @endif
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @if($registrosComparados > 0)
                            <a
                                href="{{ route('procesamiento-mensual.lotes.fvs.comparacion.index', $lote) }}"
                                class="btn btn-outline-primary"
                            >
                                <i class="bi bi-clipboard-data me-1"></i>
                                Ver resultados
                            </a>
                        @endif
                        <button
                            type="button"
                            class="btn btn-success"
                            data-bs-toggle="modal"
                            data-bs-target="#modalCompararFvs"
                            @disabled(! $puedeModificar)
                            title="{{ $puedeModificar
                                ? 'Validar los descuentos FVS contra el padrón de asociados'
                                : 'El estado del lote no permite volver a comparar' }}"
                        >
                            <i class="bi bi-arrow-left-right me-1"></i>
                            Procesar y Comparar
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0">
                    <i class="bi bi-currency-exchange text-success me-2"></i>
                    Carga de archivos FVS
                </h5>
            </div>
            <div class="card-body">
                @if($puedeCargar)
<form data-process-busy="Importar archivos de FVS…" data-confirm-title="Importar archivos de FVS" data-confirm-message="Se importarán los archivos seleccionados al lote de FVS y se actualizará su consolidación." novalidate
                        id="formCargaFvs"
                        method="POST"
                        action="{{ route('procesamiento-mensual.lotes.fvs.store', $lote) }}"
                        enctype="multipart/form-data"
                    >
                        @csrf
                        <div class="row g-3 align-items-end">
                            <div class="col-xl-9">
                                <label for="archivosFvs" class="form-label fw-semibold">
                                    Archivos Excel FVS
                                </label>
                                <input
                                    type="file"
                                    class="form-control"
                                    id="archivosFvs"
                                    name="archivos[]"
                                    accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel"
                                    multiple
                                >
                                <div class="form-text">
                                    El lote debe reunir entre <strong>3 y 10 archivos</strong>.
                                    Actualmente existen {{ $archivos->count() }}; puede agregar hasta
                                    {{ $cantidadDisponible }}. Todos deben corresponder a
                                    <strong>{{ $lote->nombre_mes }} {{ $lote->gestion }}</strong>.
                                </div>
                                <div id="mensajeSeleccionFvs" class="small mt-2" aria-live="polite"></div>
                            </div>
                            <div class="col-xl-3">
                                <button
                                    type="submit"
                                    class="btn btn-success w-100"
                                    id="btnCargarFvs"
                                >
                                    <i class="bi bi-cloud-arrow-up-fill me-1"></i>
                                    Cargar y consolidar
                                </button>
                            </div>
                        </div>
                    </form>
                @elseif($puedeModificar)
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        El lote ya alcanzó el máximo de 10 archivos FVS.
                    </div>
                @else
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-lock-fill me-2"></i>
                        La carga está bloqueada porque el lote se encuentra
                        <strong>{{ $lote->estado }}</strong>. La información permanece disponible
                        para consulta.
                    </div>
                @endif
            </div>
        </div>

        @include('procesamiento-mensual.lotes.fvs._otros-archivos')

        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <div class="text-muted small">Archivos cargados</div>
                        <div class="fs-4 fw-bold">{{ $archivos->count() }}</div>
                        <div class="small {{ $archivos->count() >= 3 ? 'text-success' : 'text-warning' }}">
                            {{ $archivos->count() >= 3 ? 'Cantidad válida' : 'Mínimo requerido: 3' }}
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <div class="text-muted small">Filas consolidadas</div>
                        <div class="fs-4 fw-bold">{{ number_format((int) $resumen->filas) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <div class="text-muted small">Monto descuento</div>
                        <div class="fs-5 fw-bold">
                            Bs {{ number_format((float) $resumen->monto_descuento, 2, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <div class="text-muted small">Total neto</div>
                        <div class="fs-5 fw-bold">
                            Bs {{ number_format((float) $resumen->tot_2, 2, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xl">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body">
                        <div class="text-muted small">Comisión</div>
                        <div class="fs-5 fw-bold">
                            Bs {{ number_format((float) $resumen->comision, 2, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white py-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0">
                        <i class="bi bi-files text-primary me-2"></i>
                        Archivos FVS incorporados
                    </h5>
                    @if($archivos->isNotEmpty() && $puedeModificar)
                        <button
                            type="button"
                            class="btn btn-outline-danger btn-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#modalLimpiarFvs"
                        >
                            <i class="bi bi-trash3-fill me-1"></i>
                            Limpiar importación
                        </button>
                    @endif
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Archivo</th>
                            <th class="text-center">Filas</th>
                            <th class="text-end">Monto descuento</th>
                            <th class="text-end">Total neto</th>
                            <th class="text-end">Comisión</th>
                            <th class="text-center">Estado</th>
                            <th>Fecha de carga</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($archivos as $archivo)
                            <tr>
                                <td>
                                    <i class="bi bi-file-earmark-excel text-success me-1"></i>
                                    {{ $archivo->nombre_original }}
                                </td>
                                <td class="text-center">{{ $archivo->filas_importadas }}</td>
                                <td class="text-end">
                                    {{ number_format((float) $archivo->total_monto_descuento, 2, ',', '.') }}
                                </td>
                                <td class="text-end">
                                    {{ number_format((float) $archivo->total_tot_2, 2, ',', '.') }}
                                </td>
                                <td class="text-end">
                                    {{ number_format((float) $archivo->total_comision, 2, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-success">{{ $archivo->estado }}</span>
                                </td>
                                <td>{{ $archivo->created_at?->format('d/m/Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    Aún no se cargaron archivos FVS.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white py-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h5 class="mb-0">
                            <i class="bi bi-table text-success me-2"></i>
                            Tabla consolidada FVS
                        </h5>
                        <span class="text-muted small">
                            {{ number_format((int) $resumen->filas) }} registros en total
                        </span>
                    </div>
<form data-process-busy="Consultando información…" data-process-confirmation="query" novalidate method="GET" class="d-flex gap-2" role="search">
                        <input
                            type="search"
                            name="buscar"
                            value="{{ $buscar }}"
                            class="form-control form-control-sm"
                            placeholder="Papeleta, carnet o nombre"
                        >
                        <button class="btn btn-outline-primary btn-sm" type="submit">
                            <i class="bi bi-search"></i>
                        </button>
                        @if($buscar !== '')
                            <a
                                href="{{ route('procesamiento-mensual.lotes.fvs.index', $lote) }}"
                                class="btn btn-outline-secondary btn-sm"
                            ><i class="bi bi-eraser me-1" aria-hidden="true"></i> 
                                Limpiar
                            </a>
                        @endif
                    </form>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 text-nowrap">
                    <thead class="table-light">
                        <tr>
                            <th>Archivo</th>
                            <th>Fila</th>
                            <th>GESTION</th>
                            <th>MES</th>
                            <th>DOCUMENTO_RESPALDO</th>
                            <th>EIT_CODORG</th>
                            <th>ORGANISMOS</th>
                            <th>EIT_CODREP</th>
                            <th>REPARTICION</th>
                            <th>GRUPO</th>
                            <th>DESCRION_GRUPO</th>
                            <th>IDENTIFICADOR_ACREEDOR</th>
                            <th>ACREEDOR</th>
                            <th>CODIGO_CONCEPTO</th>
                            <th>CODIGO_ACREEDOR</th>
                            <th>CTA_BANCARIA_ACREEDOR</th>
                            <th>CODIGO_PERSONAL</th>
                            <th>EIT_ITEM</th>
                            <th>CARNET</th>
                            <th>GRADO</th>
                            <th>MENSION</th>
                            <th>NOMBRES</th>
                            <th class="text-end">MONTO_DESCUENTO</th>
                            <th class="text-end">TOT_2</th>
                            <th class="text-end">COMISION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($registros as $registro)
                            <tr>
                                <td>{{ $registro->archivo?->nombre_original }}</td>
                                <td>{{ $registro->fila_origen }}</td>
                                <td>{{ $registro->gestion }}</td>
                                <td>{{ $registro->mes }}</td>
                                <td>{{ $registro->documento_respaldo }}</td>
                                <td>{{ $registro->eit_codorg }}</td>
                                <td>{{ $registro->organismos }}</td>
                                <td>{{ $registro->eit_codrep }}</td>
                                <td>{{ $registro->reparticion }}</td>
                                <td>{{ $registro->grupo }}</td>
                                <td>{{ $registro->descripcion_grupo }}</td>
                                <td>{{ $registro->identificador_acreedor }}</td>
                                <td>{{ $registro->acreedor }}</td>
                                <td>{{ $registro->codigo_concepto }}</td>
                                <td>{{ $registro->codigo_acreedor }}</td>
                                <td>{{ $registro->cta_bancaria_acreedor }}</td>
                                <td>{{ $registro->codigo_personal_normalizado }}</td>
                                <td>{{ $registro->eit_item }}</td>
                                <td>{{ $registro->carnet }}</td>
                                <td>{{ $registro->grado }}</td>
                                <td>{{ $registro->mension }}</td>
                                <td>{{ $registro->nombres }}</td>
                                <td class="text-end">
                                    {{ number_format((float) $registro->monto_descuento, 2, ',', '.') }}
                                </td>
                                <td class="text-end">
                                    {{ number_format((float) $registro->tot_2, 2, ',', '.') }}
                                </td>
                                <td class="text-end">
                                    {{ number_format((float) $registro->comision, 2, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="25" class="text-center text-muted py-4">
                                    {{ $buscar !== ''
                                        ? 'No se encontraron registros con el criterio indicado.'
                                        : 'La tabla consolidada FVS está vacía.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($registros->hasPages())
                <div class="card-footer bg-white">
                    {{ $registros->links() }}
                </div>
            @endif
        </div>
    </div>

    @if($archivos->isNotEmpty() && $puedeModificar)
        <div
            class="modal fade"
            id="modalLimpiarFvs"
            tabindex="-1"
            aria-labelledby="modalLimpiarFvsLabel"
            aria-hidden="true"
        >
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="modalLimpiarFvsLabel">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            Limpiar importación FVS
                        </h5>
                        <button
                            type="button"
                            class="btn-close btn-close-white"
                            data-bs-dismiss="modal"
                            aria-label="Cerrar"
                        ></button>
                    </div>
                    <div class="modal-body">
                        <p>
                            Se eliminarán los {{ $archivos->count() }} archivos FVS y todos
                            sus registros de la tabla consolidada.
                        </p>
                        <div class="alert alert-warning mb-0">
                            <i class="bi bi-exclamation-circle-fill me-2"></i>
                            Esta acción no se puede deshacer. Después podrá cargar un
                            nuevo grupo de 3 a 10 archivos.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal"
                        ><i class="bi bi-x-lg me-1" aria-hidden="true"></i> 
                            Cancelar
                        </button>
<form data-process-confirmation="custom" data-process-busy="Limpiar archivos de FVS…" novalidate
                            method="POST"
                            action="{{ route('procesamiento-mensual.lotes.fvs.limpiar', $lote) }}"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">
                                <i class="bi bi-trash3-fill me-1"></i>
                                Sí, limpiar importación
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if((int) $resumen->filas > 0 && $puedeModificar)
        <div class="modal fade" id="modalCompararFvs" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            Confirmar comparación FVS
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p>
                            ¿Desea procesar los {{ number_format((int) $resumen->filas) }} registros
                            consolidados del lote {{ $lote->periodo }}?
                        </p>
                        <div class="alert alert-info mb-0">
                            Se buscará cada CODIGO_PERSONAL en socio_institucion.papeleta y se
                            reemplazarán los resultados de una comparación anterior.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1" aria-hidden="true"></i> Cancelar</button>
<form data-process-confirmation="custom" data-process-busy="Comparar FVS…" novalidate
                            id="formCompararFvs"
                            method="POST"
                            action="{{ route('procesamiento-mensual.lotes.fvs.comparacion.comparar', $lote) }}"
                        >
                            @csrf
                            <button type="submit" class="btn btn-danger">
                                <i class="bi bi-check-circle me-1"></i>
                                Confirmar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div
        id="overlayConsolidandoFvs"
        class="d-none position-fixed top-0 start-0 w-100 h-100 align-items-center justify-content-center"
        style="z-index: 2000; background: rgba(15, 23, 42, .68);"
        role="status"
        aria-live="polite"
        aria-label="Consolidando archivos FVS"
    >
        <div class="bg-white rounded-4 shadow-lg px-5 py-4 text-center">
            <div
                class="spinner-border text-success mb-3"
                style="width: 3rem; height: 3rem;"
                aria-hidden="true"
            ></div>
            <h5 class="mb-1">Consolidando archivos...</h5>
            <p class="text-muted mb-0">
                Espere mientras se procesan los archivos Excel.
            </p>
        </div>
    </div>

    <div
        id="overlayComparandoFvs"
        class="d-none position-fixed top-0 start-0 w-100 h-100 align-items-center justify-content-center"
        style="z-index: 2050; background: rgba(15, 23, 42, .68);"
    >
        <div class="bg-white rounded-4 shadow-lg px-5 py-4 text-center">
            <div class="spinner-border text-success mb-3" style="width: 3rem; height: 3rem;"></div>
            <h5 class="mb-1">Procesando y comparando...</h5>
            <p class="text-muted mb-0">Validando CODIGO_PERSONAL contra el padrón de asociados.</p>
        </div>
    </div>

    @push('scripts')
        <script>
(() => {
const onPageReady = callback => document.addEventListener('livewire:navigated', callback, { once: true });
onPageReady( function () {
                const formularioComparacion = document.getElementById('formCompararFvs');
                const overlayComparacion = document.getElementById('overlayComparandoFvs');

                formularioComparacion?.addEventListener('submit', function () {
                    formularioComparacion.querySelector('button[type="submit"]').disabled = true;
                    overlayComparacion.classList.remove('d-none');
                    overlayComparacion.classList.add('d-flex');
                });

                const formulario = document.getElementById('formCargaFvs');
                const entrada = document.getElementById('archivosFvs');
                const boton = document.getElementById('btnCargarFvs');
                const mensaje = document.getElementById('mensajeSeleccionFvs');
                const overlay = document.getElementById('overlayConsolidandoFvs');
                const existentes = @json($archivos->count());
                const minimoPendiente = @json($cantidadMinimaPendiente);
                const disponibles = @json($cantidadDisponible);

                if (!formulario || !entrada || !boton || !mensaje || !overlay) {
                    return;
                }

                entrada.addEventListener('change', function () {
                    const seleccionados = entrada.files.length;
                    const total = existentes + seleccionados;
                    const valido = seleccionados >= minimoPendiente
                        && seleccionados <= disponibles
                        && total >= 3
                        && total <= 10;

                    mensaje.className = 'small mt-2 ' + (valido ? 'text-success' : 'text-danger');
                    mensaje.textContent = seleccionados === 0
                        ? ''
                        : seleccionados + ' archivo(s) seleccionado(s); el lote tendrá '
                            + total + ' archivo(s).';
                    boton.disabled = !valido;
                });

                formulario.addEventListener('submit', function (evento) {
                    if (formulario.dataset.enviando === '1') {
                        evento.preventDefault();
                        return;
                    }

                    formulario.dataset.enviando = '1';
                    boton.disabled = true;
                    overlay.classList.remove('d-none');
                    overlay.classList.add('d-flex');
                });

                window.addEventListener('pageshow', function () {
                    formulario.dataset.enviando = '0';
                    overlay.classList.add('d-none');
                    overlay.classList.remove('d-flex');
                    entrada.dispatchEvent(new Event('change'));
                });
            });
        
})();
</script>
    @endpush
</x-app-layout>
