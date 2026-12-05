import { onBeforeUnmount, ref, watch } from 'vue';
import { catalogUrl, requestCatalog, requestError } from './api.js';

export default {
    props: {
        id: { type: String, required: true },
        label: { type: String, required: true },
        placeholder: { type: String, required: true },
        url: { type: String, required: true },
        labels: { type: Object, required: true },
        modelValue: { type: Array, required: true },
        params: { type: Object, default: () => ({}) },
        multiple: Boolean,
        disabled: Boolean,
        error: String,
    },
    emits: ['update:modelValue'],
    setup(props, { emit }) {
        const open = ref(false);
        const query = ref('');
        const options = ref([]);
        const page = ref(1);
        const lastPage = ref(1);
        const pending = ref(false);
        const failure = ref('');
        let controller;
        let timer;

        function cancel() {
            clearTimeout(timer);
            controller?.abort();
        }
        onBeforeUnmount(cancel);

        async function load(next = 1) {
            cancel();
            controller = new AbortController();
            const { signal } = controller;
            pending.value = true;
            failure.value = '';
            if (next === 1) options.value = [];
            try {
                const result = await requestCatalog(catalogUrl(props.url, { ...props.params, q: query.value, page: next }), { signal });
                if (signal.aborted) return;
                options.value = next === 1 ? result.data : [...options.value, ...result.data];
                page.value = result.current_page;
                lastPage.value = result.last_page;
            } catch (error) {
                if (!signal.aborted) failure.value = requestError(error, props.labels);
            } finally {
                if (!signal.aborted) pending.value = false;
            }
        }

        watch(query, () => {
            if (!open.value) return;
            cancel();
            pending.value = true;
            options.value = [];
            timer = setTimeout(() => load(), 250);
        });

        function toggle() {
            open.value = !open.value;
            if (open.value) load();
            else cancel();
        }

        function close() {
            if (!open.value) return;
            toggle();
            document.getElementById(props.id)?.focus();
        }

        function selected(option) {
            return props.modelValue.some(({ id }) => id === option.id);
        }

        function pick(option) {
            if (props.multiple) {
                emit('update:modelValue', selected(option) ? props.modelValue.filter(({ id }) => id !== option.id) : [...props.modelValue, option]);
            } else {
                emit('update:modelValue', [option]);
                close();
            }
        }

        return { open, query, options, page, lastPage, pending, failure, toggle, close, selected, pick, load };
    },
    template: `
        <div class="catalog-picker" @keydown.esc.stop="close">
            <label :id="id + '-label'" :for="id">{{ label }}</label>
            <div class="catalog-picker-control">
                <button class="catalog-picker-trigger" type="button" :id="id" :disabled="disabled"
                    :aria-expanded="open" :aria-controls="id + '-options'" :aria-invalid="!!error"
                    :aria-describedby="error ? id + '-error' : undefined" @click="toggle">
                    {{ !multiple && modelValue.length ? modelValue[0].name : placeholder }} <span aria-hidden="true">▾</span>
                </button>
                <button v-if="modelValue.length && !multiple" type="button" class="btn btn-light" :disabled="disabled"
                    @click="$emit('update:modelValue', [])">{{ labels.clear }}</button>
            </div>
            <div v-if="multiple && modelValue.length" class="catalog-selection">
                <button v-for="option in modelValue" :key="option.id" type="button" :disabled="disabled"
                    :aria-label="labels.remove + ' ' + option.name" @click="pick(option)">{{ option.name }} <span aria-hidden="true">×</span></button>
            </div>
            <div v-show="open" :id="id + '-options'" class="catalog-picker-options" role="group" :aria-labelledby="id + '-label'">
                <input v-model="query" type="search" :aria-label="labels.search_options" :placeholder="labels.search_options" @keydown.enter.prevent>
                <p v-if="pending" role="status">{{ labels.loading }}</p>
                <p v-else-if="failure" role="alert">{{ failure }} <button class="text-link catalog-link-button" type="button" @click="load()">{{ labels.retry }}</button></p>
                <p v-else-if="!options.length">{{ labels.empty_options }}</p>
                <ul v-if="options.length">
                    <li v-for="option in options" :key="option.id">
                        <button type="button" :aria-pressed="selected(option)" @click="pick(option)">{{ option.name }}</button>
                    </li>
                </ul>
                <button v-if="page < lastPage && !pending" class="btn btn-light" type="button" @click="load(page + 1)">{{ labels.more }}</button>
            </div>
            <small v-if="error" :id="id + '-error'" class="text-danger">{{ error }}</small>
        </div>
    `,
};
