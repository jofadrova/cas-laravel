import { textoConIcono } from './formato-formularios';

let resolverPendiente = null;

function elemento(id) {
    return document.getElementById(id);
}

export function confirmarOperacion({
    titulo = 'Confirmar Acción',
    mensaje,
    detalles = [],
    textoConfirmar = 'Confirmar',
}) {
    if (resolverPendiente) return Promise.resolve(false);
    const modalElemento = elemento('modalConfirmarOperacion');

    if (!modalElemento) {
        return Promise.resolve(window.confirm(mensaje));
    }

    elemento('textoTituloConfirmarOperacion').textContent = titulo;
    elemento('mensajeConfirmarOperacion').textContent = mensaje;
    textoConIcono(elemento('btnConfirmarOperacion'), textoConfirmar, 'check-circle');

    const lista = elemento('detallesConfirmarOperacion');
    lista.innerHTML = '';
    lista.classList.toggle('d-none', detalles.length === 0);

    detalles.forEach(({ etiqueta, valor, clase = '' }) => {
        const fila = document.createElement('div');
        fila.className = 'd-flex justify-content-between gap-3 py-1';

        const etiquetaElemento = document.createElement('span');
        etiquetaElemento.className = 'text-muted';
        etiquetaElemento.textContent = etiqueta;

        const valorElemento = document.createElement('strong');
        valorElemento.className = `text-end ${clase}`.trim();
        valorElemento.textContent = valor || '-';

        fila.append(etiquetaElemento, valorElemento);
        lista.appendChild(fila);
    });

    const modal = bootstrap.Modal.getOrCreateInstance(modalElemento, {
        backdrop: 'static',
        keyboard: false,
    });

    return new Promise((resolve) => {
        resolverPendiente = resolve;
        const anterior = document.querySelector('.modal.show:not(#modalConfirmarOperacion)');
        const abrir = () => {
            modalElemento.addEventListener('hidden.bs.modal', () => {
                if (anterior?.isConnected) bootstrap.Modal.getOrCreateInstance(anterior).show();
            }, { once: true });
            modal.show();
        };
        if (anterior) {
            anterior.addEventListener('hidden.bs.modal', abrir, { once: true });
            bootstrap.Modal.getOrCreateInstance(anterior).hide();
        } else abrir();
    });
}


let aceptado = false;
document.addEventListener('click', event => {
    if (!event.target.closest('#btnConfirmarOperacion')) return;
    aceptado = true;
    bootstrap.Modal.getInstance(elemento('modalConfirmarOperacion'))?.hide();
});
document.addEventListener('hidden.bs.modal', event => {
    if (event.target.id !== 'modalConfirmarOperacion') return;
    const resolver = resolverPendiente;
    resolverPendiente = null;
    const resultado = aceptado;
    aceptado = false;
    resolver?.(resultado);
});
document.addEventListener('livewire:navigating', () => {
    const resolver = resolverPendiente;
    resolverPendiente = null;
    aceptado = false;
    resolver?.(false);
});
