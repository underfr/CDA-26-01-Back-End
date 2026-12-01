/*
 * Page d'accueil : vérifie que l'API répond, via le client centralisé.
 * Le HTML des trois états (chargement / succès / erreur) est dans le template Twig ;
 * ici on ne fait que basculer entre eux et remplir le texte.
 */
import { api, ApiError } from './api.js';

const card = document.querySelector('[data-api-status]');

if (card) {
    checkApi(card);
}

async function checkApi(card) {
    const show = (state) => {
        card.querySelectorAll('[data-state]').forEach((el) => {
            el.hidden = el.dataset.state !== state;
        });
    };

    try {
        // GET /api : point d'entrée d'API Platform, liste les ressources exposées
        const entrypoint = await api.get('');

        const resources = Object.keys(entrypoint).filter((key) => !key.startsWith('@'));
        const list = card.querySelector('[data-resources]');
        list.replaceChildren();

        if (resources.length === 0) {
            const item = document.createElement('li');
            item.className = 'text-base-content/60';
            item.textContent = 'Aucune ressource exposée pour le moment.';
            list.append(item);
        }

        for (const name of resources) {
            const item = document.createElement('li');
            const code = document.createElement('code');
            code.textContent = entrypoint[name];
            item.append(`${name} → `, code);
            list.append(item);
        }

        show('success');
    } catch (error) {
        card.querySelector('[data-error-message]').textContent =
            error instanceof ApiError ? `${error.status} — ${error.message}` : 'API injoignable.';
        show('error');
    }
}
