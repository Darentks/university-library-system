import $ from 'jquery';
import { initializePickers } from './admin-catalogue-pickers.js';

let activeForm;

function disposeBookCopyForm() {
    if (activeForm) {
        $(activeForm).find('.select2-hidden-accessible').select2('destroy');
        activeForm = undefined;
    }
}

function initializeBookCopyForm() {
    const form = document.querySelector('[data-copy-form]');
    if (form === activeForm) {
        return;
    }

    disposeBookCopyForm();
    if (form) {
        initializePickers(form);
        activeForm = form;
    }
}

document.addEventListener('turbo:load', initializeBookCopyForm);
document.addEventListener('turbo:before-cache', disposeBookCopyForm);
initializeBookCopyForm();
