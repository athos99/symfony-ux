import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['dialog'];

    /**
     * Bouton qui a ouvert le dialog, pour lui rendre le focus à la fermeture.
     */
    lastTrigger = null;

    connect() {
        this.dialogTarget.addEventListener(
            'click',
            this.handleBackdropClick.bind(this),
        );
        this.dialogTarget.addEventListener(
            'keydown',
            this.handleKeydown.bind(this),
        );
        this.dialogTarget.addEventListener(
            'close',
            this.handleClose.bind(this),
        );
    }

    disconnect() {
        this.dialogTarget.removeEventListener(
            'click',
            this.handleBackdropClick.bind(this),
        );
        this.dialogTarget.removeEventListener(
            'keydown',
            this.handleKeydown.bind(this),
        );
        this.dialogTarget.removeEventListener(
            'close',
            this.handleClose.bind(this),
        );
    }

    /**
     * Ouvre ou ferme la popup d’aide.
     */
    toggle(event) {
        event.preventDefault();
        this.lastTrigger = event.currentTarget;
        if (this.dialogTarget.open) {
            this.dialogTarget.close();
        } else {
            this.dialogTarget.showModal();
        }
    }

    /**
     * Ferme la popup d’aide (bouton « Fermer »).
     */
    close() {
        this.dialogTarget.close();
    }

    /**
     * Ferme la popup quand on clique sur le fond (backdrop).
     */
    handleBackdropClick(event) {
        if (event.target === this.dialogTarget) {
            this.dialogTarget.close();
        }
    }

    /**
     * Ferme la popup à la touche Échap.
     */
    handleKeydown(event) {
        if (event.key === 'Escape') {
            this.dialogTarget.close();
        }
    }

    /**
     * Rend le focus au bouton Aide qui a ouvert la popup.
     */
    handleClose() {
        if (this.lastTrigger) {
            this.lastTrigger.focus();
            this.lastTrigger = null;
        }
    }
}
