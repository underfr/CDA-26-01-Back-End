/*
 * Page d'accueil : réservée aux utilisateurs connectés, affiche leur profil (GET /api/me).
 */
import { requireUser } from './auth.js';
import { errorMessage, showState } from './ui.js';

const page = document.querySelector('[data-home]');

requireUser()
    .then((user) => {
        if (!user) {
            return; // redirigé vers la connexion
        }

        page.querySelector('[data-first-name]').textContent = user.firstName;
        if (user.managerName) {
            page.querySelector('[data-manager-name]').textContent = user.managerName;
            page.querySelector('[data-manager]').hidden = false;
        }
        showState(page, 'ready');
    })
    .catch((error) => {
        page.querySelector('[data-error-message]').textContent = errorMessage(error);
        showState(page, 'error');
    });
