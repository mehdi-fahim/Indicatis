import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['modal', 'canvas', 'title', 'filename'];

    connect() {
        this.currentKey = null;
    }

    open(event) {
        const key = event.currentTarget.dataset.chartKey;
        const title = event.currentTarget.dataset.chartTitle ?? 'Graphique';
        const charts = this.chartsController;

        if (!charts) {
            return;
        }

        this.currentKey = key;
        this.titleTarget.textContent = title;
        this.filenameTarget.value = this.slugify(title);
        this.modalTarget.classList.remove('hidden');
        this.modalTarget.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');

        // Attendre le layout de la modale avant de dessiner le graphique.
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                if (!charts.renderZoom(key, this.canvasTarget)) {
                    this.close();
                    return;
                }

                charts.getChart(`zoom:${key}`)?.resize();
            });
        });
    }

    close() {
        this.chartsController?.destroyZoom();
        this.modalTarget.classList.add('hidden');
        this.modalTarget.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        this.currentKey = null;
    }

    closeOnBackdrop(event) {
        if (event.target === this.modalTarget) {
            this.close();
        }
    }

    stopPropagation(event) {
        event.stopPropagation();
    }

    closeOnEscape(event) {
        if (event.key === 'Escape' && !this.modalTarget.classList.contains('hidden')) {
            this.close();
        }
    }

    download() {
        const url = this.chartsController?.getZoomImageUrl();

        if (!url) {
            return;
        }

        const link = document.createElement('a');
        link.href = url;
        link.download = `${this.filenameTarget.value || 'graphique'}.png`;
        link.click();
    }

    get chartsController() {
        return this.application.getControllerForElementAndIdentifier(this.element, 'indicator-charts');
    }

    slugify(text) {
        return text
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, '_')
            .replace(/^_|_$/g, '')
            .slice(0, 60) || 'graphique';
    }
}
