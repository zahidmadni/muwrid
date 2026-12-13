import { createApp } from 'vue';
import AdminBusinessDashboard from './components/AdminBusinessDashboard.js';

const root = document.getElementById('admin-dashboard');
const data = document.getElementById('admin-dashboard-data');

if (root && data) {
    const props = {
        initialData: JSON.parse(data.textContent),
        dataUrl: root.dataset.url,
        riyalSymbol: root.dataset.riyalSymbol,
        currencyLabel: root.dataset.currencyLabel,
    };
    createApp(AdminBusinessDashboard, props).mount(root);

    const bestSellers = document.getElementById('vendor-best-sellers');
    if (bestSellers && props.initialData.vendorDashboard) {
        createApp(AdminBusinessDashboard, { ...props, bestSellersOnly: true }).mount(bestSellers);
    }
}
