import { Tab, Modal } from 'bootstrap';
import { textoConIcono } from '../scas/formato-formularios';
import { confirmarOperacion } from '../scas/confirmacion';
import { enviarFormulario } from '../scas/procesos';

export function iniciarNuevoSocio() {
    const form = document.getElementById('nuevoSocio');
    if (!form) return false;

    const tabs = [...form.querySelectorAll('[role="tab"]')];
    const panels = tabs.map(tab => document.querySelector(tab.dataset.bsTarget));
    const previous = form.querySelector('#socioAnterior');
    const next = form.querySelector('#socioSiguiente');
    const save = form.querySelector('#socioGuardar');
    const review = form.querySelector('#socioResumen');
    let current = 0;

    function show(index) {
        Tab.getOrCreateInstance(tabs[index]).show();
        tabs[index].focus();
    }

    function renderReview() {
        review.replaceChildren();
        panels.slice(0, -1).forEach((panel, index) => {
            const section = document.createElement('section');
            section.className = 'socio-resumen-seccion';
            const heading = document.createElement('h3');
            heading.className = 'h6';
            heading.textContent = tabs[index].textContent;
            const edit = document.createElement('button');
            edit.type = 'button';
            edit.className = 'btn btn-link btn-sm';
            edit.textContent = 'Editar';
            edit.setAttribute('aria-label', `Editar ${heading.textContent}`);
            edit.addEventListener('click', () => show(index));
            heading.append(edit);
            const list = document.createElement('dl');
            list.className = 'row mb-0';
            panel.querySelectorAll('input[name]:not([type="hidden"]), select[name]').forEach(field => {
                const term = document.createElement('dt');
                term.className = 'col-sm-5 fw-normal text-muted';
                term.textContent = field.labels?.[0]?.textContent || field.name;
                const value = document.createElement('dd');
                value.className = 'col-sm-7';
                value.textContent = field.type === 'checkbox' ? (field.checked ? 'Sí' : 'No')
                    : field.type === 'file' ? (field.files[0]?.name || 'Sin fotografía')
                    : field.tagName === 'SELECT' ? (field.value ? field.selectedOptions[0].textContent : 'Sin completar')
                    : field.value || 'Sin completar';
                list.append(term, value);
            });
            if (panel.id === 'dependientes') {
                const summary = document.createElement('p');
                summary.textContent = `${beneficiaries.size} beneficiario(s) · Total asignado: ${total.textContent}`;
                list.append(summary);
                beneficiaries.forEach(data => {
                    const item = document.createElement('p');
                    item.textContent = [data.nombres, data.paterno, data.materno].filter(Boolean).join(' ') + ' · CI: ' + (data.ci || 'Sin completar') + ' · ' + (data.porcentaje || '0') + ' %';
                    list.append(item);
                });
            }
            section.append(heading, list);
            review.append(section);
        });
    }

    tabs.forEach((tab, index) => tab.addEventListener('shown.bs.tab', () => {
        current = index;
        panels.forEach((panel, i) => { panel.hidden = i !== index; });
        previous.disabled = index === 0;
        next.classList.toggle('d-none', index === tabs.length - 1);
        save.classList.toggle('d-none', index !== tabs.length - 1);
        textoConIcono(next, index === tabs.length - 2 ? 'Revisar datos' : 'Siguiente', 'arrow-right');
        form.querySelector('#socioPaso').textContent = `Sección ${index + 1} de ${tabs.length} · ${tab.textContent.trim()}`;
        if (index === tabs.length - 1) renderReview();
    }));
    previous.addEventListener('click', () => show(current - 1));
    next.addEventListener('click', () => show(current + 1));
    let confirmando = false;
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (current !== tabs.length - 1) {
            event.preventDefault();
            show(tabs.length - 1);
            return;
        }
        if (confirmando) return;
        confirmando = true;
        try {
            const aceptado = await confirmarOperacion({
                titulo: 'Registrar asociado',
                mensaje: 'Se registrará el asociado con los datos, documentación y beneficiarios revisados.',
                textoConfirmar: 'Registrar asociado',
            });
            if (aceptado) enviarFormulario(form);
        } finally {
            confirmando = false;
        }
    });

    // The browser only collects data. StoreSocioRequest validates the submission.
    const modalElement = document.getElementById('modalDependiente');
    const modal = Modal.getOrCreateInstance(modalElement);
    const fields = { nombres: 'dep_nombres', paterno: 'dep_paterno', materno: 'dep_materno', ci: 'dep_ci', exp: 'dep_expedido', parentesco: 'dep_parentesco', porcentaje: 'dep_porcentaje' };
    const beneficiaries = new Map(Object.entries(JSON.parse(document.getElementById('socioDependientesIniciales').textContent)));
    let nextId = Math.max(-1, ...[...beneficiaries.keys()].map(Number)) + 1;
    let editing = null;
    const tbody = form.querySelector('#tbodyDependientes');
    const total = form.querySelector('#totalPorcentaje');
    const add = document.getElementById('btnAgregarDependiente');

    function openBeneficiary(key = null) {
        editing = key;
        const data = beneficiaries.get(key) || {};
        Object.entries(fields).forEach(([name, id]) => { document.getElementById(id).value = data[name] ?? ''; });
        document.getElementById('tituloDependiente').textContent = key === null ? 'Agregar Beneficiario' : 'Editar Beneficiario';
        textoConIcono(add, key === null ? 'Agregar' : 'Aplicar cambios', key === null ? 'plus-circle' : 'check-circle');
        const feedback = document.getElementById('mensajeDependiente');
        const messages = [...form.querySelectorAll('[data-socio-error]')]
            .filter(item => key !== null && item.dataset.socioError.startsWith('dependientes.' + key + '.'))
            .map(item => item.dataset.errorMessage);
        feedback.textContent = messages.join(' ');
        feedback.className = messages.length ? 'alert alert-danger mb-3' : 'd-none mb-3';
        modal.show();
    }

    const open = form.querySelector('[data-bs-target="#modalDependiente"]');
    open.removeAttribute('data-bs-toggle');
    open.addEventListener('click', () => openBeneficiary());
    modalElement.addEventListener('hidden.bs.modal', () => open.focus());
    modalElement.addEventListener('shown.bs.modal', () => document.getElementById('dep_nombres').focus());
    add.addEventListener('click', () => {
        const data = Object.fromEntries(Object.entries(fields).map(([name, id]) => [name, document.getElementById(id).value]));
        beneficiaries.set(editing ?? String(nextId++), data);
        renderBeneficiaries();
        modal.hide();
    });

    function renderBeneficiaries() {
        tbody.replaceChildren();
        let assigned = 0;
        beneficiaries.forEach((data, key) => {
            const row = document.createElement('tr');
            const kinship = [...document.getElementById('dep_parentesco').options].find(option => option.value === data.parentesco);
            const values = [[data.nombres, data.paterno, data.materno].filter(Boolean).join(' ') || 'Sin nombre', data.ci, data.exp, kinship?.textContent || data.parentesco, `${data.porcentaje || '0'} %`];
            values.forEach(text => {
                const cell = document.createElement('td');
                cell.textContent = text || '—';
                row.append(cell);
            });
            Object.keys(fields).forEach(name => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `dependientes[${key}][${name}]`;
                input.value = data[name] ?? '';
                row.firstElementChild.append(input);
            });
            const actions = document.createElement('td');
            for (const [label, handler] of [['Editar', () => openBeneficiary(key)], ['Quitar', () => { beneficiaries.delete(key); renderBeneficiaries(); }]]) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-link btn-sm';
                textoConIcono(button, label, label === 'Editar' ? 'pencil-square' : 'trash');
                button.setAttribute('aria-label', `${label} beneficiario ${values[0]}`);
                button.addEventListener('click', handler);
                actions.append(button);
            }
            row.append(actions);
            tbody.append(row);
            assigned += Number(data.porcentaje) || 0;
        });
        if (!beneficiaries.size) {
            const row = tbody.insertRow();
            const cell = row.insertCell();
            cell.colSpan = 6;
            cell.className = 'text-center text-muted py-4';
            cell.textContent = 'No existen beneficiarios registrados.';
        }
        document.getElementById('socioDependientesIniciales').textContent = JSON.stringify(Object.fromEntries(beneficiaries));
        total.textContent = `${Number(assigned.toFixed(2))} %`;
    }
    renderBeneficiaries();

    function errorTarget(name) {
        if (name.startsWith('dependientes')) return { panel: 4, field: open };
        const field = form.elements.namedItem(name);
        return { panel: panels.findIndex(panel => field && panel.contains(field)), field };
    }
    const errors = [...form.querySelectorAll('[data-socio-error]')];
    const errorSections = new Map();
    errors.forEach(button => {
        const target = errorTarget(button.dataset.socioError);
        if (target.panel >= 0) {
            if (!errorSections.has(target.panel)) errorSections.set(target.panel, []);
            errorSections.get(target.panel).push(button);
            tabs[target.panel].classList.add('socio-seccion-error');
            tabs[target.panel].setAttribute('aria-label', `${tabs[target.panel].textContent.trim()}: contiene errores`);
            target.field?.setAttribute('aria-invalid', 'true');
            target.field?.classList.add('is-invalid');
        }
        button.addEventListener('click', () => {
            if (target.panel >= 0) {
                show(target.panel);
                target.field?.focus();
                const match = button.dataset.socioError.match(/^dependientes\.(\d+)\./);
                if (match && beneficiaries.has(match[1])) openBeneficiary(match[1]);
            }
        });
    });
    const sectionLinks = form.querySelector('#socioErroresSecciones');
    errorSections.forEach((fields, index) => {
        const link = document.createElement('button');
        link.type = 'button';
        link.className = 'btn btn-sm socio-error-enlace';
        textoConIcono(link, tabs[index].textContent.trim() + ' · ' + fields.length + (fields.length === 1 ? ' campo' : ' campos'), 'exclamation-circle');
        link.addEventListener('click', () => fields[0].click());
        sectionLinks.append(link);
    });
    if (errors.length) {
        const count = errorSections.size;
        form.querySelector('#socioErroresMensaje').textContent = count === 1
            ? 'Hay datos por revisar en una sección. Complete o corrija los campos señalados.'
            : 'Hay datos por revisar en ' + count + ' secciones. Complete o corrija los campos señalados.';
    }
    show(0);
    panels.forEach((panel, index) => { panel.hidden = index !== 0; });
    if (errors.length) {
        const target = errorTarget(errors[0].dataset.socioError);
        if (target.panel >= 0) show(target.panel);
        form.querySelector('#socioErrores').focus();
    }
    return true;
}
