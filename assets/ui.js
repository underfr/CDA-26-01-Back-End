/*
 * Petits outils d'affichage partagés par les pages.
 */
import { ApiError } from './api.js';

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
