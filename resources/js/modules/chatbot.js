import { lockBodyScroll, unlockBodyScroll } from './scrollLock';

/**
 * Alpine.js controller for the floating read-only AI Chatbot widget.
 *
 * Strictly stores and renders plain-text conversational replies via `x-text` (never `x-html`).
 */
export function createAiChatbot(config) {
    const scope = String(config.scope || 'visitor');
    const storageKey = `medifin_ai_chat_${scope}`;
    const maxHistory = 20;
    let counter = 0;

    function nextId() {
        counter += 1;
        return `${Date.now()}-${counter}`;
    }

    function normalizeText(value) {
        return String(value || '')
            .replace(/\r\n?/g, '\n')
            .replace(/\n{3,}/g, '\n\n')
            .trim();
    }

    function loadHistory() {
        try {
            const raw = window.sessionStorage.getItem(storageKey);
            if (!raw) {
                return [];
            }
            const parsed = JSON.parse(raw);
            if (!Array.isArray(parsed)) {
                return [];
            }

            return parsed
                .slice(-maxHistory)
                .map((item) => ({
                    id: String(item.id || nextId()),
                    role: item.role === 'user' ? 'user' : 'assistant',
                    text: normalizeText(item.text),
                    provider: String(item.provider || ''),
                    status: String(item.status || 'ok'),
                }))
                .filter((item) => item.text !== '');
        } catch {
            return [];
        }
    }

    function persistHistory(messages) {
        try {
            window.sessionStorage.setItem(storageKey, JSON.stringify(messages.slice(-maxHistory)));
        } catch {
            // Ignore storage quota or privacy-mode failures.
        }
    }

    return {
        open: false,
        isMobile: window.matchMedia('(max-width: 640px)').matches,
        scrollLocked: false,
        loading: false,
        question: '',
        messages: [],
        starters: Array.isArray(config.starters) ? config.starters : [],
        strings: config.strings || {},

        init() {
            this.messages = loadHistory();
            const mq = window.matchMedia('(max-width: 640px)');
            const syncMobile = (e) => {
                this.isMobile = e.matches;
                if (!this.isMobile && this.scrollLocked) {
                    unlockBodyScroll();
                    this.scrollLocked = false;
                } else if (this.isMobile && this.open && !this.scrollLocked) {
                    lockBodyScroll();
                    this.scrollLocked = true;
                }
            };
            if (typeof mq.addEventListener === 'function') {
                mq.addEventListener('change', syncMobile);
            }
        },

        toggle() {
            if (this.open) {
                this.close();
                return;
            }
            this.open = true;
            if (this.isMobile && !this.scrollLocked) {
                lockBodyScroll();
                this.scrollLocked = true;
            }
            this.$nextTick(() => {
                this.scrollToBottom();
                this.$refs.input?.focus();
            });
        },

        close() {
            this.open = false;
            if (this.scrollLocked) {
                unlockBodyScroll();
                this.scrollLocked = false;
            }
            this.$nextTick(() => {
                this.$refs.trigger?.focus();
            });
        },

        reset() {
            if (this.loading) {
                return;
            }
            this.messages = [];
            this.question = '';
            try {
                window.sessionStorage.removeItem(storageKey);
            } catch {
                // Ignore storage failures.
            }
            this.$nextTick(() => {
                this.$refs.input?.focus();
            });
        },

        askStarter(prompt) {
            if (this.loading) {
                return;
            }
            this.question = String(prompt || '');
            this.send();
        },

        bubbleVariant(msg) {
            if (msg.role === 'user') {
                return 'ai-chatbot__bubble--user';
            }
            if (msg.status === 'blocked' || msg.status === 'out_of_scope' || msg.status === 'timeout') {
                return 'ai-chatbot__bubble--assistant ai-chatbot__bubble--warning';
            }
            if (msg.status === 'llm_error' || msg.status === 'error') {
                return 'ai-chatbot__bubble--assistant ai-chatbot__bubble--danger';
            }
            return 'ai-chatbot__bubble--assistant';
        },

        scrollToBottom() {
            const el = this.$refs.messages;
            if (el) {
                el.scrollTop = el.scrollHeight;
            }
        },

        pushMessage(entry) {
            const text = normalizeText(entry.text);
            if (!text) {
                return;
            }
            this.messages.push({
                id: nextId(),
                role: entry.role,
                text,
                provider: String(entry.provider || ''),
                status: String(entry.status || 'ok'),
            });
            if (this.messages.length > maxHistory) {
                this.messages = this.messages.slice(-maxHistory);
            }
            persistHistory(this.messages);
            this.$nextTick(() => this.scrollToBottom());
        },

        async send() {
            const trimmed = this.question.trim();
            if (this.loading) {
                return;
            }
            if (trimmed.length < 2) {
                this.pushMessage({
                    role: 'assistant',
                    text: this.strings.emptyInput || 'Please enter at least 2 characters.',
                    status: 'out_of_scope',
                });
                return;
            }

            this.pushMessage({ role: 'user', text: trimmed, status: 'ok' });
            this.question = '';
            this.loading = true;

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const response = await fetch(config.endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        Accept: 'application/json',
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ question: trimmed }),
                });

                let payload = null;
                try {
                    payload = await response.json();
                } catch {
                    payload = null;
                }

                if (response.status === 429) {
                    this.pushMessage({
                        role: 'assistant',
                        text: payload?.error?.message || this.strings.errorRateLimit || 'Rate limit reached.',
                        status: 'blocked',
                    });
                    return;
                }

                if (response.status === 503) {
                    this.pushMessage({
                        role: 'assistant',
                        text: payload?.error?.message || this.strings.errorDisabled || 'Service disabled.',
                        status: 'error',
                    });
                    return;
                }

                if (response.status === 401 || response.status === 419) {
                    this.pushMessage({
                        role: 'assistant',
                        text: this.strings.errorSession || 'Session expired.',
                        status: 'error',
                    });
                    return;
                }

                if (response.status === 422) {
                    const firstValidation = payload?.errors?.question?.[0] || payload?.message || this.strings.emptyInput;
                    this.pushMessage({
                        role: 'assistant',
                        text: firstValidation,
                        status: 'out_of_scope',
                    });
                    return;
                }

                if (!response.ok || !payload?.success || !payload?.data) {
                    this.pushMessage({
                        role: 'assistant',
                        text: payload?.error?.message || this.strings.errorGeneric || 'Unable to process request.',
                        status: 'error',
                    });
                    return;
                }

                const data = payload.data;
                this.pushMessage({
                    role: 'assistant',
                    text: data.reply || '',
                    provider: data.provider || '',
                    status: data.status || 'ok',
                });
            } catch {
                this.pushMessage({
                    role: 'assistant',
                    text: this.strings.errorGeneric || 'Unable to connect to assistant service.',
                    status: 'error',
                });
            } finally {
                this.loading = false;
                this.$nextTick(() => {
                    this.scrollToBottom();
                    if (this.open) {
                        this.$refs.input?.focus();
                    }
                });
            }
        },
    };
}
