import { computed, ref } from 'vue';

const MAX_ROWS = 100;

export function createVariantId() {
    // getRandomValues is available on HTTP origins where randomUUID is unavailable.
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
    return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
}

function combinationKey(options) {
    return JSON.stringify(options.map(({ name, value }) =>
        [name.trim().toLocaleLowerCase(), value.trim().toLocaleLowerCase()]).sort());
}

function optionsFrom(rows) {
    const groups = new Map();
    for (const row of rows.filter(row => row.enabled)) {
        for (const { name, value } of row.options) {
            if (!groups.has(name)) groups.set(name, new Set());
            groups.get(name).add(value);
        }
    }

    return [...groups].slice(0, 3).map(([name, values]) => ({ name, values: [...values].join(', ') }));
}

export default {
    props: ['rows', 'stock', 'media', 'copy', 'labels', 'permissions', 'disabled', 'stockDisabled', 'vendor', 'errors'],
    setup(props) {
        const options = ref(optionsFrom(props.rows));
        const selected = ref([]);
        const showOptions = ref(!props.rows.length);
        const error = ref('');
        const bulkField = ref(props.permissions.stock ? 'stock' : 'enabled');
        const bulkValue = ref('');
        const editableColumns = computed(() => [
            ...(props.permissions.cost ? ['vendor_cost'] : []),
            ...(props.permissions.price && !props.vendor ? ['price'] : []),
            ...(props.permissions.stock ? ['stock'] : []),
            'enabled',
        ]);
        const optionValues = values => [...new Map(values.split(/[,،\n]/).map(value => value.trim())
            .filter(Boolean).map(value => [value.toLocaleLowerCase(), value])).values()];
        const variantName = row => row.options.map(option => option.value).join(' / ');
        const all = computed(() => props.rows.length > 0 && selected.value.length === props.rows.length);

        function generate() {
            error.value = '';
            const axes = options.value.map(option => ({ name: option.name.trim(), values: optionValues(option.values) }));
            const invalid = axes.length === 0 || axes.some(axis => !axis.name || !axis.values.length
                || axis.name.length > 60 || axis.values.some(value => value.length > 60));
            if (invalid || new Set(axes.map(axis => axis.name.toLocaleLowerCase())).size !== axes.length
                || axes.reduce((count, axis) => count * axis.values.length, 1) > MAX_ROWS) {
                error.value = props.copy.variant_limit;
                return;
            }
            const saved = new Set(props.rows.map(row => combinationKey(row.options)));
            const combinations = axes.reduce((rows, { name, values }) => rows.flatMap(row =>
                values.map(value => [...row, { name, value }])), [[]]);
            const additions = combinations.filter(row => !saved.has(combinationKey(row)));
            if (props.rows.length + additions.length > MAX_ROWS) {
                error.value = props.copy.variant_limit;
                return;
            }
            for (const combination of additions) {
                props.rows.push({ id: createVariantId(), options: combination, enabled: true, image_id: null });
            }
            showOptions.value = false;
        }

        function remove(row) {
            if (row.sku) {
                row.enabled = false;
                return;
            }
            props.rows.splice(props.rows.indexOf(row), 1);
            delete props.stock[row.id];
            selected.value = selected.value.filter(id => id !== row.id);
        }

        function apply() {
            if (bulkField.value === 'stock' ? props.stockDisabled : props.disabled) return;
            for (const row of props.rows.filter(row => selected.value.includes(row.id))) {
                if (bulkField.value === 'stock') props.stock[row.id] = bulkValue.value;
                else if (bulkField.value === 'enabled') row.enabled = bulkValue.value === 'true';
                else row[bulkField.value] = bulkValue.value;
            }
        }

        return { options, selected, showOptions, error, bulkField, bulkValue, editableColumns, optionValues, variantName, all, generate, remove, apply };
    },
    template: `
        <div class="pe-variant-options">
            <div v-for="(option,index) in options" :key="index">
                <template v-if="showOptions">
                    <label>{{ copy.option_name }}<input v-model="option.name" maxlength="60" :disabled="disabled"></label>
                    <label>{{ copy.option_values }}<input v-model="option.values" :disabled="disabled"></label>
                    <button v-if="!disabled" class="btn btn-light btn-small" type="button" @click="options.splice(index,1)">{{ labels.remove }}</button>
                </template>
                <template v-else><strong>{{ option.name }}</strong><span v-for="value in optionValues(option.values)" :key="value" class="pe-chip">{{ value }}</span></template>
            </div>
            <div v-if="!disabled" class="pe-inline-actions">
                <button v-if="showOptions && options.length<3" type="button" class="btn pe-soft" @click="options.push({name:'',values:''})">+ {{ copy.add_option }}</button>
                <button v-if="!showOptions" type="button" class="btn pe-soft" @click="showOptions=true">{{ copy.edit_options }}</button>
                <button v-else-if="options.length" type="button" class="btn btn-light" @click="generate">{{ copy.generate }}</button>
            </div>
        </div>
        <p v-if="error" class="pe-error" role="alert">{{ error }}</p>
        <p v-if="!rows.length" class="pe-help">{{ copy.variant_empty }}</p>
        <p v-else-if="rows.some(row=>row.sku) && showOptions" class="pe-help">{{ copy.older_variants_retained }}</p>
        <div v-if="selected.length && (!disabled || !stockDisabled)" class="pe-variant-bulk">
            <select v-model="bulkField" :aria-label="copy.more_fields" @change="bulkValue=''">
                <option v-for="field in editableColumns" :key="field" :value="field" :disabled="field==='stock' ? stockDisabled : disabled">
                    {{ field==='stock' ? copy.stock : field==='enabled' ? copy.status : labels.fields[field] }}
                </option>
            </select>
            <select v-if="bulkField==='enabled'" v-model="bulkValue" :aria-label="copy.status">
                <option value="true">{{ copy.variant_enabled }}</option><option value="false">{{ copy.variant_disabled }}</option>
            </select>
            <input v-else v-model="bulkValue" :inputmode="bulkField==='stock'?'numeric':'decimal'" :aria-label="bulkField==='stock'?copy.stock:labels.fields[bulkField]">
            <button class="btn btn-light" type="button" :disabled="bulkValue===''" @click="apply">{{ copy.apply_selected }} ({{ selected.length }})</button>
        </div>
        <div v-if="rows.length" class="pe-variant-table" tabindex="0" role="region" :aria-label="copy.variants">
            <table>
                <thead><tr>
                    <th v-if="!disabled || !stockDisabled"><input type="checkbox" :checked="all" :aria-label="copy.select_all" @change="selected=$event.target.checked ? rows.map(row=>row.id) : []"></th>
                    <th>{{ copy.variant }}</th><th>{{ labels.fields.vendor_sku }}</th>
                    <th v-if="permissions.cost">{{ copy.cost }}</th><th>{{ copy.price }}</th>
                    <th v-if="permissions.stock">{{ copy.stock }}</th><th>{{ copy.more_fields }}</th>
                </tr></thead>
                <tbody><tr v-for="(row,index) in rows" :key="row.id">
                    <td v-if="!disabled || !stockDisabled"><input v-model="selected" type="checkbox" :value="row.id" :aria-label="variantName(row)"></td>
                    <td><div class="pe-variant-name">
                        <img v-if="media.find(item=>item.key===row.image_id)" :src="media.find(item=>item.key===row.image_id).url" alt="">
                        <span><strong>{{ variantName(row) }}</strong><small v-if="!row.enabled">{{ copy.variant_disabled }}</small></span>
                    </div></td>
                    <td><input v-model="row.vendor_sku" :disabled="disabled" :aria-label="variantName(row)+' '+labels.fields.vendor_sku" maxlength="100"></td>
                    <td v-if="permissions.cost"><input v-model="row.vendor_cost" :disabled="disabled" inputmode="decimal" :aria-label="variantName(row)+' '+copy.cost"></td>
                    <td><input v-if="permissions.price && !vendor" v-model="row.price" :disabled="disabled" inputmode="decimal" :aria-label="variantName(row)+' '+copy.price"><span v-else>{{ row.price ?? '—' }}</span></td>
                    <td v-if="permissions.stock"><input v-model="stock[row.id]" :disabled="stockDisabled" inputmode="numeric" :aria-label="variantName(row)+' '+copy.stock"></td>
                    <td>
                       <details class="pe-variant-detail" :open="Object.keys(errors).some(key=>key.startsWith('variants.'+index+'.')) || undefined">
                           <summary>{{ copy.more_fields }}</summary>
                           <label>{{ labels.fields.sku }}<input :value="row.sku ?? copy.generated" readonly></label>
                           <label>{{ labels.fields.barcode }}<input v-model="row.barcode" dir="ltr" :disabled="disabled" maxlength="64"></label>
                           <label>{{ copy.variant_image }}<select v-model="row.image_id" :disabled="disabled">
                               <option :value="null">{{ labels.none }}</option>
                               <option v-for="(item,position) in media" :key="item.key" :value="item.key">{{ copy.media }} {{ position+1 }}</option>
                           </select></label>
                           <label v-for="field in ['weight_kg','length_cm','width_cm','height_cm']" :key="field">{{ labels.fields[field] }}
                               <input v-model="row[field]" :disabled="disabled" inputmode="decimal">
                           </label>
                           <label class="pe-check"><input type="checkbox" v-model="row.enabled" :disabled="disabled">{{ copy.variant_enabled }}</label>
                           <small v-for="(messages,key) in errors" v-show="key.startsWith('variants.'+index+'.') || key==='variant_stock.'+row.id"
                               :key="key" class="pe-error">{{ messages[0] }}</small>
                           <button v-if="!disabled && !row.sku" type="button" class="btn btn-light btn-small" @click="remove(row)">{{ labels.remove }}</button>
                       </details>
                    </td>
                </tr></tbody>
            </table>
        </div>
    `,
};
