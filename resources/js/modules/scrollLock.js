/**
 * Coordinate body scroll lock safely across overlapping drawers and modals.
 */
let activeOverlays = 0;

export function lockBodyScroll() {
    activeOverlays += 1;
    document.body.classList.add('is-overlay-open');
}

export function unlockBodyScroll() {
    activeOverlays = Math.max(0, activeOverlays - 1);
    if (activeOverlays === 0) {
        document.body.classList.remove('is-overlay-open');
    }
}
