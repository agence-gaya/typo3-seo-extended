const updateIndicator = (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement || input instanceof HTMLTextAreaElement)) {
        return;
    }

    const indicator = input.closest('.formengine-field-item')?.querySelector('[data-seo-length-indicator]');
    if (!indicator || !input.matches(`[data-formengine-input-name$="[${CSS.escape(indicator.dataset.seoField)}]"]`)) {
        return;
    }
    const minimum = Number.parseInt(indicator.dataset.seoMin, 10);
    const maximum = Number.parseInt(indicator.dataset.seoMax, 10);

    const value = input.value.replace(/^[\x00\x09-\x0B\x0D\x20]+|[\x00\x09-\x0B\x0D\x20]+$/g, '');
    const length = Array.from(value).length;
    let status = 'optimal';

    if (length === 0) {
        status = 'missing';
    } else if (length < minimum) {
        status = 'tooShort';
    } else if (length > maximum) {
        status = 'tooLong';
    }

    indicator.classList.remove('badge-danger', 'badge-warning', 'badge-success', 'text-dark');
    indicator.classList.add(...(status === 'optimal' ? ['badge-success'] : status === 'tooShort' ? ['badge-warning', 'text-dark'] : ['badge-danger']));
    indicator.textContent = `${length} / ${maximum} ${indicator.dataset.seoUnit} — ${indicator.dataset[`seoLabel${status[0].toUpperCase()}${status.slice(1)}`]}`;
};

document.addEventListener('input', updateIndicator);
document.addEventListener('change', updateIndicator);