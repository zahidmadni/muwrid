import { computed } from 'vue';
import OrderIcon from '../orders/OrderIcon.js';
import { optionGroups, selectedIds } from './filter-groups.js';

export default {
    components: { OrderIcon },
    props: {
        filters: { type: Object, required: true },
        options: { type: Object, required: true },
        labels: { type: Object, required: true },
        number: { type: Function, required: true },
    },
    emits: ['change', 'clear'],
    setup(props) {
        const chips = computed(() => {
            const { filters, options, labels, number } = props;
            const result = optionGroups.flatMap(group => {
                const ids = selectedIds(filters[group.key]);
                return ids.map(id => ({
                    key: group.key + id,
                    label: options[group.options].find(option => option.id === id)?.label ?? labels[group.label],
                    changes: { [group.key]: ids.filter(other => other !== id).join(',') },
                }));
            });
            if (filters.category && !filters.category_id) {
                result.push({ key: 'category', label: filters.category, changes: { category: '' } });
            }
            if (filters.source) {
                result.push({ key: 'source', label: filters.source === 'mawrid' ? labels.mawrid : labels.supplier_catalog, changes: { source: '' } });
            }
            if (filters.min !== '' || filters.max !== '') {
                const template = filters.min === '' ? labels.price_to : filters.max === '' ? labels.price_from : labels.price_between;
                result.push({
                    key: 'price', changes: { min: '', max: '' },
                    label: template.replace('{min}', number(filters.min)).replace('{max}', number(filters.max)),
                });
            }
            if (filters.availability) result.push({ key: 'availability', label: labels.in_stock, changes: { availability: '' } });

            return result;
        });

        return { chips };
    },
    template: `
        <div v-if="chips.length" class="bmf-chips">
            <button v-for="chip in chips" :key="chip.key" type="button" :aria-label="labels.remove_filter + ': ' + chip.label"
                @click="$emit('change', chip.changes)"><bdi>{{ chip.label }}</bdi><order-icon name="close" /></button>
            <button type="button" class="text-link" @click="$emit('clear')">{{ labels.clear }}</button>
        </div>
    `,
};
