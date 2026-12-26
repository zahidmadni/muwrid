import { computed, ref, watch } from 'vue';

/** Keeps the quantity to add within what the product and the cart still allow. */
export function useCartQuantity(props, emit) {
    const minimum = computed(() => Math.max(1, props.product.minimum - props.inCart));
    const maximum = computed(() => props.product.maximum - props.inCart);
    const quantity = ref(minimum.value);
    const error = ref('');
    watch(minimum, value => { if (Number(quantity.value) < value) quantity.value = value; });
    watch(maximum, value => { if (value >= minimum.value && Number(quantity.value) > value) quantity.value = value; });

    function setQuantity(value) {
        quantity.value = value;
        const numeric = Number(value);
        error.value = Number.isSafeInteger(numeric) && numeric >= minimum.value && numeric <= maximum.value
            ? '' : props.labels.invalid_quantity;
    }

    function add(event) {
        setQuantity(quantity.value);
        if (!error.value && !props.busy) emit('add', props.product, Number(quantity.value), event.currentTarget);
    }

    return { minimum, maximum, quantity, error, setQuantity, add };
}
