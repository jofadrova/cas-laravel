import { confirmarOperacion } from '../scas/confirmacion';

function estadoCarga(texto) {
    const aviso = document.getElementById('conta-cargando');
    if (!aviso) return;
    aviso.querySelector('[data-conta-status]').textContent = texto;
    aviso.classList.remove('d-none');
}

function restaurar() {
    document.getElementById('conta-cargando')?.classList.add('d-none');
    document.querySelectorAll('form[data-conta-form]').forEach(form => {
        delete form.dataset.contaEnviando;
        delete form.dataset.contaConfirmando;
        form.removeAttribute('aria-busy');
        form.querySelectorAll('[data-conta-submitter]').forEach(input => input.remove());
        form.querySelectorAll('[data-conta-original]').forEach(button => {
            button.innerHTML = button.dataset.contaOriginal;
            button.disabled = button.dataset.contaDisabled === 'true';
            delete button.dataset.contaOriginal;
            delete button.dataset.contaDisabled;
        });
    });
}

// Delegación única: no se multiplican los listeners al navegar con Livewire.
document.addEventListener('submit', async event => {
    const form = event.target;
    if (!form.matches('form[data-conta-form]')) return;
    event.preventDefault();
    if (form.dataset.contaEnviando || form.dataset.contaConfirmando) return;
    const submitter = event.submitter;
    if (form.dataset.contaConfirm) {
        form.dataset.contaConfirmando = '1';
        const confirmado = await confirmarOperacion({
            titulo: 'Confirmar operación contable', mensaje: form.dataset.contaConfirm,
            textoConfirmar: submitter?.textContent.trim() || submitter?.title || 'Confirmar',
        });
        delete form.dataset.contaConfirmando;
        if (!confirmado || !form.isConnected) return;
    }
    form.dataset.contaEnviando = '1';
    form.setAttribute('aria-busy', 'true');
    // Los controles de datos siguen habilitados para conservar el payload y el CSRF.
    if (submitter?.name) {
        const hidden = document.createElement('input');
        hidden.type = 'hidden'; hidden.name = submitter.name; hidden.value = submitter.value;
        hidden.dataset.contaSubmitter = '1';
        form.appendChild(hidden);
    }
    form.querySelectorAll('button:not([type]), button[type="submit"], input[type="submit"]').forEach(button => {
        button.dataset.contaOriginal = button.innerHTML;
        button.dataset.contaDisabled = String(button.disabled);
        button.disabled = true;
        if (button.tagName === 'BUTTON') {
            button.replaceChildren();
            const spinner = document.createElement('span');
            spinner.className = 'spinner-border spinner-border-sm me-2';
            spinner.setAttribute('aria-hidden', 'true');
            button.append(spinner, document.createTextNode(form.dataset.contaBusy));
        }
    });
    estadoCarga(form.dataset.contaBusy);
    // Permite pintar el spinner antes de la navegación convencional al backend.
    requestAnimationFrame(() => requestAnimationFrame(() => {
        if (form.isConnected) HTMLFormElement.prototype.submit.call(form);
    }));
});

document.addEventListener('click', event => {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const enlace = event.target.closest('a[href]');
    if (!enlace || enlace.target === '_blank' || enlace.hasAttribute('download')) return;
    const url = new URL(enlace.href, location.href);
    if (url.origin === location.origin && url.pathname.includes('/contabilidad/') && !url.hash) estadoCarga('Cargando información contable…');
});

document.addEventListener('livewire:navigated', () => {
    restaurar();
    const errores = document.getElementById('conta-errores');
    if (errores) errores.focus({ preventScroll: true });
});
window.addEventListener('pageshow', restaurar);
