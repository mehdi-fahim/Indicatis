import { Controller } from '@hotwired/stimulus';

/**
 * Bascule admin / actif depuis la liste des acces.
 */
export default class extends Controller {
    static values = {
        url: String,
        field: String,
        token: String,
    };

    async toggle(event) {
        const checkbox = event.currentTarget;
        const previous = !checkbox.checked;

        checkbox.disabled = true;

        try {
            const body = new FormData();
            body.append('_token', this.tokenValue);
            body.append('field', this.fieldValue);
            body.append('value', checkbox.checked ? '1' : '0');

            const response = await fetch(this.urlValue, {
                method: 'POST',
                body,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });

            if (!response.ok) {
                throw new Error('toggle failed');
            }
        } catch {
            checkbox.checked = previous;
        } finally {
            checkbox.disabled = false;
        }
    }
}
