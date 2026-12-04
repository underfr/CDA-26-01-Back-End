/*
 * Point d'entrée JavaScript chargé sur toutes les pages (voir base.html.twig).
 * Le CSS est importé ici pour qu'AssetMapper l'ajoute automatiquement à la page.
 * Remplit le header avec l'utilisateur connecté et branche le bouton de déconnexion.
 */
import './styles/app.css';
import { currentUser, logout } from './auth.js';
import { roleLabel } from './ui.js';

document.querySelector('[data-logout]')?.addEventListener('click', logout);

currentUser()
    .then((user) => {
        const name = document.querySelector('[data-user-name]');
        if (!user || !name) {
            return;
        }

        name.textContent = `${user.firstName} ${user.lastName}`;
        document.querySelector('[data-user-role]').textContent = roleLabel(user.roles);
        document.querySelectorAll('[data-user-only]').forEach((el) => {
            el.hidden = false;
        });
        document.querySelectorAll('[data-role]').forEach((el) => {
            el.hidden = !el.dataset.role.split(' ').some((r) => user.roles.includes(r));
        });
        // Et l'inverse : caché pour ce rôle (« Mes demandes » pour l'administrateur)
        document.querySelectorAll('[data-hide-role]').forEach((el) => {
            el.hidden = user.roles.includes(el.dataset.hideRole);
        });
    })
    .catch(() => {
        // La page affiche sa propre erreur ; un 401 a déjà renvoyé vers la connexion
    });
