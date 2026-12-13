import '../css/app.css';

import { createIcons, icons } from 'lucide';

const iconOptions = {
    icons,
    attrs: {
        'stroke-width': 1.8,
    },
};

createIcons(iconOptions);

// =========================================
// SIDEBAR
// =========================================

const sidebar = document.querySelector('[data-sidebar]');
const overlay = document.querySelector('[data-sidebar-overlay]');
const openButton = document.querySelector('[data-sidebar-open]');
const closeButton = document.querySelector('[data-sidebar-close]');

function openSidebar() {
    sidebar?.classList.add('is-open');
    overlay?.classList.add('is-visible');
    document.body.classList.add('sidebar-open');
}

function closeSidebar() {
    sidebar?.classList.remove('is-open');
    overlay?.classList.remove('is-visible');
    document.body.classList.remove('sidebar-open');
}

openButton?.addEventListener('click', openSidebar);
closeButton?.addEventListener('click', closeSidebar);
overlay?.addEventListener('click', closeSidebar);

// =========================================
// GLOBAL TOAST NOTIFICATION
// =========================================

const toastContainer = document.querySelector('[data-toast-container]');

const toastDurations = {
    success: 3000,
    error: 6000,
    warning: 5000,
    info: 4000,
};

const toastLabels = {
    success: 'Berhasil',
    error: 'Gagal',
    warning: 'Perhatian',
    info: 'Informasi',
};

function showToast(message, type = 'success', duration = null) {
    if (!toastContainer || !message) return;

    const safeType = Object.hasOwn(toastDurations, type)
        ? type
        : 'info';

    const timeout = duration ?? toastDurations[safeType];

    const toast = document.createElement('div');

    toast.className = `toast toast-${safeType}`;
    toast.setAttribute(
        'role',
        safeType === 'error' ? 'alert' : 'status'
    );

    const content = document.createElement('div');
    content.className = 'toast-content';

    const indicator = document.createElement('span');
    indicator.className = 'toast-indicator';

    const textWrapper = document.createElement('div');
    textWrapper.className = 'toast-text';

    const title = document.createElement('strong');
    title.textContent = toastLabels[safeType];

    const description = document.createElement('p');
    description.textContent = message;

    textWrapper.append(title, description);
    content.append(indicator, textWrapper);

    const toastCloseButton = document.createElement('button');
    toastCloseButton.type = 'button';
    toastCloseButton.className = 'toast-close';
    toastCloseButton.setAttribute('aria-label', 'Tutup notifikasi');
    toastCloseButton.textContent = '×';

    toast.append(content, toastCloseButton);
    toastContainer.append(toast);

    requestAnimationFrame(() => {
        toast.classList.add('is-visible');
    });

    let timer = null;
    let removed = false;

    function removeToast() {
        if (removed) return;

        removed = true;

        if (timer) {
            window.clearTimeout(timer);
        }

        toast.classList.remove('is-visible');
        toast.classList.add('is-hiding');

        window.setTimeout(() => {
            toast.remove();
        }, 250);
    }

    toastCloseButton.addEventListener('click', removeToast);

    if (timeout > 0) {
        timer = window.setTimeout(removeToast, timeout);
    }
}

window.OctagonToast = {
    show: showToast,
};

// Tampilkan flash message dari Laravel.
document.querySelectorAll('[data-toast-flash]').forEach((item) => {
    showToast(item.dataset.message, item.dataset.type);
    item.remove();
});

// =========================================
// COMING SOON
// =========================================

document.querySelectorAll('[data-coming-soon]').forEach((link) => {
    link.addEventListener('click', (event) => {
        event.preventDefault();

        const moduleName = link.dataset.module || 'Modul ini';

        showToast(
            `${moduleName} sedang dalam tahap pengembangan.`,
            'info'
        );

        closeSidebar();
    });
});

// =========================================
// GLOBAL CONFIRMATION MODAL
// =========================================

const confirmModal = document.querySelector('[data-confirm-modal]');
const confirmTitle = document.querySelector('#confirm-title');
const confirmMessage = document.querySelector('[data-confirm-message]');
const confirmAccept = document.querySelector('[data-confirm-accept]');

const defaultConfirmTitle = 'Konfirmasi Tindakan';
const defaultConfirmButton = 'Ya, Lanjutkan';

let pendingConfirmForm = null;
let pendingSubmitter = null;
let previousFocus = null;

const approvedForms = new WeakSet();

function openConfirmModal(form, submitter) {
    if (
        !confirmModal ||
        !confirmMessage ||
        !confirmAccept
    ) {
        return false;
    }

    pendingConfirmForm = form;
    pendingSubmitter = submitter;
    previousFocus = document.activeElement;

    confirmTitle.textContent =
        form.dataset.confirmTitle || defaultConfirmTitle;

    confirmMessage.textContent =
        form.dataset.confirm || 'Apakah kamu yakin ingin melanjutkan?';

    confirmAccept.textContent =
        form.dataset.confirmButton || defaultConfirmButton;

    // Menyediakan informasi tipe konfirmasi untuk styling CSS.
    confirmModal.dataset.confirmType =
        form.dataset.confirmType || 'default';

    confirmModal.classList.add('is-visible');
    confirmModal.setAttribute('aria-hidden', 'false');

    confirmAccept.focus();

    return true;
}

function closeConfirmModal() {
    if (!confirmModal) return;

    confirmModal.classList.remove('is-visible');
    confirmModal.setAttribute('aria-hidden', 'true');

    confirmModal.dataset.confirmType = 'default';

    pendingConfirmForm = null;
    pendingSubmitter = null;

    if (previousFocus instanceof HTMLElement) {
        previousFocus.focus();
    }

    previousFocus = null;
}

// Tangkap submit form yang memiliki data-confirm.
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement)) return;

    // Form yang sudah dikonfirmasi boleh diteruskan.
    if (approvedForms.has(form)) {
        approvedForms.delete(form);
        return;
    }

    if (!form.hasAttribute('data-confirm')) return;

    // Jika modal tidak tersedia, jangan menghalangi pengiriman form.
    if (!confirmModal || !confirmMessage || !confirmAccept) return;

    event.preventDefault();

    openConfirmModal(form, event.submitter);
}, true);

// Tombol Batal dan backdrop.
document.querySelectorAll('[data-confirm-cancel]').forEach((button) => {
    button.addEventListener('click', closeConfirmModal);
});

// Tombol konfirmasi.
confirmAccept?.addEventListener('click', () => {
    if (!pendingConfirmForm) return;

    const form = pendingConfirmForm;
    const submitter = pendingSubmitter;

    closeConfirmModal();

    approvedForms.add(form);

    if (submitter instanceof HTMLElement && submitter.form === form) {
        form.requestSubmit(submitter);
    } else {
        form.requestSubmit();
    }
});

// =========================================
// GLOBAL KEYBOARD
// =========================================

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        if (confirmModal?.classList.contains('is-visible')) {
            closeConfirmModal();
            return;
        }

        closeSidebar();
    }
});
