<x-app-layout>
    <x-slot name="header">Nuevo Socio</x-slot>
    <div class="card socio-registro">
        <div class="card-body">
<form data-process-busy="Registrando asociado…" data-process-confirmation="custom" id="nuevoSocio" action="{{ route('socios.store') }}" method="POST" enctype="multipart/form-data" novalidate>
                @csrf
                <p class="text-muted">Complete las secciones y revise los datos antes de guardar. Puede volver a cualquier sección sin perder lo ingresado.</p>
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert" id="socioErrores" tabindex="-1">
                        <div class="d-flex gap-3 align-items-start">
                            <i class="bi bi-exclamation-triangle-fill mt-1" aria-hidden="true"></i>
                            <div class="flex-grow-1">
                                <strong>No se pudo guardar el socio.</strong>
                                <p id="socioErroresMensaje" class="mb-2">Complete o corrija los campos señalados en las secciones del formulario.</p>
                                <div id="socioErroresSecciones" class="d-flex flex-wrap gap-2" aria-label="Secciones que necesitan revisión"></div>
                            </div>
                        </div>
                        @foreach ($errors->messages() as $campo => $mensajes)
                            <span hidden data-socio-error="{{ $campo }}" data-error-message="{{ implode(' ', $mensajes) }}"></span>
                        @endforeach
                        @if (old('_foto_seleccionada'))<p class="mb-0 mt-2">Vuelva a seleccionar la fotografía antes de guardar.</p>@endif
                    </div>
                @endif
                <input type="hidden" name="_foto_seleccionada" id="fotoSeleccionada" value="0">
                <p id="socioPaso" class="small text-muted mb-2" role="status" aria-live="polite">Sección 1 de 7 · Datos Personales</p>
                <ul class="nav nav-tabs socio-secciones" id="socioTabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#personales" type="button" id="tab-personales" role="tab" aria-controls="personales" aria-selected="true"><i class="bi bi-person me-1" aria-hidden="true"></i> Datos Personales</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#institucionales" type="button" id="tab-institucionales" role="tab" aria-controls="institucionales" aria-selected="false"><i class="bi bi-building me-1" aria-hidden="true"></i> Datos Institucionales</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#residencia" type="button" id="tab-residencia" role="tab" aria-controls="residencia" aria-selected="false"><i class="bi bi-geo-alt me-1" aria-hidden="true"></i> Residencia</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#documentacion" type="button" id="tab-documentacion" role="tab" aria-controls="documentacion" aria-selected="false"><i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i> Documentación</button>
                    </li><li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#dependientes" type="button" id="tab-dependientes" role="tab" aria-controls="dependientes" aria-selected="false"><i class="bi bi-people me-1" aria-hidden="true"></i> Beneficiarios</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#fotografia" type="button" id="tab-fotografia" role="tab" aria-controls="fotografia" aria-selected="false"><i class="bi bi-camera me-1" aria-hidden="true"></i> Fotografía</button>
                    </li>
                    <li class="nav-item" role="presentation"><button id="tab-revision" class="nav-link" data-bs-toggle="tab" data-bs-target="#revision" type="button" role="tab" aria-controls="revision" aria-selected="false"><i class="bi bi-clipboard-check me-1" aria-hidden="true"></i> Revisión</button></li>
                </ul>
                <div class="tab-content py-4">
                    {{-- DATOS PERSONALES --}}
                    <div class="tab-pane show active" id="personales" role="tabpanel" aria-labelledby="tab-personales">
                        <h2 class="h5">Datos Personales</h2><p class="text-muted mb-4">Identificación y datos personales del socio.</p>
                        <div class="row g-3">
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-nombres" class="form-label">Nombres</label>
                                <input id="socio-nombres" type="text" class="form-control" name="nombres" value="{{ old('nombres') }}">
                                @error('nombres')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>

                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-paterno" class="form-label">Paterno</label>
                                <input id="socio-paterno" type="text" class="form-control" name="paterno" value="{{ old('paterno') }}">
                                @error('paterno')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>

                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-materno" class="form-label">Materno</label>
                                <input id="socio-materno" type="text" class="form-control"  name="materno" value="{{ old('materno') }}">
                                @error('materno')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>

                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-nro_doc" class="form-label">CI</label>
                                <input id="socio-nro_doc" type="text" class="form-control" name="nro_doc" value="{{ old('nro_doc') }}">
                                @error('nro_doc')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>

                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-expedido" class="form-label">Expedido</label>
                                <select id="socio-expedido" class="form-select" name="expedido">
                                    <option value="">- Seleccione -</option>
                                    <option value="LP" {{ old('expedido') == 'LP' ? 'selected' : '' }}>LP</option>
                                    <option value="CB" {{ old('expedido') == 'CB' ? 'selected' : '' }}>CB</option>
                                    <option value="SC" {{ old('expedido') == 'SC' ? 'selected' : '' }}>SC</option>
                                    <option value="OR" {{ old('expedido') == 'OR' ? 'selected' : '' }}>OR</option>
                                    <option value="PT" {{ old('expedido') == 'PT' ? 'selected' : '' }}>PT</option>
                                    <option value="CH" {{ old('expedido') == 'CH' ? 'selected' : '' }}>CH</option>
                                    <option value="TJ" {{ old('expedido') == 'TJ' ? 'selected' : '' }}>TJ</option>
                                    <option value="BE" {{ old('expedido') == 'BE' ? 'selected' : '' }}>BE</option>
                                    <option value="PD" {{ old('expedido') == 'PD' ? 'selected' : '' }}>PD</option>
                                </select>
                                @error('expedido')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-sexo" class="form-label">Sexo</label>
                                <select id="socio-sexo" class="form-select" name="sexo">
                                    <option value="">- Seleccione -</option>
                                    @foreach($sexos as $item)
                                        <option value="{{ $item->abrev }}" {{ old('sexo') == $item->abrev ? 'selected' : '' }}>{{ $item->Descripcion }}</option>
                                    @endforeach
                                </select>
                                @error('sexo')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-estado_civil" class="form-label">Estado Civil</label>
                                <select id="socio-estado_civil" class="form-select" name="estado_civil">
                                    <option value="">- Seleccione -</option>
                                    @foreach($estadosCiviles as $item)
                                        <option value="{{ $item->abrev }}"
                                            {{ old('estado_civil') == $item->abrev ? 'selected' : '' }}>
                                            {{ $item->Descripcion }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('estado_civil')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-fecha_nac" class="form-label">Fecha Nacimiento</label>
                                <input id="socio-fecha_nac" type="date" class="form-control" name="fecha_nac" value="{{ old('fecha_nac') }}">
                                @error('fecha_nac')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                        </div>
                    </div>
                    {{-- DATOS INSTITUCIONALES --}}
                    <div class="tab-pane" id="institucionales" role="tabpanel" aria-labelledby="tab-institucionales">
                        <h2 class="h5">Datos Institucionales</h2><p class="text-muted mb-4">Papeleta, afiliación e información institucional.</p>
                        <div class="row g-3">
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-papeleta" class="form-label">Papeleta</label>
                                <input id="socio-papeleta" type="text" class="form-control" name="papeleta" value="{{ old('papeleta') }}">
                                @error('papeleta')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-carnet_mil" class="form-label">Carnet Militar</label>
                                <input id="socio-carnet_mil" type="text" class="form-control" name="carnet_mil" value="{{ old('carnet_mil') }}">
                                @error('carnet_mil')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-cossmil" class="form-label">COSSMIL</label>
                                <input id="socio-cossmil" type="text" class="form-control" name="cossmil" value="{{ old('cossmil') }}">
                                @error('cossmil')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            {{-- AFILIACION --}}
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-afil_mes" class="form-label">Mes Afiliación</label>
                                <select id="socio-afil_mes" class="form-select"name="afil_mes">
                                    <option value="">- Seleccione -</option>
                                        @foreach($meses as $item)
                                            <option value="{{ $item->abrev }}" {{ old('afil_mes') == $item->abrev ? 'selected' : '' }}>{{ $item->Descripcion }}</option>
                                        @endforeach
                                </select>
                                @error('afil_mes')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-afil_anio" class="form-label">Año Afiliación</label>
                                <select id="socio-afil_anio" class="form-select" name="afil_anio">
                                    <option value="">- Seleccione -</option>
                                    @for($anio = date('Y'); $anio >= 2000; $anio--)
                                        <option value="{{ $anio }}" {{ old('afil_anio') == $anio ? 'selected' : '' }}>{{ $anio }}</option>
                                    @endfor
                                </select>
                                @error('afil_anio')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-anio_prom" class="form-label">Fecha Graduación</label>
                                <input id="socio-anio_prom" type="date" class="form-control" name="anio_prom" value="{{ old('anio_prom') }}">
                                @error('anio_prom')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <hr>
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-id_escalafon" class="form-label">Escalafón</label>
                                <select id="socio-id_escalafon" class="form-select" name="id_escalafon">
                                    <option value="">- Seleccione -</option>
                                    @foreach($escalafones as $item)
                                        <option value="{{ $item->id }}" {{ old('id_escalafon') == $item->id ? 'selected' : '' }}>
                                            {{ $item->descripcion }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('id_escalafon')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                                <div class="col-sm-6 col-lg-4">
                                <label for="socio-id_fuerza" class="form-label">Fuerza</label>
                                <select id="socio-id_fuerza" class="form-select" name="id_fuerza">
                                    <option value="">- Seleccione -</option>
                                    @foreach($fuerzas as $item)
                                        <option value="{{ $item->id_fuerza }}" {{ old('id_fuerza') == $item->id_fuerza ? 'selected' : '' }}>
                                            {{ $item->fuerza }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('id_fuerza')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-id_arma" class="form-label">Arma</label>
                                <select id="socio-id_arma" class="form-select" name="id_arma">
                                    <option value="">- Seleccione -</option>
                                    @foreach($armas as $item)
                                        <option value="{{ $item->id_arma }}" {{ old('id_arma') == $item->id_arma ? 'selected' : '' }}>
                                            {{ $item->descripcion_arma }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('id_arma')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-id_grado" class="form-label">Grado</label>
                                <select id="socio-id_grado" class="form-select" name="id_grado">
                                    <option value="">- Seleccione -</option>
                                    @foreach($grados as $item)
                                        <option value="{{ $item->id_grado }}" {{ old('id_grado') == $item->id_grado ? 'selected' : '' }}>
                                            {{ $item->grado }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('id_grado')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-id_diplomado" class="form-label">Diplomado</label>
                                <select id="socio-id_diplomado" class="form-select" name="id_diplomado">
                                    <option value="">- Seleccione -</option>
                                    @foreach($diplomados as $item)
                                        <option value="{{ $item->id }}" {{ old('id_diplomado') == $item->id ? 'selected' : '' }}>
                                            {{ $item->descripcion }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('id_diplomado')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-salario" class="form-label">Salario</label>
                                <input id="socio-salario" type="number" class="form-control" name="salario" value="{{ old('salario') }}">
                                @error('salario')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                        </div>
                    </div>
                    {{-- RESIDENCIA --}}
                    <div class="tab-pane" id="residencia" role="tabpanel" aria-labelledby="tab-residencia">
                        <h2 class="h5">Residencia</h2><p class="text-muted mb-4">Dirección y medios de contacto.</p>
                        <div class="row g-3">
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-departamento" class="form-label">Departamento</label>
                                <select id="socio-departamento" class="form-select" name="departamento">
                                    <option value="">- Seleccione -</option>
                                    @foreach($departamentos as $item)
                                        <option value="{{ $item->abrev }}" {{ old('departamento') == $item->abrev ? 'selected' : '' }}>
                                            {{ $item->Descripcion }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('departamento')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>

                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-ciudad" class="form-label">Radicatoria</label>
                                <input id="socio-ciudad" type="text" class="form-control" name="ciudad" value="{{ old('ciudad') }}">
                                @error('ciudad')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-zona" class="form-label">Zona</label>
                                <input id="socio-zona" type="text" class="form-control" name="zona" value="{{ old('zona') }}">
                                @error('zona')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="socio-calle" class="form-label">Calle</label>
                                <input id="socio-calle" type="text" class="form-control" name="calle" value="{{ old('calle') }}">
                                @error('calle')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>

                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-nro" class="form-label">Nro</label>
                                <input id="socio-nro" type="text" class="form-control" name="nro" value="{{ old('nro') }}">
                                @error('nro')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>

                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-telefono" class="form-label">Teléfono</label>
                                <input id="socio-telefono" type="text" class="form-control" name="telefono" value="{{ old('telefono') }}">
                                @error('telefono')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>

                            <div class="col-md-6">
                                <label for="socio-correo" class="form-label">Correo</label>
                                <input id="socio-correo" type="email" class="form-control" name="correo" value="{{ old('correo') }}">
                                @error('correo')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-resolucion" class="form-label">Resolución Inc. AFCOOP</label>
                                <select id="socio-resolucion" class="form-select" name="resolucion">
                                    <option value="">- Seleccione -</option>
                                        @foreach($resoluciones as $item)
                                            <option value="{{ $item->id }}" {{ old('resolucion') == $item->id ? 'selected' : '' }}>
                                                {{ $item->num }}/{{ $item->gestion }}
                                            </option>
                                        @endforeach
                                </select>
                                @error('resolucion')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane" id="documentacion" role="tabpanel" aria-labelledby="tab-documentacion">
                        <h2 class="h5">Documentación</h2><p class="text-muted mb-4">Indique el formulario y la documentación presentada.</p>
                        <div class="row g-3">
                            <div class="col-sm-6 col-lg-4">
                                <label for="socio-solicitud" class="form-label">Formulario de</label>
                                <select id="socio-solicitud" name="solicitud" class="form-select">
                                    <option value="">- Seleccione -</option>
                                    <option value="FA" {{ old('solicitud') == 'FA' ? 'selected' : '' }}>Solicitud de afiliación 001 A-B</option>
                                    <option value="FI" {{ old('solicitud') == 'FI' ? 'selected' : '' }}>Solicitud de ingreso 006</option>
                                    <option value="OB" {{ old('solicitud') == 'OB' ? 'selected' : '' }}>Observado AFCOOP</option>
                                </select>
                                @error('solicitud')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <div class="form-check mt-3">
                                    <label class="form-check-label" for="afiliacion">Formulario de Cuadro de Afiliación AFCOOP</label>
                                    <input type="checkbox" class="form-check-input" id="afiliacion" name="afiliacion_afcoop" value="1" {{ old('afiliacion_afcoop') ? 'checked' : '' }}>
                                    @error('afiliacion_afcoop')<small class="text-danger">{{ $message }}</small>@enderror
                                </div>
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <div class="form-check mt-3">
                                    <label class="form-check-label" for="fotocopia">Fotocopias de Carnet de Identidad (huella digital)</label>
                                    <input type="checkbox" class="form-check-input" id="fotocopia" name="fotocopia_ci" value="1" {{ old('fotocopia_ci') ? 'checked' : '' }}>
                                    @error('fotocopia_ci')<small class="text-danger">{{ $message }}</small>@enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    {{-- BENEFICIARIOS --}}
                    <div class="tab-pane" id="dependientes" role="tabpanel" aria-labelledby="tab-dependientes">
                        <h2 class="h5">Beneficiarios</h2><p class="text-muted mb-4">Agregue beneficiarios y revise el porcentaje asignado.</p>
                        <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">
                                <i class="fas fa-users text-primary"></i>
                                Beneficiarios Registrados
                            </h5>
                            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalDependiente">
                                <i class="fas fa-plus-circle"></i>
                                Agregar Beneficiario
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle" id="tablaDependientes">
                                <thead class="table-light">
                                    <tr>
                                        <th width="30%">Nombre Completo</th>
                                        <th width="15%">CI</th>
                                        <th width="15%">Exp.</th>
                                        <th width="20%">Parentesco</th>
                                        <th width="10%">%</th>
                                        <th width="10%" class="text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyDependientes">
                                    <tr id="filaSinDependientes">
                                        <td colspan="6" class="text-center text-muted py-4">No existen beneficiarios registrados.</td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="4" class="text-end">Total Asignado</th>
                                        <th id="totalPorcentaje">0 %</th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    {{-- FOTOGRAFIA --}}
                    <div class="tab-pane" id="fotografia" role="tabpanel" aria-labelledby="tab-fotografia">
                        <h2 class="h5">Fotografía</h2><p class="text-muted mb-4">Adjunte una fotografía si dispone de ella.</p>
                        <div class="row g-4 align-items-start">
                            <div class="col-sm-auto">
                                <div id="fotoVacia" class="socio-foto-vacia"><i class="bi bi-person" aria-hidden="true"></i><span>Sin fotografía</span></div>
                                <img id="preview" class="img-thumbnail d-none" width="200" alt="Vista previa de la fotografía del socio">
                            </div>
                            <div class="col">
                                <label for="foto" class="form-label">Fotografía del socio <span class="text-muted">(opcional)</span></label>
                                <input id="foto" type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png" aria-describedby="fotoAyuda">
                                <p id="fotoAyuda" class="form-text">JPG o PNG, hasta 2 MB. La fotografía se adjunta al guardar el socio.</p>
                                @error('foto')<p class="text-danger">{{ $message }}</p>@enderror
                                <button type="button" id="quitarFoto" class="btn btn-outline-secondary btn-sm d-none"><i class="bi bi-trash me-1" aria-hidden="true"></i> Quitar fotografía</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="tab-pane" id="revision" role="tabpanel" aria-labelledby="tab-revision" hidden>
                    <h2 class="h5">Revise los datos antes de guardar</h2>
                    <p class="text-muted">Los datos se registrarán al pulsar Guardar Socio. Use Editar para volver a una sección.</p>
                    <div id="socioResumen"></div>
                </div>
                <div class="socio-acciones d-flex flex-wrap align-items-center gap-2">
                    <a wire:navigate href="{{ route('socios.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg me-1" aria-hidden="true"></i> Cancelar</a>
                    <span class="flex-grow-1"></span>
                    <button type="button" id="socioAnterior" class="btn btn-outline-secondary" disabled><i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Anterior</button>
                    <button type="button" id="socioSiguiente" class="btn btn-success"><i class="bi bi-arrow-right me-1" aria-hidden="true"></i> Siguiente</button>
                    <button type="submit" id="socioGuardar" class="btn btn-success d-none"><i class="bi bi-save me-1" aria-hidden="true"></i> Guardar Socio</button>
                </div>
            </form>
            <script type="application/json" id="socioDependientesIniciales">@json(old('dependientes', []))</script>
        </div>
    </div>
    <!-- MODAL PARA BENEFICIARIOS -->
    <div class="modal" id="modalDependiente" tabindex="-1" aria-labelledby="tituloDependiente">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="tituloDependiente">
                        <i class="fas fa-user-plus"></i>
                            Agregar Beneficiario
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div id="mensajeDependiente" class="d-none mb-3"></div>
                    <div class="row g-3">
                        <div class="col-sm-6 col-lg-4">
                            <label for="dep_nombres" class="form-label">Nombres</label>
                                <input type="text" class="form-control" id="dep_nombres">
                        </div>
                        <div class="col-sm-6 col-lg-4">
                            <label for="dep_paterno" class="form-label">Paterno</label>
                            <input type="text" class="form-control" id="dep_paterno">
                        </div>
                        <div class="col-sm-6 col-lg-4">
                            <label for="dep_materno" class="form-label">Materno</label>
                            <input type="text" class="form-control" id="dep_materno">
                        </div>
                        <div class="col-md-3">
                            <label for="dep_ci" class="form-label">CI</label>
                            <input type="text" class="form-control" id="dep_ci">
                        </div>
                        <div class="col-sm-6 col-lg-4">
                            <label for="dep_expedido" class="form-label">Expedido</label>
                            <select class="form-select" id="dep_expedido">
                                <option value="">--</option>
                                <option>LP</option>
                                <option>CB</option>
                                <option>SC</option>
                                <option>OR</option>
                                <option>PT</option>
                                <option>CH</option>
                                <option>TJ</option>
                                <option>BE</option>
                                <option>PD</option>
                            </select>
                        </div>
                        <div class="col-sm-6 col-lg-4">
                            <label for="dep_parentesco" class="form-label">Parentesco</label>
                            <select class="form-select" id="dep_parentesco">
                                <option value="">- Seleccione -</option>
                                @foreach($parentescos as $parentesco)
                                    <option value="{{ $parentesco->abrev }}">
                                        {{ $parentesco->Descripcion }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="dep_porcentaje" class="form-label">Porcentaje</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="dep_porcentaje" inputmode="decimal">
                                <span class="input-group-text">
                                    %
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal"><i class="bi bi-x-lg me-1" aria-hidden="true"></i> 
                        Cancelar
                    </button>
                    <button type="button" class="btn btn-success" id="btnAgregarDependiente">
                        <i class="fas fa-plus-circle"></i>
                        Agregar
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
