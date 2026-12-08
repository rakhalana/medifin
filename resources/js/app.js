import Alpine from 'alpinejs';
import { createAiChatbot } from './modules/chatbot';
import { createConfirmModal } from './modules/confirmModal';
import { focusFirst, trapFocusKeydown } from './modules/focusTrap';
import { createIdleGuard } from './modules/idleTimer';
import { lockBodyScroll, unlockBodyScroll } from './modules/scrollLock';
import { getActiveTheme, toggleTheme } from './modules/theme';

Alpine.data('themeToggle', () => ({
    theme: getActiveTheme(),
    init() {
        window.addEventListener('medifin-theme-changed', (e) => {
            if (e.detail?.theme) {
                this.theme = e.detail.theme;
            }
        });
    },
    toggle() {
        this.theme = toggleTheme();
        window.dispatchEvent(new CustomEvent('medifin-theme-changed', { detail: { theme: this.theme } }));
    },
}));

Alpine.data('responsiveDrawer', (breakpointPx = 1024) => ({
    open: false,
    isDesktop: window.matchMedia(`(min-width: ${breakpointPx}px)`).matches,
    lastFocused: null,

    init() {
        const mq = window.matchMedia(`(min-width: ${breakpointPx}px)`);
        const sync = (e) => {
            this.isDesktop = e.matches;
            if (this.isDesktop && this.open) {
                this.open = false;
                unlockBodyScroll();
            }
        };
        if (typeof mq.addEventListener === 'function') {
            mq.addEventListener('change', sync);
        }
    },

    openDrawer() {
        if (this.isDesktop || this.open) {
            return;
        }
        this.lastFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        this.open = true;
        lockBodyScroll();
        this.$nextTick(() => focusFirst(this.$refs.drawer));
    },

    closeDrawer() {
        if (!this.open) {
            return;
        }
        this.open = false;
        unlockBodyScroll();
        this.$nextTick(() => this.lastFocused?.focus());
    },

    handleKeydown(event) {
        if (!this.open || this.isDesktop) {
            return;
        }
        if (event.key === 'Escape') {
            event.preventDefault();
            this.closeDrawer();
            return;
        }
        trapFocusKeydown(this.$refs.drawer, event);
    },
}));

Alpine.data('dialogModal', (initialOpen = false) => ({
    open: Boolean(initialOpen),
    lastFocused: null,

    init() {
        if (this.open) {
            lockBodyScroll();
            this.$nextTick(() => focusFirst(this.$refs.dialog));
        }
    },

    openModal() {
        if (this.open) {
            return;
        }
        this.lastFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        this.open = true;
        lockBodyScroll();
        this.$nextTick(() => focusFirst(this.$refs.dialog));
    },

    closeModal() {
        if (!this.open) {
            return;
        }
        this.open = false;
        unlockBodyScroll();
        this.$nextTick(() => this.lastFocused?.focus());
    },

    handleKeydown(event) {
        if (!this.open) {
            return;
        }
        if (event.key === 'Escape') {
            event.preventDefault();
            this.closeModal();
            return;
        }
        trapFocusKeydown(this.$refs.dialog, event);
    },
}));

Alpine.data('confirmModal', (defaults) => createConfirmModal(defaults));
Alpine.data('idleGuard', (config) => createIdleGuard(config));
Alpine.data('aiChatbot', (config) => createAiChatbot(config));

Alpine.data('checkoutForm', (initial) => ({
    shippingCityId: String(initial.shippingCityId || ''),
    shippingCityName: initial.shippingCityName || '',
    codMap: initial.codMap || {},
    paymentTypes: initial.paymentTypes || {},
    methodIds: initial.methodIds || {},
    paypalMethodIds: initial.paypalMethodIds || [],
    ineligibleTemplate: initial.ineligibleTemplate || '',
    codUpdatedTemplate: initial.codUpdatedTemplate || '',
    codErrorMessage: initial.codErrorMessage || '',
    codStatusAnnouncement: '',
    codError: '',
    submitting: false,
    checkingCod: false,

    isCodEligible(shopId) {
        return Boolean(this.codMap[String(shopId)]);
    },

    isPaypalSelected(shopId) {
        return this.paypalMethodIds.includes(Number(this.methodIds[String(shopId)]));
    },

    formatIneligible(shopCity) {
        return this.ineligibleTemplate
            .replace(':shop_city', String(shopCity || ''))
            .replace(':buyer_city', String(this.shippingCityName || '-'));
    },

    async refreshCodEligibility() {
        if (!this.shippingCityId) {
            return;
        }
        this.checkingCod = true;
        this.codStatusAnnouncement = '';
        this.codError = '';

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(initial.codCheckUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
                body: JSON.stringify({ shipping_city_id: Number(this.shippingCityId) }),
            });

            if (!res.ok) {
                this.codError = this.codErrorMessage;
                return;
            }

            const payload = await res.json();
            if (!payload.success || !payload.data) {
                this.codError = this.codErrorMessage;
                return;
            }

            this.shippingCityName = payload.data.shipping_city;
            Object.entries(payload.data.shops || {}).forEach(([shopId, info]) => {
                this.codMap[shopId] = Boolean(info.cod_eligible);
                if (!info.cod_eligible && this.paymentTypes[shopId] === 'postpaid') {
                    this.paymentTypes[shopId] = 'prepaid';
                }
            });

            if (this.codUpdatedTemplate) {
                this.codStatusAnnouncement = this.codUpdatedTemplate.replace(':city', this.shippingCityName);
            }
        } catch {
            this.codError = this.codErrorMessage;
        } finally {
            this.checkingCod = false;
        }
    },
}));

window.Alpine = Alpine;
Alpine.start();

// Re-enable transitions after initial anti-FOUC paint
window.requestAnimationFrame(() => {
    document.documentElement.classList.remove('is-theme-init');
});
