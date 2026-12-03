/*
 * Page de connexion (FRONT-2) : POST /api/login, garde le token, puis va à l'accueil.
 */
import { ApiError, getToken } from './api.js';
import { login, HOME_URL } from './auth.js';

// Messages de l'API (en anglais) traduits pour l'utilisateur
const LOGIN_ERRORS = {
    'Invalid credentials.': 'Email ou mot de passe incorrect.',
    'This account is deactivated.': 'Ce compte est désactivé.',
};

const form = document.querySelector('[data-login-form]');
const errorAlert = document.querySelector('[data-login-error]');
const loading = document.querySelector('[data-login-loading]');
const submit = form.querySelector('button[type="submit"]');

function showError(message) {
    errorAlert.textContent = message;
    errorAlert.hidden = false;
}

if (getToken()) {
    window.location.assign(HOME_URL); // déjà connecté
}

if (new URLSearchParams(window.location.search).has('expired')) {
    showError('Votre session a expiré, reconnectez-vous.');
}

form.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (!form.reportValidity()) {
        return;
    }

    errorAlert.hidden = true;
    submit.disabled = true;
    loading.hidden = false;

    try {
        await login(form.email.value.trim(), form.password.value);
        window.location.assign(HOME_URL);
    } catch (error) {
        showError(
            error instanceof ApiError && error.status === 401
                ? LOGIN_ERRORS[error.message] ?? error.message
                : 'Connexion impossible, réessayez plus tard.',
        );
        submit.disabled = false;
        loading.hidden = true;
    }
});
