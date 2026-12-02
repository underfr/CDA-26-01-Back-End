/*
 * Page « Mes demandes » (FRONT-3) : poser une demande, suivre son statut, l'annuler.
 */
import { api } from './api.js';
import { requireUser } from './auth.js';
import { errorMessage, showState } from './ui.js';

const STATUSES = {
    PENDING: { label: 'En attente', badge: 'badge-warning' },
    APPROVED: { label: 'Validée', badge: 'badge-success' },
    REJECTED: { label: 'Refusée', badge: 'badge-error' },
    CANCELLED: { label: 'Annulée', badge: 'badge-neutral' },
};

const page = document.querySelector('[data-home]');
const form = page.querySelector('[data-request-form]');
const formError = form.querySelector('[data-form-error]');
const formSuccess = form.querySelector('[data-form-success]');
const list = page.querySelector('[data-request-list]');
const rowTemplate = page.querySelector('[data-request-row]');
const dialog = page.querySelector('[data-cancel-dialog]');
const cancelError = dialog.querySelector('[data-cancel-error]');

let user = null;
const typeLabels = {}; // IRI du type → libellé : la demande ne contient que l'IRI
let toCancel = null;

// "2026-12-07" → "07/12/2026", sans passer par Date qui peut décaler d'un jour selon le fuseau
const frenchDate = (date) => date.split('-').reverse().join('/');

init();

async function init() {
    try {
        user = await requireUser();
        if (!user) {
            return; // redirigé vers la connexion
        }
        if (user.roles.includes('ROLE_ADMIN')) {
            showState(page, 'admin');
            return;
        }

        if (user.managerName) {
            page.querySelector('[data-manager-name]').textContent = user.managerName;
            page.querySelector('[data-manager]').hidden = false;
        }

        const types = await api.get('/absence_types');
        for (const type of types.member) {
            typeLabels[type['@id']] = type.label;
            if (type.active) {
                form.absenceType.add(new Option(type.label, type['@id'])); // types désactivés : plus proposés
            }
        }

        // Pas de date passée (le serveur vérifie aussi) ; "en-CA" donne le format AAAA-MM-JJ
        form.startDate.min = new Date().toLocaleDateString('en-CA');

        await loadRequests();
        showState(page, 'ready');
    } catch (error) {
        page.querySelector('[data-error-message]').textContent = errorMessage(error);
        showState(page, 'error');
    }
}

async function loadRequests() {
    const requests = await api.get(`/absences?employee=${user.id}`);
    list.replaceChildren(...requests.member.map(renderRow));
    page.querySelector('[data-empty]').hidden = requests.member.length > 0;
}

function renderRow(request) {
    const row = rowTemplate.content.firstElementChild.cloneNode(true);
    const status = STATUSES[request.status];

    row.querySelector('[data-type]').textContent = typeLabels[request.absenceType] ?? '—';
    row.querySelector('[data-start]').textContent = frenchDate(request.startDate);
    row.querySelector('[data-end]').textContent = frenchDate(request.endDate);
    row.querySelector('[data-days]').textContent = request.daysCount;

    const badge = row.querySelector('[data-status]');
    badge.textContent = status.label;
    badge.classList.add(status.badge);

    // Motif du refus donné par le manager
    if (request.status === 'REJECTED' && request.latestDecision?.comment) {
        const reason = row.querySelector('[data-reason]');
        reason.textContent = request.latestDecision.comment;
        reason.hidden = false;
    }

    // L'auteur ne peut annuler qu'une demande en attente (BR-04)
    if (request.status === 'PENDING') {
        const button = row.querySelector('[data-cancel]');
        button.hidden = false;
        button.addEventListener('click', () => openCancelDialog(request));
    }

    return row;
}

// Une demande d'un seul jour est fréquente : la date de fin suit la date de début
form.startDate.addEventListener('change', () => {
    form.endDate.min = form.startDate.value;
    if (!form.endDate.value || form.endDate.value < form.startDate.value) {
        form.endDate.value = form.startDate.value;
    }
});

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearFormErrors();
    formSuccess.hidden = true;

    if (!form.reportValidity()) {
        return;
    }

    setFormLoading(true);
    try {
        await api.post('/absences', {
            absenceType: form.absenceType.value,
            startDate: form.startDate.value,
            endDate: form.endDate.value,
            comment: form.comment.value.trim() || null,
        });
        form.reset();
        formSuccess.hidden = false;
        await loadRequests();
    } catch (error) {
        showFormErrors(error);
    } finally {
        setFormLoading(false);
    }
});

function setFormLoading(loading) {
    form.querySelector('button[type="submit"]').disabled = loading;
    form.querySelector('[data-form-loading]').hidden = !loading;
}

function clearFormErrors() {
    formError.hidden = true;
    form.querySelectorAll('[data-field-error]').forEach((el) => {
        el.hidden = true;
    });
}

// 422 : chaque erreur de validation sous son champ ; une règle métier (sans champ) en haut du formulaire
function showFormErrors(error) {
    const violations = error.data?.violations ?? [];
    const withoutField = [];

    for (const { propertyPath, message } of violations) {
        const slot = form.querySelector(`[data-field-error="${propertyPath}"]`);
        if (slot) {
            slot.textContent = message;
            slot.hidden = false;
        } else {
            withoutField.push(message);
        }
    }

    if (violations.length === 0 || withoutField.length > 0) {
        formError.textContent = withoutField.join(' ') || errorMessage(error);
        formError.hidden = false;
    }
}

function openCancelDialog(request) {
    toCancel = request;
    dialog.querySelector('[data-cancel-summary]').textContent =
        `${typeLabels[request.absenceType]} du ${frenchDate(request.startDate)} au ${frenchDate(request.endDate)}.`;
    cancelError.hidden = true;
    dialog.showModal();
}

dialog.querySelector('[data-cancel-confirm]').addEventListener('click', async (event) => {
    const button = event.currentTarget;
    button.disabled = true;
    try {
        await api.post(`/absences/${toCancel.id}/cancel`);
        dialog.close();
        await loadRequests();
    } catch (error) {
        cancelError.textContent = errorMessage(error);
        cancelError.hidden = false;
    } finally {
        button.disabled = false;
    }
});
