const toggle = document.querySelector('.menu-toggle');
const overlay = document.querySelector('.nav-overlay');
const primaryNavigation = document.querySelector('#primary-navigation');

function setMenu(open) {
    document.body.classList.toggle('menu-open', open);
    toggle?.setAttribute('aria-expanded', String(open));
}

toggle?.addEventListener('click', () => setMenu(!document.body.classList.contains('menu-open')));
overlay?.addEventListener('click', () => setMenu(false));
primaryNavigation?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setMenu(false)));
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        setMenu(false);
        document.querySelectorAll('.nav-more[open]').forEach((menu) => menu.removeAttribute('open'));
    }
});

document.addEventListener('click', (event) => {
    document.querySelectorAll('.nav-more[open]').forEach((menu) => {
        if (!menu.contains(event.target)) menu.removeAttribute('open');
    });
});

const logoInput = document.querySelector('#logo');
logoInput?.addEventListener('change', () => {
    const file = logoInput.files?.[0];
    if (!file) return;

    const current = document.querySelector('.logo-preview, .logo-placeholder');
    const preview = document.createElement('img');
    preview.className = 'logo-preview';
    preview.alt = 'Vista previa del logo seleccionado';
    preview.src = URL.createObjectURL(file);
    preview.addEventListener('load', () => URL.revokeObjectURL(preview.src), { once: true });
    current?.replaceWith(preview);
});

const roleSelect = document.querySelector('#is_admin');
const officeSelect = document.querySelector('#office_id');
const rolesSelect = document.querySelector('#roles');
function syncOfficeRequirement() {
    if (!roleSelect || !officeSelect) return;
    const required = roleSelect.value === '0';
    officeSelect.setAttribute('aria-required', String(required));
    if (rolesSelect) {
        rolesSelect.setAttribute('aria-required', String(required));
    }
}
roleSelect?.addEventListener('change', syncOfficeRequirement);
syncOfficeRequirement();

const documentType = document.querySelector('#document_type_id');
const ownCiteField = document.querySelector('#own-cite-field');
const ownCiteInput = document.querySelector('#own_cite');
const citePreview = document.querySelector('#generated-cite');
function syncDocumentType() {
    if (!documentType || !ownCiteField || !ownCiteInput || !citePreview) return;
    const option = documentType.selectedOptions[0];
    const usesOwnCite = option?.dataset.ownCite === '1';
    ownCiteField.hidden = !usesOwnCite;
    citePreview.textContent = option?.value ? (usesOwnCite ? 'Se conservará el CITE ingresado' : `Ejemplo: ${option.dataset.preview}`) : 'Se asignará al guardar';
}
documentType?.addEventListener('change', syncDocumentType);
syncDocumentType();

const referenceInput = document.querySelector('#reference');
const referenceCount = document.querySelector('#reference-count');
function countReference() { if (referenceCount && referenceInput) referenceCount.textContent = String(referenceInput.value.length); }
referenceInput?.addEventListener('input', countReference);
countReference();

const digitalFile = document.querySelector('#digital_file');
digitalFile?.addEventListener('change', () => {
    const label = document.querySelector('#digital-file-name');
    const file = digitalFile.files?.[0];
    if (label) label.textContent = file ? `${file.name} · ${(file.size / 1024 / 1024).toFixed(1)} MB` : 'Máximo 15 MB';
});

const recipientSelect = document.querySelector('#recipient_user_id');
const recipientJobTitle = document.querySelector('#recipient_job_title_display');
function syncRecipientJobTitle() {
    if (recipientJobTitle) recipientJobTitle.value = recipientSelect?.selectedOptions[0]?.dataset.jobTitle || '';
}
recipientSelect?.addEventListener('change', syncRecipientJobTitle);
syncRecipientJobTitle();

function bindWorkerCargo(selectId, cargoId) {
    const select = document.querySelector(selectId);
    const cargo = document.querySelector(cargoId);
    const sync = () => { if (cargo) cargo.value = select?.selectedOptions[0]?.dataset.jobTitle || ''; };
    select?.addEventListener('change', sync);
    sync();
}
bindWorkerCargo('#via_user_id', '#via_job_title_display');
bindWorkerCargo('#via2_user_id', '#via2_job_title_display');

const addSecondVia = document.querySelector('#add-second-via');
const secondViaFields = document.querySelectorAll('.second-via-field');
addSecondVia?.addEventListener('click', () => {
    const opening = addSecondVia.getAttribute('aria-expanded') !== 'true';
    addSecondVia.setAttribute('aria-expanded', String(opening));
    addSecondVia.querySelector('[data-via-label]').textContent = opening ? 'Quitar segunda vía' : 'Agregar otra vía';
    secondViaFields.forEach((field) => { field.hidden = !opening; });
    if (!opening) {
        const select = document.querySelector('#via2_user_id');
        if (select) { select.value = ''; select.dispatchEvent(new Event('change')); }
    } else document.querySelector('#via2_user_id')?.focus();
});

const richEditor = document.querySelector('[data-rich-editor]');
const editorCanvas = richEditor?.querySelector('[data-editor-canvas]');
const editorInput = richEditor?.querySelector('[data-editor-input]');
function syncEditorContent() { if (editorInput && editorCanvas) editorInput.value = editorCanvas.innerHTML; }
richEditor?.querySelectorAll('[data-editor-command]').forEach((button) => {
    button.addEventListener('mousedown', (event) => event.preventDefault());
    button.addEventListener('click', () => { document.execCommand(button.dataset.editorCommand, false); editorCanvas?.focus(); syncEditorContent(); });
});
richEditor?.querySelector('[data-editor-block]')?.addEventListener('change', (event) => {
    document.execCommand('formatBlock', false, event.target.value); editorCanvas?.focus(); syncEditorContent();
});
richEditor?.querySelector('[data-editor-link]')?.addEventListener('click', () => {
    const url = window.prompt('Dirección del enlace (https:// o correo):');
    if (url) document.execCommand('createLink', false, url); editorCanvas?.focus(); syncEditorContent();
});
richEditor?.querySelector('[data-editor-table]')?.addEventListener('click', () => {
    document.execCommand('insertHTML', false, '<table><tbody><tr><th>Encabezado</th><th>Encabezado</th></tr><tr><td>Dato</td><td>Dato</td></tr></tbody></table><p><br></p>');
    editorCanvas?.focus(); syncEditorContent();
});
editorCanvas?.addEventListener('input', syncEditorContent);
document.querySelector('#compose-form')?.addEventListener('submit', syncEditorContent);

const resetPasswordModal = document.querySelector('#reset-password-modal');
const resetPasswordForm = document.querySelector('#reset-password-form');
const resetPasswordUser = document.querySelector('#reset-password-user');
const resetPasswordUserId = document.querySelector('#reset-password-user-id');
document.querySelectorAll('[data-reset-password]').forEach((button) => {
    button.addEventListener('click', () => {
        if (!resetPasswordModal || !resetPasswordForm) return;
        resetPasswordForm.reset();
        resetPasswordForm.action = button.dataset.action;
        if (resetPasswordUser) resetPasswordUser.textContent = button.dataset.userName || 'este usuario';
        if (resetPasswordUserId) resetPasswordUserId.value = button.dataset.userId || '';
        resetPasswordModal.showModal();
        resetPasswordForm.querySelector('input[name="password"]')?.focus();
    });
});
document.querySelectorAll('[data-close-modal]').forEach((button) => button.addEventListener('click', () => resetPasswordModal?.close()));
resetPasswordModal?.addEventListener('click', (event) => {
    if (event.target === resetPasswordModal) resetPasswordModal.close();
});

const derivationForm = document.querySelector('#derivation-form');
const derivationModal = document.querySelector('#derivation-confirm-modal');
const derivationTarget = document.querySelector('#derived_to');
const derivationTargetDetail = document.querySelector('#derivation-target-detail');
const instructions = document.querySelector('#instructions');
const instructionsCount = document.querySelector('#instructions-count');
function syncDerivationTarget() {
    const option = derivationTarget?.selectedOptions[0];
    if (derivationTargetDetail) derivationTargetDetail.textContent = option?.value ? `${option.dataset.jobTitle || 'Sin cargo'} · ${option.dataset.office || 'Sin oficina'}` : 'Seleccione a la persona que recibirá la hoja de ruta.';
}
function syncInstructionsCount() { if (instructionsCount && instructions) instructionsCount.textContent = String(instructions.value.length); }
derivationTarget?.addEventListener('change', syncDerivationTarget);
instructions?.addEventListener('input', syncInstructionsCount);
syncDerivationTarget(); syncInstructionsCount();

document.querySelectorAll('[data-derive-as]').forEach((button) => button.addEventListener('click', () => {
    if (!derivationForm) return;
    const type = button.dataset.deriveAs;
    document.querySelector('#derivation-type').value = type;
    const selectedTarget = derivationTarget.selectedOptions[0];
    document.querySelector('#confirm-derivation-type').textContent = type === 'official' ? 'Derivación oficial' : 'Copia informativa';
    document.querySelector('#confirm-derivation-target').textContent = `${selectedTarget.textContent} · ${selectedTarget.dataset.jobTitle || 'Sin cargo'}`;
    document.querySelector('#confirm-derivation-action').textContent = document.querySelector('#action').value;
    document.querySelector('#confirm-derivation-priority').textContent = document.querySelector('[name="urgent"][type="checkbox"]').checked ? 'Urgente' : 'Normal';
    document.querySelector('#confirm-derivation-due').textContent = document.querySelector('#response_due_at').value || 'Sin fecha máxima';
    document.querySelector('#confirm-derivation-instructions').textContent = instructions.value;
    derivationModal?.showModal();
}));
document.querySelectorAll('[data-close-derivation-modal]').forEach((button) => button.addEventListener('click', () => derivationModal?.close()));
derivationModal?.addEventListener('click', (event) => { if (event.target === derivationModal) derivationModal.close(); });
document.querySelector('#confirm-derivation-submit')?.addEventListener('click', () => {
    document.querySelector('#confirm-derivation-submit').disabled = true;
    derivationForm.requestSubmit();
});
document.querySelector('.derivation-errors')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
