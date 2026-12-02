/*
 * Connexion, déconnexion et utilisateur connecté (FRONT-2).
 * Le token JWT est gardé dans le localStorage par api.js ; le profil vient de GET /api/me.
 */
import { api, getToken, setToken, LOGIN_URL } from './api.js';

export const HOME_URL = '/';

let userPromise = null;

export async function login(email, password) {
    const { token } = await api.post('/login', { email, password });
    setToken(token);
}

export function logout() {
    setToken(null);
    window.location.assign(LOGIN_URL);
}

// Profil de l'utilisateur connecté, chargé une seule fois par page ; null sans token
export function currentUser() {
    if (!getToken()) {
        return Promise.resolve(null);
    }
    userPromise ??= api.get('/me');

    return userPromise;
}

// Pour les pages réservées aux utilisateurs connectés : sans token, retour à la connexion
export async function requireUser() {
    const user = await currentUser();
    if (!user) {
        window.location.assign(LOGIN_URL);
    }

    return user;
}
