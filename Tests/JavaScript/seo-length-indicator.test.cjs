const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

test('indicateur initial conservé puis mis à jour à la saisie', () => {
    const listeners = {};
    class HTMLInputElement {}
    class HTMLTextAreaElement {}
    const input = new HTMLInputElement();
    input.value = '';
    input.matches = () => true;
    const classes = new Set(['badge-success']);
    const indicator = {
        dataset: {
            seoField: 'seo_title', seoMin: '30', seoMax: '60', seoUnit: 'caractères',
            seoLabelMissing: 'Non renseigné', seoLabelTooShort: 'Trop court',
            seoLabelOptimal: 'Correct', seoLabelTooLong: 'Trop long',
        },
        textContent: 'état calculé côté serveur',
        classList: {
            remove(...values) { values.forEach((value) => classes.delete(value)); },
            add(...values) { values.forEach((value) => classes.add(value)); },
        },
    };
    input.closest = () => ({ querySelector: () => indicator });
    const document = { addEventListener(event, callback) { listeners[event] = callback; } };
    const CSS = { escape(value) { return value; } };
    const source = fs.readFileSync(path.join(__dirname, '../../Resources/Public/JavaScript/seo-length-indicator.js'), 'utf8');
    vm.runInNewContext(source, { document, CSS, HTMLInputElement, HTMLTextAreaElement });

    assert.equal(indicator.textContent, 'état calculé côté serveur');
    for (const [value, expectedClass, expectedText] of [
        ['', 'badge-danger', '0 / 60 caractères — Non renseigné'],
        ['é'.repeat(29), 'badge-warning text-dark', '29 / 60 caractères — Trop court'],
        ['é'.repeat(30), 'badge-success', '30 / 60 caractères — Correct'],
        ['😀'.repeat(60), 'badge-success', '60 / 60 caractères — Correct'],
        ['é'.repeat(61), 'badge-danger', '61 / 60 caractères — Trop long'],
        ['  ' + 'é'.repeat(30) + '  ', 'badge-success', '30 / 60 caractères — Correct'],
    ]) {
        input.value = value;
        listeners.input({ target: input });
        assert.deepEqual([...classes], expectedClass.split(' '));
        assert.equal(indicator.textContent, expectedText);
    }
});