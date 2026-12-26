import { computed, nextTick, ref, watch } from 'vue';
import { requestCatalog, requestError } from '../catalog/api.js';
import { showToast } from '../buyer-marketplace/toast.js';
import { cents, latin } from './BuyerPriceField.js';

/** Changes or reverts many Muwrid prices: choose a rule, review the counts, then apply. */
export default {
    props: ['config', 'number'],
    emits: ['applied'],
    setup(props, { emit, expose }) {
        const { labels, url, csrf } = props.config;
        const dialog = ref(null);
        const field = ref(null);
        const action = ref('update');
        const products = ref([]);
        const rule = ref(props.config.rules[0]);
        const value = ref('');
        const result = ref(null);
        const done = ref(false);
        const busy = ref(false);
        const error = ref('');
        const reverting = computed(() => action.value === 'revert');
        const count = computed(() => Object.keys(result.value?.changed ?? {}).length);
        const skipped = computed(() => {
            if (!result.value) return [];
            const reasons = new Map(result.value.skipped.map(item => [item.id, item.reason]));
            return products.value.filter(product => reasons.has(product.id))
                .map(product => ({ id: product.id, name: product.name, reason: labels.reasons[reasons.get(product.id)] }));
        });
        watch([rule, value], () => { result.value = null; error.value = ''; });

        async function send(preview) {
            busy.value = true;
            error.value = '';
            try {
                const response = await requestCatalog(`${url}/prices`, { method: 'PATCH', csrfToken: csrf, body: {
                    ids: products.value.map(product => product.id), preview,
                    ...(reverting.value ? { rule: 'revert' } : { rule: rule.value, value: latin(value.value) }),
                } });
                result.value = response;
                if (preview) return;
                done.value = true;
                emit('applied', response.changed);
                // The dialog stays open to list skipped products, and would cover the alert.
                if (skipped.value.length) return;
                dialog.value.close();
                showToast((reverting.value ? labels.bulk_reverted : labels.bulk_saved).replace(':count', props.number(count.value)));
            } catch (exception) {
                error.value = requestError(exception, labels);
            } finally {
                busy.value = false;
            }
        }

        function submit() {
            if (busy.value) return;
            if (result.value) return count.value ? send(false) : undefined;
            if (!reverting.value && cents(latin(value.value)) === null) error.value = labels.bulk_invalid;
            else send(true);
        }

        async function open(name, items) {
            action.value = name;
            products.value = items;
            value.value = '';
            result.value = null;
            done.value = false;
            error.value = '';
            dialog.value.showModal();
            await nextTick();
            if (reverting.value) send(true);
            else field.value.focus();
        }
        expose({ open });

        return { labels, dialog, field, action, products, rule, value, result, done, busy, error, reverting, count, skipped, submit };
    },
    template: `
        <dialog ref="dialog" class="cw-dialog bp-bulk" aria-labelledby="bp-bulk-title" @cancel="busy && $event.preventDefault()">
            <form novalidate @submit.prevent="submit">
                <div class="cw-dialog-head">
                    <h3 id="bp-bulk-title">{{ reverting ? labels.revert_selected : labels.update_selected }} <span class="cw-count cw-total">{{ number(products.length) }}</span></h3>
                    <button class="cw-btn" type="button" :disabled="busy" @click="dialog.close()">{{ labels.close }}</button>
                </div>
                <div v-if="!reverting && !done" class="bp-rule">
                    <label>{{ labels.set_by }}<select v-model="rule" :disabled="busy"><option v-for="item in config.rules" :key="item" :value="item">{{ labels.rules[item] }}</option></select></label>
                    <label>{{ ['percent_off', 'percent_on', 'cost_percent'].includes(rule) ? labels.percentage : labels.amount }}
                        <input ref="field" v-model="value" type="text" inputmode="decimal" dir="ltr" maxlength="9" autocomplete="off" :readonly="busy" :aria-invalid="Boolean(error)"></label>
                </div>
                <div v-if="result" aria-live="polite">
                    <dl class="bp-counts">
                        <dt>{{ done ? (reverting ? labels.reverted : labels.updated) : (reverting ? labels.to_revert : labels.to_change) }}</dt><dd>{{ number(count) }}</dd>
                        <template v-if="!done && result.unchanged"><dt>{{ reverting ? labels.unchanged_revert : labels.unchanged }}</dt><dd>{{ number(result.unchanged) }}</dd></template>
                        <template v-if="skipped.length"><dt>{{ labels.skipped }}</dt><dd>{{ number(skipped.length) }}</dd></template>
                    </dl>
                    <ul v-if="skipped.length" class="bp-skipped" tabindex="0" :aria-label="labels.skipped">
                        <li v-for="item in skipped" :key="item.id"><bdi>{{ item.name }}</bdi><span class="cw-tag cw-rejected">{{ item.reason }}</span></li>
                    </ul>
                </div>
                <p v-if="error" class="cw-error" role="alert">{{ error }}</p>
                <div v-if="!done" class="cw-filter-actions">
                    <button class="cw-btn" type="button" :disabled="busy" @click="dialog.close()">{{ labels.cancel }}</button>
                    <button class="cw-btn cw-primary" type="submit" :disabled="busy || (result && !count)" :aria-busy="busy">{{ result || reverting ? labels.apply : labels.review }}</button>
                </div>
            </form>
        </dialog>
    `,
};
