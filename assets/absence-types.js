/*
 * Page « Types d'absence » (FRONT-6) : les RH créent les types, les modifient, les désactivent ou les réactivent.
 * Les règles (code unique en majuscules, libellé obligatoire…) sont vérifiées par l'API : on affiche ses erreurs.
 */
import { api } from './api.js';
import { requireUser } from './auth.js';
import { clearFormErrors, errorMessage, showFormErrors, showState } from './ui.js';

const page = document.querySelector('[data-absence-types]');
const form = page.querySelector('[data-type-form]');
const formSuccess = form.querySelector('[data-form-success]');
const listError = page.querySelector('[data-list-error]');
const list = page.querySelector('[data-type-list]');
const rowTemplate = page.querySelector('[data-type-row]');
const dialog = page.querySelector('[data-edit-dialog]');
const editForm = dialog.querySelector('[data-edit-form]');

let editing = null; // type en cours de modification

init();

async function init() {
    try {
        const user = await requireUser();
        if (!user) {
            return; // redirigé vers la connexion
        }
        // Réservé aux RH (BR-70) ; l'API le vérifie aussi (403)
        if (!user.roles.includes('ROLE_HR')) {
            showState(page, 'forbidden');
            return;
        }

        await loadTypes();
        showState(page, 'ready');
    } catch (error) {
        page.querySelector('[data-error-message]').textContent = errorMessage(error);
        showState(page, 'error');
    }
}

// Tous les types, désactivés compris. shortcut: seule la première page de l'API (30 types) est lue
async function loadTypes() {
    const types = (await api.get('/absence_types')).member;
    list.replaceChildren(...types.map(renderRow));
}

function renderRow(type) {
    const row = rowTemplate.content.firstElementChild.cloneNode(true);

    row.querySelector('[data-label]').textContent = type.label;
    row.querySelector('[data-code]').textContent = type.code;
    row.querySelector('[data-deducts]').textContent = type.deductsFromBalance ? 'Oui' : 'Non';

    const status = row.querySelector('[data-status]');
    status.textContent = type.isActive ? 'Actif' : 'Désactivé';
    status.classList.add(type.isActive ? 'badge-success' : 'badge-neutral');

    row.querySelector('[data-edit]').addEventListener('click', () => openEditDialog(type));

    // On désactive au lieu de supprimer (BR-72) : le type n'est plus proposé pour une nouvelle demande (BR-73)
    const toggle = row.querySelector('[data-toggle]');
    toggle.textContent = type.isActive ? 'Désactiver' : 'Réactiver';
    toggle.addEventListener('click', () => toggleActive(type, toggle));

    return row;
}

async function toggleActive(type, button) {
    listError.hidden = true;
    button.disabled = true;
    try {
        await api.patch(`/absence_types/${type.id}`, { isActive: !type.isActive });
        await loadTypes();
    } catch (error) {
        listError.textContent = errorMessage(error);
        listError.hidden = false;
        button.disabled = false;
    }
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
        const type = await api.post('/absence_types', {
            code: form.code.value.trim(),
            label: form.label.value.trim(),
            deductsFromBalance: form.deductsFromBalance.checked,
        });
        form.reset();
        formSuccess.textContent = `Type « ${type.label} » créé.`;
        formSuccess.hidden = false;
        await loadTypes();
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

function openEditDialog(type) {
    editing = type;
    clearFormErrors(editForm);
    editForm.querySelector('[data-edit-code]').textContent = type.code;
    editForm.label.value = type.label;
    editForm.deductsFromBalance.checked = type.deductsFromBalance;
    dialog.showModal();
}

dialog.querySelector('[data-edit-close]').addEventListener('click', () => dialog.close());

editForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearFormErrors(editForm);

    if (!editForm.reportValidity()) {
        return;
    }

    const button = editForm.querySelector('button[type="submit"]');
    button.disabled = true;
    try {
        await api.patch(`/absence_types/${editing.id}`, {
            label: editForm.label.value.trim(),
            deductsFromBalance: editForm.deductsFromBalance.checked,
        });
        dialog.close();
        await loadTypes();
    } catch (error) {
        showFormErrors(editForm, error);
    } finally {
        button.disabled = false;
    }
});
