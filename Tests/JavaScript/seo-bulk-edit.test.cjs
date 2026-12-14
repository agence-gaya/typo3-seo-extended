const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../../Resources/Public/JavaScript/seo-bulk-edit.js'), 'utf8');

const createEnvironment = (storage = new Map(), stateKey = '201') => {
    const listeners = {};
    let form;

    class HTMLInputElement {
        constructor(selectors = [], properties = {}) {
            this.selectors = selectors;
            Object.assign(this, properties);
            this.dataset ??= {};
        }

        matches(selector) {
            return this.selectors.includes(selector);
        }

        closest(selector) {
            if (selector === 'form[data-seo-bulk-edit]') {
                return form;
            }
            if (selector === 'li') {
                return this.item;
            }
            return this.matches(selector) ? this : null;
        }

        dispatchEvent(event) {
            listeners[event.type]?.({ target: this });
        }
    }

    class HTMLSelectElement extends HTMLInputElement {}

    const rows = Array.from({ length: 30 }, (_, index) => {
        const checkbox = new HTMLInputElement(['input[type="checkbox"][data-seo-page-selection]'], { checked: false });
        return {
            dataset: { seoStatus: index % 2 === 0 ? 'optimal' : 'error' },
            hidden: false,
            checkbox,
            querySelector: () => checkbox,
        };
    });
    const makeControls = (selector, count, Class = HTMLInputElement, properties = {}) => Array.from({ length: count }, () => new Class([selector], properties));
    const toolbar = makeControls('[data-seo-toolbar]', 2, HTMLInputElement, { hidden: true });
    const filters = makeControls('[data-seo-status-filter]', 2, HTMLInputElement, { checked: false });
    const pageSizes = makeControls('[data-seo-page-size]', 2, HTMLSelectElement, { value: '25' });
    const pageInputs = makeControls('[data-seo-page-input]', 2, HTMLInputElement, { value: '1', max: '1' });
    const editButtons = makeControls('[data-seo-edit-selected]', 2, HTMLInputElement, { hidden: true });
    const selectedCounts = makeControls('[data-seo-selected-count]', 2, HTMLInputElement, { textContent: '0' });
    const selectionActions = {
        selectAll: makeControls('[data-seo-select-all]', 1, HTMLInputElement, { disabled: true }),
        deselectAll: makeControls('[data-seo-deselect-all]', 1, HTMLInputElement, { disabled: true }),
        invertSelection: makeControls('[data-seo-invert-selection]', 1, HTMLInputElement, { disabled: true }),
    };
    const recordStarts = makeControls('[data-seo-record-start]', 2, HTMLInputElement, { textContent: '0' });
    const recordEnds = makeControls('[data-seo-record-end]', 2, HTMLInputElement, { textContent: '0' });
    const currentPages = makeControls('[data-seo-current-page]', 2, HTMLInputElement, { textContent: '0' });
    const totalPagesLabels = makeControls('[data-seo-total-pages]', 4, HTMLInputElement, { textContent: '0' });
    const noResults = { hidden: true };
    const buttons = {};
    ['first', 'previous', 'next', 'last', 'refresh'].forEach((name) => {
        const selector = `[data-seo-${name}-page]`;
        const actualSelector = name === 'refresh' ? '[data-seo-refresh-page]' : selector;
        buttons[actualSelector] = Array.from({ length: 2 }, () => {
            const item = { classList: { toggle() {} } };
            const button = new HTMLInputElement([actualSelector], { disabled: true });
            button.item = item;
            return button;
        });
    });

    form = {
        dataset: { seoStateKey: stateKey },
        querySelector(selector) {
            return selector === '[data-seo-no-filter-results]' ? noResults : this.querySelectorAll(selector)[0] ?? null;
        },
        querySelectorAll(selector) {
            const controls = {
                '[data-seo-toolbar]': toolbar,
                '[data-seo-status-filter]': filters,
                '[data-seo-page-size]': pageSizes,
                '[data-seo-page-input]': pageInputs,
                '[data-seo-edit-selected]': editButtons,
                '[data-seo-selected-count]': selectedCounts,
                '[data-seo-select-all]': selectionActions.selectAll,
                '[data-seo-deselect-all]': selectionActions.deselectAll,
                '[data-seo-invert-selection]': selectionActions.invertSelection,
                '[data-seo-record-start]': recordStarts,
                '[data-seo-record-end]': recordEnds,
                '[data-seo-current-page]': currentPages,
                '[data-seo-total-pages]': totalPagesLabels,
                '[data-seo-first-page], [data-seo-previous-page]': [...buttons['[data-seo-first-page]'], ...buttons['[data-seo-previous-page]']],
                '[data-seo-last-page], [data-seo-next-page]': [...buttons['[data-seo-last-page]'], ...buttons['[data-seo-next-page]']],
                '[data-seo-first-page]': buttons['[data-seo-first-page]'],
                '[data-seo-previous-page]': buttons['[data-seo-previous-page]'],
                '[data-seo-next-page]': buttons['[data-seo-next-page]'],
                '[data-seo-last-page]': buttons['[data-seo-last-page]'],
                '[data-seo-refresh-page]': buttons['[data-seo-refresh-page]'],
                'input[type="checkbox"][data-seo-page-selection]': rows.map((row) => row.checkbox),
                'tbody tr[data-seo-status]': rows,
            };
            return controls[selector] ?? [];
        },
    };
    const document = {
        addEventListener(event, callback) { listeners[event] = callback; },
        querySelectorAll(selector) { return selector === 'form[data-seo-bulk-edit]' ? [form] : []; },
    };
    vm.runInNewContext(source, {
        document,
        HTMLInputElement,
        HTMLSelectElement,
        sessionStorage: storage,
        Event: class {
            constructor(type) { this.type = type; }
        },
    });

    return { listeners, rows, form, filters, pageSizes, pageInputs, toolbar, editButtons, selectedCounts, selectionActions, recordStarts, recordEnds, currentPages, totalPagesLabels, noResults, buttons };
};

const dispatch = (environment, type, target, extra = {}) => {
    environment.listeners[type]({ target, preventDefault() {}, ...extra });
};

test('synchronise les deux barres, filtre, sélection et restaure les réglages au retour d’édition', () => {
    const storage = new Map();
    storage.getItem = (key) => storage.get(key) ?? null;
    storage.setItem = (key, value) => storage.set(key, value);
    const environment = createEnvironment(storage);
    const { rows, filters, pageSizes, pageInputs, selectedCounts, recordStarts, recordEnds, currentPages, totalPagesLabels, buttons, editButtons } = environment;

    assert.deepEqual(environment.toolbar.map((item) => item.hidden), [false, false]);
    assert.deepEqual(rows.filter((row) => !row.hidden).length, 25);
    assert.deepEqual(recordStarts.map((item) => item.textContent), ['1', '1']);
    assert.deepEqual(recordEnds.map((item) => item.textContent), ['25', '25']);
    assert.deepEqual(currentPages.map((item) => item.textContent), ['1', '1']);
    assert.deepEqual(totalPagesLabels.map((item) => item.textContent), ['2', '2', '2', '2']);

    rows[0].checkbox.checked = true;
    dispatch(environment, 'change', rows[0].checkbox);
    dispatch(environment, 'click', buttons['[data-seo-next-page]'][0]);
    rows[27].checkbox.checked = true;
    dispatch(environment, 'change', rows[27].checkbox);
    assert.deepEqual(editButtons.map((button) => button.hidden), [false, false]);
    assert.deepEqual(selectedCounts.map((count) => count.textContent), ['2', '2']);
    dispatch(environment, 'click', buttons['[data-seo-previous-page]'][1]);
    assert.equal(rows[27].checkbox.checked, true);

    filters[0].checked = true;
    dispatch(environment, 'change', filters[0]);
    assert.deepEqual(filters.map((filter) => filter.checked), [true, true]);
    assert.equal(rows[0].checkbox.checked, false);
    assert.equal(rows[27].checkbox.checked, true);
    assert.deepEqual(selectedCounts.map((count) => count.textContent), ['1', '1']);
    assert.deepEqual(currentPages.map((item) => item.textContent), ['1', '1']);

    pageSizes[0].value = '10';
    dispatch(environment, 'change', pageSizes[0]);
    dispatch(environment, 'click', buttons['[data-seo-next-page]'][0]);
    assert.deepEqual(pageInputs.map((input) => input.value), ['2', '2']);
    assert.deepEqual(recordStarts.map((item) => item.textContent), ['11', '11']);
    assert.deepEqual(recordEnds.map((item) => item.textContent), ['15', '15']);
    assert.equal(storage.get('gaya-seo:201'), JSON.stringify({ currentPage: 2, pageSize: 10, onlyErrors: true }));

    const returned = createEnvironment(storage);
    assert.deepEqual(returned.filters.map((filter) => filter.checked), [true, true]);
    assert.deepEqual(returned.pageSizes.map((select) => select.value), ['10', '10']);
    assert.deepEqual(returned.pageInputs.map((input) => input.value), ['2', '2']);
    assert.deepEqual(returned.recordStarts.map((item) => item.textContent), ['11', '11']);
    assert.deepEqual(returned.recordEnds.map((item) => item.textContent), ['15', '15']);
    assert.equal(returned.rows.filter((row) => !row.hidden).length, 5);
    assert.equal(returned.rows[27].checkbox.checked, false);

    const otherTree = createEnvironment(storage, '305');
    assert.deepEqual(otherTree.filters.map((filter) => filter.checked), [false, false]);
    assert.deepEqual(otherTree.pageSizes.map((select) => select.value), ['25', '25']);
});

test('borner la navigation et gérer les résultats vides', () => {
    const environment = createEnvironment();
    const { buttons, pageInputs, filters, rows, noResults } = environment;

    pageInputs[0].value = '2';
    dispatch(environment, 'keydown', pageInputs[0], { key: 'Enter' });
    assert.deepEqual(pageInputs.map((input) => input.value), ['2', '2']);

    pageInputs[0].value = '99';
    dispatch(environment, 'change', pageInputs[0]);
    assert.deepEqual(pageInputs.map((input) => input.value), ['2', '2']);
    dispatch(environment, 'click', buttons['[data-seo-first-page]'][0]);
    assert.deepEqual(pageInputs.map((input) => input.value), ['1', '1']);
    dispatch(environment, 'click', buttons['[data-seo-last-page]'][1]);
    assert.deepEqual(pageInputs.map((input) => input.value), ['2', '2']);
    dispatch(environment, 'click', buttons['[data-seo-refresh-page]'][0]);
    assert.deepEqual(pageInputs.map((input) => input.value), ['1', '1']);

    rows.forEach((row) => { row.dataset.seoStatus = 'optimal'; });
    filters[0].checked = true;
    dispatch(environment, 'change', filters[0]);
    assert.equal(noResults.hidden, false);
    assert.deepEqual(pageInputs.map((input) => input.value), ['0', '0']);
    assert.deepEqual(pageInputs.map((input) => input.disabled), [true, true]);
    assert.equal(buttons['[data-seo-next-page]'].every((button) => button.disabled), true);
});

test('sélectionner, inverser et désélectionner tous les résultats filtrés, toutes pages confondues', () => {
    const environment = createEnvironment();
    const { rows, filters, buttons, selectionActions, selectedCounts, editButtons } = environment;

    assert.equal(selectionActions.selectAll[0].disabled, false);
    assert.equal(selectionActions.deselectAll[0].disabled, true);
    dispatch(environment, 'click', selectionActions.selectAll[0]);
    assert.equal(rows.every((row) => row.checkbox.checked), true);
    assert.deepEqual(selectedCounts.map((count) => count.textContent), ['30', '30']);
    assert.equal(selectionActions.selectAll[0].disabled, true);
    assert.equal(selectionActions.deselectAll[0].disabled, false);

    dispatch(environment, 'click', buttons['[data-seo-next-page]'][0]);
    assert.equal(rows.every((row) => row.checkbox.checked), true);

    filters[0].checked = true;
    dispatch(environment, 'change', filters[0]);
    assert.equal(rows.filter((row) => row.dataset.seoStatus === 'error').every((row) => row.checkbox.checked), true);
    assert.equal(rows.filter((row) => row.dataset.seoStatus === 'optimal').every((row) => !row.checkbox.checked), true);
    dispatch(environment, 'click', selectionActions.invertSelection[0]);
    assert.equal(rows.every((row) => !row.checkbox.checked), true);
    assert.deepEqual(selectedCounts.map((count) => count.textContent), ['0', '0']);
    assert.deepEqual(editButtons.map((button) => button.hidden), [true, true]);
    assert.equal(selectionActions.deselectAll[0].disabled, true);

    dispatch(environment, 'click', selectionActions.selectAll[0]);
    assert.equal(rows.filter((row) => row.dataset.seoStatus === 'error').every((row) => row.checkbox.checked), true);
    assert.equal(rows.filter((row) => row.dataset.seoStatus === 'optimal').every((row) => !row.checkbox.checked), true);
    assert.deepEqual(selectedCounts.map((count) => count.textContent), ['15', '15']);

    dispatch(environment, 'click', selectionActions.deselectAll[0]);
    assert.equal(rows.every((row) => !row.checkbox.checked), true);
    assert.deepEqual(selectedCounts.map((count) => count.textContent), ['0', '0']);
});

test('désactiver les actions de sélection lorsqu’aucune ligne ne correspond au filtre', () => {
    const environment = createEnvironment();
    const { rows, filters, selectionActions } = environment;

    rows.forEach((row) => { row.dataset.seoStatus = 'optimal'; });
    filters[0].checked = true;
    dispatch(environment, 'change', filters[0]);

    assert.equal(selectionActions.selectAll[0].disabled, true);
    assert.equal(selectionActions.deselectAll[0].disabled, true);
    assert.equal(selectionActions.invertSelection[0].disabled, true);
    dispatch(environment, 'click', selectionActions.invertSelection[0]);
    assert.equal(rows.every((row) => !row.checkbox.checked), true);
});

test('continue sans erreur si sessionStorage est indisponible', () => {
    const unavailableStorage = {
        getItem() { throw new Error('Storage blocked'); },
        setItem() { throw new Error('Storage blocked'); },
    };
    const environment = createEnvironment(unavailableStorage);

    assert.deepEqual(environment.pageSizes.map((select) => select.value), ['25', '25']);
    assert.deepEqual(environment.pageInputs.map((input) => input.value), ['1', '1']);
});