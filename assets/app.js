/*
 * Point d'entrée JavaScript chargé sur toutes les pages (voir base.html.twig).
 * Le CSS est importé ici pour qu'AssetMapper l'ajoute automatiquement à la page.
 * Remplit le header avec l'utilisateur connecté et branche le bouton de déconnexion.
 */
import './styles/app.css';
import { currentUser, logout } from './auth.js';

// Du rôle le plus fort au plus faible : on affiche le premier trouvé
const ROLE_LABELS = {
    ROLE_ADMIN: 'Admin',
    ROLE_HR: 'RH',
    ROLE_MANAGER: 'Manager',
    ROLE_USER: 'Salarié',
};

document.querySelector('[data-logout]')?.addEventListener('click', logout);

currentUser()
    .then((user) => {
        const name = document.querySelector('[data-user-name]');
        if (!user || !name) {
            return;
        }

        const role = Object.keys(ROLE_LABELS).find((r) => user.roles.includes(r));
        name.textContent = `${user.firstName} ${user.lastName}`;
        document.querySelector('[data-user-role]').textContent = ROLE_LABELS[role];
        document.querySelectorAll('[data-user-only]').forEach((el) => {
            el.hidden = false;
        });
        document.querySelectorAll('[data-role]').forEach((el) => {
            el.hidden = !el.dataset.role.split(' ').some((r) => user.roles.includes(r));
        });
    })
    .catch(() => {
        // La page affiche sa propre erreur ; un 401 a déjà renvoyé vers la connexion
    });
