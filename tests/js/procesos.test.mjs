import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

// DOM mínimo para probar el orden de eventos sin instalar dependencias.
function entorno(confirmar = async () => true) {
    const listeners = [];
    const windowListeners = {};
    const document = {
        addEventListener: (type, fn, capture = false) => listeners.push({ type, fn, capture }),
        createElement: tag => new Element(tag.toUpperCase()),
        createTextNode: text => ({ textContent: text }),
        querySelectorAll: () => [],
    };
    class Element {
        constructor(tag = 'BUTTON') {
            this.tagName = tag; this.dataset = {}; this.attrs = {}; this.children = [];
            this.innerHTML = 'Guardar'; this.value = ''; this.disabled = false; this.type = 'submit';
        }
        setAttribute(k, v) { this.attrs[k] = v; }
        removeAttribute(k) { delete this.attrs[k]; }
        replaceChildren(...children) { this.children = children; }
        append(el) { el.parent = this; this.children.push(el); }
        remove() { this.parent.children = this.parent.children.filter(el => el !== this); }
    }
    const context = vm.createContext({
        document, window: { addEventListener: (type, fn) => { windowListeners[type] = fn; } },
        confirmarOperacion: confirmar, requestAnimationFrame: fn => fn(),
        HTMLFormElement: { prototype: { submit() { this.enviados++; } } },
    });
    const source = readFileSync(new URL('../../resources/js/scas/procesos.js', import.meta.url), 'utf8')
        .replace(/^import .*;\r?\n/, '').replaceAll('export function ', 'function ');
    vm.runInContext(source + '\nglobalThis.api = { iniciarProceso, finalizarProceso, enviarFormulario };', context);
    const form = new Element('FORM');
    form.dataset = { processBusy: 'Guardando asociado…', confirmMessage: 'Se registrará el asociado.' };
    form.elements = [new Element()]; form.isConnected = true; form.enviados = 0; form.target = '';
    form.matches = () => true;
    form.querySelectorAll = () => form.children.filter(el => el.dataset?.procesoAviso || el.dataset?.procesoSubmitter);
    form.requestSubmit = submitter => { void dispatch(submitter); };
    let propio = () => {};
    async function dispatch(submitter = form.elements[0]) {
        const event = { target: form, submitter, defaultPrevented: false, stopped: false,
            preventDefault() { this.defaultPrevented = true; },
            stopImmediatePropagation() { this.stopped = true; } };
        const pending = [];
        for (const l of listeners.filter(l => l.type === 'submit' && l.capture)) {
            pending.push(l.fn(event));
            if (event.stopped) break;
        }
        if (!event.stopped) {
            propio(event);
            for (const l of listeners.filter(l => l.type === 'submit' && !l.capture)) pending.push(l.fn(event));
            if (!event.defaultPrevented) form.enviados++;
        }
        await Promise.all(pending);
    }
    return { form, dispatch, api: context.api, back: () => windowListeners.pageshow(), onSubmit: fn => { propio = fn; } };
}

test('cancelar no ejecuta listeners, no envía ni bloquea botones', async () => {
    const e = entorno(async () => false);
    let llamados = 0; e.onSubmit(() => llamados++);
    await e.dispatch();
    assert.equal(llamados, 0); assert.equal(e.form.enviados, 0);
    assert.equal(e.form.elements[0].disabled, false);
    assert.equal(e.form.attrs['aria-busy'], undefined);
});

test('aceptar conserva submitter, ejecuta el proceso una vez y restaura al volver', async () => {
    let consultas = 0;
    const e = entorno(async () => { consultas++; return true; });
    const button = e.form.elements[0]; button.name = 'accion'; button.value = 'guardar';
    let recibido; e.onSubmit(event => { recibido = event.submitter; button.disabled = true; });
    await e.dispatch();
    assert.equal(recibido, button); assert.equal(consultas, 1); assert.equal(e.form.enviados, 1);
    assert.equal(e.form.attrs['aria-busy'], 'true');
    assert.ok(e.form.children.some(el => el.name === 'accion' && el.value === 'guardar'));
    await e.dispatch();
    assert.equal(e.form.enviados, 1);
    e.back();
    assert.equal(button.disabled, false); assert.equal(button.innerHTML, 'Guardar');
    assert.equal(e.form.children.length, 0);
});

test('doble clic durante confirmación no abre dos confirmaciones', async () => {
    let resolver, consultas = 0;
    const e = entorno(() => { consultas++; return new Promise(resolve => { resolver = resolve; }); });
    const primero = e.dispatch();
    await e.dispatch();
    assert.equal(consultas, 1);
    resolver(true); await primero;
    assert.equal(e.form.enviados, 1);
});

test('listeners AJAX o validación de preview pueden cancelar sin spinner permanente', async () => {
    const e = entorno();
    e.onSubmit(event => event.preventDefault());
    await e.dispatch();
    assert.equal(e.form.enviados, 0); assert.equal(e.form.elements[0].disabled, false);
    e.api.iniciarProceso(e.form);
    assert.equal(e.form.elements[0].disabled, true);
    e.api.finalizarProceso(e.form);
    assert.equal(e.form.elements[0].disabled, false);
});

test('envío ya confirmado no duplica y consultas no solicitan confirmación', async () => {
    let consultas = 0;
    const e = entorno(async () => { consultas++; return true; });
    delete e.form.dataset.confirmMessage;
    await e.dispatch();
    assert.equal(consultas, 0); assert.equal(e.form.enviados, 1);
    e.back();
    e.api.enviarFormulario(e.form); e.api.enviarFormulario(e.form);
    assert.equal(e.form.enviados, 2);
});
