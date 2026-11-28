import { createApp } from 'vue';
import HomepageBannerCarousel from './components/HomepageBannerCarousel.js';

document.querySelectorAll('[data-banner-carousel]').forEach((mount) => {
    createApp(HomepageBannerCarousel, {
        carousel: mount.closest('[data-carousel]'),
        slidesId: mount.dataset.slidesId,
        slideLabels: JSON.parse(mount.dataset.slideLabels),
        pauseLabel: mount.dataset.pauseLabel,
        playLabel: mount.dataset.playLabel,
    }).mount(mount);
});
