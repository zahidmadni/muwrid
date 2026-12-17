import { ref } from 'vue';
import { requestCatalog } from '../catalog/api.js';
import EditableText from './EditableText.js';

/**
 * Order reference: type one, or press Generate to get a unique one from the server. It stays editable.
 * Used by the admin Create order popup and the buyer's Create order page.
 */
export default {
    components: { EditableText },
    props: {
        modelValue: { type: String, default: '' },
        url: { type: String, required: true },
        labels: { type: Object, required: true },
        placeholder: { type: String, default: '' },
        invalid: Boolean,
        disabled: Boolean,
    },
    emits: ['update:modelValue'],
    setup(props, { emit }) {
        const loading = ref(false);
        const failed = ref(false);

        async function generate() {
            if (loading.value) return;
            loading.value = true;
            failed.value = false;
            try {
                const result = await requestCatalog(props.url);
                emit('update:modelValue', result.reference);
            } catch {
                failed.value = true;
            } finally {
                loading.value = false;
            }
        }

        return { loading, failed, generate };
    },
    template: `
      <span class="oc-reference">
        <EditableText :model-value="modelValue" class="oc-text" :maxlength="64" :placeholder="placeholder" :label="labels.reference"
          :invalid="invalid" :disabled="disabled" @update:model-value="value => $emit('update:modelValue', value)"/>
        <button type="button" class="ow-btn oc-generate" :title="labels.generate_hint" :disabled="disabled || loading" @click="generate">
          <span v-if="loading" class="boi-spinner"></span>{{ labels.generate }}
        </button>
      </span>
      <small v-if="failed" class="oc-line-error">{{ labels.generate_error }}</small>
    `,
};
