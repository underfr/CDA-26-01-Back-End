/*
 * Client HTTP centralisé : toutes les pages passent par ce module pour parler à l'API.
 *
 * - URL relative ("/api/...") : la page et l'API ont la même origine, donc pas de CORS.
 * - Headers JSON-LD attendus par API Platform.
 * - Token JWT ajouté automatiquement quand il existe (sera rempli par la page de login).
 * - Erreurs HTTP transformées en ApiError : fetch() ne rejette pas sur un 4xx/5xx.
 */

const API_PREFIX = '/api';
const TOKEN_KEY = 'api_token';
export const LOGIN_URL = '/login';

const JSON_LD = 'application/ld+json';
// API Platform attend ce Content-Type pour les PATCH (ex. valider/refuser une absence).
const MERGE_PATCH = 'application/merge-patch+json';

export class ApiError extends Error {
    constructor(status, data) {
        super(data?.detail ?? data?.message ?? `Erreur API (${status})`);
        this.name = 'ApiError';
        this.status = status;
        this.data = data;
    }
}

export function getToken() {
    try {
        return localStorage.getItem(TOKEN_KEY);
    } catch {
        return null;
    }
}

export function setToken(token) {
    try {
        if (token) {
            localStorage.setItem(TOKEN_KEY, token);
        } else {
            localStorage.removeItem(TOKEN_KEY);
        }
    } catch {
        // stockage indisponible (navigation privée stricte…) : on ignore
    }
}

export async function apiFetch(path = '', { method = 'GET', body, headers = {} } = {}) {
    method = method.toUpperCase();

    const finalHeaders = { Accept: JSON_LD, ...headers };

    if (body !== undefined) {
        finalHeaders['Content-Type'] = method === 'PATCH' ? MERGE_PATCH : JSON_LD;
    }

    const token = getToken();
    if (token) {
        finalHeaders.Authorization = `Bearer ${token}`;
    }

    const response = await fetch(API_PREFIX + path, {
        method,
        headers: finalHeaders,
        body: body !== undefined ? JSON.stringify(body) : undefined,
    });

    // 204 No Content (ex. DELETE) : pas de corps à lire
    const data = response.status === 204 ? null : await response.json().catch(() => null);

    if (!response.ok) {
        // Token expiré ou invalide. Sur /login, un 401 veut seulement dire « mauvais identifiants ».
        if (response.status === 401 && path !== '/login') {
            setToken(null);
            window.location.assign(`${LOGIN_URL}?expired=1`);
        }

        throw new ApiError(response.status, data);
    }

    return data;
}

// Raccourcis pour les pages
export const api = {
    get: (path) => apiFetch(path),
    post: (path, body) => apiFetch(path, { method: 'POST', body }),
    patch: (path, body) => apiFetch(path, { method: 'PATCH', body }),
    delete: (path) => apiFetch(path, { method: 'DELETE' }),
};
