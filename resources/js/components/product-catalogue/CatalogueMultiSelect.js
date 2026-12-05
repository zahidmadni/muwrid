import { computed, ref } from 'vue';

export default {
    props: ['modelValue', 'options', 'label', 'copy'],
    emits: ['update:modelValue', 'open'],
    setup(props, { emit }) {
        const search = ref('');
        const matches = computed(() => {
            const term = search.value.trim().toLocaleLowerCase();
            return (props.options ?? []).filter(item => item.name.toLocaleLowerCase().includes(term)).slice(0, 100);
        });
        function toggle(id) {
            const ids = props.modelValue ?? [];
            emit('update:modelValue', ids.includes(id) ? ids.filter(value => value !== id) : [...ids, id]);
        }
        return { search, matches, toggle };
    },
    template: `
        <details class="cw-multiselect" @toggle="$event.target.open && $emit('open')"
            @keydown.esc.stop="$event.currentTarget.open=false; $event.currentTarget.querySelector('summary').focus()"
            @focusout="!$event.currentTarget.contains($event.relatedTarget) && ($event.currentTarget.open=false)">
            <summary>{{ label }}<span v-if="modelValue?.length" class="cw-count">{{ modelValue.length }}</span><span aria-hidden="true">⌄</span></summary>
            <div class="cw-options">
                <input v-model="search" type="search" :placeholder="copy.search_options" :aria-label="label+' · '+copy.search_options">
                <div v-if="matches.length" class="cw-options-list">
                    <label v-for="item in matches" :key="item.id"><input type="checkbox" :checked="modelValue?.includes(item.id)" @change="toggle(item.id)"> {{ item.name }}</label>
                </div>
                <p v-else>{{ copy.no_options }}</p>
            </div>
        </details>
    `,
};
