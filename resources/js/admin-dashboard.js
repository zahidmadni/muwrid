import { createApp } from 'vue';
import AdminBusinessDashboard from './components/AdminBusinessDashboard.js';

const root = document.getElementById('admin-dashboard');
const data = document.getElementById('admin-dashboard-data');

if (root && data) {
    createApp(AdminBusinessDashboard, {
        initialData: JSON.parse(data.textContent),
        dataUrl: root.dataset.url,
    }).mount(root);
}
