/*
 * Petits outils d'affichage partagés par les pages.
 */
import { ApiError } from './api.js';

// Du rôle le plus fort au plus faible : on affiche le premier trouvé
const ROLE_LABELS = {
    ROLE_ADMIN: 'Admin',
    ROLE_HR: 'RH',
    ROLE_MANAGER: 'Manager',
    ROLE_USER: 'Salarié',
};

// ["ROLE_MANAGER", "ROLE_USER"] → "Manager" ; un compte sans rôle stocké est un salarié
export const roleLabel = (roles) => ROLE_LABELS[Object.keys(ROLE_LABELS).find((r) => roles.includes(r)) ?? 'ROLE_USER'];

// Affiche le bloc [data-state="…"] demandé dans container et cache les autres
export function showState(container, state) {
    container.querySelectorAll('[data-state]').forEach((el) => {
        el.hidden = el.dataset.state !== state;
    });
}
// "2026-12-07" → "07/12/2026", sans passer par Date qui peut décaler d'un jour selon le fuseau
export const frenchDate = (date) => date.split('-').reverse().join('/');

// Message à afficher pour une erreur d'appel à l'API
export function errorMessage(error) {
    if (!(error instanceof ApiError)) {
        return "L'API est injoignable.";
    }
    if (error.status === 403) {
        return 'Accès refusé.';
    }
    if (error.status >= 500) {
        return 'Erreur du serveur, réessayez plus tard.';
    }

    // 409 et 422 : le message métier renvoyé par l'API
    return error.message;
}

// Cache les erreurs d'un formulaire : [data-form-error] en haut, [data-field-error="champ"] sous chaque champ
export function clearFormErrors(form) {
    form.querySelectorAll('[data-form-error], [data-field-error]').forEach((el) => {
        el.hidden = true;
    });
}

// 422 : chaque erreur de validation sous son champ ; une règle métier (sans champ) en haut du formulaire
export function showFormErrors(form, error) {
    const violations = error.data?.violations ?? [];
    const withoutField = [];

    for (const { propertyPath, message } of violations) {
        const slot = form.querySelector(`[data-field-error="${propertyPath}"]`);
        if (slot) {
            slot.textContent = message;
            slot.hidden = false;
        } else {
            withoutField.push(message);
        }
    }

    if (violations.length === 0 || withoutField.length > 0) {
        const formError = form.querySelector('[data-form-error]');
        formError.textContent = withoutField.join(' ') || errorMessage(error);
        formError.hidden = false;
    }
}
