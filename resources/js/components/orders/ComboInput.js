import { nextTick, onBeforeUnmount, ref } from 'vue';
import EditableText from './EditableText.js';

/**
 * The one searchable dropdown used by the order popups: buyer, product search, and the SKU and
 * warehouse cells of the import grid.
 *
 * The search box is an EditableText (not an <input>), so no browser can autofill it, show saved
 * addresses or form history over the list, or write an old value back after a pick.
 */
export default {
    components: { EditableText },
    inheritAttrs: false,
    props: {
        modelValue: { type: String, default: '' },
        search: { type: Function, required: true },
        itemKey: { type: Function, required: true },
        label: { type: String, default: '' },
        placeholder: { type: String, default: '' },
        emptyText: { type: String, default: '' },
        loadingText: { type: String, default: '' },
        invalid: Boolean,
        disabled: Boolean,
        clearOnPick: Boolean,
        inputClass: { type: [String, Array, Object], default: '' },
        cell: { type: String, default: null },
        minWidth: { type: Number, default: 320 },
        delay: { type: Number, default: 200 },
    },
    emits: ['update:modelValue', 'pick', 'input', 'enter', 'focus', 'blur'],
    setup(props, { emit, expose }) {
        const field = ref(null);
        const node = () => field.value?.el;
        const open = ref(false);
        const items = ref([]);
        const loading = ref(false);
        const active = ref(0);
        const place = ref({ top: 0, left: 0, width: props.minWidth });
        const listId = 'cb-'+Math.random().toString(36).slice(2, 9);
        let timer;
        let request;
        let pendingEnter = false;

        function position() {
            if (!node()) return;
            const rect = node().getBoundingClientRect();
            const width = Math.max(rect.width, props.minWidth);
            const left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8));
            place.value = { top: rect.bottom + 4, left, width };
        }
        function listen(on) {
            const method = on ? 'addEventListener' : 'removeEventListener';
            window[method]('scroll', position, true);
            window[method]('resize', position);
        }
        function run(term) {
            clearTimeout(timer);
            loading.value = true;
            timer = setTimeout(async () => {
                request?.abort();
                const current = new AbortController();
                request = current;
                try {
                    const found = await props.search(term.trim(), current.signal);
                    if (current.signal.aborted) return;
                    items.value = found ?? [];
                    active.value = 0;
                    loading.value = false;
                    if (pendingEnter) {
                        pendingEnter = false;
                        if (items.value[0]) pick(items.value[0]);
                    }
                } catch {
                    if (!current.signal.aborted) { items.value = []; loading.value = false; }
                }
            }, props.delay);
        }
        function show() {
            if (props.disabled) return;
            position();
            if (!open.value) listen(true);
            open.value = true;
            run(props.clearOnPick ? (node()?.textContent ?? '') : props.modelValue);
        }
        function hide() {
            if (open.value) listen(false);
            open.value = false;
            pendingEnter = false;
            clearTimeout(timer);
            request?.abort();
        }
        function pick(item) {
            if (!item) return;
            emit('pick', item);
            if (props.clearOnPick) emit('update:modelValue', '');
            hide();
            // The parent updates the model in its pick handler; show exactly that once it has rendered.
            nextTick(() => field.value?.set(props.clearOnPick ? '' : props.modelValue));
        }
        function typed(text) {
            emit('update:modelValue', text);
            emit('input', text);
            if (!open.value) { position(); listen(true); open.value = true; }
            run(text);
        }
        function key(event) {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (!open.value) { show(); return; }
                const count = items.value.length;
                if (count) active.value = (active.value + (event.key === 'ArrowDown' ? 1 : -1) + count) % count;
            } else if (event.key === 'Enter') {
                event.preventDefault();
                if (open.value && loading.value) pendingEnter = true;
                else if (open.value && items.value[active.value]) pick(items.value[active.value]);
                else emit('enter', event);
                return;
            } else if (event.key === 'Escape' && open.value) {
                event.preventDefault();
                event.stopPropagation();
                hide();
            } else if (event.key === 'Tab') {
                hide();
            }
        }
        function focus(event) {
            emit('focus', event);
            show();
        }
        function blur(event) {
            emit('blur', event);
            hide();
        }
        onBeforeUnmount(hide);
        expose({ focus: () => field.value?.focus() });

        return { field, open, items, loading, active, place, listId, pick, typed, key, focus, blur };
    },
    template: `
      <EditableText ref="field" :model-value="modelValue" :class="inputClass" :cell="cell" :label="label" :placeholder="placeholder" :disabled="disabled" :invalid="invalid"
        role="combobox" aria-autocomplete="list" :aria-expanded="open" :aria-controls="listId"
        @input="typed" @focus="focus" @blur="blur" @keydown="key"/>
      <ul v-if="open" :id="listId" class="boi-picker" role="listbox" :style="{ top: place.top+'px', left: place.left+'px', width: place.width+'px' }" @mousedown.prevent>
        <li v-if="loading && !items.length" class="boi-picker-empty">{{ loadingText }}</li>
        <li v-else-if="!items.length" class="boi-picker-empty">{{ emptyText }}</li>
        <li v-for="(item, position) in items" :key="itemKey(item)" role="option" :aria-selected="position===active"
          :class="{ 'boi-picker-active': position===active }" @mouseenter="active=position" @mousedown.prevent="pick(item)">
          <slot :item="item"/>
        </li>
      </ul>
    `,
};
