import { iniciarProceso, finalizarProceso } from '../scas/procesos';

class PrestamoForm {
    constructor() {
        this.form = document.getElementById('frmPrestamo');
        this.simulationVersion = 0;
        this.validationVersion = 0;
        this.simulationReady = false;
        this.validationPending = false;
        this.status = document.getElementById('estadoSimulacion');
        this.retry = document.getElementById('btnReintentarSimulacion');
        this.tipo = document.getElementById('tipoPrestamo');
        this.cardGarantes = document.getElementById('cardGarantes');
        this.garantesContainer = document.getElementById('garantesContainer');
        this.solicitante = null;
        this.garantes = [];
       // this.garantesManager = new GarantesManager();
        this.monto = document.getElementById('monto');
        this.plazo = document.getElementById('plazo');

        this.maxMonto = document.getElementById('maxMonto');
        this.maxPlazo = document.getElementById('maxPlazo');
        this.asiento = document.getElementById('asiento');
        this.rEstado = document.getElementById('rEstado');
        this.rTipo = document.getElementById('rTipo');
        this.rMoneda = document.getElementById('rMoneda');
        this.rInteres = document.getElementById('rInteres');
        this.rGarantes = document.getElementById('rGarantes');
        this.rMontoMax = document.getElementById('rMontoMax');
        this.rPlazoMax = document.getElementById('rPlazoMax');
        this.rMonto=document.getElementById('rMonto');
        this.rPlazo=document.getElementById('rPlazo');
        this.rGarantesActuales=document.getElementById('rGarantesActuales');
        this.rInteresCalculado = document.getElementById('rInteresCalculado');
        this.rItf = document.getElementById('rItf');
        this.rPapeleria = document.getElementById('rPapeleria');
        this.rLiquido = document.getElementById('rLiquido');
        this.rCuota = document.getElementById('rCuota');
        this.urlValidar = document.getElementById('urlValidarSolicitud').value;
        this.fechaPrestamo = document.getElementById('fechaPrestamo');
        this.cronogramaBody = document.getElementById('cronogramaBody');
        this.rTotalPagado = document.getElementById('rTotalPagado');
        this.validacionOK = true;
        this.modoEdicion = document.getElementById('modoEdicion') !== null;
        this.tipoOriginal = null;
        this.garante1Original = document.getElementById('garante1Restaurar')?.value || '';
        this.garante2Original = document.getElementById('garante2Restaurar')?.value || '';
       

        this.urlSimular = document.getElementById('urlSimular').value; 
        this.timerSimulacion = null;

        this.configPrestamo = {};
        this.init();
        this.initSubmission();
        this.retry?.addEventListener('click', () => {
            this.validarPrestamoActual();
            this.programarSimulacion();
        });
        document.addEventListener('livewire:navigating', () => {
            clearTimeout(this.timerSimulacion);
            this.simulationVersion++;
            this.validationVersion++;
            this.simulationRequest?.abort();
            this.validationRequest?.abort();
        }, { once: true });
        
        
        // Restaurar el tipo de préstamo después de una validación
        if (this.tipo && this.tipo.value !== '') {
            this.cargarTipo();
        }

        if (this.modoEdicion && this.tipo) {
            this.tipoOriginal = this.tipo.value;
        }
       
                
    }

  
    init() {
       
        if (this.tipo) {
            this.tipo.addEventListener(
                'change',
                () => this.cargarTipo()
            );
        }

        this.form.addEventListener(
            'scas:selected',
            (e) => this.socioSeleccionado(e)
        );

        if (this.monto) {
            this.monto.addEventListener(
                'input',
                () => this.actualizarFinanciero()
            );
            this.fechaPrestamo.addEventListener(
                'blur',
                () => this.programarSimulacion()
            );
            this.fechaPrestamo.addEventListener(
                'change',
                () => this.programarSimulacion()
            );
        }

        if (this.plazo) {
             this.plazo.addEventListener(
                'input',
                () => this.actualizarFinanciero()
            );
        }
    


        this.monto.addEventListener('input',()=>{
            this.programarSimulacion();
        });

        this.plazo.addEventListener('input',()=>{
            this.programarSimulacion();
        });

    }

    initSubmission() {
        let confirmed = false;
        this.form.addEventListener('submit', event => {
            event.preventDefault();
            if (this.enviando) return;
            if (!confirmed) {
                event.preventDefault();
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalConfirmarConsolidacion')).show();
                return;
            }
            this.guardar();
        });
        document.getElementById('btnConfirmarConsolidacion').addEventListener('click', () => {
            bootstrap.Modal.getInstance(document.getElementById('modalConfirmarConsolidacion'))?.hide();
            confirmed = true;
            this.form.requestSubmit();
            confirmed = false;
        });
        this.form.addEventListener('scas:cleared', event => {
            const name = event.target.querySelector('.scas-id')?.name;
            if (name === 'id_socio') {
                this.solicitante = null;
                this.validationVersion++;
                this.validationRequest?.abort();
                this.validationPending = false;
                this.validacionOK = false;
                document.getElementById('rSolicitante').textContent = 'Sin seleccionar';
            } else {
                this.garantes = this.garantes.filter(g => g.campo !== name);
                this.actualizarGarantes();
            }
        });
    }

    mostrarErrores(errores) {
        const card = document.getElementById('erroresPrestamo');
        const lista = document.getElementById('listaErroresPrestamo');
        lista.replaceChildren();
        this.form.querySelectorAll('.is-invalid').forEach(el => {
            el.classList.remove('is-invalid');
            el.removeAttribute('aria-invalid');
        });
        Object.entries(errores).forEach(([campo, mensajes]) => {
            for (const mensaje of [].concat(mensajes)) {
                const li = document.createElement('li');
                li.textContent = mensaje;
                lista.appendChild(li);
            }
            const control = this.form.elements.namedItem(campo);
            const visible = control?.type === 'hidden' ? control.closest('.scas-papeleta')?.querySelector('.scas-papeleta-input') : control;
            visible?.classList.add('is-invalid');
            visible?.setAttribute('aria-invalid', 'true');
        });
        card.classList.toggle('d-none', !lista.children.length);
        if (lista.children.length) { card.focus({ preventScroll: true }); card.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
    }

    async guardar() {
        this.enviando = true;
        iniciarProceso(this.form);
        const botones = [document.getElementById('btnGuardarPrestamo'), document.getElementById('btnConfirmarConsolidacion')];
        botones.forEach(b => b.disabled = true);
        this.form.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(this.form.action, { method: 'POST', body: new FormData(this.form), headers: { Accept: 'application/json' } });
            if (response.status === 422) {
                this.mostrarErrores((await response.json()).errors);
                return;
            }
            if (!response.ok) throw new Error(response.status === 419 ? 'La sesión expiró. Recargue la página antes de reintentar.' : 'No se pudo confirmar el guardado. Consulte el listado antes de reintentar para evitar duplicados.');
            const datos = await response.json();
            window.location.assign(datos.redirect);
        } catch (error) {
            this.mostrarErrores({ guardado: [error.message || 'No se pudo confirmar el guardado. Revise su conexión.'] });
        } finally {
            this.enviando = false;
            botones.forEach(b => b.disabled = false);
            this.form.removeAttribute('aria-busy');
            finalizarProceso(this.form);
        }
    }

    setStatus(message, error = false) {
        this.status.textContent = message;
        this.status.classList.toggle('text-danger', error);
        this.status.classList.toggle('text-muted', !error);
        this.retry.classList.toggle('d-none', !error);
    }

    cargarTipo() {
        this.validationVersion++;
        this.validationRequest?.abort();
        this.validationPending = false;
        const opcion = this.tipo.options[this.tipo.selectedIndex];
        if (!opcion.value) {

            this.cardGarantes.classList.add('d-none');
            this.garantesContainer.innerHTML = '';
            this.configPrestamo = {};
            this.garantes = [];
            this.monto.removeAttribute('max');
            this.plazo.removeAttribute('max');
            this.maxMonto.textContent = '';
            this.maxPlazo.textContent = '';
            [this.rTipo, this.rMoneda, this.rInteres, this.rGarantes, this.rMontoMax, this.rPlazoMax].forEach(el => el.textContent = '-');
            this.programarSimulacion();
            return;
        }

        const cantidad = parseInt(opcion.dataset.garante);

        this.crearGarantes(cantidad);
        this.restaurarGarantes();
        this.configPrestamo = {
            id: parseInt(opcion.value),
            montoMax: parseFloat(opcion.dataset.monto),
            plazoMax: parseInt(opcion.dataset.plazo),
            interes: parseFloat(opcion.dataset.interes),
            moneda: opcion.dataset.moneda,
            itf: parseFloat(opcion.dataset.itf || 0),
            papeleria: parseFloat(opcion.dataset.papeleria || 0),
            minDefensa: parseFloat(opcion.dataset.mindefensa || 0)
        };
        this.actualizarResumen();
        this.actualizarFinanciero();
        if (this.maxMonto) {
            this.maxMonto.innerHTML =
                'Máximo permitido: ' +
                this.formatearMoneda(
                    this.configPrestamo.montoMax
                );
        }

        if (this.maxPlazo) {
            this.maxPlazo.innerHTML =
                'Máximo permitido: ' +
                this.configPrestamo.plazoMax +
                ' meses';
        } 
        this.programarSimulacion();
        this.validarPrestamoActual();
    }

    ////////////////////////////////////////FUNCION PARA EDICION
    esTipoOriginal() {
        if (!this.modoEdicion) {
            return false;
        }
        return this.tipo.value == this.tipoOriginal;
    }

    validarPrestamoActual() {
        if (!this.solicitante || !this.configPrestamo.id) {
            return;
        }

        if (this.esTipoOriginal()) {
            this.validacionOK = true;
            this.habilitarFormulario(true);
            return;
        }
        this.validarSolicitud();
    }

    inicializarEdicion() {
        if (!this.modoEdicion) {
            return;
        }
        this.actualizarFinanciero();
        this.programarSimulacion();
    }



    crearGarantes(cantidad) {
        this.garantes = [];
        this.garantesContainer.innerHTML = '';
        if (cantidad <= 0) {
            this.cardGarantes.classList.add('d-none');
            return;
        }
        this.cardGarantes.classList.remove('d-none');
        for (let i = 1; i <= cantidad; i++) {
            this.garantesContainer.insertAdjacentHTML('beforeend', `
                <div class="col-md-6">
                    <label for="garante-papeleta-${i}" class="form-label">
                        Garante ${i}
                    </label>
                    <div class="scas-papeleta position-relative">
                        <input type="hidden"
                            name="id_garante${i}"
                            class="scas-id">
                        <input id="garante-papeleta-${i}" type="text" class="form-control scas-papeleta-input" autocomplete="off" spellcheck="false"
                            placeholder="Ingrese la papeleta..."
                            data-url="/socios/buscar">
                        <div class="list-group position-absolute w-100 shadow scas-resultados"
                            style="display:none;z-index:1055;">
                        </div>
                        <div class="form-text scas-nombre text-primary fw-semibold"></div>
                    </div>
                </div>
            `);
        }
        this.garantesContainer
            .querySelectorAll('.scas-papeleta')
            .forEach(c => new PapeletaSearch(c));

    }
    socioSeleccionado(e) {
        const contenedor = e.target;
        const socio = e.detail;
        const hidden = contenedor.querySelector('.scas-id');
        const nombreCampo = hidden.getAttribute('name');

        if (nombreCampo === 'id_socio') {

           this.solicitante = socio;
            this.actualizarSolicitante();

        } else {
            this.garantes = this.garantes.filter(
                    g => g.campo !== nombreCampo
                );

                this.garantes.push({
                    campo: nombreCampo,
                    socio: socio
                });
        }
        this.actualizarGarantes();
        this.validarPrestamoActual();
        this.inicializarEdicion();
    }


    limpiarCampo(nombre) {
        const hidden =
            document.querySelector(
                'input[name="'+nombre+'"]'
            );

        if (!hidden) return;
        const contenedor =
            hidden.closest('.scas-papeleta');

        hidden.value = '';
        contenedor.querySelector(
            '.scas-papeleta-input'
        ).value = '';

        contenedor.querySelector(
            '.scas-nombre'
        ).innerHTML = '';

        this.garantes =
            this.garantes.filter(
                g => g.campo !== nombre
            );

    }



    formatearMoneda(monto) {
        const simbolo =
            this.configPrestamo.moneda === 'SU'
                ? '$us'
                : 'Bs.';
        return simbolo + ' ' +
            Number(monto).toLocaleString(
                'es-BO',
                {
                    minimumFractionDigits:2,
                    maximumFractionDigits:2
                }
            );
    }


    actualizarResumen(datos = null){
    if(!this.configPrestamo) return;

        const opcion =
            this.tipo.options[this.tipo.selectedIndex];

        this.rTipo.textContent =
            opcion.text;

        this.rMoneda.textContent =
            this.configPrestamo.moneda === 'SU'
                ? 'Dólares ($us)'
                : 'Bolivianos (Bs.)';

        this.rInteres.textContent =
            this.configPrestamo.interes + ' %';

        this.rGarantes.textContent =
            opcion.dataset.garante;

        this.rMontoMax.textContent =
            this.formatearMoneda(
                this.configPrestamo.montoMax
            );

        this.rPlazoMax.textContent =
            this.configPrestamo.plazoMax +
            ' meses';

        if(datos){

           if(this.rCuota){
                this.rCuota.textContent =
                    this.formatearMoneda(datos.cuota);
            }

            if(this.rInteresCalculado){
                this.rInteresCalculado.textContent =
                    this.formatearMoneda(datos.interesTotal);
            }

            if(this.rTotalPagado){
                this.rTotalPagado.textContent =
                    this.formatearMoneda(datos.totalPagado);
            }

            if(this.rItf){
                this.rItf.textContent =
                    this.formatearMoneda(datos.itfTotal);
            }

            if(this.rPapeleria){
                this.rPapeleria.textContent = this.formatearMoneda(
                    datos.interesDiasTotal + datos.reposicionTotal
                );
            }

            if(this.rLiquido){
                // En el legacy los cargos se cobran en las cuotas, no se descuentan del desembolso.
                this.rLiquido.textContent = this.formatearMoneda(datos.capital);
            }

        }

    }

    actualizarSolicitante(){
        let contenedor =
            document.getElementById('rSolicitante');

        if(!contenedor) return;

        contenedor.innerHTML = `
            <div class="fw-bold">
                ${this.solicitante.nombre}
            </div>

            <small class="text-muted">
                Papeleta:
                ${this.solicitante.papeleta}
            </small>
        `;

    }
    actualizarFinanciero(){
        if(this.rMonto){

            this.rMonto.textContent=
                this.monto.value
                ? this.formatearMoneda(this.monto.value)
                : '-';
        }
        if(this.rPlazo){
            this.rPlazo.textContent=
                this.plazo.value
                ? this.plazo.value+' meses'
                : '-';
        }
        this.calcularResumenFinanciero();
    }
    actualizarGarantes(){
        if(!this.rGarantesActuales)
            return;

        this.rGarantesActuales.textContent=
            this.garantes.length+
            ' seleccionado(s)';

    }

    calcularResumenFinanciero(){

        if(!this.configPrestamo)
            return;

        const monto = parseFloat(this.monto.value || 0);

        const plazo = parseInt(this.plazo.value || 0);

        if(monto<=0 || plazo<=0){

            this.rInteresCalculado.textContent='-';
            this.rItf.textContent='-';
            this.rPapeleria.textContent='-';
            this.rLiquido.textContent='-';
            this.rCuota.textContent='-';

            return;

        }

        // El cronograma se calcula en el servidor con la fórmula legacy. Evitar
        // mostrar estimaciones simples que difieran de sus redondeos por cuota.
        this.rInteresCalculado.textContent = '-';
        this.rItf.textContent = '-';
        this.rPapeleria.textContent = '-';
        this.rLiquido.textContent = '-';
        this.rCuota.textContent = '-';
        this.rTotalPagado.textContent = '-';
    }

    async validarSolicitud() {
        if (!this.solicitante || !this.configPrestamo.id) return;
        const version = ++this.validationVersion;
        this.validationRequest?.abort();
        this.validationRequest = new AbortController();
        this.validationPending = true;
        this.validacionOK = false;
        try {
            const response = await fetch(this.urlValidar, {
                method: 'POST', signal: this.validationRequest.signal,
                headers: { 'Content-Type': 'application/json', Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ id_socio: this.solicitante.id, id_tasa: this.configPrestamo.id })
            });
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (version !== this.validationVersion || !this.form.isConnected) return;
            this.validacionOK = data.ok;
            this.habilitarFormulario(data.ok);
            if (data.ok) this.programarSimulacion();
            else this.setStatus(data.mensaje, true);
        } catch (error) {
            if (error.name !== 'AbortError' && version === this.validationVersion && this.form.isConnected)
                this.setStatus('No se pudo validar la solicitud. Reintente antes de guardar.', true);
        } finally {
            if (version === this.validationVersion) this.validationPending = false;
        }
    }

    habilitarFormulario(habilitar){
        // La validación del guardado pertenece al Request; no bloquear su envío.
        habilitar = true;
        this.monto.disabled = !habilitar;
        this.plazo.disabled = !habilitar;
        this.asiento.disabled = !habilitar;
        this.btnGuardar = document.getElementById('btnGuardarPrestamo');

        document.querySelectorAll('#garantesContainer input')
            .forEach(i=>{
                i.disabled = !habilitar;
            });
        if (this.btnGuardar) {
            this.btnGuardar.disabled = !habilitar;
        }
    }

    programarSimulacion() {
        clearTimeout(this.timerSimulacion);
        this.simulationVersion++;
        this.simulationRequest?.abort();
        this.simulationReady = false;
        this.form.querySelector('#cronograma').value = '';
        this.calcularResumenFinanciero();
        this.rTotalPagado.textContent = '-';
        this.cronogramaBody.innerHTML = '<tr><td colspan="10" class="text-center text-muted py-4">Complete los datos para actualizar el cronograma.</td></tr>';
        this.cronogramaBody.setAttribute('aria-busy', 'false');
        this.setStatus('Complete tipo, monto, plazo y fecha para calcular.');
        this.timerSimulacion = setTimeout(() => this.simular(), 400);
    }

    async simular() {
        if (!this.configPrestamo.id || !this.monto.value || !this.plazo.value || !this.fechaPrestamo.value) return;
        const version = this.simulationVersion;
        this.simulationRequest = new AbortController();
        this.setStatus('Calculando cronograma…');
        this.cronogramaBody.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(this.urlSimular, {
                method: 'POST', signal: this.simulationRequest.signal,
                headers: { 'Content-Type': 'application/json', Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ monto: this.monto.value, plazo: this.plazo.value,
                    porcentaje: this.configPrestamo.interes, fecha: this.fechaPrestamo.value,
                    tipo_moneda: this.configPrestamo.moneda, tipo: this.configPrestamo.id,
                    itf: this.configPrestamo.itf, papeleria: this.configPrestamo.papeleria,
                    min_defensa: this.configPrestamo.minDefensa })
            });
            if (response.status === 422) {
                const respuesta = await response.json();
                if (version === this.simulationVersion && this.form.isConnected) this.setStatus(Object.values(respuesta.errors).flat().join(' '), true);
                return;
            }
            if (!response.ok) throw new Error();
            const datos = await response.json();
            if (version !== this.simulationVersion || !this.form.isConnected) return;
            if (!Array.isArray(datos.cronograma) || !datos.cronograma.length) throw new Error();
            this.cronograma = datos.cronograma;
            this.form.querySelector('#cronograma').value = JSON.stringify(this.cronograma);
            this.mostrarCronograma(datos);
            this.actualizarResumen(datos);
            this.simulationReady = true;
            if (this.solicitante && !this.validacionOK && !this.validationPending) this.setStatus('Revise la validación del solicitante antes de guardar.', true);
            else this.setStatus('Cronograma actualizado. Revise los datos antes de guardar.');
        } catch (error) {
            if (error.name !== 'AbortError' && version === this.simulationVersion && this.form.isConnected)
                this.setStatus('No se pudo calcular el cronograma. Revise su conexión y reintente.', true);
        } finally {
            if (version === this.simulationVersion) this.cronogramaBody.setAttribute('aria-busy', 'false');
        }
    }
    mostrarCronograma(datos){

        this.cronogramaBody.innerHTML='';
        datos.cronograma.forEach(cuota=>{
            this.cronogramaBody.innerHTML += `
            <tr>
                <td>${cuota.numero}</td>
                <td>${cuota.fecha}</td>
                <td class="text-end">
                    ${Number(cuota.capital).toFixed(2)}
                </td>
                <td class="text-end">
                    ${Number(cuota.interes).toFixed(2)}
                </td>
                <td class="text-end">
                    ${Number(cuota.min_defensa).toFixed(2)}
                </td>
                <td class="text-end">
                    ${Number(cuota.itf).toFixed(2)}
                </td>
                <td class="text-end">
                    ${Number(cuota.interes_dias).toFixed(2)}
                </td>
                <td class="text-end">
                    ${Number(cuota.reposicion).toFixed(2)}
                </td>
                <td class="text-end fw-bold">
                    ${Number(cuota.cuota).toFixed(2)}
                </td>
                <td class="text-end">
                    ${Number(cuota.saldo).toFixed(2)}
                </td>
            </tr>`;
        });
    }

    restaurarGarantes() {
        const ids = [
            this.garante1Original,
            this.garante2Original
        ];

        ids.forEach((id, index) => {

            if (!id) return;
            const hidden = document.querySelector(
                `input[name="id_garante${index + 1}"]`
            );

            if (!hidden) return;
            hidden.value = id;
            const contenedor = hidden.closest('.scas-papeleta');
            if (contenedor) {
                contenedor.papeletaSearch?.restaurar();
            }
        });
    }

}

document.addEventListener('livewire:navigated', () => {

    const formulario = document.getElementById('frmPrestamo');

    if (!formulario) {
        return;
    }
    new PrestamoForm();
});
