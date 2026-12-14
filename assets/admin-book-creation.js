import $ from 'jquery';
import installSelect2 from 'select2';

if (!$.fn.select2) {
    installSelect2(window, $);
}

const ArrayAdapter = $.fn.select2.amd.require('select2/data/array');

class CatalogueOptions extends ArrayAdapter {
    query(params, displayResults) {
        clearTimeout(this.searchTimer);
        this.searchRequest?.abort();

        const term = params.term || '';
        const load = () => {
            this.searchRequest = $.getJSON(this.options.get('ajax').url, { q: term, page: params.page || 1 })
                .done((matches) => displayResults({
                    results: matches.map(({ id, label }) => this._normalizeItem({ id: String(id), text: label })),
                    pagination: { more: matches.length === 15 },
                }))
                .fail((_, status) => {
                    if (status !== 'abort') {
                        this.trigger('results:message', { message: 'errorLoading' });
                    }
                });
        };

        if (term) {
            this.searchTimer = setTimeout(load, 250);
        } else {
            load();
        }
    }

    destroy() {
        clearTimeout(this.searchTimer);
        this.searchRequest?.abort();
        super.destroy();
    }
}

export function initializePickers(scope) {
    scope.querySelectorAll('[data-book-picker]').forEach((select) => {
        const url = select.dataset.bookLookup;
        const label = (item) => item.id && select.hasAttribute('data-show-id')
            ? item.text + ' (#' + item.id + ')' : item.text;
        $(select).select2({
            dropdownParent: $(select.parentElement),
            width: '100%',
            placeholder: select.dataset.placeholder,
            allowClear: true,
            templateSelection: label,
            templateResult: label,
            ...(url && { ajax: { url }, dataAdapter: CatalogueOptions }),
        });
    });
}

export function initializeEntryDialog(draft, options) {
    const dialog = draft.querySelector('[data-entry-dialog]');
    const form = dialog.querySelector('form');
    const input = form.querySelector('input[type="text"]');
    const error = form.querySelector('[data-entry-error]');
    const cancel = form.querySelector('[data-close-entry]');
    const save = form.querySelector('[type="submit"]');
    let select;

    draft.addEventListener('click', (event) => {
        const button = event.target.closest('[data-create-entry]');
        if (!button) return;
        select = document.getElementById(button.parentElement.querySelector('label').htmlFor);
        $(select).select2('close');
        dialog.querySelector('h2').textContent = 'Create ' + button.dataset.createEntry;
        form.action = button.dataset.entryUrl;
        input.value = '';
        error.hidden = true;
        dialog.showModal();
    }, options);
    cancel.addEventListener('click', () => dialog.close(), options);
    dialog.addEventListener('cancel', (event) => {
        if (save.disabled) event.preventDefault();
    }, options);
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (save.disabled) return;
        save.disabled = cancel.disabled = true;
        error.hidden = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' },
                signal: options.signal,
            });
            const entry = await response.json();
            if (!response.ok || !entry.id || !entry.label) {
                error.textContent = entry.error || 'Could not create the entry. Please try again.';
                error.hidden = false;
                return;
            }
            select.add(new Option(entry.label, entry.id, false, true));
            $(select).trigger('change');
            dialog.close();
        } catch {
            error.textContent = 'Could not confirm the save. Search the catalogue before trying again.';
            error.hidden = false;
        } finally {
            save.disabled = cancel.disabled = false;
        }
    }, options);
}

let activeDraft;

function initializeBookDraft() {
    const draft = document.querySelector('[data-book-draft]');
    const form = document.querySelector('#book-draft-form, [data-copy-form]');
    if (form === activeDraft?.element) {
        return;
    }
    activeDraft?.dispose();
    if (!form) return;

    const controller = new AbortController();
    const options = { signal: controller.signal };
    let coverUrl;
    activeDraft = { element: form, dispose() {
        controller.abort();
        $(form).off('.bookDraft').find('.select2-hidden-accessible').select2('destroy');
        activeDraft = undefined;
        if (coverUrl) URL.revokeObjectURL(coverUrl);
    } };
    initializePickers(form);
    if (!draft) return;
    initializeEntryDialog(draft, options);

    const list = document.querySelector('[data-books-list]');
    const steps = [...draft.querySelectorAll('[data-book-step]')];
    const panels = [...draft.querySelectorAll('[data-book-panel]')];
    const back = draft.querySelector('[data-book-back]');
    const next = draft.querySelector('[data-book-next]');
    const finish = draft.querySelector('[data-book-finish]');
    const complete = draft.querySelector('[data-book-complete]');
    const cover = draft.querySelector('[data-cover-preview]');
    const placeholder = draft.querySelector('[data-cover-placeholder]');
    let currentStep = 0;
    let workIndex = 0;

    const field = (name) => form.elements.namedItem(name);
    const value = (name) => field(name).value.trim();
    const selectedLabel = (select) => select.value ? select.selectedOptions[0].textContent : '';

    function updateDraft() {
        const existingGroup = value('groupMode') === 'existing';
        const addSeries = field('addSeries').checked;
        const works = [...form.querySelectorAll('select[name="works"]')]
            .map(selectedLabel)
            .filter(Boolean);
        const title = value('title');
        const author = selectedLabel(field('author'));
        const group = existingGroup ? selectedLabel(field('existingGroup')) : value('newGroup') || title;

        field('copyAuthor').disabled = !author;
        field('newGroup').disabled = existingGroup;
        field('existingGroup').disabled = !existingGroup;
        field('existingGroup').required = existingGroup;
        field('series').disabled = !addSeries;
        field('series').required = addSeries;
        draft.querySelector('#book-work').required = addSeries && works.length === 0;
        draft.querySelector('[data-book-field-group="new"]').hidden = existingGroup;
        draft.querySelector('[data-book-field-group="existing"]').hidden = !existingGroup;
        draft.querySelector('[data-book-series-field]').hidden = !addSeries;

        const edition = [selectedLabel(field('language')), selectedLabel(field('format')), value('pages') && value('pages') + ' pages']
            .filter(Boolean).join(' · ');
        const identifiers = [...form.querySelectorAll('[data-book-rows="identifiers"] [data-added-book-row]')]
            .map((row) => {
                const identifier = row.querySelector('input').value.trim();
                return identifier && [selectedLabel(row.querySelector('select')), identifier].filter(Boolean).join(' ');
            });
        const size = ['width', 'height', 'depth', 'weight'].map((name) => {
            const amount = value(name);
            return amount && name + ' ' + amount + (name === 'weight' ? ' g' : ' mm');
        }).filter(Boolean).join(' · ');
        const preview = { title: title || 'Untitled book', author: author || 'No author credit yet', edition: edition || 'Edition details appear here.' };
        const summary = {
            title, author, publisher: selectedLabel(field('publisher')), isbn: [value('isbn'), ...identifiers].filter(Boolean).join(' · '),
            group, release: value('releaseDate'), edition: [edition, selectedLabel(field('status'))].filter(Boolean).join(' · '),
            size, works: works.join(', '), series: addSeries ? selectedLabel(field('series')) : '',
            workCredit: works.length && author && field('copyAuthor').checked ? 'Use edition credit' : '',
            description: value('description'),
        };
        for (const node of draft.querySelectorAll('[data-book-preview]')) {
            node.textContent = preview[node.dataset.bookPreview];
        }
        for (const node of draft.querySelectorAll('[data-book-summary]')) {
            node.textContent = summary[node.dataset.bookSummary] || '—';
        }
        complete.hidden = true;
    }

    function updateCover() {
        if (coverUrl) {
            URL.revokeObjectURL(coverUrl);
            coverUrl = undefined;
        }
        const input = field('cover');
        const file = input.files[0];
        const supported = file && ['image/jpeg', 'image/png', 'image/webp', 'image/avif'].includes(file.type);
        input.setCustomValidity(file && !supported ? 'Choose a JPEG, PNG, WebP or AVIF image.' : '');
        if (supported) {
            coverUrl = URL.createObjectURL(file);
            cover.src = coverUrl;
        } else {
            cover.removeAttribute('src');
        }
        cover.hidden = !supported;
        placeholder.hidden = Boolean(supported);
    }

    function showStep(index, focus = true) {
        $(form).find('.select2-hidden-accessible').select2('close');
        currentStep = index;
        panels.forEach((panel, position) => { panel.hidden = position !== index; });
        steps.forEach((step, position) => {
            const selected = position === index;
            step.classList.toggle('btn-solid', selected);
            step.classList.toggle('theme-success', selected);
            step.classList.toggle('btn-outline', !selected);
            step.classList.toggle('theme-inverse', !selected);
            if (selected) {
                step.setAttribute('aria-current', 'step');
            } else {
                step.removeAttribute('aria-current');
            }
        });
        back.disabled = index === 0;
        next.hidden = index === steps.length - 1;
        finish.hidden = !next.hidden;
        if (focus) {
            const title = panels[index].querySelector('h2');
            title.tabIndex = -1;
            title.focus();
        }
    }

    function validateStep(index) {
        const invalid = [...panels[index].querySelectorAll('input, select, textarea')]
            .find((input) => !input.checkValidity());
        if (invalid) {
            showStep(index, false);
            invalid.reportValidity();
            if (invalid.matches('select[data-book-picker]')) {
                $(invalid).select2('open');
            }
            return false;
        }
        return true;
    }

    function syncPage() {
        const open = location.hash === '#add-book';
        const changed = draft.hidden === open;
        draft.hidden = !open;
        list.hidden = open;
        if (open && changed) {
            draft.querySelector('h1').focus();
        } else if (!open && changed) {
            $(form).find('.select2-hidden-accessible').select2('close');
            list.querySelector('a[href="#add-book"]').focus();
            window.dispatchEvent(new Event('resize'));
        }
    }

    form.addEventListener('submit', (event) => event.preventDefault(), options);
    form.addEventListener('input', updateDraft, options);
    form.addEventListener('change', updateDraft, options);
    $(form).on('change.bookDraft', '[data-book-picker]', updateDraft);
    field('cover').addEventListener('change', updateCover, options);
    steps.forEach((step, index) => step.addEventListener('click', () => showStep(index), options));
    back.addEventListener('click', () => showStep(currentStep - 1), options);
    next.addEventListener('click', () => {
        if (validateStep(currentStep)) {
            showStep(currentStep + 1);
        }
    }, options);
    finish.addEventListener('click', () => {
        if (panels.every((_, index) => validateStep(index))) {
            complete.hidden = false;
            complete.focus();
        }
    }, options);

    draft.querySelectorAll('[data-add-book-row]').forEach((button) => button.addEventListener('click', () => {
        const name = button.dataset.addBookRow;
        const template = draft.querySelector('[data-book-row-template="' + name + '"]');
        const row = template.content.firstElementChild.cloneNode(true);
        if (name === 'works') {
            const id = 'book-work-' + ++workIndex;
            row.querySelector('select').id = id;
            row.querySelector('label').htmlFor = id;
        }
        row.querySelector('[data-remove-book-row]').addEventListener('click', () => {
            $(row).find('.select2-hidden-accessible').select2('destroy');
            row.remove();
            updateDraft();
            button.focus();
        }, options);
        draft.querySelector('[data-book-rows="' + name + '"]').append(row);
        initializePickers(row);
        row.querySelector('input, .select2-selection')?.focus();
    }, options));

    draft.querySelector('[data-cancel-book]').addEventListener('click', () => {
        form.reset();
        $(form).find('.select2-hidden-accessible').trigger('change.select2');
        $(form).find('[data-added-book-row] .select2-hidden-accessible').select2('destroy');
        form.querySelectorAll('[data-added-book-row]').forEach((row) => row.remove());
        updateCover();
        updateDraft();
        showStep(0, false);
    }, options);

    window.addEventListener('hashchange', syncPage, options);
    updateDraft();
    updateCover();
    showStep(0, false);
    syncPage();
}

document.addEventListener('turbo:load', initializeBookDraft);
document.addEventListener('turbo:before-cache', () => activeDraft?.dispose());
initializeBookDraft();
