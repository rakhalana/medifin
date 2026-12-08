@props(['config'])

<div
    class="ai-chatbot"
    x-data="aiChatbot(@js($config))"
    @keydown.escape.window="if (open) close()"
>
    <button
        type="button"
        class="ai-chatbot__trigger"
        x-ref="trigger"
        x-show="!open"
        @click="toggle()"
        aria-haspopup="dialog"
        :aria-expanded="open.toString()"
        aria-controls="ai-chatbot-dialog"
    >
        <x-ui.icon name="message-square" :size="17" />
        <span>{{ __('app.ai.trigger_label') }}</span>
    </button>

    <div
        class="ai-chatbot__backdrop"
        x-show="open && isMobile"
        x-transition.opacity.duration.150ms
        x-cloak
        @click="close()"
    ></div>

    <section
        id="ai-chatbot-dialog"
        class="ai-chatbot__panel"
        x-show="open"
        x-transition.opacity.duration.150ms
        x-cloak
        role="dialog"
        :aria-modal="isMobile ? 'true' : 'false'"
        aria-labelledby="ai-chatbot-title"
    >
        <header class="ai-chatbot__header">
            <div class="ai-chatbot__identity">
                <span class="ai-chatbot__mark" aria-hidden="true">
                    <x-ui.brand-logo variant="mark" :height="32" :decorative="true" />
                </span>
                <div class="ai-chatbot__heading">
                    <h2 id="ai-chatbot-title" class="ai-chatbot__title">{{ __('app.ai.title') }}</h2>
                    <span class="ai-chatbot__scope">
                        <span>{{ $config['scopeLabel'] }}</span>
                    </span>
                </div>
            </div>

            <div class="ai-chatbot__header-actions">
                <button
                    type="button"
                    class="ai-chatbot__icon-btn"
                    @click="reset()"
                    :disabled="loading || messages.length === 0"
                    aria-label="{{ __('app.ai.reset') }}"
                    title="{{ __('app.ai.reset') }}"
                >
                    <x-ui.icon name="rotate-ccw" :size="15" />
                </button>
                <button
                    type="button"
                    class="ai-chatbot__icon-btn"
                    @click="close()"
                    aria-label="{{ __('app.ai.close') }}"
                    title="{{ __('app.ai.close') }}"
                >
                    <x-ui.icon name="x" :size="16" />
                </button>
            </div>
        </header>

        <div
            class="ai-chatbot__messages"
            x-ref="messages"
            role="log"
            aria-live="polite"
            aria-relevant="additions"
        >
            <div class="ai-chatbot__welcome" x-show="messages.length === 0">
                <div class="ai-chatbot__row ai-chatbot__row--assistant">
                    <div class="ai-chatbot__bubble ai-chatbot__bubble--assistant">
                        <p class="ai-chatbot__text" x-text="strings.welcome"></p>
                    </div>
                </div>

                <div class="ai-chatbot__starters" x-show="starters.length > 0">
                    <p class="ai-chatbot__starters-label">{{ __('app.ai.starters_label') }}</p>
                    <template x-for="(prompt, idx) in starters" :key="idx">
                        <button
                            type="button"
                            class="ai-chatbot__starter"
                            :disabled="loading"
                            @click="askStarter(prompt)"
                        >
                            <span x-text="prompt"></span>
                            <x-ui.icon name="chevron-right" :size="14" class="ai-chatbot__starter-arrow" />
                        </button>
                    </template>
                </div>
            </div>

            <template x-for="msg in messages" :key="msg.id">
                <div
                    class="ai-chatbot__row"
                    :class="msg.role === 'user' ? 'ai-chatbot__row--user' : 'ai-chatbot__row--assistant'"
                >
                    <div class="ai-chatbot__bubble" :class="bubbleVariant(msg)">
                        <p class="ai-chatbot__text" x-text="msg.text"></p>
                    </div>

                    <div
                        class="ai-chatbot__meta"
                        x-show="msg.role === 'assistant' && msg.provider === 'demo'"
                    >
                        <span x-text="strings.demoBadge"></span>
                    </div>
                </div>
            </template>

            <div class="ai-chatbot__row ai-chatbot__row--assistant" x-show="loading">
                <div class="ai-chatbot__bubble ai-chatbot__bubble--assistant">
                    <span class="ai-chatbot__thinking">
                        <span x-text="strings.thinking"></span>
                    </span>
                </div>
            </div>
        </div>

        <footer class="ai-chatbot__footer">
            <form class="ai-chatbot__form" @submit.prevent="send()">
                <label for="ai-chatbot-input" class="sr-only">{{ __('app.ai.placeholder') }}</label>
                <input
                    id="ai-chatbot-input"
                    type="text"
                    class="ai-chatbot__input"
                    x-ref="input"
                    x-model="question"
                    maxlength="300"
                    autocomplete="off"
                    :disabled="loading"
                    placeholder="{{ __('app.ai.placeholder') }}"
                >
                <button
                    type="submit"
                    class="ai-chatbot__send"
                    :disabled="loading || question.trim().length < 2"
                    aria-label="{{ __('app.ai.send') }}"
                    title="{{ __('app.ai.send') }}"
                >
                    <x-ui.icon name="send" :size="15" />
                </button>
            </form>
            <div class="ai-chatbot__footer-meta">
                <p class="ai-chatbot__disclaimer">{{ __('app.ai.disclaimer') }}</p>
                <span
                    class="ai-chatbot__counter"
                    :class="question.length >= 270 ? 'is-near-limit' : ''"
                    x-show="question.length >= 220"
                    x-cloak
                    x-text="`${question.length}/300`"
                ></span>
            </div>
        </footer>
    </section>
</div>
