import { createApp } from 'vue';
import PricingComparisonGroup from './components/PricingComparisonGroup.js';

for (const mount of document.querySelectorAll('[data-pricing-comparison-group]')) {
    const label = mount.textContent.trim();
    const rows = [...mount.closest('tbody').querySelectorAll('[data-pricing-comparison-row]')];

    if (label && rows.length) {
        createApp(PricingComparisonGroup, { label, rows }).mount(mount);
    }
}
