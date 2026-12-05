export default {
    props: ['value', 'minimum', 'maximum', 'disabled', 'labels', 'name', 'live'],
    emits: ['update'],
    template: `
        <div class="bm-quantity">
            <button type="button" :aria-label="labels.decrease" :disabled="disabled || Number(value) <= minimum"
                @click="$emit('update', Math.max(minimum, Number(value) - 1))">−</button>
            <input type="number" inputmode="numeric" :min="minimum" :max="maximum" step="1" :value="value" :disabled="disabled"
                :aria-label="labels.quantity + ' ' + name" @input="live && $emit('update', $event.target.value)"
                @change="!live && $emit('update', $event.target.value)">
            <button type="button" :aria-label="labels.increase" :disabled="disabled || Number(value) >= maximum"
                @click="$emit('update', Math.min(maximum, Math.max(minimum, Number(value) + 1)))">+</button>
        </div>
    `,
};
