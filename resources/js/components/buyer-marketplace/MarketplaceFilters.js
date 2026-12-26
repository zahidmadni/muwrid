import { computed, ref } from 'vue';
import FilterDrawer from '../FilterDrawer.js';
import { optionGroups, selectedIds } from './filter-groups.js';
import './marketplace-filters.css';

export default {
    components: { FilterDrawer },
    props: {
        filters: { type: Object, required: true },
        options: { type: Object, required: true },
        labels: { type: Object, required: true },
    },
    emits: ['apply'],
    setup(props, { emit }) {
        const empty = () => ({ category_id: [], brand: [], min: '', max: '', stock: false });
        const draft = ref(empty());
        const groups = computed(() => optionGroups
            .map(group => ({ ...group, items: props.options[group.options] }))
            .filter(group => group.items.length));
        const activeCount = computed(() => {
            const { filters } = props;
            return optionGroups.reduce((count, { key }) => count + selectedIds(filters[key]).length, 0)
                + [filters.category && !filters.category_id, filters.source, filters.availability, filters.min !== '' || filters.max !== '']
                    .filter(Boolean).length;
        });

        function open() {
            const { filters } = props;
            draft.value = {
                ...Object.fromEntries(optionGroups.map(({ key }) => [key, selectedIds(filters[key])])),
                min: filters.min, max: filters.max, stock: filters.availability === 'stock',
            };
        }

        // A category already includes its subcategories.
        const included = (group, item) => item.parent !== null && item.parent !== undefined && draft.value[group.key].includes(item.parent);

        function toggle(group, item, checked) {
            const dropped = [item.id, ...(checked ? group.items.filter(({ parent }) => parent === item.id).map(({ id }) => id) : [])];
            const kept = draft.value[group.key].filter(id => !dropped.includes(id));
            draft.value[group.key] = checked ? [...kept, item.id] : kept;
        }

        function apply() {
            const { stock, min, max, ...ids } = draft.value;
            const prices = [min, max].map(value => String(value ?? ''));
            if (prices.every(Boolean) && Number(prices[0]) > Number(prices[1])) prices.reverse();
            const changes = {
                ...Object.fromEntries(Object.entries(ids).map(([key, values]) => [key, values.join(',')])),
                min: prices[0], max: prices[1], availability: stock ? 'stock' : '',
            };
            if (changes.category_id) changes.category = '';
            emit('apply', changes);
        }

        function reset() {
            draft.value = empty();
        }

        return { draft, groups, activeCount, open, included, toggle, apply, reset };
    },
    template: `
        <filter-drawer :title="labels.filters" :close-label="labels.close" :apply-label="labels.apply" :reset-label="labels.clear"
            :active-count="activeCount" @open="open" @apply="apply" @reset="reset">
            <fieldset v-for="group in groups" :key="group.key" class="bmf-group">
                <legend>{{ labels[group.label] }}</legend>
                <div class="bmf-options">
                    <label v-for="item in group.items" :key="item.id" :class="{ 'is-child': item.parent }">
                        <input type="checkbox" :checked="draft[group.key].includes(item.id) || included(group, item)"
                            :disabled="included(group, item)" @change="toggle(group, item, $event.target.checked)">
                        <bdi>{{ item.label }}</bdi>
                    </label>
                </div>
            </fieldset>
            <fieldset class="bmf-group">
                <legend>{{ labels.price }}</legend>
                <div class="bmf-price">
                    <input v-model="draft.min" type="number" min="0" max="42949672.95" step="0.01" inputmode="decimal" :placeholder="labels.price_from_hint" :aria-label="labels.price_min">
                    <span aria-hidden="true">–</span>
                    <input v-model="draft.max" type="number" min="0" max="42949672.95" step="0.01" inputmode="decimal" :placeholder="labels.price_to_hint" :aria-label="labels.price_max">
                </div>
            </fieldset>
            <fieldset v-if="options.stock || draft.stock" class="bmf-group">
                <legend>{{ labels.availability }}</legend>
                <div class="bmf-options">
                    <label><input v-model="draft.stock" type="checkbox">{{ labels.in_stock }}</label>
                </div>
            </fieldset>
        </filter-drawer>
    `,
};
