import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

function escenario(tops = [0, 0, 0]) {
    const labels = [24, 48].map(height => ({
        style: { removeProperty() { delete this.minBlockSize; } },
        getBoundingClientRect: () => ({ height }),
    }));
    const columns = tops.map((top, index) => ({
        className: 'col-md-4',
        classList: { add() {}, remove() {} },
        style: { values: {}, removeProperty(k) { delete this.values[k]; }, setProperty(k, v) { this.values[k] = v; } },
        querySelector(selector) {
            if (selector.includes('.form-label')) return labels[index] || null;
            if (selector.includes('.form-control')) return index < 2 ? {} : null;
            if (selector.includes('.btn')) return index === 2 ? {} : null;
            return null;
        },
        getClientRects: () => [{}],
        getBoundingClientRect: () => ({ top }),
    }));
    const row = { children: columns, classList: { add() {} } };
    const context = vm.createContext({
        document: {
            querySelectorAll: () => [row], addEventListener() {},
            createElement: () => ({ setAttribute() {} }),
            createTextNode: text => ({ textContent: text }),
        },
        window: { addEventListener() {} },
        getComputedStyle: () => ({ marginBottom: '8' }),
        requestAnimationFrame() {}, cancelAnimationFrame() {},
    });
    const source = readFileSync(new URL('../../resources/js/scas/formato-formularios.js', import.meta.url), 'utf8')
        .replaceAll('export function ', 'function ');
    vm.runInContext(source + '\nglobalThis.api = { alinearFormularios, textoConIcono };', context);
    return { labels, columns, api: context.api };
}

test('etiquetas de diferente longitud alinean controles y acciones en escritorio', () => {
    const { api, labels, columns } = escenario();
    api.alinearFormularios();
    assert.equal(labels[0].style.minBlockSize, '48px');
    assert.equal(labels[1].style.minBlockSize, '48px');
    assert.equal(columns[2].style.values['--scas-action-offset'], '56px');
});

test('acciones apiladas en móvil no conservan un desplazamiento de escritorio', () => {
    const { api, columns } = escenario([0, 100, 200]);
    columns[2].style.values['--scas-action-offset'] = '56px';
    api.alinearFormularios();
    assert.equal(columns[2].style.values['--scas-action-offset'], undefined);
});

test('cambiar el texto conserva un icono decorativo y el nombre de la acción', () => {
    const { api } = escenario();
    const button = { replaceChildren(...children) { this.children = children; } };
    api.textoConIcono(button, 'Aplicar cambios', 'check-circle');
    assert.match(button.children[0].className, /bi-check-circle/);
    assert.equal(button.children[1].textContent, ' Aplicar cambios');
});
