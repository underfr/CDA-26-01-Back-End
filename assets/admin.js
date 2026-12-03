/*
 * Page « Comptes » (FRONT-5, FRONT-7) : l'administrateur crée, modifie, désactive ou réactive les comptes.
 * Les règles (email unique, mot de passe, manager valide…) sont vérifiées par l'API : on affiche ses erreurs.
 */
import { api } from './api.js';
import { requireUser } from './auth.js';
import { clearFormErrors, errorMessage, roleLabel, showFormErrors, showState } from './ui.js';

const page = document.querySelector('[data-admin]');
const form = page.querySelector('[data-user-form]');
const formSuccess = form.querySelector('[data-form-success]');
const listError = page.querySelector('[data-list-error]');
const listSuccess = page.querySelector('[data-list-success]');
const list = page.querySelector('[data-user-list]');
const rowTemplate = page.querySelector('[data-user-row]');
const dialog = page.querySelector('[data-edit-dialog]');
const editForm = dialog.querySelector('[data-edit-form]');

let me = null;
let accounts = []; // dernière liste chargée
let editing = null; // compte en cours de modification

const fullName = (account) => `${account.firstName} ${account.lastName}`;

// Un seul rôle par compte, comme dans les fixtures : le plus fort ("" = salarié)
const mainRole = (roles) => ['ROLE_ADMIN', 'ROLE_HR', 'ROLE_MANAGER'].find((r) => roles.includes(r)) ?? '';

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
    accounts = (await api.get('/users')).member;
    const names = Object.fromEntries(accounts.map((account) => [account['@id'], fullName(account)]));

    list.replaceChildren(...accounts.map((account) => renderRow(account, names)));

    // On garde le manager déjà choisi dans le formulaire de création, s'il est toujours proposé
    const selected = form.manager.value;
    fillManagers(form.manager);
    form.manager.value = selected;
    if (form.manager.selectedIndex < 0) {
        form.manager.selectedIndex = 0;
    }
}

// Managers proposés : comptes actifs ayant ROLE_MANAGER (BR-66), sauf le compte lui-même (BR-67).
// En modification, le manager actuel reste affiché même s'il ne l'est plus : l'API dira pourquoi il est refusé.
function fillManagers(select, account = null) {
    const managers = accounts.filter((m) => m['@id'] === account?.manager
        || (m.isActive && m.roles.includes('ROLE_MANAGER') && m['@id'] !== account?.['@id']));
    const options = managers.map((m) => new Option(fullName(m) + (m.isActive ? '' : ' (désactivé)'), m['@id']));

    select.replaceChildren(select.options[0], ...options);
}

function renderRow(account, names) {
    const row = rowTemplate.content.firstElementChild.cloneNode(true);

    row.querySelector('[data-name]').textContent = fullName(account);
    row.querySelector('[data-email]').textContent = account.email;
    row.querySelector('[data-account-role]').textContent = roleLabel(account.roles);
    row.querySelector('[data-manager]').textContent = names[account.manager] ?? '—';

    row.querySelector('[data-inactive]').hidden = account.isActive;

    row.querySelector('[data-edit]').addEventListener('click', () => openEditDialog(account));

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
    listSuccess.hidden = true;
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
function syncManager(f) {
    f.manager.disabled = f.role.value === 'ROLE_ADMIN';
    if (f.manager.disabled) {
        f.manager.value = '';
    }
}

form.role.addEventListener('change', () => syncManager(form));
editForm.role.addEventListener('change', () => syncManager(editForm));

// Corps envoyé à l'API, le même pour la création et la modification ; un mot de passe vide n'est pas envoyé
function accountData(f) {
    const data = {
        firstName: f.firstName.value.trim(),
        lastName: f.lastName.value.trim(),
        email: f.email.value.trim(),
        roles: f.role.value ? [f.role.value] : [],
        manager: f.manager.value || null,
    };
    if (f.plainPassword.value) {
        data.plainPassword = f.plainPassword.value;
    }

    return data;
}

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearFormErrors(form);
    formSuccess.hidden = true;

    if (!form.reportValidity()) {
        return;
    }

    setFormLoading(true);
    try {
        const account = await api.post('/users', accountData(form));
        form.reset();
        syncManager(form);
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

function openEditDialog(account) {
    const own = account.id === me.id;
    editing = account;
    clearFormErrors(editForm);

    dialog.querySelector('[data-edit-name]').textContent = fullName(account);
    editForm.firstName.value = account.firstName;
    editForm.lastName.value = account.lastName;
    editForm.email.value = account.email;
    editForm.plainPassword.value = '';
    editForm.role.value = mainRole(account.roles);
    fillManagers(editForm.manager, account);
    editForm.manager.value = account.manager ?? '';
    syncManager(editForm);

    // Sur son propre compte : pas de changement de rôle (AS-11), ni d'email, qui identifie son jeton de connexion
    editForm.role.disabled = own;
    editForm.email.disabled = own;

    dialog.showModal();
}

dialog.querySelector('[data-edit-close]').addEventListener('click', () => dialog.close());

editForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearFormErrors(editForm);

    if (!editForm.reportValidity()) {
        return;
    }

    // Un manager qui a encore une équipe garde son rôle : AbsenceVoter ne vérifie pas ROLE_MANAGER,
    // il pourrait donc toujours valider les demandes de cette équipe
    const team = accounts.filter((account) => account.manager === editing['@id']);
    if (editing.roles.includes('ROLE_MANAGER') && editForm.role.value !== 'ROLE_MANAGER' && team.length > 0) {
        const slot = editForm.querySelector('[data-field-error="roles"]');
        slot.textContent = `Réaffectez d'abord son équipe (${team.map(fullName).join(', ')}).`;
        slot.hidden = false;
        return;
    }

    const button = editForm.querySelector('button[type="submit"]');
    button.disabled = true;
    try {
        const account = await api.patch(`/users/${editing.id}`, accountData(editForm));
        dialog.close();
        listError.hidden = true;
        listSuccess.textContent = `Compte de ${fullName(account)} modifié.`;
        listSuccess.hidden = false;
        await loadUsers();
    } catch (error) {
        showFormErrors(editForm, error);
    } finally {
        button.disabled = false;
    }
});
