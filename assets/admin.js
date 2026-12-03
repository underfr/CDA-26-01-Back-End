/*
 * Page « Comptes » (FRONT-5) : l'administrateur crée les comptes, les désactive ou les réactive.
 * Les règles (email unique, mot de passe, manager valide…) sont vérifiées par l'API : on affiche ses erreurs.
 */
import { api } from './api.js';
import { requireUser } from './auth.js';
import { clearFormErrors, errorMessage, roleLabel, showFormErrors, showState } from './ui.js';

const page = document.querySelector('[data-admin]');
const form = page.querySelector('[data-user-form]');
const formSuccess = form.querySelector('[data-form-success]');
const listError = page.querySelector('[data-list-error]');
const list = page.querySelector('[data-user-list]');
const rowTemplate = page.querySelector('[data-user-row]');

let me = null;

const fullName = (account) => `${account.firstName} ${account.lastName}`;

init();

async function init() {
    try {
        me = await requireUser();
        if (!me) {
            return; // redirigé vers la connexion
        }
        // Réservé à l'administrateur (BR-60) ; l'API le vérifie aussi (403)
        if (!me.roles.includes('ROLE_ADMIN')) {
            showState(page, 'forbidden');
            return;
        }

        await loadUsers();
        showState(page, 'ready');
    } catch (error) {
        page.querySelector('[data-error-message]').textContent = errorMessage(error);
        showState(page, 'error');
    }
}

// shortcut: seule la première page de l'API (30 comptes) est lue ; ajouter la pagination si l'entreprise grandit
async function loadUsers() {
    const accounts = (await api.get('/users')).member;
    const names = Object.fromEntries(accounts.map((account) => [account['@id'], fullName(account)]));

    list.replaceChildren(...accounts.map((account) => renderRow(account, names)));

    // Managers proposés : comptes actifs ayant ROLE_MANAGER (BR-66)
    const selected = form.manager.value;
    const managers = accounts.filter((account) => account.isActive && account.roles.includes('ROLE_MANAGER'));
    form.manager.replaceChildren(form.manager.options[0], ...managers.map((m) => new Option(fullName(m), m['@id'])));
    form.manager.value = selected;
}

function renderRow(account, names) {
    const row = rowTemplate.content.firstElementChild.cloneNode(true);

    row.querySelector('[data-name]').textContent = fullName(account);
    row.querySelector('[data-email]').textContent = account.email;
    row.querySelector('[data-account-role]').textContent = roleLabel(account.roles);
    row.querySelector('[data-manager]').textContent = names[account.manager] ?? '—';

    const status = row.querySelector('[data-status]');
    status.textContent = account.isActive ? 'Actif' : 'Désactivé';
    status.classList.add(account.isActive ? 'badge-success' : 'badge-neutral');

    // On désactive au lieu de supprimer (BR-65) ; l'administrateur ne se désactive pas lui-même (AS-11)
    if (account.id !== me.id) {
        const button = row.querySelector('[data-toggle]');
        button.textContent = account.isActive ? 'Désactiver' : 'Réactiver';
        button.hidden = false;
        button.addEventListener('click', () => toggleActive(account, button));
    }

    return row;
}

async function toggleActive(account, button) {
    listError.hidden = true;
    button.disabled = true;
    try {
        await api.patch(`/users/${account.id}`, { isActive: !account.isActive });
        await loadUsers();
    } catch (error) {
        listError.textContent = errorMessage(error);
        listError.hidden = false;
        button.disabled = false;
    }
}

// L'administrateur n'a pas de manager (BR-68)
form.role.addEventListener('change', () => {
    form.manager.disabled = form.role.value === 'ROLE_ADMIN';
    if (form.manager.disabled) {
        form.manager.value = '';
    }
});

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearFormErrors(form);
    formSuccess.hidden = true;

    if (!form.reportValidity()) {
        return;
    }

    setFormLoading(true);
    try {
        const account = await api.post('/users', {
            firstName: form.firstName.value.trim(),
            lastName: form.lastName.value.trim(),
            email: form.email.value.trim(),
            plainPassword: form.plainPassword.value,
            roles: form.role.value ? [form.role.value] : [],
            manager: form.manager.value || null,
        });
        form.reset();
        form.manager.disabled = false;
        formSuccess.textContent = `Compte de ${fullName(account)} créé : connexion avec ${account.email}.`;
        formSuccess.hidden = false;
        await loadUsers();
    } catch (error) {
        showFormErrors(form, error);
    } finally {
        setFormLoading(false);
    }
});

function setFormLoading(loading) {
    form.querySelector('button[type="submit"]').disabled = loading;
    form.querySelector('[data-form-loading]').hidden = !loading;
}
