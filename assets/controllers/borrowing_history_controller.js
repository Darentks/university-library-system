import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['status', 'list'];
    static values = { url: String };

    async connect() {
        const request = new AbortController();
        this.request = request;
        this.listTarget.replaceChildren();
        this.statusTarget.hidden = false;
        this.statusTarget.textContent = 'Loading borrowing history…';

        try {
            const response = await fetch(this.urlValue, {
                headers: { Accept: 'application/json' },
                signal: request.signal,
            });
            const result = await response.json();
            if (!response.ok || result.status !== 'S' || !Array.isArray(result.data?.borrows)) {
                throw new Error('Borrowing history request failed.');
            }
            if (request.signal.aborted) {
                return;
            }

            const loans = result.data.borrows;
            this.listTarget.replaceChildren(...loans.map(loan => this.renderLoan(loan)));
            this.statusTarget.hidden = loans.length > 0;
            this.statusTarget.textContent = 'No borrowing history yet.';
        } catch {
            if (!request.signal.aborted) {
                this.statusTarget.textContent = 'Borrowing history is temporarily unavailable.';
            }
        }
    }

    disconnect() {
        this.request?.abort();
    }

    renderLoan(loan) {
        const row = this.element('li', 'd-flex align-items-start gap-3 border-top py-3');
        const details = this.element('div', 'flex-grow-1 min-w-0');
        const heading = this.element('div', 'd-flex flex-wrap align-items-center gap-2 mb-1');
        const theme = { Overdue: 'theme-danger', Returned: 'theme-inverse' }[loan.statusLabel] ?? 'theme-success';
        heading.append(
            this.element('h3', 'fs-md fw-semibold text-break mb-0', loan.bookTitle || 'Book title unavailable'),
            this.element('span', `badge-subtle rounded-pill ${theme}`, loan.statusLabel),
        );

        const dates = this.element('p', 'small fg-2 d-flex flex-wrap gap-3 mb-0');
        dates.append(
            this.element('span', '', `Borrowed ${this.formatDate(loan.borrowedAt)}`),
            this.element('span', '', `Due ${this.formatDate(loan.dueAt)}`),
            this.element('span', '', loan.returnedAt ? `Returned ${this.formatDate(loan.returnedAt)}` : 'Not returned yet'),
        );
        details.append(heading, dates);
        row.append(this.renderCover(loan.coverUrl), details);

        return row;
    }

    renderCover(coverUrl) {
        const frame = this.element('div', 'd-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden rounded-2 border bg-white small fg-2 text-center lh-sm', 'No cover');
        frame.style.cssText = 'width: 3.5rem; aspect-ratio: 2 / 3';

        const url = typeof coverUrl === 'string' && URL.canParse(coverUrl, document.baseURI)
            ? new URL(coverUrl, document.baseURI) : null;
        if (url && ['https:', 'http:'].includes(url.protocol)) {
            const cover = this.element('img', 'w-100 h-100 object-fit-cover');
            cover.alt = '';
            cover.referrerPolicy = 'no-referrer';
            cover.addEventListener('load', () => frame.replaceChildren(cover));
            cover.src = url.href;
        }

        return frame;
    }

    // UTC keeps the day the same as on the My Borrows page.
    formatDate(value) {
        return new Date(value).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', timeZone: 'UTC' });
    }

    element(tag, className, text = '') {
        const element = document.createElement(tag);
        element.className = className;
        element.textContent = text;

        return element;
    }
}
