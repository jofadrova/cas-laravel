import { confirmarOperacion } from './confirmacion';

const estados = new Map();
const pendientes = new WeakSet();
const confirmados = new WeakSet();

function preparar(form) {
    if (estados.get(form)?.enviando) return;
    estados.set(form, {
        enviando: false,
        enviado: form.dataset.enviado,
        enviandoPrevio: form.dataset.enviando,
        overlays: [...document.querySelectorAll('[id^="overlay"]')].map(el => ({ el, clase: el.className })),
        botones: [...form.elements].filter(el => el.type === 'submit').map(el => ({
            el, html: el.innerHTML, value: el.value, disabled: el.disabled,
        })),
    });
}

export function finalizarProceso(form) {
    const estado = estados.get(form);
    if (!estado) return;
    estado.botones.forEach(({ el, html, value, disabled }) => {
        el.innerHTML = html;
        el.value = value;
        el.disabled = disabled;
    });
    form.removeAttribute('aria-busy');
    for (const [key, value] of [['enviado', estado.enviado], ['enviando', estado.enviandoPrevio]]) {
        if (value === undefined) delete form.dataset[key];
        else form.dataset[key] = value;
    }
    estado.overlays.forEach(({ el, clase }) => { el.className = clase; });
    form.querySelectorAll('[data-proceso-aviso], [data-proceso-submitter]').forEach(el => el.remove());
    estados.delete(form);
}

export function iniciarProceso(form, texto = form.dataset.processBusy, submitter = null) {
    if (estados.get(form)?.enviando) return false;
    if (!estados.has(form)) preparar(form);
    const estado = estados.get(form);
    estado.enviando = true;
    form.setAttribute('aria-busy', 'true');
    // Deshabilitar los botones no debe eliminar datos del envío.
    if (submitter?.name) {
        const input = document.createElement('input');
        input.type = 'hidden'; input.name = submitter.name; input.value = submitter.value;
        input.dataset.procesoSubmitter = '1';
        form.append(input);
    }
    const etiqueta = texto || 'Procesando…';
    estado.botones.forEach(({ el }) => {
        el.disabled = true;
        if (el.tagName === 'BUTTON') {
            const spinner = document.createElement('span');
            spinner.className = 'spinner-border spinner-border-sm me-2';
            spinner.setAttribute('aria-hidden', 'true');
            el.replaceChildren(spinner, document.createTextNode(etiqueta));
        } else el.value = etiqueta;
    });
    const aviso = document.createElement('div');
    aviso.dataset.procesoAviso = '1';
    aviso.className = 'text-primary small mt-2';
    aviso.setAttribute('role', 'status');
    aviso.textContent = etiqueta;
    form.append(aviso);
    return true;
}

// Para flujos que ya confirmaron y que antes llamaban form.submit().
export function enviarFormulario(form) {
    if (!form.isConnected || !iniciarProceso(form)) return;
    requestAnimationFrame(() => requestAnimationFrame(() => {
        if (form.isConnected) HTMLFormElement.prototype.submit.call(form);
    }));
}

// Confirmar antes de ejecutar los listeners propios (overlays, validación de
// previsualización, AJAX, etc.). Al aceptar se conserva el submitter original.
document.addEventListener('submit', async event => {
    const form = event.target;
    if (!form.matches('form[data-process-busy]')) return;
    if (estados.get(form)?.enviando || pendientes.has(form)) {
        event.preventDefault(); event.stopImmediatePropagation(); return;
    }
    preparar(form);
    if (confirmados.delete(form) || !form.dataset.confirmMessage) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    pendientes.add(form);
    try {
        const aceptado = await confirmarOperacion({
            titulo: form.dataset.confirmTitle || 'Confirmar operación',
            mensaje: form.dataset.confirmMessage,
            textoConfirmar: form.dataset.confirmButton || 'Confirmar',
        });
        pendientes.delete(form);
        if (aceptado && form.isConnected) {
            confirmados.add(form);
            form.requestSubmit(event.submitter || undefined);
        }
    } finally {
        pendientes.delete(form);
        confirmados.delete(form);
    }
}, true);

document.addEventListener('submit', event => {
    const form = event.target;
    if (event.defaultPrevented || !form.matches('form[data-process-busy]')) return;
    iniciarProceso(form, undefined, event.submitter);
    // Un reporte en otra pestaña no descarga la página actual.
    if ((event.submitter?.formTarget || form.target) === '_blank') finalizarProceso(form);
});

function restaurar() {
    [...estados.keys()].forEach(finalizarProceso);
}
window.addEventListener('pageshow', restaurar);
document.addEventListener('livewire:navigated', restaurar);
