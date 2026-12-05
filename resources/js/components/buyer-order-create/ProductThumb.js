import { ref, watch } from 'vue';
import OrderIcon from '../orders/OrderIcon.js';

export default {
    props: ['image'],
    components: { OrderIcon },
    setup(props) {
        const failed = ref(false);
        watch(() => props.image, () => { failed.value = false; });
        return { failed };
    },
    template: `
        <span class="boc-thumb">
            <img v-if="image && !failed" :src="image" width="44" height="44" loading="lazy" alt="" @error="failed = true">
            <slot v-else><order-icon name="box" /></slot>
        </span>
    `,
};
