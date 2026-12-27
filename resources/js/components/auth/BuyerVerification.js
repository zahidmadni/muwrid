import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

function digitsOnly(value) {
    return value.replace(/[٠-٩]/g, digit => String(digit.charCodeAt(0) - 0x660))
        .replace(/[۰-۹]/g, digit => String(digit.charCodeAt(0) - 0x6f0))
        .replace(/[^0-9]/g, '');
}

// Longer than the server's own mail limit, so its clearer message normally arrives first.
const REQUEST_TIMEOUT = 30000;

export default {
    props: { config: { type: Object, required: true } },
    setup({ config }) {
        const { labels } = config;
        const digits = ref(Array(6).fill(''));
        const inputs = ref([]);
        const state = ref(config.state);
        const error = ref(config.message ?? config.state.lockMessage ?? '');
        const feedback = ref('');
        const busy = ref('');
        const now = ref(Date.now());
        const expiresAt = ref(now.value + state.value.expiresIn * 1000);
        const resendAt = ref(now.value + state.value.resendIn * 1000);
        const localizedNumber = new Intl.NumberFormat(config.locale, { minimumIntegerDigits: 2, useGrouping: false });
        const digitNumber = new Intl.NumberFormat(config.locale);
        const seconds = deadline => Math.max(0, Math.ceil((deadline - now.value) / 1000));
        const expiresIn = computed(() => seconds(expiresAt.value));
        const resendIn = computed(() => seconds(resendAt.value));
        const formatTime = value => localizedNumber.format(Math.floor(value / 60)) + ':' + localizedNumber.format(value % 60);
        const complete = computed(() => digits.value.every(value => value.length === 1));
        let timer;

        function focus(index, preventScroll = false) {
            const element = inputs.value[index];
            element?.focus({ preventScroll });
            element?.select();
        }

        function update(index, raw) {
            const valid = digitsOnly(raw);
            if (!valid) {
                digits.value[index] = '';
                return;
            }
            const start = valid.length >= 6 ? 0 : index;
            const incoming = valid.slice(0, 6 - start);
            for (const [offset, digit] of [...incoming].entries()) {
                digits.value[start + offset] = digit;
            }
            error.value = '';
            nextTick(() => focus(Math.min(start + incoming.length, 5)));
        }

        function input(event, index) {
            const value = event.target.value;
            update(index, value);
            event.target.value = digits.value[index];
        }

        function paste(event, index) {
            event.preventDefault();
            const value = event.clipboardData?.getData('text') ?? '';
            if (digitsOnly(value)) update(index, value);
        }

        function keys(event, index) {
            if (event.key === 'Backspace' && !digits.value[index] && index > 0) {
                event.preventDefault();
                digits.value[index - 1] = '';
                nextTick(() => focus(index - 1));
            } else if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
                event.preventDefault();
                focus(Math.max(0, Math.min(5, index + (event.key === 'ArrowLeft' ? -1 : 1))));
            }
        }

        function applyState(next) {
            if (!next) return;
            state.value = next;
            now.value = Date.now();
            expiresAt.value = now.value + next.expiresIn * 1000;
            resendAt.value = now.value + next.resendIn * 1000;
        }

        async function post(endpoint, payload) {
            const response = await fetch(endpoint, {
                method: 'POST', credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf },
                body: JSON.stringify(payload),
                signal: AbortSignal.timeout(REQUEST_TIMEOUT),
            });
            if (response.status === 401 || response.status === 419) {
                throw new Error(labels.session_expired);
            }
            const result = await response.json();
            applyState(result.state);
            if (!response.ok) {
                throw new Error(Object.values(result.errors ?? {}).flat()[0] || result.message || labels.network);
            }
            return result;
        }

        function errorMessage(exception) {
            if (exception.name === 'TimeoutError') return labels.timeout;
            return exception instanceof SyntaxError || exception instanceof TypeError ? labels.network : exception.message;
        }

        async function submit() {
            if (busy.value || state.value.locked || !expiresIn.value) return;
            if (!complete.value) {
                error.value = labels.incomplete;
                focus(digits.value.indexOf(''));
                return;
            }
            busy.value = 'verify';
            error.value = '';
            feedback.value = '';
            let verified = false;
            try {
                const result = await post(config.verify, { otp: digits.value.join('') });
                feedback.value = labels.verified_ui;
                verified = true;
                window.location.assign(result.redirect);
            } catch (exception) {
                error.value = errorMessage(exception);
                digits.value = Array(6).fill('');
            } finally {
                if (!verified) {
                    busy.value = '';
                    if (!state.value.locked && expiresIn.value) nextTick(() => focus(0));
                }
            }
        }

        async function resend() {
            if (busy.value || resendIn.value) return;
            busy.value = 'resend';
            error.value = '';
            feedback.value = '';
            let redirecting = false;
            try {
                const result = await post(config.resend, {});
                if (result.redirect) {
                    redirecting = true;
                    window.location.assign(result.redirect);
                    return;
                }
                error.value = state.value.lockMessage ?? '';
                feedback.value = result.message;
                digits.value = Array(6).fill('');
            } catch (exception) {
                error.value = errorMessage(exception);
            } finally {
                if (!redirecting) {
                    busy.value = '';
                    if (!error.value && !state.value.locked) nextTick(() => focus(0));
                }
            }
        }

        onMounted(() => {
            if (expiresIn.value && !state.value.locked) focus(0, true);
            timer = window.setInterval(() => { now.value = Date.now(); }, 250);
        });
        onBeforeUnmount(() => window.clearInterval(timer));

        return {
            labels, state, inputs, digits, error, feedback, busy, expiresIn, resendIn, digitNumber, formatTime, input, paste, keys, submit, resend,
        };
    },
    template: `
        <form class="mawrid-auth-form buyer-otp-form" @submit.prevent="submit">
            <fieldset>
                <legend>{{ labels.code }}</legend>
                <div class="buyer-otp-digits" dir="ltr">
                    <input v-for="(digit,index) in digits" :key="index" :ref="element => inputs[index] = element" :value="digit"
                        type="text" inputmode="numeric" :autocomplete="index === 0 ? 'one-time-code' : 'off'" maxlength="6"
                        :aria-label="labels.digit.replace(':number',digitNumber.format(index+1))" :aria-invalid="error ? 'true' : undefined"
                        :aria-describedby="error ? 'buyer-otp-error' : 'buyer-otp-time'" :disabled="Boolean(busy) || state.locked || !expiresIn"
                        @input="input($event,index)" @paste="paste($event,index)" @keydown="keys($event,index)" @focus="$event.target.select()">
                </div>
            </fieldset>
            <p id="buyer-otp-time" class="buyer-otp-time">{{ expiresIn ? labels.expires_in.replace(':time',formatTime(expiresIn)) : labels.expired }}</p>
            <p v-if="error" id="buyer-otp-error" class="buyer-otp-error" role="alert">{{ error }}</p>
            <p v-if="feedback" class="buyer-otp-feedback" role="status">{{ feedback }}</p>
            <button type="submit" class="mawrid-auth-submit" :disabled="Boolean(busy) || state.locked || !expiresIn">
                {{ busy==='verify' ? labels.verifying : labels.continue }} <span aria-hidden="true" class="buyer-otp-arrow">→</span>
            </button>
        </form>

        <div class="buyer-otp-resend">
            <span>{{ labels.no_code }}</span>
            <button type="button" :disabled="Boolean(busy) || resendIn>0" @click="resend">
                {{ busy==='resend' ? labels.sending : resendIn ? labels.resend_in.replace(':time',formatTime(resendIn)) : labels.resend }}
            </button>
        </div>

        <aside v-if="state.localCode && expiresIn" class="buyer-otp-local">
            <span>{{ labels.local }}</span><bdi>{{ state.localCode }}</bdi>
        </aside>
    `,
};
