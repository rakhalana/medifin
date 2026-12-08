const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(',');

/**
 * Return visible focusable elements inside a container.
 *
 * @param {HTMLElement | null} container
 * @returns {HTMLElement[]}
 */
export function getFocusableElements(container) {
    if (!container) {
        return [];
    }

    return Array.from(container.querySelectorAll(FOCUSABLE_SELECTOR)).filter(
        (el) => el.offsetParent !== null && getComputedStyle(el).visibility !== 'hidden',
    );
}

/**
 * Keep Tab focus cycling inside an open dialog or drawer container.
 *
 * @param {HTMLElement | null} container
 * @param {KeyboardEvent} event
 */
export function trapFocusKeydown(container, event) {
    if (event.key !== 'Tab' || !container) {
        return;
    }

    const items = getFocusableElements(container);
    if (items.length === 0) {
        event.preventDefault();
        return;
    }

    const first = items[0];
    const last = items[items.length - 1];

    if (event.shiftKey) {
        if (document.activeElement === first || !container.contains(document.activeElement)) {
            event.preventDefault();
            last.focus();
        }
    } else if (document.activeElement === last || !container.contains(document.activeElement)) {
        event.preventDefault();
        first.focus();
    }
}

/**
 * Focus the first focusable element inside a container.
 *
 * @param {HTMLElement | null} container
 */
export function focusFirst(container) {
    const items = getFocusableElements(container);
    if (items.length > 0) {
        items[0].focus();
    }
}
