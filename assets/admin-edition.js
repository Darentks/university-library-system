import $ from 'jquery';
import { initializePickers, initializeEntryDialog } from './admin-catalogue-pickers.js';

let current;

function initializeEdition() {
    const page = document.querySelector('[data-edition-draft]');
    if (current?.page === page) return;
    current?.dispose();
    if (!page) return;

    const form = page.querySelector('[data-edition-form]');
    const review = page.querySelector('[data-edition-review]');
    const field = (name) => form.elements.namedItem(name);
    const display = (input) => input.matches('select') && input.value
        ? input.selectedOptions[0].textContent : input.value.trim();
    const controller = new AbortController();
    const options = { signal: controller.signal };
    let rowId = 0;
    let imageUrl;
    const cover = page.querySelector('.catalogue-cover');
    function clearCover() {
        if (imageUrl) URL.revokeObjectURL(imageUrl);
        cover.querySelector('img')?.remove();
        cover.classList.remove('has-image');
    }
    current = { page, dispose() {
        controller.abort();
        clearCover();
        review.close();
        page.querySelector('[data-entry-dialog]').close();
        $(form).off('.edition').find('.select2-hidden-accessible').select2('destroy');
        current = null;
    } };

    initializePickers(form);
    initializeEntryDialog(page, options);
    const groupName = () => field('groupMode').value === 'existing'
        ? display(field('existingGroup')) : display(field('newGroup')) || display(field('title'));

    function refresh() {
        const existing = field('groupMode').value === 'existing';
        field('existingGroup').disabled = !existing;
        field('existingGroup').required = existing;
        field('newGroup').disabled = existing;
        form.querySelector('[data-group="new"]').hidden = existing;
        form.querySelector('[data-group="existing"]').hidden = !existing;
        page.querySelector('[data-preview-title]').textContent = display(field('title')) || 'Untitled edition';
        const credits = [...form.querySelectorAll('[name="author"], [name="credit"]')].map(display).filter(Boolean);
        page.querySelector('[data-preview-author]').textContent = credits.join(', ') || 'Author credit';
        page.querySelectorAll('[data-preview]').forEach((node) => {
            const key = node.dataset.preview;
            node.textContent = (key === 'group' ? groupName() : display(field(key))) || '—';
        });
    }

    field('cover').addEventListener('change', () => {
        clearCover();
        const file = field('cover').files[0];
        if (!file) return;
        const image = new Image();
        image.className = 'catalogue-cover-image';
        image.alt = 'Selected cover';
        image.onload = () => { if (image.isConnected) cover.classList.add('has-image'); };
        image.src = imageUrl = URL.createObjectURL(file);
        cover.append(image);
    }, options);

    form.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-remove]');
        if (remove) {
            const row = remove.closest('[data-row]');
            $(row).find('.select2-hidden-accessible').select2('destroy');
            row.remove();
            refresh();
            return;
        }
        const add = event.target.closest('[data-add]');
        if (!add) return;
        const template = page.querySelector('[data-kind="' + add.dataset.add + '"]');
        const row = template.content.firstElementChild.cloneNode(true);
        const suffix = '-' + ++rowId;
        row.querySelectorAll('label').forEach((label) => { label.htmlFor += suffix; });
        row.querySelectorAll('input, select').forEach((input) => {
            input.id += suffix;
            input.required = input.name !== 'aliasLanguage';
        });
        form.querySelector('[data-rows="' + template.dataset.target + '"]').append(row);
        initializePickers(row);
        row.querySelector('input, .select2-selection')?.focus();
    }, options);
    form.addEventListener('input', refresh, options);
    form.addEventListener('change', refresh, options);
    $(form).on('change.edition', 'select', refresh);
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const summary = review.querySelector('dl');
        summary.replaceChildren();
        for (const input of form.querySelectorAll('input:not([type="radio"]), select, textarea')) {
            if (input.disabled) continue;
            const value = display(input);
            input.setCustomValidity(input.required && !value ? 'Please complete this field.' : '');
            if (!input.checkValidity()) {
                if (input.matches('select')) $(input).select2('open');
                else input.reportValidity();
                return;
            }
            const name = input.name;
            const content = name === 'newGroup' ? groupName() : name === 'cover' ? input.files[0]?.name : value;
            if (!content) continue;
            const label = document.createElement('dt');
            label.textContent = input.labels[0].textContent.replace(' (required)', '');
            const detail = document.createElement('dd');
            const unit = input.parentElement.querySelector('.input-group-text');
            detail.textContent = content + (unit ? ' ' + unit.textContent : '');
            summary.append(label, detail);
        }
        review.showModal();
    }, options);
    refresh();
}

document.addEventListener('turbo:load', initializeEdition);
document.addEventListener('turbo:before-cache', () => current?.dispose());
initializeEdition();
