import { defineComponent, h, onBeforeUnmount, onMounted, ref } from 'vue';

const rotationDelay = 7000;
const transitionDuration = 600;

export default defineComponent({
    name: 'HomepageBannerCarousel',
    props: {
        carousel: { type: Object, required: true },
        slidesId: { type: String, required: true },
        slideLabels: { type: Array, required: true },
        pauseLabel: { type: String, required: true },
        playLabel: { type: String, required: true },
    },
    setup(props) {
        // Blade owns the slide content so the first image and links are available immediately.
        const slides = [...props.carousel.querySelectorAll('[data-slide]')];
        const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const current = ref(0);
        const playing = ref(!motion.matches);
        let timer;
        let transitionTimer;
        let outgoing;

        function finishTransition() {
            window.clearTimeout(transitionTimer);
            if (!outgoing) return;

            outgoing.hidden = true;
            outgoing.inert = false;
            outgoing.removeAttribute('aria-hidden');
            outgoing.classList.remove('is-leaving');
            slides[current.value].classList.remove('is-entering');
            outgoing = null;
        }

        function select(index) {
            if (index === current.value) return;

            finishTransition();
            const previous = slides[current.value];
            current.value = index;
            const incoming = slides[index];
            incoming.hidden = false;

            if (motion.matches || document.hidden) {
                previous.hidden = true;
                return;
            }

            outgoing = previous;
            outgoing.inert = true;
            outgoing.setAttribute('aria-hidden', 'true');
            outgoing.classList.add('is-leaving');
            incoming.classList.add('is-entering');
            transitionTimer = window.setTimeout(finishTransition, transitionDuration);
        }

        function advance() {
            select((current.value + 1) % slides.length);
        }

        function schedule() {
            window.clearInterval(timer);
            if (playing.value && !document.hidden) {
                timer = window.setInterval(advance, rotationDelay);
            }
        }

        function pause() {
            playing.value = false;
            schedule();
        }

        function choose(index) {
            pause();
            select(index);
        }

        function togglePlayback() {
            playing.value = !playing.value;
            if (playing.value) advance();
            schedule();
        }

        function pauseWhileReading(event) {
            if (event.target.closest('[data-slide]')) pause();
        }

        function updateMotionPreference() {
            if (motion.matches) {
                pause();
                finishTransition();
            }
        }

        onMounted(() => {
            props.carousel.addEventListener('focusin', pauseWhileReading);
            if (motion.addEventListener) {
                motion.addEventListener('change', updateMotionPreference);
            } else {
                motion.addListener(updateMotionPreference);
            }
            document.addEventListener('visibilitychange', schedule);
            schedule();
        });

        onBeforeUnmount(() => {
            window.clearInterval(timer);
            finishTransition();
            props.carousel.removeEventListener('focusin', pauseWhileReading);
            if (motion.removeEventListener) {
                motion.removeEventListener('change', updateMotionPreference);
            } else {
                motion.removeListener(updateMotionPreference);
            }
            slides.forEach((slide, index) => {
                slide.hidden = index !== 0;
            });
            document.removeEventListener('visibilitychange', schedule);
        });

        return () => {
            const playbackLabel = playing.value ? props.pauseLabel : props.playLabel;
            return h('div', { class: 'mawrid-carousel-controls' }, [
                h('div', { class: 'mawrid-carousel-indicators' }, props.slideLabels.map((label, index) =>
                    h('button', {
                        key: index,
                        type: 'button',
                        'data-slide-to': index,
                        'aria-controls': props.slidesId,
                        'aria-label': label,
                        'aria-current': String(index === current.value),
                        onClick: () => choose(index),
                    }, h('span')),
                )),
                h('button', {
                    type: 'button',
                    'data-carousel-toggle': '',
                    'data-playing': playing.value ? '' : null,
                    'aria-controls': props.slidesId,
                    'aria-label': playbackLabel,
                    title: playbackLabel,
                    onClick: togglePlayback,
                }, h('span', { 'aria-hidden': 'true' })),
            ]);
        };
    },
});
