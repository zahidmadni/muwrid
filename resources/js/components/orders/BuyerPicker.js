import { nextTick, ref } from 'vue';
import { requestCatalog } from '../catalog/api.js';
import ComboInput from './ComboInput.js';
import OrderIcon from './OrderIcon.js';

/**
 * Choose the customer with one searchable field: type a buyer's name, email or company.
 * The chosen buyer is shown as a button rather than an input value, and carries its company,
 * so callers never ask for the company separately.
 */
export default {
    components: { ComboInput, OrderIcon },
    props: {
        modelValue: { type: Object, default: null },
        url: { type: String, required: true },
        labels: { type: Object, required: true },
        disabled: Boolean,
        invalid: Boolean,
    },
    emits: ['update:modelValue'],
    setup(props, { emit }) {
        const query = ref('');
        const editing = ref(false);
        const combo = ref(null);

        async function search(term, signal) {
            const url = new URL(props.url, window.location.origin);
            if (term) url.searchParams.set('q', term);
            return requestCatalog(url, { signal });
        }
        function edit() {
            editing.value = true;
            query.value = '';
            nextTick(() => combo.value?.focus());
        }
        function choose(buyer) {
            emit('update:modelValue', buyer);
            editing.value = false;
            document.activeElement?.blur();
        }
        function clear() {
            emit('update:modelValue', null);
            edit();
        }

        return { query, editing, combo, search, edit, choose, clear };
    },
    template: `
      <div :class="['boi-buyer', { 'boi-buyer-invalid': invalid }]">
        <span class="boi-buyer-icon"><OrderIcon name="user"/></span>
        <button v-if="modelValue && !editing" type="button" class="boi-buyer-chosen" :disabled="disabled" :title="labels.buyer" @click="edit">
          <strong>{{ modelValue.name }}</strong><span v-if="modelValue.company">· {{ modelValue.company }}</span>
        </button>
        <ComboInput v-else ref="combo" v-model="query" input-class="boi-buyer-input" :search="search" :item-key="buyer => buyer.id" clear-on-pick
          :label="labels.buyer" :placeholder="labels.choose_buyer" :empty-text="labels.no_buyers" :loading-text="labels.loading_buyers"
          :invalid="invalid" :disabled="disabled" :min-width="0" @pick="choose" @blur="editing = false" v-slot="{ item }">
          <span class="boi-buyer-avatar">{{ (item.name || '?').trim().charAt(0).toUpperCase() }}</span>
          <span class="boi-picker-copy"><strong>{{ item.name }}</strong><small><template v-if="item.company">{{ item.company }}</template><template v-if="item.company && item.email"> · </template><bdi v-if="item.email">{{ item.email }}</bdi></small></span>
        </ComboInput>
        <button v-if="modelValue && !editing && !disabled" type="button" class="boi-buyer-clear" :aria-label="labels.clear_buyer" :title="labels.clear_buyer" @click="clear"><OrderIcon name="close"/></button>
      </div>
    `,
};
