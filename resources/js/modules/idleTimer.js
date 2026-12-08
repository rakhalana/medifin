import { focusFirst, trapFocusKeydown } from './focusTrap';
import { lockBodyScroll, unlockBodyScroll } from './scrollLock';

/**
 * Alpine.js idle auto-logout countdown guard synchronized with server settings.
 *
 * Displays a warning modal with focus trap before expiry and lets the user
 * extend the session via POST /internal/session/heartbeat.
 *
 * @param {{ timeoutSeconds: number, warningLeadSeconds: number, heartbeatUrl: string, logoutUrl: string }} config
 */
export function createIdleGuard(config) {
    return {
        warningOpen: false,
        remainingSeconds: config.warningLeadSeconds,
        statusAnnouncement: '',
        lastAnnouncedMilestone: null,
        extending: false,
        lastActiveAt: Date.now(),
        lastFocused: null,
        tickInterval: null,

        init() {
            const reset = () => {
                if (!this.warningOpen) {
                    this.lastActiveAt = Date.now();
                }
            };

            ['pointerdown', 'keydown', 'scroll', 'touchstart'].forEach((evt) => {
                window.addEventListener(evt, reset, { passive: true });
            });

            this.tickInterval = window.setInterval(() => {
                const elapsed = Math.floor((Date.now() - this.lastActiveAt) / 1000);
                const left = config.timeoutSeconds - elapsed;

                if (left <= 0) {
                    window.clearInterval(this.tickInterval);
                    window.location.href = config.logoutUrl;
                    return;
                }

                if (left <= config.warningLeadSeconds) {
                    const wasClosed = !this.warningOpen;
                    this.warningOpen = true;
                    this.remainingSeconds = left;

                    if (wasClosed) {
                        lockBodyScroll();
                        this.lastFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null;
                        this.announceMilestone(left);
                        this.$nextTick(() => focusFirst(this.$refs.dialog));
                    } else if ([120, 60, 30, 10].includes(left)) {
                        this.announceMilestone(left);
                    }
                }
            }, 1000);
        },

        announceMilestone(secondsLeft) {
            if (this.lastAnnouncedMilestone === secondsLeft) {
                return;
            }
            this.lastAnnouncedMilestone = secondsLeft;
            const mins = Math.floor(secondsLeft / 60);
            const secs = secondsLeft % 60;
            const formatted = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
            this.statusAnnouncement = (config.announceTemplate || ':time').replace(':time', formatted);
        },

        handleKeydown(event) {
            if (!this.warningOpen) {
                return;
            }
            trapFocusKeydown(this.$refs.dialog, event);
        },

        formatCountdown() {
            const mins = Math.floor(this.remainingSeconds / 60);
            const secs = this.remainingSeconds % 60;
            return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
        },

        async extendSession() {
            if (this.extending) {
                return;
            }
            this.extending = true;

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(config.heartbeatUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        Accept: 'application/json',
                    },
                    credentials: 'same-origin',
                });

                if (res.status === 401) {
                    window.location.href = config.logoutUrl;
                    return;
                }

                this.lastActiveAt = Date.now();
                if (this.warningOpen) {
                    unlockBodyScroll();
                }
                this.warningOpen = false;
                this.statusAnnouncement = '';
                this.lastAnnouncedMilestone = null;
                this.$nextTick(() => {
                    this.lastFocused?.focus();
                });
            } finally {
                this.extending = false;
            }
        },
    };
}
