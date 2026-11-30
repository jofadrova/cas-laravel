// Alineación por fila visual: respeta columnas Bootstrap, etiquetas que se
// parten en dos líneas y mensajes de ayuda/error de distinta longitud.
export function alinearFormularios() {
    document.querySelectorAll('form.row, form .row').forEach(row => {
        const columns = [...row.children].filter(el => /(^|\s)col(?:-|\s|$)/.test(el.className));
        const fields = columns.map(column => {
            const label = column.querySelector(':scope > .form-label, :scope > .scas-papeleta > .form-label');
            const control = column.querySelector(':scope > .form-control, :scope > .form-select, :scope > .input-group, :scope > .scas-papeleta');
            const action = !label && !column.querySelector('input, select, textarea, .row')
                && column.querySelector(':scope > .btn, :scope > div > .btn');
            return { column, label: control ? label : null, action };
        });
        if (!fields.some(field => field.label)) return;
        row.classList.add('scas-form-row');
        fields.forEach(({ column, label }) => {
            column.style.removeProperty('--scas-action-offset');
            column.classList.remove('scas-form-action');
            label?.style.removeProperty('min-block-size');
        });
        const lines = new Map();
        fields.forEach(field => {
            if (!field.column.getClientRects().length) return;
            const top = Math.round(field.column.getBoundingClientRect().top);
            const line = lines.get(top) || [];
            line.push(field);
            lines.set(top, line);
        });
        lines.forEach(line => {
            const labels = line.filter(field => field.label);
            if (!labels.length) return; // Una acción apilada en móvil no necesita sangría.
            const height = Math.max(...labels.map(({ label }) => label.getBoundingClientRect().height));
            const margin = Math.max(...labels.map(({ label }) => parseFloat(getComputedStyle(label).marginBottom) || 0));
            labels.forEach(({ label }) => { label.style.minBlockSize = height + 'px'; });
            line.filter(field => field.action).forEach(({ column }) => {
                column.classList.add('scas-form-action');
                column.style.setProperty('--scas-action-offset', (height + margin) + 'px');
            });
        });
    });
}

let frame;
function programar() {
    cancelAnimationFrame(frame);
    frame = requestAnimationFrame(alinearFormularios);
}
let observer;
function observarFormularios() {
    observer?.disconnect();
    if (typeof ResizeObserver !== 'undefined') {
        const widths = new WeakMap();
        observer = new ResizeObserver(entries => {
            if (entries.some(({ target, contentRect }) => {
                const changed = widths.get(target) !== contentRect.width;
                widths.set(target, contentRect.width);
                return changed;
            })) programar();
        });
        document.querySelectorAll('form').forEach(form => observer.observe(form));
    }
    programar();
}
document.addEventListener('livewire:navigated', observarFormularios);
document.addEventListener('livewire:navigating', () => observer?.disconnect());
document.addEventListener('shown.bs.tab', programar);
document.addEventListener('shown.bs.modal', programar);
window.addEventListener('resize', programar);
window.addEventListener('load', observarFormularios);

export function textoConIcono(button, text, icon) {
    const symbol = document.createElement('i');
    symbol.className = 'bi bi-' + icon + ' me-1';
    symbol.setAttribute('aria-hidden', 'true');
    button.replaceChildren(symbol, document.createTextNode(' ' + text));
}
