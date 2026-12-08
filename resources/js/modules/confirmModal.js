import { focusFirst, trapFocusKeydown } from './focusTrap';
import { lockBodyScroll, unlockBodyScroll } from './scrollLock';

/**
 * Global accessible confirmation modal controller for destructive or high-risk form actions.
 * Replaces native browser `window.confirm()` dialogs with themed WCAG 2.2 AA dialogs.
 */
export function createConfirmModal(defaults = {}) {
    return {
        open: false,
        title: defaults.title || '',
        message: defaults.message || '',
        confirmLabel: defaults.confirmLabel || '',
        cancelLabel: defaults.cancelLabel || '',
        variant: 'danger',
        action: 'submit',
        pendingForm: null,
        lastFocused: null,

        show(detail = {}) {
            this.pendingForm = detail.form || null;
            this.action = detail.action === 'reset' ? 'reset' : 'submit';
            this.title = detail.title || defaults.title || '';
            this.message = detail.message || defaults.message || '';
            this.confirmLabel = detail.confirmLabel || defaults.confirmLabel || '';
            this.cancelLabel = detail.cancelLabel || defaults.cancelLabel || '';
            this.variant = detail.variant || 'danger';
            this.lastFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null;
            if (!this.open) {
                lockBodyScroll();
            }
            this.open = true;

            this.$nextTick(() => {
                focusFirst(this.$refs.dialog);
            });
        },

        cancel() {
            if (this.open) {
                unlockBodyScroll();
            }
            this.open = false;
            this.pendingForm = null;
            this.$nextTick(() => {
                this.lastFocused?.focus();
            });
        },

        confirm() {
            const form = this.pendingForm;
            const action = this.action;
            if (this.open) {
                unlockBodyScroll();
            }
            this.open = false;
            this.pendingForm = null;
            if (action === 'reset' && form && typeof form.reset === 'function') {
                form.reset();
                this.$nextTick(() => {
                    this.lastFocused?.focus();
                });
                return;
            }
            if (form && typeof form.submit === 'function') {
                form.submit();
            }
        },

        handleKeydown(event) {
            if (!this.open) {
                return;
            }
            if (event.key === 'Escape') {
                event.preventDefault();
                this.cancel();
                return;
            }
            trapFocusKeydown(this.$refs.dialog, event);
        },
    };
}
