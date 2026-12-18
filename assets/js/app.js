'use strict';

/**
 * Opens the edit modal and invokes the page-specific populate callback if provided.
 */
function showEditModal(modalId = 'edit-modal') {
    const modal = document.getElementById(modalId);
    const overlay = document.getElementById('modal-overlay');
    if (modal && overlay) {
        modal.classList.add('active');
        overlay.classList.add('active');
    }
}

/**
 * Closes any active edit modal and overlay.
 */
function closeEditModal(modalId = 'edit-modal') {
    const modal = document.getElementById(modalId);
    const overlay = document.getElementById('modal-overlay');
    if (modal) {
        modal.classList.remove('active');
    }
    if (overlay) {
        overlay.classList.remove('active');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const overlay = document.getElementById('modal-overlay');
    if (overlay) {
        overlay.addEventListener('click', () => closeEditModal());
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeEditModal();
        }
    });

    document.querySelectorAll('[data-edit-record]').forEach((button) => {
        button.addEventListener('click', () => {
            const raw = button.getAttribute('data-edit-record');
            if (!raw || typeof window.populateEditModal !== 'function') {
                return;
            }
            try {
                const record = JSON.parse(raw);
                window.populateEditModal(record);
                showEditModal();
            } catch (err) {
                console.error('Failed to parse edit record:', err);
            }
        });
    });
});
