import { computed, ref, watch } from 'vue';
import { requestCatalog, requestError } from '../catalog/api.js';
import { showToast } from '../buyer-marketplace/toast.js';

const text = cents => cents === null ? '' : (cents / 100).toFixed(2);
export const latin = value => value.replace(/[٠-٩]/g, digit => '٠١٢٣٤٥٦٧٨٩'.indexOf(digit)).replace('٫', '.').trim();

export function cents(value) {
    if (!/^\d{1,6}(?:\.\d{1,2})?$/.test(value)) return null;
    const [whole, fraction = ''] = value.split('.');
    return Number(whole) * 100 + Number(fraction.padEnd(2, '0'));
}

/** One product's Muwrid price: type and save, or clear it to return to the normal price. */
export default {
    props: ['product', 'config', 'money'],
    emits: ['saved'],
    setup(props, { emit }) {
        const { labels, url, csrf } = props.config;
        const value = ref(text(props.product.agreed));
        const saving = ref(false);
        const error = ref('');
        const changed = computed(() => {
            const typed = latin(value.value);
            return typed !== '' && (cents(typed) ?? -1) !== props.product.agreed;
        });
        watch(value, () => { error.value = ''; });
        // Bulk actions change the price from outside.
        watch(() => props.product.agreed, reset);

        async function send(price) {
            if (saving.value) return;
            saving.value = true;
            error.value = '';
            try {
                const { agreed } = await requestCatalog(`${url}/${props.product.id}/price`, { method: 'PUT', csrfToken: csrf, body: { price } });
                emit('saved', agreed);
                value.value = text(agreed);
                showToast(agreed === null ? labels.cleared : labels.saved, { name: props.product.name });
            } catch (exception) {
                error.value = requestError(exception, labels);
            } finally {
                saving.value = false;
            }
        }

        function save() {
            if (!changed.value) return;
            const price = cents(latin(value.value));
            if (!price) error.value = labels.invalid;
            else if (price < (props.product.cost ?? 0)) error.value = labels.below_cost.replace(':price', props.money(props.product.cost));
            else send(text(price));
        }

        function reset() {
            value.value = text(props.product.agreed);
        }

        return { labels, value, saving, error, changed, save, send, reset, placeholder: text(props.product.price) };
    },
    template: `
        <form class="bp-field" novalidate @submit.prevent="save">
            <div>
                <input v-model="value" type="text" inputmode="decimal" dir="ltr" maxlength="9" autocomplete="off" :placeholder="placeholder" :readonly="saving"
                    :aria-label="labels.price + ' ' + product.name" :aria-invalid="Boolean(error)" @keydown.esc="reset">
                <button v-if="changed" class="cw-btn cw-primary cw-icon" type="submit" :disabled="saving" :aria-busy="saving" :title="labels.save"
                    :aria-label="labels.save + ' ' + product.name"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg></button>
                <button v-else-if="product.agreed !== null" class="cw-btn cw-icon" type="button" :disabled="saving" :title="labels.clear"
                    :aria-label="labels.clear + ' ' + product.name" @click="send(null)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9h11a5 5 0 0 1 0 10H9M4 9l4-4M4 9l4 4"/></svg></button>
            </div>
            <small v-if="error" role="alert">{{ error }}</small>
        </form>
    `,
};
