import { onMounted, ref, watch } from 'vue';

/**
 * A one-line text field that is not an <input>.
 *
 * Browsers only autofill <input>, <select> and <textarea>. Chrome offers saved addresses even with
 * autocomplete="off", and when its popup closes it writes back the values the fields had before,
 * which is what made edited cells "revert". A plain-text contenteditable element is never autofilled,
 * previewed or restored, so what the person typed is the only thing that ever lands in the model.
 *
 * Behaves like an input for the rest of the app: v-model, focus(), placeholder, disabled, Enter is
 * reported instead of inserting a line break, and paste is reduced to plain single-line text.
 */
export default {
    inheritAttrs: false,
    props: {
        modelValue: { type: String, default: '' },
        placeholder: { type: String, default: '' },
        label: { type: String, default: '' },
        invalid: Boolean,
        disabled: Boolean,
        dir: { type: String, default: null },
        inputmode: { type: String, default: null },
        maxlength: { type: Number, default: null },
        cell: { type: String, default: null },
        role: { type: String, default: 'textbox' },
        multiline: Boolean,
    },
    emits: ['update:modelValue', 'input', 'enter', 'keydown', 'focus', 'blur'],
    setup(props, { emit, expose, attrs }) {
        const el = ref(null);
        let composing = false;

        const clean = text => {
            const line = props.multiline ? text.replace(/\r\n?/g, '\n') : text.replace(/[\r\n]+/g, ' ');
            return props.maxlength ? line.slice(0, props.maxlength) : line;
        };
        function caretToEnd() {
            const range = document.createRange();
            range.selectNodeContents(el.value);
            range.collapse(false);
            const selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
        }
        // Write the model into the element, unless it already shows it or the person is mid-composition (IME).
        function render(value) {
            if (!el.value || composing || el.value.textContent === value) return;
            const focused = document.activeElement === el.value;
            el.value.textContent = value;
            if (focused) caretToEnd();
        }
        watch(() => props.modelValue, value => render(value ?? ''));
        onMounted(() => render(props.modelValue ?? ''));

        function typed() {
            if (composing) return;
            let text = el.value.textContent;
            if (text === '' && el.value.innerHTML !== '') el.value.innerHTML = '';   // drop the stray <br> so the placeholder shows
            const fixed = clean(text);
            if (fixed !== text) { el.value.textContent = fixed; caretToEnd(); text = fixed; }
            emit('update:modelValue', text);
            emit('input', text);
        }
        function paste(event) {
            event.preventDefault();
            const text = clean(event.clipboardData?.getData('text/plain') ?? '');
            document.execCommand('insertText', false, text);
        }
        function key(event) {
            if (event.key === 'Enter' && !event.isComposing && !props.multiline) {
                event.preventDefault();
                emit('keydown', event);
                emit('enter', event);
                return;
            }
            emit('keydown', event);
        }
        function composed() {
            composing = false;
            typed();
        }
        function focus() {
            if (!el.value) return;
            el.value.focus({ preventScroll: true });
            caretToEnd();
        }
        expose({ focus, el, set: render });

        return { el, typed, paste, key, composed, attrs, onCompositionStart: () => { composing = true; } };
    },
    template: `
      <div ref="el" v-bind="attrs" class="et" :class="{ 'et-multiline': multiline }" :contenteditable="disabled ? 'false' : 'plaintext-only'" :role="role" :tabindex="disabled ? -1 : 0"
        :data-cell="cell" :data-placeholder="placeholder" :aria-placeholder="placeholder || null" :title="label || null" :aria-label="label || null"
        :aria-invalid="invalid" :aria-disabled="disabled || null" :aria-multiline="multiline ? 'true' : 'false'" :dir="dir" :inputmode="inputmode" spellcheck="false"
        @input="typed" @paste="paste" @keydown="key" @compositionstart="onCompositionStart" @compositionend="composed"
        @focus="$emit('focus', $event)" @blur="$emit('blur', $event)"></div>
    `,
};
