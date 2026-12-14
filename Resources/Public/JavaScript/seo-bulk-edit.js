const paginationState = new WeakMap();
const pageSizes = [10, 25, 50, 100];

const getPaginationState = (form) => {
    if (!paginationState.has(form)) {
        const state = { currentPage: 1, pageSize: 25, onlyErrors: false };
        const stateKey = form.dataset.seoStateKey;
        if (stateKey) {
            try {
                const savedState = JSON.parse(globalThis.sessionStorage.getItem(`gaya-seo:${stateKey}`));
                if (savedState && Number.isInteger(savedState.currentPage) && savedState.currentPage > 0) {
                    state.currentPage = savedState.currentPage;
                }
                if (savedState && pageSizes.includes(savedState.pageSize)) {
                    state.pageSize = savedState.pageSize;
                }
                state.onlyErrors = Boolean(savedState?.onlyErrors);
            } catch {
                // Session storage can be unavailable in restricted browser contexts.
            }
        }
        paginationState.set(form, state);
    }
    return paginationState.get(form);
};

const savePaginationState = (form) => {
    const stateKey = form.dataset.seoStateKey;
    if (!stateKey) {
        return;
    }
    try {
        globalThis.sessionStorage.setItem(`gaya-seo:${stateKey}`, JSON.stringify(getPaginationState(form)));
    } catch {
        // Session storage can be unavailable in restricted browser contexts.
    }
};

const getMatchingRows = (form) => {
    const onlyErrors = getPaginationState(form).onlyErrors;
    return Array.from(form.querySelectorAll('tbody tr[data-seo-status]'))
        .filter((row) => !onlyErrors || row.dataset.seoStatus === 'error');
};

const updateButtons = (form) => {
    const checkboxes = Array.from(form.querySelectorAll('input[type="checkbox"][data-seo-page-selection]'));
    const selectedCount = checkboxes.filter((checkbox) => checkbox.checked).length;
    const matchingCheckboxes = getMatchingRows(form)
        .map((row) => row.querySelector('input[type="checkbox"][data-seo-page-selection]'))
        .filter(Boolean);
    const matchingSelectedCount = matchingCheckboxes.filter((checkbox) => checkbox.checked).length;
    form.querySelectorAll('[data-seo-edit-selected]').forEach((button) => {
        button.hidden = selectedCount === 0;
    });
    form.querySelectorAll('[data-seo-selected-count]').forEach((element) => {
        element.textContent = String(selectedCount);
    });
    form.querySelectorAll('[data-seo-select-all]').forEach((button) => {
        setButtonDisabled(button, matchingCheckboxes.length === 0 || matchingSelectedCount === matchingCheckboxes.length);
    });
    form.querySelectorAll('[data-seo-deselect-all]').forEach((button) => {
        setButtonDisabled(button, matchingSelectedCount === 0);
    });
    form.querySelectorAll('[data-seo-invert-selection]').forEach((button) => {
        setButtonDisabled(button, matchingCheckboxes.length === 0);
    });
};

const setButtonDisabled = (button, disabled) => {
    if (!button) {
        return;
    }
    button.disabled = disabled;
    const item = button.closest('li');
    if (item) {
        item.classList.toggle('disabled', disabled);
    }
};

const updateView = (form) => {
    const state = getPaginationState(form);
    form.querySelectorAll('[data-seo-toolbar]').forEach((toolbar) => {
        toolbar.hidden = false;
    });
    form.querySelectorAll('[data-seo-status-filter]').forEach((filter) => {
        filter.checked = state.onlyErrors;
    });
    form.querySelectorAll('[data-seo-page-size]').forEach((select) => {
        select.value = String(state.pageSize);
    });

    const rows = Array.from(form.querySelectorAll('tbody tr[data-seo-status]'));
    const matchingRows = getMatchingRows(form);
    const matchingRowsSet = new Set(matchingRows);
    rows.forEach((row) => {
        row.hidden = true;
        if (!matchingRowsSet.has(row)) {
            const checkbox = row.querySelector('input[type="checkbox"][data-seo-page-selection]');
            if (checkbox) {
                checkbox.checked = false;
            }
        }
    });

    const totalPages = Math.ceil(matchingRows.length / state.pageSize);
    state.currentPage = Math.max(1, Math.min(state.currentPage, Math.max(totalPages, 1)));
    const startIndex = (state.currentPage - 1) * state.pageSize;
    matchingRows.slice(startIndex, startIndex + state.pageSize).forEach((row) => {
        row.hidden = false;
    });

    const recordStart = matchingRows.length === 0 ? 0 : startIndex + 1;
    const recordEnd = Math.min(startIndex + state.pageSize, matchingRows.length);
    form.querySelectorAll('[data-seo-record-start]').forEach((element) => {
        element.textContent = String(recordStart);
    });
    form.querySelectorAll('[data-seo-record-end]').forEach((element) => {
        element.textContent = String(recordEnd);
    });
    form.querySelectorAll('[data-seo-current-page]').forEach((element) => {
        element.textContent = String(totalPages === 0 ? 0 : state.currentPage);
    });
    form.querySelectorAll('[data-seo-total-pages]').forEach((element) => {
        element.textContent = String(totalPages);
    });
    form.querySelectorAll('[data-seo-page-input]').forEach((input) => {
        input.value = String(totalPages === 0 ? 0 : state.currentPage);
        input.max = String(totalPages);
        input.dataset.currentpage = input.value;
        input.disabled = totalPages === 0;
    });

    const isFirstPage = state.currentPage <= 1 || totalPages === 0;
    const isLastPage = state.currentPage >= totalPages || totalPages === 0;
    form.querySelectorAll('[data-seo-first-page], [data-seo-previous-page]').forEach((button) => {
        setButtonDisabled(button, isFirstPage);
    });
    form.querySelectorAll('[data-seo-last-page], [data-seo-next-page]').forEach((button) => {
        setButtonDisabled(button, isLastPage);
    });

    const noResults = form.querySelector('[data-seo-no-filter-results]');
    if (noResults) {
        noResults.hidden = matchingRows.length > 0;
    }
};

document.querySelectorAll('form[data-seo-bulk-edit]').forEach((form) => {
    updateView(form);
    updateButtons(form);
    savePaginationState(form);
});

document.addEventListener('change', (event) => {
    const target = event.target;
    if (!(target instanceof HTMLInputElement || target instanceof HTMLSelectElement)) {
        return;
    }

    const form = target.closest('form[data-seo-bulk-edit]');
    if (!form) {
        return;
    }

    const state = getPaginationState(form);
    if (target.matches('[data-seo-status-filter]')) {
        state.onlyErrors = target.checked;
        state.currentPage = 1;
        updateView(form);
        savePaginationState(form);
    } else if (target.matches('[data-seo-page-size]')) {
        const pageSize = Number.parseInt(target.value, 10);
        if (pageSizes.includes(pageSize)) {
            state.pageSize = pageSize;
            state.currentPage = 1;
            updateView(form);
            savePaginationState(form);
        }
    } else if (target.matches('[data-seo-page-input]')) {
        const requestedPage = Number.parseInt(target.value, 10);
        if (Number.isInteger(requestedPage)) {
            state.currentPage = requestedPage;
            updateView(form);
            savePaginationState(form);
        }
    }
    updateButtons(form);
});

document.addEventListener('click', (event) => {
    const target = event.target;
    if (!target || typeof target.closest !== 'function') {
        return;
    }
    const form = target.closest('form[data-seo-bulk-edit]');
    if (!form) {
        return;
    }

    const state = getPaginationState(form);
    const pageInput = form.querySelector('[data-seo-page-input]');
    const totalPages = pageInput ? Number.parseInt(pageInput.max, 10) || 0 : 0;
    if (target.closest('[data-seo-select-all]') || target.closest('[data-seo-deselect-all]') || target.closest('[data-seo-invert-selection]')) {
        const action = target.closest('[data-seo-select-all]')
            ? 'select'
            : target.closest('[data-seo-deselect-all]')
                ? 'deselect'
                : 'invert';
        getMatchingRows(form).forEach((row) => {
            const checkbox = row.querySelector('input[type="checkbox"][data-seo-page-selection]');
            if (checkbox) {
                checkbox.checked = action === 'select' || (action === 'invert' && !checkbox.checked);
            }
        });
        updateButtons(form);
        return;
    }
    if (target.closest('[data-seo-first-page]')) {
        state.currentPage = 1;
    } else if (target.closest('[data-seo-previous-page]')) {
        state.currentPage -= 1;
    } else if (target.closest('[data-seo-next-page]')) {
        state.currentPage += 1;
    } else if (target.closest('[data-seo-last-page]')) {
        state.currentPage = totalPages;
    } else if (target.closest('[data-seo-refresh-page]')) {
        state.currentPage = 1;
    } else {
        return;
    }
    updateView(form);
    updateButtons(form);
    savePaginationState(form);
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' || !(event.target instanceof HTMLInputElement) || !event.target.matches('[data-seo-page-input]')) {
        return;
    }
    event.preventDefault();
    event.target.dispatchEvent(new Event('change', { bubbles: true }));
});