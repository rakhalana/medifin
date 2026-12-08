<div
    x-data="confirmModal({
        title: @js(__('app.confirm.default_title')),
        message: @js(__('app.confirm.default_message')),
        confirmLabel: @js(__('app.common.delete')),
        cancelLabel: @js(__('app.common.cancel'))
    })"
    @open-confirm.window="show($event.detail)"
    @keydown.window="handleKeydown($event)"
    x-show="open"
    x-cloak
    class="modal-backdrop"
    role="alertdialog"
    aria-modal="true"
    aria-labelledby="confirm-modal-title"
    aria-describedby="confirm-modal-desc"
    @click.self="cancel()"
>
    <div class="modal-dialog" x-ref="dialog">
        <div class="modal-dialog__header">
            <div class="modal-dialog__title-group">
                <span class="modal-dialog__badge" :class="variant === 'danger' ? 'modal-dialog__badge--danger' : 'modal-dialog__badge--brand'">
                    <x-ui.icon name="alert-triangle" :size="18" />
                </span>
                <h2 id="confirm-modal-title" class="modal-dialog__title" x-text="title"></h2>
            </div>
            <button
                type="button"
                class="btn btn--ghost btn--icon modal-dialog__close"
                @click="cancel()"
                aria-label="{{ __('app.common.close') }}"
            >
                <x-ui.icon name="x" :size="18" />
            </button>
        </div>

        <p id="confirm-modal-desc" class="t-secondary" x-text="message"></p>

        <div class="modal-dialog__actions">
            <button type="button" class="btn btn--secondary" @click="cancel()" x-text="cancelLabel"></button>
            <button
                type="button"
                class="btn"
                :class="variant === 'danger' ? 'btn--danger' : 'btn--primary'"
                @click="confirm()"
                x-text="confirmLabel"
            ></button>
        </div>
    </div>
</div>
