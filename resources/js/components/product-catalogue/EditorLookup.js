import { computed, nextTick, ref } from 'vue';

export default {
    props: ['modelValue', 'choices', 'labels', 'disabled', 'field', 'fallback', 'invalid', 'label'],
    emits: ['update:modelValue'],
    setup(props, { emit }) {
        const open = ref(false);
        const query = ref('');
        const input = ref(null);
        const trigger = ref(null);
        const selected = computed(() => props.choices.find(choice => String(choice.id) === String(props.modelValue)) ?? props.fallback);
        const matching = computed(() => {
            const term = query.value.trim().toLocaleLowerCase();
            return props.choices.filter(choice => !term || `${choice.name} ${choice.code ?? ''}`.toLocaleLowerCase().includes(term));
        });
        function show() {
            open.value = !open.value;
            query.value = '';
            if (open.value) nextTick(() => input.value?.focus());
        }
        function close() {
            open.value = false;
            trigger.value?.focus();
        }
        function select(id) {
            emit('update:modelValue', id);
            close();
        }
        function focusOption(event) {
            event.preventDefault();
            const buttons = [...event.currentTarget.querySelectorAll('.product-lookup-option')];
            const current = buttons.indexOf(document.activeElement);
            const next = event.key === 'ArrowDown' ? current + 1 : (current < 0 ? buttons.length - 1 : current - 1);
            buttons[Math.min(Math.max(0, next), buttons.length - 1)]?.focus();
        }

        return { open, query, input, trigger, selected, matching, show, close, select, focusOption };
    },
    template: `
        <div class="product-lookup" @focusout="!$event.currentTarget.contains($event.relatedTarget) && (open = false)" @keydown.esc.stop="open && close()">
            <button ref="trigger" :id="'product-field-'+field" type="button" class="product-lookup-trigger"
                :aria-label="label + ': ' + (selected?.name ?? labels.select)" :aria-expanded="open" :aria-controls="'product-options-'+field"
                :aria-invalid="invalid || undefined" :disabled="disabled" @click="show">
                <span>{{ selected?.name ?? labels.select }}</span><span aria-hidden="true">⌄</span>
            </button>
            <div v-if="open" class="product-lookup-menu" :id="'product-options-'+field" @keydown.down="focusOption" @keydown.up="focusOption">
                <input ref="input" v-model="query" type="search" :placeholder="labels.search" :aria-label="labels.search">
                <div class="product-lookup-list">
                    <button v-if="modelValue && !query" type="button" class="product-lookup-option" @click="select('')">{{ labels.clear }}</button>
                    <button v-for="choice in matching" :key="choice.id" type="button" class="product-lookup-option"
                        :aria-pressed="String(choice.id) === String(modelValue)" @click="select(choice.id)">
                        <span>{{ choice.name }}</span><small v-if="choice.code">{{ labels.vendor_reference }} {{ choice.code }} · {{ labels.vendor_eligible }}</small>
                    </button>
                    <p v-if="!matching.length">{{ labels.no_matches }}</p>
                </div>
            </div>
        </div>
    `,
};
