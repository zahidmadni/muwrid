import { computed } from 'vue';

export default {
    props: {
        meta: { type: Object, required: true },
        labels: { type: Object, required: true },
        loading: Boolean,
    },
    emits: ['change'],
    setup(props) {
        const numbers = computed(() => {
            const { current_page: current, last_page: last } = props.meta;
            const visible = [...new Set([1, current - 1, current, current + 1, last])]
                .filter(page => page >= 1 && page <= last)
                .sort((first, second) => first - second);

            return visible.flatMap((page, index) =>
                index && page - visible[index - 1] > 1 ? [`gap-${page}`, page] : [page]
            );
        });

        return { numbers };
    },
    template: `
        <nav v-if="meta.last_page > 1" class="warehouse-pagination" :aria-label="labels.pagination">
            <button class="btn btn-light btn-small" type="button" :disabled="loading || meta.current_page === 1" @click="$emit('change', meta.current_page - 1)">{{ labels.previous }}</button>
            <template v-for="page in numbers" :key="page">
                <span v-if="typeof page === 'string'" aria-hidden="true">…</span>
                <button v-else class="btn btn-small" :class="page === meta.current_page ? 'btn-primary' : 'btn-light'" type="button"
                    :aria-current="page === meta.current_page ? 'page' : undefined" :disabled="loading" @click="$emit('change', page)">{{ page }}</button>
            </template>
            <button class="btn btn-light btn-small" type="button" :disabled="loading || meta.current_page === meta.last_page" @click="$emit('change', meta.current_page + 1)">{{ labels.next }}</button>
        </nav>
    `,
};
