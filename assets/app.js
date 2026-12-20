import { startStimulusApp } from '@symfony/reprise/stimulus';

const app = startStimulusApp();

/*
 * Welcome to your app's main JavaScript file!
 *
 * This file is the Vite entry point rendered by Symfony Reprise in Twig.
 */
import './styles/app.css';
import './styles/ai_hal.css';

/* ============================================================
   Infobulles des agents (remplace l'attribut title natif)
   Affiche agent.prompt au survol des boutons agents.
   ============================================================ */
let tooltip = null;

function createTooltip(content) {
    tooltip = document.createElement('div');
    tooltip.className = 'agent-tooltip';
    tooltip.textContent = content; // aucun HTML brut injecté
    // Quand la souris quitte le tooltip, on le cache après un court délai
    // pour éviter le clignotement entre le bouton et l'infobulle.
    tooltip.addEventListener('mouseleave', () => {
        setTimeout(() => {
            if (tooltip && !tooltip.matches(':hover')) {
                tooltip.remove();
                tooltip = null;
            }
        }, 60);
    });
    document.body.appendChild(tooltip);
    return tooltip;
}

function positionTooltip(target) {
    if (!tooltip) {
        return;
    }
    const rect = target.getBoundingClientRect();
    const tipRect = tooltip.getBoundingClientRect();
    // Positionne au-dessus du bouton, centré horizontalement.
    tooltip.style.left = `${rect.left + rect.width / 2}px`;
    tooltip.style.top = `${rect.top - tipRect.height - 8}px`;
    tooltip.style.transform = 'translateX(-50%)';
    tooltip.style.opacity = '1';
}

function showTooltip(event) {
    const target = event.target.closest('[data-tooltip-content]');
    if (!target) {
        return;
    }
    const content = target.getAttribute('data-tooltip-content');
    if (!content) {
        return;
    }
    if (tooltip) {
        tooltip.remove();
    }
    tooltip = createTooltip(content);
    positionTooltip(target);
}

document.addEventListener('mouseover', showTooltip);

document.addEventListener('mouseout', (event) => {
    const from = event.target.closest('[data-tooltip-content]');
    if (!from) {
        return;
    }
    // Si on passe du bouton dans l'infobulle, on la garde ouverte.
    if (
        tooltip &&
        event.relatedTarget &&
        tooltip.contains(event.relatedTarget)
    ) {
        return;
    }
    // Sinon, on cache après un tout petit délai pour éviter le clignotement.
    setTimeout(() => {
        if (tooltip && !tooltip.matches(':hover')) {
            tooltip.remove();
            tooltip = null;
        }
    }, 60);
});
