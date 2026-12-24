{{--
    Compact greeting popup. State lives in the parent `christmasCard` Alpine component.
    The honeypot, encrypted start time and duplicate guard are extra spam layers.
--}}
<div
    class="modal"
    id="greeting-modal"
    x-show="open"
    x-cloak
    x-transition:enter="modal-enter"
    x-transition:enter-start="modal-enter-start"
    x-transition:enter-end="modal-enter-end"
    x-transition:leave="modal-leave"
    x-transition:leave-start="modal-leave-start"
    x-transition:leave-end="modal-leave-end"
    role="dialog"
    aria-modal="true"
    aria-labelledby="greeting-title"
    @keydown.escape.window="open && closeGreeting()"
>
    <div class="modal__scrim" @click="closeGreeting()" aria-hidden="true"></div>

    <div
        class="modal__card"
        x-ref="dialog"
        @keydown.tab="trapFocus($event)"
    >
        <button
            type="button"
            class="modal__close"
            @click="closeGreeting()"
            aria-label="Close greeting form"
        >
            <svg aria-hidden="true"><use href="#icon-close"></use></svg>
        </button>

        <template x-if="!sent">
            <form class="greeting-form" @submit.prevent="submitGreeting()" novalidate>
                <header>
                    <p class="modal__eyebrow">Letters to the editor</p>
                    <h2 class="modal__title" id="greeting-title">Send a <em>greeting</em></h2>
                    <p class="modal__intro">
                        Tuck a few warm words into a tiny envelope. Your note won't appear on the card —
                        it slips quietly into the pile of Christmas letters for Wen to read later.
                    </p>
                </header>

                <div class="field">
                    <div class="field__row">
                        <label for="visitor_name">Name <span class="field__optional">(optional)</span></label>
                    </div>
                    <input
                        type="text"
                        id="visitor_name"
                        name="visitor_name"
                        x-ref="nameInput"
                        x-model="form.visitor_name"
                        @input="clearError('visitor_name')"
                        maxlength="50"
                        autocomplete="given-name"
                        placeholder="e.g. Wen"
                        :aria-invalid="errors.visitor_name ? 'true' : 'false'"
                        aria-describedby="visitor_name_error"
                    >
                    <p class="field__error" id="visitor_name_error" x-show="errors.visitor_name" x-text="errors.visitor_name"></p>
                </div>

                <div class="field">
                    <div class="field__row">
                        <label for="message">Your greeting</label>
                        <span
                            class="field__counter"
                            :class="{ 'is-near': remaining <= 30 && remaining >= 0, 'is-over': remaining < 0 }"
                            x-text="`${form.message.length} / 280`"
                            aria-hidden="true"
                        >0 / 280</span>
                    </div>
                    <textarea
                        id="message"
                        name="message"
                        rows="4"
                        maxlength="280"
                        required
                        x-ref="messageInput"
                        x-model="form.message"
                        @input="clearError('message')"
                        placeholder="Write a short Christmas greeting…"
                        :aria-invalid="errors.message ? 'true' : 'false'"
                        aria-describedby="message_error"
                    ></textarea>
                    <p class="field__error" id="message_error" x-show="errors.message" x-text="errors.message"></p>
                </div>

                {{-- Honeypot: hidden from people and assistive tech; bots that fill it are silently ignored. --}}
                <div class="hp-field" aria-hidden="true">
                    <label for="website">Website</label>
                    <input type="text" id="website" name="website" tabindex="-1" autocomplete="off" x-model="form.website">
                </div>

                <input type="hidden" name="form_started_at" :value="startedAt">

                <div class="greeting-form__footer">
                    <button type="submit" class="cta cta--submit" :disabled="submitting">
                        <svg class="cta__icon" aria-hidden="true"><use href="#icon-heart"></use></svg>
                        <span x-text="submitting ? 'Sending…' : 'Send My Greeting'">Send My Greeting</span>
                        <svg class="cta__arrow" aria-hidden="true"><use href="#icon-arrow"></use></svg>
                    </button>

                    <p class="form-status" role="alert" x-show="errors.form" x-text="errors.form"></p>
                </div>

                <p class="greeting-form__fineprint">
                    No account needed · Keep it kind, short &amp; link-free · Sent with love, stored safely.
                </p>
            </form>
        </template>

        <template x-if="sent">
            <div class="greeting-success" role="status">
                <span class="greeting-success__seal" aria-hidden="true">
                    <svg><use href="#icon-heart"></use></svg>
                </span>
                <p class="modal__eyebrow">Sealed with love</p>
                <h2 class="modal__title" id="greeting-title">Thank you, truly.</h2>
                <p class="greeting-success__message" x-text="confirmation"></p>
                <button type="button" class="cta cta--quiet" @click="closeGreeting()">
                    <span>Close</span>
                    <svg class="cta__arrow" aria-hidden="true"><use href="#icon-arrow"></use></svg>
                </button>
            </div>
        </template>
    </div>
</div>
