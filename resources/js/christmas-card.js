import { burstFromElement, burstSparkles } from './sparkles';

const VISITOR_STORAGE_KEY = 'print-wen:visitor-token';
const UUID_PATTERN = /^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;
const REACTION_COLORS = {
    like: ['#C65B54', '#D8AF68', '#EBD1CB', '#762F3B'],
    merry: ['#28513D', '#D8AF68', '#C65B54', '#F8F1E7'],
    love: ['#D8AF68', '#292725', '#EBD1CB', '#762F3B'],
};
const NOTICE_DURATION = 6000;

function createUuid() {
    if (typeof window.crypto?.randomUUID === 'function') {
        return window.crypto.randomUUID();
    }

    const bytes = new Uint8Array(16);
    if (typeof window.crypto?.getRandomValues === 'function') {
        window.crypto.getRandomValues(bytes);
    } else {
        for (let index = 0; index < bytes.length; index += 1) {
            bytes[index] = Math.floor(Math.random() * 256);
        }
    }

    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;

    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');

    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

function getVisitorToken() {
    try {
        const stored = window.localStorage.getItem(VISITOR_STORAGE_KEY);
        if (stored && UUID_PATTERN.test(stored)) {
            return stored;
        }

        const token = createUuid();
        window.localStorage.setItem(VISITOR_STORAGE_KEY, token);
        return token;
    } catch {
        // Storage can be unavailable in hardened browsers; the server still accepts the token for this page view.
        return createUuid();
    }
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function firstValidationMessage(payload) {
    if (!payload || typeof payload.errors !== 'object' || payload.errors === null) {
        return payload?.message ?? null;
    }

    for (const messages of Object.values(payload.errors)) {
        if (Array.isArray(messages) && messages.length > 0) {
            return String(messages[0]);
        }
    }

    return payload.message ?? null;
}

export function registerChristmasCard(Alpine) {
    Alpine.data('christmasCard', (config = {}) => ({
        // -- State ---------------------------------------------------------
        counts: { like: 0, merry: 0, love: 0, ...(config.counts ?? {}) },
        reacted: [],
        pending: null,
        bumped: null,
        notice: '',
        noticeIsError: false,
        visitorToken: '',

        open: false,
        sent: false,
        submitting: false,
        confirmation: config.confirmation ?? '',
        startedAt: config.startedAt ?? '',
        form: { visitor_name: '', message: '', website: '' },
        errors: {},
        lastFocused: null,

        noticeTimer: null,
        bumpTimer: null,

        // -- Lifecycle -----------------------------------------------------
        init() {
            this.visitorToken = getVisitorToken();
            this.syncReactionState();

            this.$watch('open', (isOpen) => {
                document.documentElement.classList.toggle('modal-open', isOpen);
                // Keep the card and player out of the tab order and accessibility tree while the popup is open.
                document.querySelectorAll('.gazette, .player').forEach((element) => {
                    element.inert = isOpen;
                });
            });
        },

        get remaining() {
            return 280 - (this.form.message ?? '').length;
        },

        // -- Reactions -----------------------------------------------------
        async syncReactionState() {
            try {
                const url = new URL(config.endpoints.state, window.location.origin);
                url.searchParams.set('visitor_token', this.visitorToken);

                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    return;
                }

                const data = await response.json();

                if (data?.counts && typeof data.counts === 'object') {
                    this.counts = { ...this.counts, ...data.counts };
                }
                if (Array.isArray(data?.reacted)) {
                    this.reacted = data.reacted;
                }
            } catch {
                // Offline or blocked request: keep server-rendered totals. The POST endpoint
                // still enforces one reaction per visitor, so duplicates remain impossible.
            }
        },

        isReacted(type) {
            return this.reacted.includes(type);
        },

        async react(type, event) {
            if (this.pending) {
                return;
            }

            const button = event?.currentTarget ?? null;

            // Client-side duplicate guard: already-sent reactions never hit the network again.
            if (this.isReacted(type)) {
                this.announce('You already sent this one — thank you!', false);
                this.nudge(button);
                return;
            }

            this.pending = type;
            this.notice = '';
            this.noticeIsError = false;

            try {
                const response = await fetch(config.endpoints.reactions, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    body: JSON.stringify({
                        reaction_type: type,
                        visitor_token: this.visitorToken,
                    }),
                });

                const data = await response.json().catch(() => ({}));

                if (response.status === 422) {
                    this.announce(firstValidationMessage(data) ?? 'That reaction could not be saved.', true);
                    return;
                }
                if (response.status === 429) {
                    this.announce('So much Christmas love! Please wait a minute and try again.', true);
                    return;
                }
                if (!response.ok) {
                    const fallback = 'Your reaction could not be saved just now. Please try again.';
                    const message = typeof data?.message === 'string' && data.message.length > 0 && response.status < 500
                        ? data.message
                        : fallback;
                    this.announce(message, true);
                    return;
                }

                if (data.counts && typeof data.counts === 'object') {
                    this.counts = { ...this.counts, ...data.counts };
                }
                if (Array.isArray(data.reacted)) {
                    this.reacted = data.reacted;
                } else if (!this.isReacted(type)) {
                    this.reacted = [...this.reacted, type];
                }

                if (data.already_reacted) {
                    this.announce(data.message ?? 'You already sent this one — thank you!', false);
                    this.nudge(button);
                    return;
                }

                this.bump(type);
                this.announce(data.message ?? 'Saved! Thanks for spreading a little Christmas love.', false);

                if (button) {
                    button.classList.remove('is-celebrating');
                    void button.offsetWidth;
                    button.classList.add('is-celebrating');
                    window.setTimeout(() => button.classList.remove('is-celebrating'), 650);

                    burstFromElement(button, {
                        count: 12,
                        radius: 94,
                        colors: REACTION_COLORS[type] ?? undefined,
                    });
                }
            } catch {
                this.announce('We could not reach the North Pole just now. Check your connection and try again.', true);
            } finally {
                this.pending = null;
            }
        },

        bump(type) {
            this.bumped = null;
            this.$nextTick(() => {
                this.bumped = type;
                window.clearTimeout(this.bumpTimer);
                this.bumpTimer = window.setTimeout(() => {
                    this.bumped = null;
                }, 520);
            });
        },

        nudge(button) {
            if (!button) {
                return;
            }
            button.classList.remove('is-nudged');
            void button.offsetWidth;
            button.classList.add('is-nudged');
            window.setTimeout(() => button.classList.remove('is-nudged'), 480);
        },

        announce(message, isError) {
            this.notice = message;
            this.noticeIsError = Boolean(isError);
            window.clearTimeout(this.noticeTimer);

            if (message) {
                this.noticeTimer = window.setTimeout(() => {
                    this.notice = '';
                    this.noticeIsError = false;
                }, NOTICE_DURATION);
            }
        },

        // -- Greeting popup ------------------------------------------------
        openGreeting() {
            this.lastFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null;
            this.errors = {};
            this.sent = false;
            this.submitting = false;
            this.open = true;

            this.$nextTick(() => {
                window.setTimeout(() => {
                    this.$refs.messageInput?.focus({ preventScroll: true });
                }, 70);
            });
        },

        closeGreeting() {
            if (!this.open || this.submitting) {
                return;
            }

            this.open = false;

            this.$nextTick(() => {
                const trigger = this.$refs.greetingTrigger ?? this.lastFocused;
                if (trigger && typeof trigger.focus === 'function') {
                    trigger.focus({ preventScroll: true });
                }
            });
        },

        trapFocus(event) {
            const dialog = this.$refs.dialog;
            if (!dialog) {
                return;
            }

            const focusable = Array.from(
                dialog.querySelectorAll(
                    'button:not([disabled]), input:not([disabled]):not([tabindex="-1"]), textarea:not([disabled]), a[href]',
                ),
            ).filter((element) => element.offsetParent !== null);

            if (focusable.length === 0) {
                event.preventDefault();
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            const active = document.activeElement;

            if (event.shiftKey) {
                if (active === first || !dialog.contains(active)) {
                    event.preventDefault();
                    last.focus();
                }
            } else if (active === last) {
                event.preventDefault();
                first.focus();
            }
        },

        async submitGreeting() {
            if (this.submitting) {
                return;
            }

            this.errors = {};

            const name = this.form.visitor_name.trim();
            const message = this.form.message.trim();

            if (name.length > 50) {
                this.errors = { visitor_name: 'Please keep your name under 50 characters.' };
                this.focusFirstError();
                return;
            }
            if (message.length < 2) {
                this.errors = {
                    message: message.length === 0
                        ? 'Write a short Christmas greeting first.'
                        : 'Your greeting needs at least 2 characters.',
                };
                this.focusFirstError();
                return;
            }
            if (message.length > 280) {
                this.errors = { message: 'Please keep your greeting under 280 characters.' };
                this.focusFirstError();
                return;
            }

            this.submitting = true;

            try {
                const response = await fetch(config.endpoints.greetings, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    body: JSON.stringify({
                        visitor_name: name.length > 0 ? name : null,
                        message,
                        website: this.form.website ?? '',
                        form_started_at: this.startedAt,
                    }),
                });

                const data = await response.json().catch(() => ({}));

                if (response.ok) {
                    this.sent = true;
                    this.confirmation = data.message ?? config.confirmation;
                    this.form = { visitor_name: '', message: '', website: '' };

                    this.$nextTick(() => {
                        this.$refs.dialog?.querySelector('.greeting-success .cta')?.focus({ preventScroll: true });

                        const seal = this.$refs.dialog?.querySelector('.greeting-success__seal');
                        if (seal) {
                            const rect = seal.getBoundingClientRect();
                            burstSparkles(rect.left + rect.width / 2, rect.top + rect.height / 2, {
                                count: 16,
                                radius: 112,
                            });
                        }
                    });

                    return;
                }

                if (response.status === 422) {
                    const incoming = data?.errors && typeof data.errors === 'object' ? data.errors : {};
                    const mapped = {};

                    for (const field of ['visitor_name', 'message']) {
                        if (Array.isArray(incoming[field]) && incoming[field].length > 0) {
                            mapped[field] = String(incoming[field][0]);
                        }
                    }
                    if (Array.isArray(incoming.form_started_at) && incoming.form_started_at.length > 0) {
                        mapped.form = String(incoming.form_started_at[0]);
                    }
                    if (!mapped.visitor_name && !mapped.message && !mapped.form) {
                        mapped.form = firstValidationMessage(data) ?? 'Please check your greeting and try again.';
                    }

                    this.errors = mapped;
                    this.focusFirstError();
                    return;
                }

                if (response.status === 429) {
                    this.errors = {
                        form: 'You have sent a few greetings already. Please wait a little while before sending another.',
                    };
                    return;
                }

                if (response.status === 419) {
                    this.errors = { form: 'This page has been open for a while. Please refresh it and try again.' };
                    return;
                }

                this.errors = {
                    form: typeof data?.message === 'string' && data.message.length > 0 && response.status < 500
                        ? data.message
                        : 'Your greeting could not be sent just now. Please try again.',
                };
            } catch {
                this.errors = { form: 'We could not reach the North Pole just now. Check your connection and try again.' };
            } finally {
                this.submitting = false;
            }
        },

        clearError(field) {
            if (this.errors[field]) {
                this.errors = { ...this.errors, [field]: '' };
            }
        },

        focusFirstError() {
            this.$nextTick(() => {
                if (this.errors.visitor_name) {
                    this.$refs.nameInput?.focus({ preventScroll: true });
                } else if (this.errors.message) {
                    this.$refs.messageInput?.focus({ preventScroll: true });
                }
            });
        },
    }));
}
