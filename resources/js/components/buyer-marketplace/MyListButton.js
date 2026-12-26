import { computed } from 'vue';
import OrderIcon from '../orders/OrderIcon.js';

export default {
    components: { OrderIcon },
    props: ['product', 'myList'],
    emits: ['list'],
    setup(props) {
        const listed = computed(() => props.myList.ids.has(props.product.id));
        return { listed };
    },
    template: `
        <button type="button" class="btn btn-light" :class="{ 'is-listed': listed }" :aria-pressed="listed"
            :aria-label="myList.labels.add + ' ' + product.name" :title="listed ? myList.labels.remove : myList.labels.add"
            :disabled="myList.busy.has(product.id)" @click="$emit('list', product)">
            <order-icon :name="listed ? 'check' : 'bookmark'" /><span>{{ listed ? myList.labels.listed : myList.labels.add }}</span>
        </button>
    `,
};
