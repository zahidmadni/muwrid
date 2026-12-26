import { computed, ref } from 'vue';

const LIMIT = 20;
const LENGTH = 50;

// Same rules as ProductTags::name on the server, so a tag looks the same before and after saving.
function tagName(value) {
    const name = value.normalize('NFKC').toLowerCase().replace(/[\u0640\u064B-\u065F\u0670]/g, '').trim()
        .replace(/[\s_]+/g, '_').replace(/[^\p{L}\p{M}\p{N}_-]/gu, '').replace(/^[_-]+|[_-]+$/g, '');
    return [...name].slice(0, LENGTH).join('').replace(/[_-]+$/, '');
}

export default {
    props: { modelValue: Array, suggestions: Array, copy: Object, disabled: Boolean, error: String },
    emits: ['update:modelValue'],
    setup(props, { emit }) {
        const text = ref('');
        const input = ref(null);
        const open = ref(false);
        const active = ref(-1);
        const matching = computed(() => {
            const term = tagName(text.value);
            const free = props.suggestions.filter(tag => !props.modelValue.includes(tag) && tag !== term && tag.includes(term));
            return free.sort((a, b) => b.startsWith(term) - a.startsWith(term)).slice(0, 8);
        });
        const full = computed(() => props.modelValue.length >= LIMIT);

        function add(value) {
            const names = value.split(/[#＃,،;؛\n]+/).map(tagName).filter(Boolean);
            const next = [...new Set([...props.modelValue, ...names])].slice(0, LIMIT);
            if (next.length !== props.modelValue.length) emit('update:modelValue', next);
            text.value = '';
            active.value = -1;
        }
        function remove(tag) {
            emit('update:modelValue', props.modelValue.filter(item => item !== tag));
            input.value?.focus();
        }
        function typed() {
            open.value = true;
            active.value = -1;
            // A separator, or a second #, finishes the tag before it.
            if (/[,،;؛\n]|[^#＃\s]\s*[#＃]/.test(text.value)) {
                const cut = text.value.search(/[#＃,،;؛\n][^#＃,،;؛\n]*$/);
                const rest = text.value.slice(cut).replace(/^[,،;؛\n]/, '');
                add(text.value.slice(0, cut));
                text.value = rest;
            }
        }
        function paste(event) {
            const value = event.clipboardData.getData('text');
            if (!/[#＃,،;؛\n]/.test(value)) return;
            event.preventDefault();
            add(text.value + value);
        }
        function enter(event) {
            if (event.isComposing) return;
            event.preventDefault();
            add(matching.value[active.value] ?? text.value);
        }
        function move(step) {
            open.value = true;
            const count = matching.value.length;
            if (count) active.value = active.value < 0 && step < 0 ? count - 1 : (active.value + step + count) % count;
        }
        function backspace(event) {
            if (!text.value && !event.repeat && props.modelValue.length) emit('update:modelValue', props.modelValue.slice(0, -1));
        }
        function blur() {
            open.value = false;
            add(text.value);
        }

        return { text, input, open, active, matching, full, add, remove, typed, paste, enter, move, backspace, blur };
    },
    template: `
        <div class="pe-tags">
            <div class="pe-tags-box" :class="{'pe-invalid':error}" @click.self="input?.focus()">
                <span v-for="tag in modelValue" :key="tag" class="pe-tag"><bdi>#{{ tag }}</bdi>
                    <button type="button" :disabled="disabled" :aria-label="copy.remove_tag + ': ' + tag" @click="remove(tag)">×</button>
                </span>
                <input v-if="!full" ref="input" id="product-field-tags" v-model="text" type="text" :dir="text ? 'auto' : undefined" autocomplete="off" maxlength="50"
                    :placeholder="modelValue.length ? '' : copy.add_tag" :disabled="disabled" role="combobox" aria-autocomplete="list"
                    :aria-expanded="open && matching.length > 0" aria-controls="product-tag-options"
                    :aria-activedescendant="active < 0 ? undefined : 'product-tag-option-' + active" :aria-invalid="Boolean(error) || undefined"
                    @input="typed" @paste="paste" @focus="open=true" @click="open=true" @blur="blur" @keydown.enter="enter"
                    @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.backspace="backspace" @keydown.esc="open=false">
            </div>
            <div v-if="!full && open && matching.length" id="product-tag-options" class="product-lookup-menu" role="listbox" :aria-label="copy.suggested_tags">
                <div v-for="(tag,index) in matching" :key="tag" :id="'product-tag-option-'+index" role="option" :aria-selected="index===active"
                    class="pe-tag-option" @mousedown.prevent="add(tag)"><bdi>#{{ tag }}</bdi></div>
            </div>
            <small v-if="error" class="pe-error">{{ error }}</small>
        </div>
    `,
};
