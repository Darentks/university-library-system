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
