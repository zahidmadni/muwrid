import { ref } from 'vue';
import './filter-drawer.css';

export default {
    props: {
        title: { type: String, required: true },
        closeLabel: { type: String, required: true },
        applyLabel: { type: String, required: true },
        resetLabel: String,
        activeCount: { type: Number, default: 0 },
    },
    emits: ['open', 'apply', 'reset'],
    setup(_, { emit }) {
        const dialog = ref();

        function open() {
            emit('open');
            dialog.value.showModal();
        }

        function close() {
            dialog.value.close();
        }

        function apply() {
            emit('apply');
            close();
        }

        function dismissBackdrop(event) {
            const { left, right, top, bottom } = dialog.value.getBoundingClientRect();
            if (event.clientX < left || event.clientX > right || event.clientY < top || event.clientY > bottom) close();
        }

        return { dialog, open, close, apply, dismissBackdrop };
    },
    template: `
        <button class="btn btn-light dashboard-filter-trigger" type="button" aria-haspopup="dialog" @click="open">
            <svg class="icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M7 12h10m-7 6h4"/></svg>
            {{ title }}
            <span v-if="activeCount" class="dashboard-filter-count">{{ activeCount }}</span>
        </button>
        <dialog ref="dialog" class="dashboard-filter-drawer" :aria-label="title" @click.self="dismissBackdrop">
            <form @submit.prevent="apply">
                <header class="dashboard-filter-heading">
                    <div class="dashboard-filter-title">
                        <span class="dashboard-filter-mark" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                                stroke-linecap="round"><path d="M4 6h16M7 12h10m-7 6h4"/></svg>
                        </span>
                        <h2>{{ title }}</h2>
                    </div>
                    <button class="icon-button" type="button" :aria-label="closeLabel" @click="close">
                        <svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                            stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                    </button>
                </header>
                <div class="dashboard-filter-fields">
                    <slot />
                </div>
                <footer class="dashboard-filter-footer">
                    <button class="btn btn-primary dashboard-filter-apply" type="submit">{{ applyLabel }}</button>
                    <button v-if="resetLabel" class="btn btn-light" type="button" @click="$emit('reset')">{{ resetLabel }}</button>
                </footer>
            </form>
        </dialog>
    `,
};
