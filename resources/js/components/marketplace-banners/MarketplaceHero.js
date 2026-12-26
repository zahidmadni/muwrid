import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';

const ROTATION_DELAY = 7000;
const DRAG_START = 6;
const DRAG_CHANGE = 50;
const SETTLE_TIME = 280;

export default {
    props: {
        banners: { type: Array, required: true },
        labels: { type: Object, required: true },
    },
    setup({ banners, labels }) {
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const current = ref(0);
        const playing = ref(banners.length > 1 && !reducedMotion);
        const held = ref(false);
        const multiple = computed(() => banners.length > 1);
        const label = index => labels.show_banner.replace('{number}', index + 1);
        const wrap = index => (index + banners.length) % banners.length;
        let timer;
        const forward = document.documentElement.dir === 'rtl' ? 1 : -1;
        // While a banner is dragged, its neighbour on that side moves in beside it.
        const drag = reactive({ phase: 'idle', offset: 0, side: 0, width: 0 });
        const neighbour = computed(() => drag.phase === 'idle' || !drag.side ? -1
            : wrap(current.value + (drag.side === forward ? 1 : -1)));
        let pointer = null;
        let suppressClick = false;
        let settleTimer;

        function schedule() {
            clearInterval(timer);
            timer = playing.value ? setInterval(() => {
                if (!held.value && !document.hidden && drag.phase === 'idle') current.value = wrap(current.value + 1);
            }, ROTATION_DELAY) : null;
        }

        function show(index) {
            if (drag.phase !== 'idle') return;
            current.value = wrap(index);
            schedule();
        }

        function toggle() {
            playing.value = !playing.value;
            schedule();
        }

        function startDrag(event) {
            if (!multiple.value || drag.phase !== 'idle' || !event.isPrimary || event.button !== 0 || !event.target.closest('.mh-slide')) return;
            pointer = { id: event.pointerId, x: event.clientX, y: event.clientY };
        }

        function moveDrag(event) {
            if (event.pointerId !== pointer?.id) return;
            const x = event.clientX - pointer.x;
            if (drag.phase === 'idle') {
                if (Math.abs(x) < DRAG_START || Math.abs(x) < Math.abs(event.clientY - pointer.y)) return;
                event.currentTarget.setPointerCapture(pointer.id);
                drag.width = event.currentTarget.clientWidth;
                drag.phase = 'dragging';
            }
            drag.offset = Math.max(-drag.width, Math.min(drag.width, x));
            drag.side = Math.sign(drag.offset);
        }

        function endDrag(event) {
            if (event.pointerId !== pointer?.id) return;
            pointer = null;
            if (drag.phase !== 'dragging') return;
            // The click that follows a drag must not open the banner's link.
            suppressClick = true;
            setTimeout(() => { suppressClick = false; });

            const target = event.type === 'pointerup' && Math.abs(drag.offset) >= DRAG_CHANGE ? neighbour.value : current.value;
            drag.phase = 'settling';
            drag.offset = target === current.value ? 0 : drag.side * drag.width;
            settleTimer = setTimeout(() => {
                current.value = target;
                Object.assign(drag, { phase: 'idle', offset: 0, side: 0 });
                schedule();
            }, reducedMotion ? 0 : SETTLE_TIME);
        }

        function blockClick(event) {
            if (!suppressClick) return;
            event.preventDefault();
            event.stopPropagation();
        }

        function slideStyle(index) {
            if (drag.phase === 'idle' || (index !== current.value && index !== neighbour.value)) return undefined;
            const x = index === current.value ? drag.offset : drag.offset - drag.side * drag.width;
            return {
                transform: `translateX(${x}px)`,
                transition: drag.phase === 'settling' && !reducedMotion ? `transform ${SETTLE_TIME}ms ease-out` : 'none',
            };
        }

        onMounted(schedule);
        onBeforeUnmount(() => {
            clearInterval(timer);
            clearTimeout(settleTimer);
        });

        return { current, playing, held, multiple, label, show, toggle, drag, neighbour, startDrag, moveDrag, endDrag, blockClick, slideStyle };
    },
    template: `
        <section class="mh-carousel" :class="{ 'has-arrows': multiple, 'is-dragging': drag.phase === 'dragging' }" :aria-label="labels.carousel" @mouseenter="held = true" @mouseleave="held = false"
            @focusin="held = true" @focusout="held = false" @pointerdown="startDrag" @pointermove="moveDrag"
            @pointerup="endDrag" @pointercancel="endDrag" @click.capture="blockClick" @dragstart.prevent>
            <component v-for="(banner, index) in banners" :key="banner.id" :is="banner.href ? 'a' : 'div'" class="mh-slide"
                :class="{ 'is-current': index === current, 'is-neighbour': index === neighbour, 'has-copy': banner.title || banner.button }" :style="slideStyle(index)"
                :href="banner.href || undefined" :target="banner.external ? '_blank' : undefined" :rel="banner.external ? 'noopener noreferrer' : undefined"
                :aria-label="banner.href && !banner.title && !banner.button ? label(index) : undefined"
                :inert="index !== current" draggable="false">
                <picture>
                    <source v-if="banner.mobileImage" media="(max-width: 650px)" :srcset="banner.mobileImage">
                    <img :src="banner.image" alt="" :loading="index ? 'lazy' : 'eager'" draggable="false">
                </picture>
                <span v-if="banner.title || banner.button" class="mh-copy">
                    <strong v-if="banner.title">{{ banner.title }}</strong>
                    <span v-if="banner.text" class="mh-text">{{ banner.text }}</span>
                    <span v-if="banner.button" class="mh-button">{{ banner.button }}</span>
                </span>
            </component>
            <template v-if="multiple">
                <button type="button" class="mh-arrow is-previous" :aria-label="labels.previous" :title="labels.previous" @click="show(current - 1)">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
                </button>
                <button type="button" class="mh-arrow is-next" :aria-label="labels.next" :title="labels.next" @click="show(current + 1)">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                </button>
            </template>
            <div v-if="multiple" class="mh-controls">
                <button v-for="(banner, index) in banners" :key="banner.id" type="button" class="mh-dot" :aria-label="label(index)"
                    :aria-current="index === current ? 'true' : undefined" @click="show(index)"><span></span></button>
                <button type="button" class="mh-toggle" :class="{ 'is-playing': playing }" :aria-label="playing ? labels.pause : labels.play"
                    :title="playing ? labels.pause : labels.play" @click="toggle"><span aria-hidden="true"></span></button>
            </div>
        </section>
    `,
};
