import { Controller } from '@hotwired/stimulus';

/**
 * Force la saisie en majuscules (identifiant et mot de passe Oracle).
 */
export default class extends Controller {
    static targets = ['field'];

    connect() {
        this.element.addEventListener('submit', this.onSubmit.bind(this));

        for (const field of this.fieldTargets) {
            field.addEventListener('input', this.onInput.bind(this));
        }
    }

    disconnect() {
        this.element.removeEventListener('submit', this.onSubmit.bind(this));
    }

    onInput(event) {
        const field = event.currentTarget;
        const start = field.selectionStart;
        const end = field.selectionEnd;
        field.value = field.value.toUpperCase();
        field.setSelectionRange(start, end);
    }

    onSubmit() {
        for (const field of this.fieldTargets) {
            field.value = field.value.toUpperCase();
        }
    }
}
