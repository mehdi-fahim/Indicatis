import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['panel', 'btn', 'description'];

    static values = {
        active: { type: String, default: 'global' },
        descriptions: Object,
    };

    connect() {
        this.show(this.activeValue);
    }

    select(event) {
        event.preventDefault();
        const tab = event.currentTarget.dataset.vacancyTab;

        if (tab) {
            this.show(tab);
        }
    }

    show(tab) {
        this.activeValue = tab;

        this.panelTargets.forEach((panel) => {
            panel.hidden = panel.dataset.vacancyTabPanel !== tab;
        });

        this.btnTargets.forEach((btn) => {
            btn.dataset.active = btn.dataset.vacancyTab === tab ? 'true' : 'false';
        });

        if (this.hasDescriptionTarget) {
            this.descriptionTarget.textContent = this.descriptionsValue[tab] ?? '';
        }

        this.dispatch('changed', { detail: { tab }, prefix: 'vacancy-tabs' });
    }
}
