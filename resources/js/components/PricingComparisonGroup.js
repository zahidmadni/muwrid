import { defineComponent, h, onBeforeUnmount, ref, watch } from 'vue';

export default defineComponent({
    name: 'PricingComparisonGroup',
    props: {
        label: { type: String, required: true },
        rows: { type: Array, required: true },
    },
    setup(props) {
        const expanded = ref(true);
        const rowIds = props.rows.map((row) => row.id).join(' ');

        function showRows(visible) {
            for (const row of props.rows) {
                row.hidden = !visible;
            }
        }

        watch(expanded, showRows);
        onBeforeUnmount(() => showRows(true));

        return () => h('button', {
            type: 'button',
            class: 'mawrid-compare-group-toggle',
            'aria-expanded': expanded.value,
            'aria-controls': rowIds,
            onClick: () => { expanded.value = !expanded.value; },
        }, [
            props.label,
            h('span', { class: 'mawrid-compare-group-indicator', 'aria-hidden': 'true' }, expanded.value ? '−' : '+'),
        ]);
    },
});
