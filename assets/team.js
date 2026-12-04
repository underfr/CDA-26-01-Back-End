/*
 * Page « À valider » (FRONT-4) : le manager (ou les RH) valide ou refuse les demandes en attente.
 */
import { api } from './api.js';
import { requireUser } from './auth.js';
import { errorMessage, frenchDate, showState } from './ui.js';

const DECISIONS = {
    APPROVED: { title: 'Valider la demande', button: 'Valider', color: 'btn-success', comment: 'Commentaire (facultatif)', done: 'validée' },
    REJECTED: { title: 'Refuser la demande', button: 'Refuser', color: 'btn-error', comment: 'Motif du refus (obligatoire)', done: 'refusée' },
};

const page = document.querySelector('[data-team]');
const list = page.querySelector('[data-request-list]');
const rowTemplate = page.querySelector('[data-request-row]');
const success = page.querySelector('[data-decision-success]');
const dialog = page.querySelector('[data-decision-dialog]');
const form = dialog.querySelector('[data-decision-form]');
const decisionError = dialog.querySelector('[data-decision-error]');
const confirmButton = dialog.querySelector('[data-decision-confirm]');

let user = null;
let typeLabels = {}; // IRI du type → libellé
let current = null; // { request, outcome } en cours de décision

init();

async function init() {
    try {
        user = await requireUser();
        if (!user) {
            return; // redirigé vers la connexion
        }
        // Seuls les managers et les RH décident (BR-30 à BR-34) ; l'API le vérifie aussi (403)
        if (!user.roles.includes('ROLE_MANAGER') && !user.roles.includes('ROLE_HR')) {
            showState(page, 'forbidden');
            return;
        }

        const types = await api.get('/absence_types');
        typeLabels = Object.fromEntries(types.member.map((type) => [type['@id'], type.label]));

        await loadRequests();
        showState(page, 'ready');
    } catch (error) {
        page.querySelector('[data-error-message]').textContent = errorMessage(error);
        showState(page, 'error');
    }
}

// Demandes en attente visibles par l'utilisateur (son équipe, ou toutes pour les RH), les plus proches d'abord.
// On retire les siennes : on ne décide jamais sur sa propre demande.
async function loadRequests() {
    const requests = await api.get('/absences?status=PENDING&order[startDate]=asc');
    const toDecide = requests.member.filter((request) => request.employeeId !== user.id);

    list.replaceChildren(...toDecide.map(renderRow));
    page.querySelector('[data-empty]').hidden = toDecide.length > 0;
    page.querySelector('[data-table]').hidden = toDecide.length === 0;
}

function renderRow(request) {
    const row = rowTemplate.content.firstElementChild.cloneNode(true);

    row.querySelector('[data-employee]').textContent = request.employeeName;
    row.querySelector('[data-type]').textContent = typeLabels[request.absenceType] ?? '—';
    row.querySelector('[data-start]').textContent = frenchDate(request.startDate);
    row.querySelector('[data-end]').textContent = frenchDate(request.endDate);
    row.querySelector('[data-days]').textContent = request.daysCount;
    row.querySelector('[data-comment]').textContent = request.comment ?? '';

    row.querySelector('[data-approve]').addEventListener('click', () => openDialog(request, 'APPROVED'));
    row.querySelector('[data-reject]').addEventListener('click', () => openDialog(request, 'REJECTED'));

    return row;
}

function openDialog(request, outcome) {
    const decision = DECISIONS[outcome];
    current = { request, outcome };

    dialog.querySelector('[data-decision-title]').textContent = decision.title;
    dialog.querySelector('[data-decision-summary]').textContent =
        `${request.employeeName} : ${typeLabels[request.absenceType]} du ${frenchDate(request.startDate)} ` +
        `au ${frenchDate(request.endDate)} (${request.daysCount} j).`;
    dialog.querySelector('[data-comment-label]').textContent = decision.comment;

    form.reset();
    form.comment.required = outcome === 'REJECTED'; // commentaire obligatoire pour refuser (BR-37)
    confirmButton.textContent = decision.button;
    confirmButton.classList.remove(...Object.values(DECISIONS).map((d) => d.color));
    confirmButton.classList.add(decision.color);
    decisionError.hidden = true;

    dialog.showModal();
}

dialog.querySelector('[data-decision-close]').addEventListener('click', () => dialog.close());

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!form.reportValidity()) {
        return;
    }

    const { request, outcome } = current;
    decisionError.hidden = true;
    confirmButton.disabled = true;
    try {
        await api.post(`/absences/${request.id}/decision`, {
            outcome,
            comment: form.comment.value.trim() || null,
        });
        dialog.close();
        success.textContent = `Demande de ${request.employeeName} ${DECISIONS[outcome].done}.`;
        success.hidden = false;
        await loadRequests();
    } catch (error) {
        // 403 : plus le droit ; 409 : déjà traitée par quelqu'un d'autre ; 422 : commentaire manquant
        decisionError.textContent = errorMessage(error);
        decisionError.hidden = false;
        if (error.status === 409) {
            await loadRequests(); // la liste n'était plus à jour
        }
    } finally {
        confirmButton.disabled = false;
    }
});
